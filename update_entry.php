<?php
header("Content-Type: application/json");

require_once "db_connect.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id = intval($data["user_id"] ?? 0);
$entry_id = intval($data["entry_id"] ?? 0);
$type = trim($data["type"] ?? "");
$scripture = trim($data["scripture"] ?? "");
$entryText = trim($data["text"] ?? "");

if ($user_id <= 0 || $entry_id <= 0 || $type === "" || $entryText === "") {
    echo json_encode([
        "success" => false,
        "message" => "Please provide all required information."
    ]);
    exit;
}

$sql = "UPDATE journal_entries
        SET title = ?, content = ?, entry_type = ?, scripture = ?
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssssii",
    $type,
    $entryText,
    $type,
    $scripture,
    $entry_id,
    $user_id
);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Journal entry updated successfully."
        ]);
    } else {
        // An unchanged entry can also have zero affected rows.
        $check = $conn->prepare(
            "SELECT id FROM journal_entries WHERE id = ? AND user_id = ?"
        );
        $check->bind_param("ii", $entry_id, $user_id);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        echo json_encode([
            "success" => $exists,
            "message" => $exists
                ? "Journal entry is already up to date."
                : "Entry not found or you do not have permission to update it."
        ]);
    }

} else {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not update journal entry."
    ]);
}

$stmt->close();
$conn->close();
?>