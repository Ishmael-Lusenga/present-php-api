<?php

$host = "sql105.byetcluster.com";
$username = "if0_43557697";
$password = "Lesedi150";
$database = "if0_43557697_present_app";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Database connection failed."]));
}

$conn->set_charset("utf8mb4");

?>