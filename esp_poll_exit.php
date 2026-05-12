<?php
include "db.php";
header('Content-Type: application/json');
set_time_limit(35);

$start = time();
$timeoutSeconds = 30;

while (true) {
    $stmt = $conn->prepare("SELECT * FROM qr_exit_queue WHERE status = 'pending' ORDER BY id ASC LIMIT 1");
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();

        $update = $conn->prepare("UPDATE qr_exit_queue SET status = 'sent', updated_at = NOW() WHERE id = ?");
        $update->bind_param("i", $row['id']);
        $update->execute();

        echo json_encode([
            "status" => "pending",
            "id" => $row['id'],
            "txn" => $row['txn_id'],
            "uid" => $row['uid'],
            "qr_data" => $row['qr_data']
        ]);
        exit;
    }

    if (time() - $start >= $timeoutSeconds) {
        echo json_encode(["status" => "empty"]);
        exit;
    }

    sleep(1);
}
?>