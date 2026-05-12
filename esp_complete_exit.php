<?php
include "db.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? intval($data['id']) : 0;
$status = isset($data['status']) ? $data['status'] : 'processed';

if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid queue id"]);
    exit;
}

if (!in_array($status, ['processed', 'denied'], true)) {
    $status = 'processed';
}

$stmt = $conn->prepare("UPDATE qr_exit_queue SET status = ?, updated_at = NOW() WHERE id = ?");
$stmt->bind_param("si", $status, $id);
if ($stmt->execute()) {
    echo json_encode(["status" => "ok"]);
} else {
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}
?>