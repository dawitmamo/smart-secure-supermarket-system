<?php
include "db.php";

$data = isset($_GET['data']) ? $_GET['data'] : "";

if ($data == "") {
    echo json_encode(["status"=>"error"]);
    exit;
}

list($uid, $txn) = explode("|", $data);

// CHECK ORDER
$q = $conn->query("
SELECT * FROM orders 
WHERE uid='$uid' AND txn_id='$txn' AND payment_status='PAID'
");

if ($q->num_rows > 0) {

    // CHECK IF ALREADY USED
    $row = $q->fetch_assoc();

    if(isset($row['used']) && $row['used'] == 1){
        echo json_encode([
          "status"=>"denied",
          "message"=>"Already Used"
        ]);
        exit;
    }

    // MARK USED
    $conn->query("UPDATE orders SET used=1 WHERE txn_id='$txn'");

    echo json_encode([
      "status"=>"allowed",
      "message"=>"Exit Granted"
    ]);

} else {

    echo json_encode([
      "status"=>"denied",
      "message"=>"Invalid QR"
    ]);
}
?>