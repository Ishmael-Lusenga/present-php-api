<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "db_connect.php";

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "POST method required"
    ]);
    exit;
}

// Read JSON data sent by Android
$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data["name"] ?? "");
$email = strtolower(trim($data["email"] ?? ""));
$password = $data["password"] ?? "";

// Validate input
if ($name === "" || $email === "" || $password === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "All fields are required"
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid email address"
    ]);
    exit;
}

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Password must be at least 8 characters"
    ]);
    exit;
}

try {
    // Securely hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Start database transaction
    $conn->begin_transaction();

    // Insert user
    $stmt = $conn->prepare(
        "INSERT INTO users (name, email, password)
         VALUES (?, ?, ?)"
    );

    $stmt->bind_param("sss", $name, $email, $hashedPassword);
    $stmt->execute();

    $userId = $conn->insert_id;
    $stmt->close();

    // Create default settings for this user
    $settings = $conn->prepare(
        "INSERT INTO user_settings (user_id)
         VALUES (?)"
    );

    $settings->bind_param("i", $userId);
    $settings->execute();
    $settings->close();

    $conn->commit();

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Registration successful",
        "user_id" => $userId
    ]);

} catch (mysqli_sql_exception $e) {

    $conn->rollback();

    if ((int)$e->getCode() === 1062) {
        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "This email is already registered"
        ]);

    } else {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Registration failed. Please try again."
        ]);
    }
}
?>