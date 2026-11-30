<?php
header("Content-Type: application/json");

require_once "db_connect.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id = intval($data["user_id"] ?? 0);
$entry_id = intval($data["entry_id"] ?? 0);

if ($user_id <= 0 || $entry_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid user or journal entry."
    ]);
    exit;
}

$sql = "DELETE FROM journal_entries
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $entry_id, $user_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Journal entry deleted successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Entry not found or you do not have permission to delete it."
        ]);
    }

} else {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not delete journal entry."
    ]);
}

$stmt->close();
$conn->close();
?>