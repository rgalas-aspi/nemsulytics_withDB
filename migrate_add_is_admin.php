<?php
// Safe migration: add `is_admin` column to `users` if missing and optionally set a user as admin.
// Usage (browser/local): http://localhost/nemsulytics/migrate_add_is_admin.php?make_admin=youremail@nemsu.edu.ph
// CLI usage: php migrate_add_is_admin.php youremail@nemsu.edu.ph

// Restrict access to localhost when called via web to avoid accidental exposure
if (php_sapi_name() !== 'cli') {
    $allowed = ['127.0.0.1', '::1', 'localhost'];
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remote, ['127.0.0.1', '::1'])) {
        header('HTTP/1.1 403 Forbidden');
        echo "Forbidden: migration only allowed from localhost.\n";
        exit;
    }
}

require_once 'db.php';
$conn = db_connect();

// Check if column exists
$dbName = $conn->real_escape_string($conn->query("SELECT DATABASE() as db")->fetch_assoc()['db']);
$sql = "SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_admin'";
$res = $conn->query($sql);
$exists = false;
if ($res) {
    $row = $res->fetch_assoc();
    $exists = intval($row['cnt']) > 0;
}

if (!$exists) {
    $alter = "ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0";
    if ($conn->query($alter) === TRUE) {
        echo "Column `is_admin` added to users table.\n";
    } else {
        echo "Failed to add column: " . $conn->error . "\n";
        $conn->close();
        exit;
    }
} else {
    echo "Column `is_admin` already exists.\n";
}

// Optionally set an admin email
$makeAdminEmail = null;
if (php_sapi_name() === 'cli') {
    global $argv;
    if (isset($argv[1])) $makeAdminEmail = $argv[1];
} else {
    if (isset($_GET['make_admin'])) $makeAdminEmail = trim($_GET['make_admin']);
}

if ($makeAdminEmail) {
    $stmt = $conn->prepare("UPDATE users SET is_admin = 1 WHERE email = ?");
    $stmt->bind_param('s', $makeAdminEmail);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) echo "Set is_admin=1 for {$makeAdminEmail}\n";
        else echo "No user with email {$makeAdminEmail} found.\n";
    } else {
        echo "Failed to set admin: " . $stmt->error . "\n";
    }
    $stmt->close();
}

$conn->close();

?>