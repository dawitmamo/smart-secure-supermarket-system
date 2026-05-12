<?php
include "db.php";

$uid = $_GET['uid'] ?? '';

$html = "";
$total = 0;

$res = $conn->query("
SELECT c.qty, p.name, p.price 
FROM cart c 
JOIN products p ON c.product_id = p.id 
WHERE c.uid='$uid'
");

while($row = $res->fetch_assoc()){
    $sub = $row['qty'] * $row['price'];
    $total += $sub;

    $html .= "
    <div>
        {$row['name']} x {$row['qty']} = $sub
    </div>";
}

echo json_encode([
    "html" => $html,
    "total" => $total
]);
?>