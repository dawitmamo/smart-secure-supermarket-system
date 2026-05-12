<?php
include "db.php";

$uid = $_GET['uid'];
$product_id = $_GET['product_id'];

// CHECK IF ALREADY EXISTS
$res = $conn->query("
SELECT * FROM cart 
WHERE uid='$uid' AND product_id='$product_id'
");

if ($res->num_rows > 0) {

    $conn->query("
    UPDATE cart 
    SET qty = qty + 1 
    WHERE uid='$uid' AND product_id='$product_id'
    ");

} else {

    $conn->query("
    INSERT INTO cart(uid, product_id, qty, added_at)
    VALUES('$uid','$product_id',1,NOW())
    ");
}

echo "OK";
?>