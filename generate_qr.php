<?php
include "db.php";
include "phpqrcode/qrlib.php";

$uid = isset($_GET['uid']) ? $_GET['uid'] : "";

if ($uid == "") {
    die("No UID");
}

$txn = uniqid("TXN_");
$total = 100;

// QR DATA
$data = $uid . "|" . $txn;

// FOLDER TO SAVE QR
$path = "qr/";

if (!file_exists($path)) {
    mkdir($path, 0777, true);
}

$file = $path . $txn . ".png";

// GENERATE QR (OFFLINE)
QRcode::png($data, $file, QR_ECLEVEL_L, 10);

// SAVE TO DATABASE
$stmt = $conn->prepare("INSERT INTO orders(uid,total,payment_status,txn_id,qr_code,created_at)
VALUES(?,?,?,?,?,NOW())");

$status = "PAID";
$stmt->bind_param("sdsss", $uid, $total, $status, $txn, $file);
$stmt->execute();

// CLEAR CART
$conn->query("DELETE FROM cart WHERE uid='$uid'");

echo json_encode([
    "status" => "success",
    "txn_id" => $txn,
    "qr" => $file
]);
?>