<?php
// test_db.php - Simple DB connection test
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "university_competency_assessment";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(array(
        'success' => false,
        'error' => 'Connection failed',
        'details' => $conn->connect_error
    ));
} else {
    // Test query
    $result = $conn->query("SELECT COUNT(*) as user_count FROM users");
    $row = $result->fetch_assoc();
    
    echo json_encode(array(
        'success' => true,
        'message' => 'Database connected successfully',
        'users_count' => $row['user_count'],
        'database' => $dbname
    ));
    
    $conn->close();
}
?>
