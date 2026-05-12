<?php
$conn = new mysqli('localhost', 'root', '', 'supermarket_pos');
if ($conn->connect_error) {
    echo 'CONN ERR:'.$conn->connect_error;
    exit;
}

$res = $conn->query('SHOW COLUMNS FROM users');
while ($r = $res->fetch_assoc()) {
    echo $r['Field'] . '|' . $r['Type'] . "\n";
}
echo "---\n";
$res2 = $conn->query('SELECT id,uid,IFNULL(user_code, "NULL") user_code,IFNULL(name, "NULL") name,IFNULL(phone, "NULL") phone,IFNULL(email, "NULL") email,IFNULL(address, "NULL") address FROM users LIMIT 20');
while ($r2 = $res2->fetch_assoc()) {
    echo implode('|', $r2) . "\n";
}
?>