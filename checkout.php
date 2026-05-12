<?php
include "db.php";
include "phpqrcode/qrlib.php";

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

/* ================= GET UID ================= */
$uid = $_GET['uid'] ?? '';

if (empty($uid)) {
    echo json_encode([
        "status" => "error",
        "msg" => "No UID received"
    ]);
    exit;
}

/* ================= GET CART TOTAL ================= */
$stmt = $conn->prepare("
SELECT c.qty, p.price 
FROM cart c 
JOIN products p ON c.product_id = p.id 
WHERE c.uid = ?
");

$stmt->bind_param("s", $uid);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode([
        "status" => "empty",
        "msg" => "Cart is empty"
    ]);
    exit;
}

/* ================= CALCULATE TOTAL ================= */
$total = 0;
while ($row = $res->fetch_assoc()) {
    $total += $row['qty'] * $row['price'];
}

/* ================= TRANSACTION ================= */
$txn = "TXN_" . time() . rand(1000,9999);

/* ================= FETCH USER INFO ================= */
$userStmt = $conn->prepare("SELECT * FROM users WHERE user_code = ? OR uid = ? LIMIT 1");
$userStmt->bind_param("ss", $uid, $uid);
$userStmt->execute();
$userRes = $userStmt->get_result();
$user = $userRes->fetch_assoc();

$name = $user['name'] ?? 'Unknown';
$phone = $user['phone'] ?? '';
$email = $user['email'] ?? '';
$address = $user['address'] ?? '';

/* ================= QR DATA (ENHANCED) ================= */
$qrData = json_encode([
    "uid" => $uid,
    "txn" => $txn,
    "status" => "PAID",
    "total" => $total,
    "name" => $name,
    "phone" => $phone,
    "email" => $email,
    "address" => $address,
    "message" => "PAYMENT SUCCESS"
]);

/* ================= QR FOLDER ================= */
$folder = __DIR__ . "/qr/";

if (!file_exists($folder)) {
    mkdir($folder, 0777, true);
}

$fileName = $txn . ".png";
$filePath = $folder . $fileName;
$qrUrl = "qr/" . $fileName;

/* ================= GENERATE QR ================= */
QRcode::png($qrData, $filePath, QR_ECLEVEL_L, 6);

/* ================= SAVE ORDER ================= */
$stmt = $conn->prepare("
INSERT INTO orders(uid,total,payment_status,txn_id,qr_code,created_at)
VALUES(?,?,?,?,?,NOW())
");

$status = "PAID";
$stmt->bind_param("sdsss", $uid, $total, $status, $txn, $qrUrl);

if (!$stmt->execute()) {
    echo json_encode([
        "status" => "error",
        "msg" => $stmt->error
    ]);
    exit;
}

/* ================= CLEAR CART ================= */
$conn->query("DELETE FROM cart WHERE uid='$uid'");

/* ================= RESPONSE ================= */
echo json_encode([
    "status" => "success",
    "txn_id" => $txn,
    "qr" => $qrUrl,
    "total" => $total,
    "name" => $name,
    "phone" => $phone,
    "email" => $email,
    "address" => $address
]);
?>