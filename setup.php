<?php
/**
 * Quick Database Setup Script
 * Run this once to create all tables and sample data
 * Access via: http://localhost/LOGIN%20FORM%20-%20ICT%20-%20QUESTIONNAIRES/setup.php
 */

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";

// Create connection (without database first)
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h1>Database Setup Script</h1>";
echo "<hr>";

// Step 1: Create Database
echo "<h2>Step 1: Creating Database...</h2>";
$sql = "CREATE DATABASE IF NOT EXISTS university_competency_assessment";
if ($conn->query($sql) === TRUE) {
    echo "✓ Database created successfully<br>";
} else {
    echo "✗ Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("university_competency_assessment");

// Step 2: Create Tables
echo "<h2>Step 2: Creating Tables...</h2>";

$tables = array(
    // Users Table
    "CREATE TABLE IF NOT EXISTS users (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) UNIQUE NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        password_hash VARCHAR(255) DEFAULT NULL,
        position VARCHAR(100) NOT NULL,
        office VARCHAR(100),
        supervisor_id INT,
        department VARCHAR(100),
        date_created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (supervisor_id) REFERENCES users(user_id) ON DELETE SET NULL
    )" => "users",
    
    // Competencies Table
    "CREATE TABLE IF NOT EXISTS competencies (
        competency_id INT AUTO_INCREMENT PRIMARY KEY,
        competency_name VARCHAR(150) NOT NULL,
        category VARCHAR(100) NOT NULL,
        sub_category VARCHAR(100),
        description TEXT,
        position_level VARCHAR(50),
        created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )" => "competencies",
    
    // Assessment Sessions Table
    "CREATE TABLE IF NOT EXISTS assessment_sessions (
        session_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        questionnaire_type VARCHAR(50),
        submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(20) DEFAULT 'Completed',
        supervisor_id INT,
        employee_signature LONGBLOB,
        supervisor_signature LONGBLOB,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (supervisor_id) REFERENCES users(user_id) ON DELETE SET NULL
    )" => "assessment_sessions",
    
    // Assessments Table
    "CREATE TABLE IF NOT EXISTS assessments (
        assessment_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        competency_id INT NOT NULL,
        self_rating INT CHECK (self_rating >= 0 AND self_rating <= 4),
        supervisor_rating INT CHECK (supervisor_rating >= 0 AND supervisor_rating <= 4),
        assessment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        supervisor_id INT,
        session_id INT,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
        FOREIGN KEY (competency_id) REFERENCES competencies(competency_id) ON DELETE CASCADE,
        FOREIGN KEY (supervisor_id) REFERENCES users(user_id) ON DELETE SET NULL,
        FOREIGN KEY (session_id) REFERENCES assessment_sessions(session_id) ON DELETE CASCADE
    )" => "assessments",
    
    // Audit Log Table
    "CREATE TABLE IF NOT EXISTS audit_log (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(100),
        table_modified VARCHAR(50),
        record_id INT,
        old_value TEXT,
        new_value TEXT,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
    )" => "audit_log"
    ,
    // Survey responses for arbitrary questionnaires
    "CREATE TABLE IF NOT EXISTS survey_responses (
        response_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        questionnaire_type VARCHAR(100),
        responses JSON,
        submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )" => "survey_responses"
);

foreach ($tables as $sql => $table_name) {
    if ($conn->query($sql) === TRUE) {
        echo "✓ Table '$table_name' created/verified<br>";
    } else {
        echo "✗ Error with table '$table_name': " . $conn->error . "<br>";
    }
}

// Step 3: Create Indexes
echo "<h2>Step 3: Creating Indexes...</h2>";

