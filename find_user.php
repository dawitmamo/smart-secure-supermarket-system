<?php
include "db.php";
header('Content-Type: application/json');

$code = trim($_GET['code'] ?? '');
if ($code === '') {
    echo json_encode(["status" => "error", "message" => "No code provided"]);
    exit;
}

$hasUserCode = false;
$columns = $conn->query("SHOW COLUMNS FROM users LIKE 'user_code'");
if ($columns && $columns->num_rows > 0) {
    $hasUserCode = true;
}

if ($hasUserCode) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE LOWER(user_code) = LOWER(?) OR LOWER(uid) = LOWER(?) OR phone = ? OR LOWER(name) = LOWER(?) LIMIT 1");
    $stmt->bind_param("ssss", $code, $code, $code, $code);
} else {
    $stmt = $conn->prepare("SELECT * FROM users WHERE LOWER(uid) = LOWER(?) OR phone = ? OR LOWER(name) = LOWER(?) LIMIT 1");
    $stmt->bind_param("sss", $code, $code, $code);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$user = $result->fetch_assoc();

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
        "email" => isset($user['email']) ? $user['email'] : "",
        "address" => isset($user['address']) ? $user['address'] : "",
        "last_login" => $session['login_time'] ?? null,
        "last_logout" => $session['logout_time'] ?? null,
        "status" => $session['status'] ?? null
    ]
]);
