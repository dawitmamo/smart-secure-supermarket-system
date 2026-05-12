<?php
/**
 * Mobile Scanner Endpoint
 * Accepts QR code data from mobile app and validates it
 * Used for mobile device scanning alternative to LG 100 hardware
 */

include "db.php";
header('Content-Type: application/json');

// Enable CORS for mobile apps
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$qr_data = $data['qr_data'] ?? '';

if (!$qr_data) {
    echo json_encode([
        "status" => "error",
        "message" => "No QR data provided"
    ]);
    exit;
}

// Parse QR data: format should be UID|TXN
$parts = explode("|", $qr_data);

if (count($parts) !== 2) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid QR format"
    ]);
    exit;
}

list($uid, $txn) = $parts;

/* CHECK ORDER */
$stmt = $conn->prepare("SELECT * FROM orders WHERE txn_id=? AND uid=?");
$stmt->bind_param("ss", $txn, $uid);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo json_encode([
        "status" => "deny",
        "message" => "INVALID QR"
    ]);
    exit;
}

$order = $res->fetch_assoc();

/* CHECK PAYMENT */
if ($order['payment_status'] != "PAID") {
    echo json_encode([
        "status" => "deny",
        "message" => "NOT PAID"
    ]);
    exit;
}

/* CHECK USED */
if ($order['used'] == 1) {
    echo json_encode([
        "status" => "deny",
        "message" => "ALREADY USED"
    ]);
    exit;
}

/* FETCH USER INFO */
$userStmt = $conn->prepare("SELECT * FROM users WHERE user_code = ? OR uid = ? LIMIT 1");
$userStmt->bind_param("ss", $uid, $uid);
$userStmt->execute();
$userRes = $userStmt->get_result();
$user = $userRes->fetch_assoc();

$name = $user['name'] ?? 'Unknown';
$phone = $user['phone'] ?? '';
$email = $user['email'] ?? '';
$address = $user['address'] ?? '';

/* UPDATE SESSION */
$loginTime = null;
$logoutTime = null;
$sessionStmt = $conn->prepare("SELECT * FROM user_sessions WHERE user_code = ? AND status = 'IN' ORDER BY id DESC LIMIT 1");
$sessionStmt->bind_param("s", $uid);
$sessionStmt->execute();
$sessionRes = $sessionStmt->get_result();

if ($sessionRes->num_rows > 0) {
    $session = $sessionRes->fetch_assoc();
    $loginTime = $session['login_time'];
    $logoutTime = date('Y-m-d H:i:s');
    $updateStmt = $conn->prepare("UPDATE user_sessions SET logout_time = ?, status = 'OUT' WHERE id = ?");
    $updateStmt->bind_param("si", $logoutTime, $session['id']);
    $updateStmt->execute();
}

/* MARK AS USED */
$conn->query("UPDATE orders SET used=1 WHERE txn_id='$txn'");

/* ALLOW EXIT */
echo json_encode([
    "status" => "allow",
    "message" => "YOU CAN PASS",
    "txn" => $txn,
    "uid" => $uid,
    "total" => $order['total'],
    "name" => $name,
    "phone" => $phone,
    "email" => $email,
    "address" => $address,
    "login_time" => $loginTime,
    "logout_time" => $logoutTime
]);
?>
