<?php
// Save arbitrary survey responses as JSON linked to a user
error_log('SAVE_SURVEY.PHP called at ' . date('Y-m-d H:i:s'), 3, 'survey_debug.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$input = file_get_contents('php://input');
error_log('Raw input: ' . $input, 3, 'survey_debug.log');

$data = json_decode($input, true);
error_log('Decoded data: ' . print_r($data, true), 3, 'survey_debug.log');

if (!$data) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'error' => 'Invalid JSON'));
    exit();
}

$email = isset($data['email']) ? trim($data['email']) : null;
$questionnaire_type = isset($data['questionnaire_type']) ? trim($data['questionnaire_type']) : 'general';
$responses = isset($data['responses']) ? $data['responses'] : null;

error_log("Email: $email, Type: $questionnaire_type, Responses: " . print_r($responses, true), 3, 'survey_debug.log');

if (!$email || !$responses) {
    http_response_code(400);
    echo json_encode(array('success' => false, 'error' => 'Missing email or responses'));
    exit();
}

$conn = db_connect();
error_log('DB connected for survey', 3, 'survey_debug.log');

// find user
$stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    http_response_code(404);
    echo json_encode(array('success' => false, 'error' => 'User not found'));
    $stmt->close();
    $conn->close();
    exit();
}
$row = $res->fetch_assoc();
$user_id = $row['user_id'];
$stmt->close();

// ensure survey_responses table exists (simple create-if-not-exists)
$create_sql = "CREATE TABLE IF NOT EXISTS survey_responses (
    response_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    questionnaire_type VARCHAR(100),
    responses JSON,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
)";
$conn->query($create_sql);

$responses_json = json_encode($responses, JSON_UNESCAPED_UNICODE);

$stmt = $conn->prepare('INSERT INTO survey_responses (user_id, questionnaire_type, responses) VALUES (?, ?, ?)');
$stmt->bind_param('iss', $user_id, $questionnaire_type, $responses_json);

if ($stmt->execute()) {
    error_log('Survey responses saved successfully, ID: ' . $conn->insert_id, 3, 'survey_debug.log');
    echo json_encode(array('success' => true, 'message' => 'Responses saved', 'response_id' => $conn->insert_id));
} else {
    error_log('Failed to save survey: ' . $stmt->error, 3, 'survey_debug.log');
    http_response_code(500);
    echo json_encode(array('success' => false, 'error' => 'Failed to save responses', 'details' => $stmt->error));
}

$stmt->close();
$conn->close();

?>
