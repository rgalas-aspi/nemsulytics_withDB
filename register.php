<?php
// Enable error logging
error_log('REGISTER.PHP called', 3, 'register_debug.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false, 'error' => 'Method not allowed'));
    exit();
}

require_once 'db.php';

$input = file_get_contents('php://input');
error_log('Raw input: ' . $input, 3, 'register_debug.log');

$data = json_decode($input, true);

// Allow form-encoded fallback
if (!$data) {
    $data = $_POST;
}

error_log('Decoded data: ' . print_r($data, true), 3, 'register_debug.log');

$email = isset($data['email']) ? trim($data['email']) : null;
$first_name = isset($data['first_name']) ? trim($data['first_name']) : null;
$last_name = isset($data['last_name']) ? trim($data['last_name']) : null;
$position = isset($data['position']) ? trim($data['position']) : null;
$department = isset($data['department']) ? trim($data['department']) : null;
$password = isset($data['password']) ? $data['password'] : null;

error_log("Parsed: email=$email, first_name=$first_name, last_name=$last_name, position=$position, dept=$department, pwd=" . (strlen($password ?? '') > 0 ? "***" : "NULL"), 3, 'register_debug.log');

if (!$email || !$first_name || !$last_name || !$position || !$password) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'error' => 'Missing required registration fields'));
    exit();
}

// Basic email domain check
if (!preg_match('/^[A-Za-z0-9._%+-]+@nemsu\.edu\.ph$/i', $email)) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'error' => 'Email must be a @nemsu.edu.ph address'));
    exit();
}

try {
    $conn = db_connect();
    error_log('DB connected successfully', 3, 'register_debug.log');
} catch (Exception $e) {
    error_log('DB connection failed: ' . $e->getMessage(), 3, 'register_debug.log');
    http_response_code(500);
    echo json_encode(array('success' => false, 'error' => 'Database connection error: ' . $e->getMessage()));
    exit();
}

// Check if user exists
$stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    http_response_code(409);
    echo json_encode(array('success' => false, 'error' => 'Email already registered'));
    $stmt->close();
    $conn->close();
    exit();
}
$stmt->close();

// Hash password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare('INSERT INTO users (email, first_name, last_name, position, department, password_hash) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->bind_param('ssssss', $email, $first_name, $last_name, $position, $department, $password_hash);

if ($stmt->execute()) {
    $user_id = $conn->insert_id;
    echo json_encode(array('success' => true, 'message' => 'Registration successful', 'user_id' => $user_id));
} else {
    http_response_code(500);
    echo json_encode(array('success' => false, 'error' => 'Failed to register user', 'details' => $stmt->error));
}

$stmt->close();
$conn->close();

?>
