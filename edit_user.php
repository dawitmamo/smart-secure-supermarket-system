<?php
include "db.php";
header('Content-Type: application/json');

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');

if ($id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid user ID."]);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?");
$stmt->bind_param("ssssi", $name, $phone, $email, $address, $id);
if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => $stmt->error]);
    exit;
}

$userStmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $id);
$userStmt->execute();
$userRes = $userStmt->get_result();
if ($userRes->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found after update."]);
    exit;
}
$user = $userRes->fetch_assoc();

$sessionRes = $conn->query("SELECT login_time, logout_time, status FROM user_sessions WHERE user_code='" . $conn->real_escape_string($user['user_code']) . "' ORDER BY id DESC LIMIT 1");
$session = $sessionRes && $sessionRes->num_rows > 0 ? $sessionRes->fetch_assoc() : null;

echo json_encode([
    "status" => "ok",
    "user" => [
        "id" => $user['id'],
        "code" => !empty($user['user_code']) ? $user['user_code'] : $user['uid'],
        "uid" => $user['uid'],
        "name" => $user['name'],
        "phone" => $user['phone'],
        "email" => $user['email'],
        "address" => $user['address'],
        "last_login" => $session['login_time'] ?? null,
        "last_logout" => $session['logout_time'] ?? null,
        "status" => $session['status'] ?? null
    ]
]);
?>