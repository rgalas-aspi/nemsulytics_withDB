<?php
/**
 * Create or update an admin user.
 * Usage (browser): http://localhost/nemsulytics/create_admin_user.php?email=admin@gmail.com&password=admin123&first=Admin&last=User
 * Restricts to localhost access in web context.
 */

if (php_sapi_name() !== 'cli') {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remote, ['127.0.0.1', '::1'])) {
        header('HTTP/1.1 403 Forbidden');
        echo "Forbidden: run from localhost only.";
        exit;
    }
}

require_once 'db.php';

$email = isset($_GET['email']) ? trim($_GET['email']) : (isset($argv[1]) ? $argv[1] : null);
$password = isset($_GET['password']) ? $_GET['password'] : (isset($argv[2]) ? $argv[2] : null);
$first = isset($_GET['first']) ? $_GET['first'] : (isset($argv[3]) ? $argv[3] : 'Admin');
$last = isset($_GET['last']) ? $_GET['last'] : (isset($argv[4]) ? $argv[4] : 'User');

if (!$email || !$password) {
    echo "Usage: provide email and password as query params (email & password)\n";
    exit;
}

$conn = db_connect();

// Ensure is_admin column exists
$res = $conn->query("SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='is_admin'");
$row = $res->fetch_assoc();
if (intval($row['cnt']) === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0");
}

// Check if user exists
$stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$r = $stmt->get_result();
if ($r && $r->num_rows > 0) {
    $uid = $r->fetch_assoc()['user_id'];
    $stmt->close();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $u = $conn->prepare('UPDATE users SET password_hash = ?, is_admin = 1, first_name = ?, last_name = ? WHERE user_id = ?');
    $u->bind_param('sssi', $hash, $first, $last, $uid);
    if ($u->execute()) echo "Updated existing user {$email} as admin.\n"; else echo "Failed to update user: " . $u->error . "\n";
    $u->close();
} else {
    $stmt->close();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $conn->prepare('INSERT INTO users (email, first_name, last_name, position, department, password_hash, is_admin) VALUES (?, ?, ?, ?, ?, ?, 1)');
    $pos = 'Administrator'; $dept = 'Admin';
    $ins->bind_param('ssssss', $email, $first, $last, $pos, $dept, $hash);
    if ($ins->execute()) echo "Created admin user {$email}.\n"; else echo "Failed to create admin user: " . $ins->error . "\n";
    $ins->close();
}

$conn->close();

?>
