<?php
header("Content-Type: application/json");

require_once "db_connect.php";

$user_id = intval($_GET["user_id"] ?? 0);

if ($user_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid user."
    ]);
    exit;
}

$sql = "SELECT
            id,
            entry_type,
            scripture,
            content,
            DATE_FORMAT(created_at, '%M %e, %Y') AS date
        FROM journal_entries
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$entries = [];

while ($row = $result->fetch_assoc()) {
    $entries[] = $row;
}

echo json_encode([
    "success" => true,
    "entries" => $entries
]);

$stmt->close();
$conn->close();
?>