<?php
include "db.php";

$res = $conn->query("SELECT * FROM entry_logs ORDER BY id DESC LIMIT 1");

if ($row = $res->fetch_assoc()) {

    $cardUid = $row['uid'];

    $userRes = $conn->query("SELECT * FROM users WHERE uid='$cardUid' ORDER BY id");
    $users = [];

    while ($u = $userRes->fetch_assoc()) {
        $sessionRes = $conn->query("SELECT login_time, logout_time, status FROM user_sessions WHERE user_code='" . $conn->real_escape_string($u['user_code']) . "' ORDER BY id DESC LIMIT 1");
        $session = $sessionRes && $sessionRes->num_rows > 0 ? $sessionRes->fetch_assoc() : null;

        $users[] = [
            "id" => $u['id'],
            "code" => !empty($u['user_code']) ? $u['user_code'] : $u['uid'],
            "uid" => $u['uid'],
            "name" => $u['name'],
            "phone" => $u['phone'],
            "email" => isset($u['email']) ? $u['email'] : "",
            "address" => isset($u['address']) ? $u['address'] : "",
            "last_login" => $session['login_time'] ?? null,
            "last_logout" => $session['logout_time'] ?? null,
            "status" => $session['status'] ?? null
        ];
    }

    $selectedUser = null;
    $sessionRes = $conn->query("SELECT * FROM user_sessions WHERE card_uid='$cardUid' ORDER BY id DESC LIMIT 1");
    if ($sessionRes && $sessionRes->num_rows > 0) {
        $ss = $sessionRes->fetch_assoc();
        $userInfo = $conn->query("SELECT * FROM users WHERE user_code='" . $conn->real_escape_string($ss['user_code']) . "' LIMIT 1");
        if ($userInfo && $userInfo->num_rows > 0) {
            $u = $userInfo->fetch_assoc();
            $selectedUser = [
                "id" => $u['id'],
                "code" => !empty($u['user_code']) ? $u['user_code'] : $u['uid'],
                "uid" => $u['uid'],
                "name" => $u['name'],
                "phone" => $u['phone'],
                "email" => isset($u['email']) ? $u['email'] : "",
                "address" => isset($u['address']) ? $u['address'] : "",
                "last_login" => $ss['login_time'],
                "last_logout" => $ss['logout_time'],
                "status" => $ss['status']
            ];
        }
    }

    echo json_encode([
        "card_uid" => $cardUid,
        "selected_user" => $selectedUser,
        "users" => $users
    ]);

} else {

    echo json_encode([
        "card_uid" => "",
        "selected_user" => null,
        "users" => []
    ]);
}
?>