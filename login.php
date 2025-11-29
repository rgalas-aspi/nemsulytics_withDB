<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();
require_once 'db.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);
if (!$data) $data = $_POST;

$email = isset($data['email']) ? trim($data['email']) : null;
$password = isset($data['password']) ? $data['password'] : null;

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'error' => 'Email and password required'));
    exit();
}

$conn = db_connect();
$stmt = $conn->prepare('SELECT user_id, password_hash, first_name, last_name, position, is_admin FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode(array('success' => false, 'error' => 'Invalid credentials'));
    $stmt->close();
    $conn->close();
    exit();
}

$row = $result->fetch_assoc();
if (!isset($row['password_hash']) || !password_verify($password, $row['password_hash'])) {
    http_response_code(401);
    echo json_encode(array('success' => false, 'error' => 'Invalid credentials'));
    $stmt->close();
    $conn->close();
    exit();
}

// Authenticated
$_SESSION['user_id'] = $row['user_id'];
$_SESSION['email'] = $email;
$_SESSION['first_name'] = $row['first_name'];
$_SESSION['last_name'] = $row['last_name'];
$_SESSION['position'] = $row['position'];

// include is_admin flag in the response
$isAdmin = isset($row['is_admin']) ? intval($row['is_admin']) : 0;
$_SESSION['is_admin'] = $isAdmin;

echo json_encode(array('success' => true, 'message' => 'Login successful', 'user' => array('user_id' => $row['user_id'], 'email' => $email, 'first_name' => $row['first_name'], 'last_name' => $row['last_name'], 'position' => $row['position'], 'is_admin' => $isAdmin)));

$stmt->close();
$conn->close();

?>
