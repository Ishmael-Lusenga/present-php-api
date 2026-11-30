<?php
header("Content-Type: application/json");
require_once "db_connect.php";

if (!isset($_GET["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "User ID is required."
    ]);
    exit;
}

$user_id = intval($_GET["user_id"]);

$sql = "SELECT theme, notifications_enabled, clock_style,
               bible_reminder_time, journal_reminder_time
        FROM user_settings
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        "success" => true,
        "settings" => [
            "theme" => $row["theme"],
            "notifications_enabled" => (bool)$row["notifications_enabled"],
            "clock_style" => $row["clock_style"],
            "bible_reminder_time" => $row["bible_reminder_time"],
            "journal_reminder_time" => $row["journal_reminder_time"]
        ]
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Settings not found."
    ]);
}

$stmt->close();
$conn->close();
?>