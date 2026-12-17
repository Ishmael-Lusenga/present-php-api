<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "POST method required"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$userId = (int)($data["user_id"] ?? 0);
$password = $data["password"] ?? "";

if ($userId <= 0 || $password === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "User ID and password are required"
    ]);
    exit;
}

// Verify that the account exists and the password is correct.
$stmt = $conn->prepare(
    "SELECT password FROM users WHERE id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Account not found"
    ]);
    $stmt->close();
    $conn->close();
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

if (!password_verify($password, $user["password"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Incorrect password"
    ]);
    $conn->close();
    exit;
}

// Delete all account data in one transaction.
try {
    $conn->begin_transaction();

    // Delete user settings.
    $stmt = $conn->prepare(
        "DELETE FROM user_settings WHERE user_id = ?"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();

    // Delete journal entries.
    $stmt = $conn->prepare(
        "DELETE FROM journal_entries WHERE user_id = ?"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();

    // Delete the account itself.
    $stmt = $conn->prepare(
        "DELETE FROM users WHERE id = ?"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        throw new Exception("Account could not be deleted.");
    }

    $stmt->close();

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Account and associated data deleted successfully"
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    error_log("Account deletion failed: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Account deletion failed. No changes were saved."
    ]);
}

$conn->close();

?>