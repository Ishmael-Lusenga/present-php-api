<?php
header("Content-Type: application/json");

require_once "db_connect.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id = intval($data["user_id"] ?? 0);
$type = trim($data["type"] ?? "");
$scripture = trim($data["scripture"] ?? "");
$entryText = trim($data["text"] ?? "");

if ($user_id <= 0 || $type === "" || $entryText === "") {
    echo json_encode([
        "success" => false,
        "message" => "Please provide all required information."
    ]);
    exit;
}

$sql = "INSERT INTO journal_entries
        (user_id, title, content, entry_type, scripture)
        VALUES (?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Could not prepare the database query."
    ]);
    exit;
}

$stmt->bind_param(
    "issss",
    $user_id,
    $type,
    $entryText,
    $type,
    $scripture
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Journal entry saved successfully."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to save journal entry."
    ]);
}

$stmt->close();
$conn->close();
?>