$indexes = array(
    "CREATE INDEX IF NOT EXISTS idx_user_position ON users(position)" => "idx_user_position",
    "CREATE INDEX IF NOT EXISTS idx_user_office ON users(office)" => "idx_user_office",
    "CREATE INDEX IF NOT EXISTS idx_user_department ON users(department)" => "idx_user_department",
    "CREATE INDEX IF NOT EXISTS idx_assessment_user ON assessments(user_id)" => "idx_assessment_user",
    "CREATE INDEX IF NOT EXISTS idx_assessment_date ON assessments(assessment_date)" => "idx_assessment_date",
    "CREATE INDEX IF NOT EXISTS idx_assessment_competency ON assessments(competency_id)" => "idx_assessment_competency",
    "CREATE INDEX IF NOT EXISTS idx_assessment_session ON assessments(session_id)" => "idx_assessment_session",
    "CREATE INDEX IF NOT EXISTS idx_session_date ON assessment_sessions(submission_date)" => "idx_session_date",
    "CREATE INDEX IF NOT EXISTS idx_session_status ON assessment_sessions(status)" => "idx_session_status",
    "CREATE INDEX IF NOT EXISTS idx_competency_category ON competencies(category)" => "idx_competency_category",
    "CREATE INDEX IF NOT EXISTS idx_audit_user ON audit_log(user_id)" => "idx_audit_user",
    "CREATE INDEX IF NOT EXISTS idx_audit_timestamp ON audit_log(timestamp)" => "idx_audit_timestamp"
);

foreach ($indexes as $sql => $index_name) {
    if ($conn->query($sql) === TRUE) {
        echo "✓ Index '$index_name' created/verified<br>";
    } else {
        echo "✗ Error with index '$index_name': " . $conn->error . "<br>";
    }
}

// Step 4: Create Views
echo "<h2>Step 4: Creating Analytics Views...</h2>";

$views = array(
    "CREATE OR REPLACE VIEW vw_avg_ratings_by_position AS
    SELECT 
        u.position,
        c.category,
        c.sub_category,
        ROUND(AVG(CASE WHEN a.self_rating IS NOT NULL THEN a.self_rating END), 2) as avg_self_rating,
        ROUND(AVG(CASE WHEN a.supervisor_rating IS NOT NULL THEN a.supervisor_rating END), 2) as avg_supervisor_rating,
        COUNT(a.assessment_id) as total_assessments
    FROM assessments a
    JOIN users u ON a.user_id = u.user_id
    JOIN competencies c ON a.competency_id = c.competency_id
    GROUP BY u.position, c.category, c.sub_category" => "vw_avg_ratings_by_position",
    
    "CREATE OR REPLACE VIEW vw_ratings_by_office AS
    SELECT 
        u.office,
        u.department,
        c.category,
        ROUND(AVG(CASE WHEN a.self_rating IS NOT NULL THEN a.self_rating END), 2) as avg_self_rating,
        ROUND(AVG(CASE WHEN a.supervisor_rating IS NOT NULL THEN a.supervisor_rating END), 2) as avg_supervisor_rating,
        COUNT(DISTINCT u.user_id) as employee_count
    FROM assessments a
    JOIN users u ON a.user_id = u.user_id
    JOIN competencies c ON a.competency_id = c.competency_id
    GROUP BY u.office, u.department, c.category" => "vw_ratings_by_office",
    
    "CREATE OR REPLACE VIEW vw_employee_performance AS
    SELECT 
        u.user_id,
        CONCAT(u.first_name, ' ', u.last_name) as employee_name,
        u.position,
        u.office,
        u.department,
        c.competency_name,
        c.category,
        c.sub_category,
        a.self_rating,
        a.supervisor_rating,
        CASE 
            WHEN a.supervisor_rating IS NULL THEN 'Pending'
            WHEN a.supervisor_rating > a.self_rating THEN 'Underestimated'
            WHEN a.supervisor_rating < a.self_rating THEN 'Overestimated'
            ELSE 'Accurate'
        END as rating_alignment,
        a.assessment_date
    FROM assessments a
    JOIN users u ON a.user_id = u.user_id
    JOIN competencies c ON a.competency_id = c.competency_id
    ORDER BY u.user_id, c.category" => "vw_employee_performance",
    
    "CREATE OR REPLACE VIEW vw_competency_summary AS
    SELECT 
        c.competency_id,
        c.competency_name,
        c.category,
        c.sub_category,
        ROUND(AVG(CASE WHEN a.supervisor_rating IS NOT NULL THEN a.supervisor_rating END), 2) as avg_rating,
        COUNT(a.assessment_id) as times_assessed,
        COUNT(DISTINCT a.user_id) as unique_employees
    FROM competencies c
    LEFT JOIN assessments a ON c.competency_id = a.competency_id
    GROUP BY c.competency_id" => "vw_competency_summary"
);

