<?php
header('Content-Type: application/json');
require_once 'db.php';

$status = array(
    'timestamp' => date('Y-m-d H:i:s'),
    'project' => 'NEMSU Competency Assessment System',
    'frontend' => array(),
    'backend' => array(),
    'database' => array(),
    'data_integrity' => array()
);

// ===== FRONTEND CHECK =====
$frontend_files = array(
    'login.html' => file_exists('login.html'),
    'INDEX.html' => file_exists('INDEX.html'),
    'INSTRUCTOR-1 Q.html' => file_exists('INSTRUCTOR-1 Q.html'),
    'ASSIS-1 PROF Q.html' => file_exists('ASSIS-1 PROF Q.html'),
    'ASSOC-1 PROF Q.html' => file_exists('ASSOC-1 PROF Q.html'),
    'PROF-1 Q.html' => file_exists('PROF-1 Q.html'),
    'UNIVERSITY PROF Q.html' => file_exists('UNIVERSITY PROF Q.html'),
    'function.js' => file_exists('function.js'),
    'QUESTIONNAIRE.js' => file_exists('QUESTIONNAIRE.js'),
    'style.css' => file_exists('style.css'),
    'STYLEQ.css' => file_exists('STYLEQ.css')
);
$status['frontend'] = $frontend_files;

// ===== BACKEND CHECK =====
$backend_files = array(
    'db.php' => file_exists('db.php'),
    'register.php' => file_exists('register.php'),
    'login.php' => file_exists('login.php'),
    'save_survey.php' => file_exists('save_survey.php'),
    'save_assessment.php' => file_exists('save_assessment.php'),
    'setup.php' => file_exists('setup.php'),
    'test_db.php' => file_exists('test_db.php'),
    'check_survey_responses.php' => file_exists('check_survey_responses.php')
);
$status['backend'] = $backend_files;

// ===== DATABASE CHECK =====
try {
    $conn = db_connect();
    
    // Check tables
    $tables = array('users', 'survey_responses', 'assessment_sessions', 'assessments', 'competencies', 'audit_log');
    $table_status = array();
    foreach ($tables as $table) {
        $res = $conn->query("SELECT COUNT(*) as cnt FROM $table");
        if ($res) {
            $row = $res->fetch_assoc();
            $table_status[$table] = array('exists' => true, 'records' => $row['cnt']);
        } else {
            $table_status[$table] = array('exists' => false, 'records' => 0);
        }
    }
    $status['database']['tables'] = $table_status;
    
    // Check views
    $views = array('vw_avg_ratings_by_position', 'vw_ratings_by_office', 'vw_employee_performance', 'vw_competency_summary');
    $view_status = array();
    foreach ($views as $view) {
        $res = $conn->query("SELECT COUNT(*) as cnt FROM $view");
        $view_status[$view] = ($res !== false);
    }
    $status['database']['views'] = $view_status;
    $status['database']['connection'] = 'success';
    
} catch (Exception $e) {
    $status['database']['connection'] = 'failed';
    $status['database']['error'] = $e->getMessage();
}

// ===== DATA INTEGRITY CHECK =====
try {
    $conn = db_connect();
    
    // User registration flow
    $res = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE password_hash IS NOT NULL");
    $row = $res->fetch_assoc();
    $status['data_integrity']['registered_users'] = $row['cnt'];
    
    // Survey responses captured
    $res = $conn->query("SELECT COUNT(*) as cnt FROM survey_responses");
    $row = $res->fetch_assoc();
    $status['data_integrity']['survey_responses_saved'] = $row['cnt'];
    
    // Competency assessments captured
    $res = $conn->query("SELECT COUNT(*) as cnt FROM assessments");
    $row = $res->fetch_assoc();
    $status['data_integrity']['assessment_responses_saved'] = $row['cnt'];
    
    // Check foreign key integrity
    $res = $conn->query("SELECT sr.response_id, sr.user_id, u.email FROM survey_responses sr LEFT JOIN users u ON sr.user_id = u.user_id LIMIT 3");
    $sample_surveys = $res->fetch_all(MYSQLI_ASSOC);
    $status['data_integrity']['sample_survey_data'] = $sample_surveys;
    
    $conn->close();
} catch (Exception $e) {
    $status['data_integrity']['error'] = $e->getMessage();
}

// ===== OVERALL ASSESSMENT =====
$all_frontend = array_filter($frontend_files);
$all_backend = array_filter($backend_files);
$status['summary'] = array(
    'frontend_files_ready' => count($all_frontend) . '/' . count($frontend_files),
    'backend_files_ready' => count($all_backend) . '/' . count($backend_files),
    'database_connected' => isset($status['database']['connection']) && $status['database']['connection'] === 'success',
    'system_ready_for_use' => (count($all_frontend) == count($frontend_files) && count($all_backend) == count($backend_files) && isset($status['database']['connection']) && $status['database']['connection'] === 'success')
);

echo json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
