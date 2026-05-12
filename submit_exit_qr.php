<?php
include "db.php";
header('Content-Type: application/json');

$data = $_POST['data'] ?? null;
if (!$data) {
    $input = file_get_contents('php://input');
    $json = json_decode($input, true);
    if (isset($json['data'])) {
        $data = $json['data'];
    }
}

if (!$data) {
    echo json_encode(["status" => "error", "message" => "No QR data provided"]);
    exit;
}

$qr = $data;
$uid = null;
$txn_id = null;

// Try parse JSON QR payload first.
$decoded = json_decode($qr, true);
if (is_array($decoded)) {
    $uid = $decoded['uid'] ?? null;
    $txn_id = $decoded['txn'] ?? null;
} elseif (strpos($qr, '|') !== false) {
    list($uid, $txn_id) = explode('|', $qr, 2);
}

if (!$txn_id) {
    echo json_encode(["status" => "error", "message" => "Invalid QR format"]);
    exit;
}

$uid = $uid ?? '';
$txn_id = trim($txn_id);

$stmt = $conn->prepare("SELECT id FROM qr_exit_queue WHERE txn_id = ? AND status IN ('pending', 'sent') LIMIT 1");
$stmt->bind_param("s", $txn_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    echo json_encode(["status" => "ok", "message" => "QR already queued"]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO qr_exit_queue(txn_id, uid, qr_data, status, created_at, updated_at) VALUES(?,?,?,?,NOW(),NOW())");
$status = 'pending';
$stmt->bind_param("ssss", $txn_id, $uid, $qr, $status);
if ($stmt->execute()) {
    echo json_encode(["status" => "ok", "message" => "QR sent to gate"]);
} else {
    echo json_encode(["status" => "error", "message" => $stmt->error]);
}
?>