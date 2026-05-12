<?php
include "db.php";

$uid = isset($_GET['uid']) ? $_GET['uid'] : '';

if ($uid == '') exit;

$last = $conn->query("SELECT * FROM entry_logs ORDER BY id DESC LIMIT 1");

if ($row = $last->fetch_assoc()) {
    if ($row['uid'] == $uid && strtotime($row['entry_time']) > time() - 5) {

    echo json_encode(["status" => "ignored"]);
        exit;
    }
}

$time = date("Y-m-d H:i:s");
$conn->query("INSERT INTO entry_logs(uid, entry_time) VALUES('$uid','$time')");

$userRes = $conn->query("SELECT * FROM users WHERE uid='$uid' ORDER BY id");
if ($userRes->num_rows === 0) {
    echo json_encode(["status" => "error", "msg" => "No users assigned to this card"]);
    exit;
}

$users = [];
while ($u = $userRes->fetch_assoc()) {
    $users[] = $u;
}

$lastSessionRes = $conn->query("SELECT * FROM user_sessions WHERE card_uid='$uid' ORDER BY id DESC LIMIT 1");
if ($lastSessionRes && $lastSessionRes->num_rows > 0) {
    $lastSession = $lastSessionRes->fetch_assoc();
    $lastUserCode = $lastSession['user_code'];
    $nextIndex = 0;
    foreach ($users as $index => $u) {
        if ($u['user_code'] === $lastUserCode) {
            $nextIndex = ($index + 1) % count($users);
            break;
        }
    }
    $selectedUser = $users[$nextIndex];
} else {
    $selectedUser = $users[0];
}

$loginTime = date("Y-m-d H:i:s");
$stmt = $conn->prepare("INSERT INTO user_sessions(card_uid, user_code, login_time, status, created_at) VALUES(?,?,?,?,NOW())");
$status = "IN";
$stmt->bind_param("ssss", $uid, $selectedUser['user_code'], $loginTime, $status);
$stmt->execute();

echo json_encode([
    "status" => "ok",
    "card_uid" => $uid,
    "user_code" => $selectedUser['user_code'],
    "name" => $selectedUser['name'],
    "phone" => $selectedUser['phone'],
    "email" => $selectedUser['email'],
    "address" => $selectedUser['address'],
    "login_time" => $loginTime
]);
?>