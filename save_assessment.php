<?php
/**
 * Database Connection and Assessment Submission Handler
 * Saves competency assessment responses to the database
 */

error_log('SAVE_ASSESSMENT.PHP called at ' . date('Y-m-d H:i:s'), 3, 'assessment_debug.log');

// Set JSON response header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database Configuration
$db_config = array(
    'servername' => 'localhost',
    'username' => 'root',
    'password' => '',
    'dbname' => 'university_competency_assessment'
);

// Create connection
$conn = new mysqli(
    $db_config['servername'],
    $db_config['username'],
    $db_config['password'],
    $db_config['dbname']
);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(array(
        'success' => false,
        'error' => 'Database connection failed',
        'message' => $conn->connect_error
    )));
}

// Get incoming JSON data
$input = file_get_contents('php://input');
error_log('Raw input: ' . substr($input, 0, 200), 3, 'assessment_debug.log');

$data = json_decode($input, true);
error_log('Decoded assessment data keys: ' . implode(', ', array_keys($data ?? [])), 3, 'assessment_debug.log');

// Validate incoming data
if (!$data) {
    http_response_code(400);
    die(json_encode(array(
        'success' => false,
        'error' => 'Invalid JSON data received'
    )));
}

// Extract and validate required fields
$email = isset($data['email']) ? trim($data['email']) : null;
$position = isset($data['position']) ? trim($data['position']) : null;
$questionnaire_type = isset($data['questionnaire_type']) ? trim($data['questionnaire_type']) : null;
$supervisor_email = isset($data['supervisor_email']) ? trim($data['supervisor_email']) : null;
$ratings = isset($data['ratings']) ? $data['ratings'] : array();

// Validation
if (!$email || !$position || !$questionnaire_type) {
    http_response_code(400);
    die(json_encode(array(
        'success' => false,
        'error' => 'Missing required fields: email, position, questionnaire_type'
    )));
}

if (empty($ratings) || !is_array($ratings)) {
    http_response_code(400);
    die(json_encode(array(
        'success' => false,
        'error' => 'No ratings provided'
    )));
}

try {
    // Start transaction
    $conn->begin_transaction();

    // Get user_id from email
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        throw new Exception("User with email '$email' not found in database");
    }

    $user_row = $result->fetch_assoc();
    $user_id = $user_row['user_id'];
    $stmt->close();

    // Get supervisor_id if provided
    $supervisor_id = null;
    if ($supervisor_email) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $supervisor_email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $supervisor_row = $result->fetch_assoc();
            $supervisor_id = $supervisor_row['user_id'];
        }
        $stmt->close();
    }

    // Create assessment session
    $status = 'Completed';
    $stmt = $conn->prepare("
        INSERT INTO assessment_sessions 
        (user_id, questionnaire_type, supervisor_id, status) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isis", $user_id, $questionnaire_type, $supervisor_id, $status);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create assessment session: " . $stmt->error);
    }

    $session_id = $conn->insert_id;
    $stmt->close();

    // Insert each rating
    $assessment_count = 0;
    $stmt = $conn->prepare("
        INSERT INTO assessments 
        (user_id, competency_id, self_rating, session_id, supervisor_id) 
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($ratings as $competency_id => $rating) {
        // Validate rating
        $rating = intval($rating);
        if ($rating < 0 || $rating > 4) {
            throw new Exception("Invalid rating value: $rating. Must be 0-4");
        }

        // Allow competency keys that are either numeric IDs or descriptive keys.
        $competency_key = $competency_id;
        if (is_numeric($competency_key)) {
            $competency_id = intval($competency_key);
            // Verify competency exists
            $check_stmt = $conn->prepare("SELECT competency_id FROM competencies WHERE competency_id = ?");
            $check_stmt->bind_param("i", $competency_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows == 0) {
                // If not found, insert a placeholder competency
                $check_stmt->close();
                $ins = $conn->prepare("INSERT INTO competencies (competency_name, category, created_date) VALUES (?, 'Imported', NOW())");
                $name = 'Imported competency ' . $competency_key;
                $ins->bind_param("s", $name);
                $ins->execute();
                $competency_id = $conn->insert_id;
                $ins->close();
            } else {
                $check_stmt->close();
            }
        } else {
            // Treat as descriptive competency name; find or create
            $competency_name = trim($competency_key);
            $check_stmt = $conn->prepare("SELECT competency_id FROM competencies WHERE competency_name = ? LIMIT 1");
            $check_stmt->bind_param("s", $competency_name);
            $check_stmt->execute();
            $res = $check_stmt->get_result();
            if ($res->num_rows > 0) {
                $row = $res->fetch_assoc();
                $competency_id = intval($row['competency_id']);
                $check_stmt->close();
            } else {
                $check_stmt->close();
                $ins = $conn->prepare("INSERT INTO competencies (competency_name, category, created_date) VALUES (?, 'Imported', NOW())");
                $ins->bind_param("s", $competency_name);
                if (!$ins->execute()) {
                    throw new Exception('Failed to create competency: ' . $ins->error);
                }
                $competency_id = $conn->insert_id;
                $ins->close();
            }
        }

        // Insert assessment
        $stmt->bind_param("iiiii", $user_id, $competency_id, $rating, $session_id, $supervisor_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to insert rating: " . $stmt->error);
        }

        $assessment_count++;
    }
    $stmt->close();

    // Log the submission
    $action = "Assessment Submission";
    $log_stmt = $conn->prepare("
        INSERT INTO audit_log 
        (user_id, action, table_modified, record_id) 
        VALUES (?, ?, ?, ?)
    ");
    $table_name = "assessment_sessions";
    $log_stmt->bind_param("issi", $user_id, $action, $table_name, $session_id);
    $log_stmt->execute();
    $log_stmt->close();

    // Commit transaction
    $conn->commit();

    // Success response
    http_response_code(200);
    echo json_encode(array(
        'success' => true,
        'message' => "Assessment saved successfully",
        'session_id' => $session_id,
        'assessments_saved' => $assessment_count,
        'user_id' => $user_id,
        'timestamp' => date('Y-m-d H:i:s')
    ));

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    http_response_code(400);
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));

} finally {
    $conn->close();
}
?>
