<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host = getenv("DB_HOST");
$username = getenv("DB_USER");
$password = getenv("DB_PASSWORD");
$database = getenv("DB_NAME");
$port = (int) (getenv("DB_PORT") ?: 4000);

$caCert = __DIR__ . "/ca.pem";

$conn = mysqli_init();

if (!$conn) {
    http_response_code(500);
    die(json_encode([
        "success" => false,
        "message" => "Database initialization failed."
    ]));
}

$conn->ssl_set(
    null,
    null,
    $caCert,
    null,
    null
);

$connected = $conn->real_connect(
    $host,
    $username,
    $password,
    $database,
    $port,
    null,
    MYSQLI_CLIENT_SSL
);

if (!$connected) {
    error_log("Database connection failed: " . $conn->connect_error);

    http_response_code(500);

    die(json_encode([
        "success" => false,
        "message" => "Database connection failed."
    ]));
}

$conn->set_charset("utf8mb4");

?>