foreach ($views as $sql => $view_name) {
    if ($conn->query($sql) === TRUE) {
        echo "✓ View '$view_name' created<br>";
    } else {
        echo "✗ Error with view '$view_name': " . $conn->error . "<br>";
    }
}

// Step 5: Sample Data (Optional)
echo "<h2>Step 5: Checking for Sample Data...</h2>";

// Check if users table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    echo "No users found. Would you like to add sample data?<br>";
    echo "<a href='?action=add_sample_data' class='button'>Add Sample Data</a>";
    echo " | ";
    echo "<a href='?action=done' class='button'>Skip</a>";
    
    if (isset($_GET['action']) && $_GET['action'] == 'add_sample_data') {
        echo "<h3>Adding Sample Users...</h3>";
        
        $sample_users = array(
            array('john.doe@university.edu', 'John', 'Doe', 'Professor 1', 'College of Science', 'Physics', null),
            array('jane.smith@university.edu', 'Jane', 'Smith', 'Associate Professor 1', 'College of Science', 'Chemistry', 1),
            array('mark.wilson@university.edu', 'Mark', 'Wilson', 'Instructor 1', 'College of Engineering', 'Civil Engineering', 1),
            array('sarah.johnson@university.edu', 'Sarah', 'Johnson', 'Assistant Professor 1', 'College of Arts', 'Literature', 1),
        );
        
        $stmt = $conn->prepare("
            INSERT INTO users (email, first_name, last_name, position, office, department, supervisor_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($sample_users as $user) {
            $stmt->bind_param("ssssssi", $user[0], $user[1], $user[2], $user[3], $user[4], $user[5], $user[6]);
            if ($stmt->execute()) {
                echo "✓ Added: " . $user[1] . " " . $user[2] . "<br>";
            } else {
                echo "✗ Error adding user: " . $stmt->error . "<br>";
            }
        }
        $stmt->close();
        
        echo "<h3>Sample Data Added Successfully!</h3>";
    }
} else {
    echo "✓ Users already exist in database (" . $row['count'] . " users)<br>";
}

// Final status
echo "<h2>Setup Complete!</h2>";
echo "<hr>";
echo "<p><strong>Your database is ready for use.</strong></p>";
echo "<p><strong>Database Name:</strong> university_competency_assessment</p>";
echo "<p><strong>Tables Created:</strong> " . count($tables) . "</p>";
echo "<p><strong>Indexes Created:</strong> " . count($indexes) . "</p>";
echo "<p><strong>Views Created:</strong> " . count($views) . "</p>";
echo "<hr>";
echo "<p><a href='http://localhost/phpmyadmin'>Go to phpMyAdmin</a> to manage your database</p>";
echo "<p><a href='INDEX.html'>Back to Home</a></p>";

$conn->close();
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 900px;
    margin: 50px auto;
    padding: 20px;
    background-color: #f5f5f5;
}

h1 {
    color: #333;
    border-bottom: 3px solid #0066cc;
    padding-bottom: 10px;
}

h2 {
    color: #0066cc;
    margin-top: 30px;
}

h3 {
    color: #666;
}

hr {
    border: none;
    border-top: 1px solid #ddd;
}

p {
    color: #666;
    line-height: 1.6;
}

.button {
    display: inline-block;
    padding: 10px 20px;
    margin: 5px;
    background-color: #0066cc;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    cursor: pointer;
}

.button:hover {
    background-color: #0052a3;
}

strong {
    color: #333;
}
</style>
