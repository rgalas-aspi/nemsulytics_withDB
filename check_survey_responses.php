<?php
require_once 'db.php';
header('Content-Type: application/json');

$conn = db_connect();
$res = $conn->query('SELECT response_id, user_id, questionnaire_type, submission_date FROM survey_responses ORDER BY response_id DESC LIMIT 5');

if ($res) {
    echo json_encode(array('success' => true, 'data' => $res->fetch_all(MYSQLI_ASSOC)));
} else {
    echo json_encode(array('success' => false, 'error' => $conn->error));
}

$conn->close();
?>
