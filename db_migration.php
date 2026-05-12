<?php
include "db.php";

$columns = [
    'user_code' => "ALTER TABLE users ADD COLUMN user_code varchar(100) DEFAULT NULL AFTER uid",
    'email' => "ALTER TABLE users ADD COLUMN email varchar(100) DEFAULT NULL AFTER phone",
    'address' => "ALTER TABLE users ADD COLUMN address varchar(255) DEFAULT NULL AFTER email"
];

foreach ($columns as $column => $sql) {
    $result = $conn->query("SHOW COLUMNS FROM users LIKE '$column'");
    if ($result && $result->num_rows === 0) {
        if ($conn->query($sql) === TRUE) {
            echo "Added column $column.\n";
        } else {
            echo "Failed to add column $column: " . $conn->error . "\n";
        }
    } else {
        echo "Column $column already exists.\n";
    }
}

// Initialize user_code for existing rows if it was newly added.
$checkUserCode = $conn->query("SHOW COLUMNS FROM users LIKE 'user_code'");
if ($checkUserCode && $checkUserCode->num_rows > 0) {
    $conn->query("UPDATE users SET user_code = uid WHERE user_code IS NULL OR user_code = ''");
    echo "Initialized existing user_code values from uid.\n";
}

// Allow multiple users on the same card UID by dropping any unique index on users.uid.
$uidIndex = $conn->query("SHOW INDEX FROM users WHERE Column_name='uid' AND Non_unique=0");
if ($uidIndex && $uidIndex->num_rows > 0) {
    $index = $uidIndex->fetch_assoc();
    if ($index['Key_name'] !== 'PRIMARY') {
        $conn->query("ALTER TABLE users DROP INDEX " . $conn->real_escape_string($index['Key_name']));
        echo "Dropped unique index on users.uid.\n";
    } else {
        echo "users.uid is primary key and cannot be dropped.\n";
    }
}

// Insert sample shared-card users for one card UID.
$sharedCardUid = '509E6E30';
$sampleUsers = [
    ['USER1', 'Alemineh Tadesse', '0911000001', 'alem1@example.com', 'Addis Ababa'],
    ['USER2', 'Lily Chen', '0911000002', 'lily2@example.com', 'Bole'],
    ['USER3', 'Samuel Getachew', '0911000003', 'sam3@example.com', 'Gullele'],
    ['USER4', 'Maya Kidane', '0911000004', 'maya4@example.com', 'Kazanchis'],
    ['USER5', 'Daniel Bekele', '0911000005', 'dan5@example.com', 'Megenagna'],
    ['USER6', 'Sara Alem', '0911000006', 'sara6@example.com', 'Piassa'],
    ['USER7', 'Abebe Fikru', '0911000007', 'abebe7@example.com', 'Bole'],
    ['USER8', 'Hanna Desta', '0911000008', 'hanna8@example.com', 'Sar Bet'],
    ['USER9', 'Michael Tefera', '0911000009', 'michael9@example.com', 'Bole'],
    ['USER10', 'Eyerusalem Worku', '0911000010', 'eyer10@example.com', 'Guzo']
];

foreach ($sampleUsers as $sample) {
    list($userCode, $name, $phone, $email, $address) = $sample;
    $stmt = $conn->prepare("SELECT id FROM users WHERE user_code = ? LIMIT 1");
    $stmt->bind_param("s", $userCode);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        $insert = $conn->prepare("INSERT INTO users(uid, user_code, name, phone, email, address) VALUES(?,?,?,?,?,?)");
        $insert->bind_param("ssssss", $sharedCardUid, $userCode, $name, $phone, $email, $address);
        if ($insert->execute()) {
            echo "Inserted sample user $userCode.\n";
        } else {
            echo "Failed to insert sample user $userCode: " . $insert->error . "\n";
        }
    } else {
        echo "Sample user $userCode already exists.\n";
    }
}

// Create user_sessions table to track login/logout per user.
$result = $conn->query("SHOW TABLES LIKE 'user_sessions'");
if ($result && $result->num_rows === 0) {
    $sql = "CREATE TABLE user_sessions (
        id INT(11) NOT NULL AUTO_INCREMENT,
        card_uid VARCHAR(100) DEFAULT NULL,
        user_code VARCHAR(100) DEFAULT NULL,
        login_time DATETIME DEFAULT NULL,
        logout_time DATETIME DEFAULT NULL,
        status VARCHAR(20) DEFAULT NULL,
        created_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    if ($conn->query($sql) === TRUE) {
        echo "Created table user_sessions.\n";
    } else {
        echo "Failed to create user_sessions: " . $conn->error . "\n";
    }
} else {
    echo "Table user_sessions already exists.\n";
}

// Create exit queue table to let mobile scans send QR data to the ESP.
$result = $conn->query("SHOW TABLES LIKE 'qr_exit_queue'");
if ($result && $result->num_rows === 0) {
    $sql = "CREATE TABLE qr_exit_queue (
        id INT(11) NOT NULL AUTO_INCREMENT,
        txn_id VARCHAR(100) DEFAULT NULL,
        uid VARCHAR(100) DEFAULT NULL,
        qr_data TEXT DEFAULT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        created_at DATETIME DEFAULT NULL,
        updated_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    if ($conn->query($sql) === TRUE) {
        echo "Created table qr_exit_queue.\n";
    } else {
        echo "Failed to create qr_exit_queue: " . $conn->error . "\n";
    }
} else {
    echo "Table qr_exit_queue already exists.\n";
}

echo "Migration complete.\n";
