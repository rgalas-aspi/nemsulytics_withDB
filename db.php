<?php
// db.php - centralized DB connection
// Usage: require_once 'db.php'; $conn = db_connect();

function db_connect() {
    $db_config = array(
        'servername' => 'localhost',
        'username' => 'root',
        'password' => '',
        'dbname' => 'university_competency_assessment'
    );

    $conn = new mysqli(
        $db_config['servername'],
        $db_config['username'],
        $db_config['password'],
        $db_config['dbname']
    );

    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(array('success' => false, 'error' => 'Database connection failed', 'message' => $conn->connect_error)));
    }

    // set charset
    $conn->set_charset('utf8mb4');

    return $conn;
}

?>
