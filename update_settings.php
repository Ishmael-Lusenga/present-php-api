<?php
header("Content-Type: application/json");
require_once "db_connect.php";

$data = json_decode(file_get_contents("php://input"), true);

if (
    !isset($data["user_id"]) ||
    !isset($data["clock_style"]) ||
    !isset($data["notifications_enabled"]) ||
    !isset($data["bible_reminder_time"]) ||
    !isset($data["journal_reminder_time"])
) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required settings."
    ]);
    exit;
}

$user_id = intval($data["user_id"]);
$clock_style = $data["clock_style"];
$notifications_enabled = (int)$data["notifications_enabled"];
$bible_time = $data["bible_reminder_time"];
$journal_time = $data["journal_reminder_time"];

// Validate clock style
if (!in_array($clock_style, ["digital", "analog"], true)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid clock style."
    ]);
    exit;
}

// Validate reminder times (24-hour HH:MM format)
foreach ([$bible_time, $journal_time] as $time) {
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid reminder time."
        ]);
        exit;
    }
}

if (!in_array($notifications_enabled, [0, 1], true)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid notification setting."
    ]);
    exit;
}

$sql = "UPDATE user_settings
        SET clock_style = ?,
            notifications_enabled = ?,
            bible_reminder_time = ?,
            journal_reminder_time = ?
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "sissi",
    $clock_style,
    $notifications_enabled,
    $bible_time,
    $journal_time,
    $user_id
);

if ($stmt->execute() && $stmt->affected_rows >= 0) {
    echo json_encode([
        "success" => true,
        "message" => "Settings updated successfully."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Could not update settings."
    ]);
}

$stmt->close();
$conn->close();
?>