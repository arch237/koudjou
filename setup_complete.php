<?php
// setup_complete.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Complete Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; background: #f5f7fa; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h1 { color: #4361ee; margin-bottom: 20px; }
        .success { color: #06d6a0; padding: 10px; background: rgba(6,214,160,0.1); border-left: 4px solid #06d6a0; margin: 10px 0; }
        .error { color: #ef476f; padding: 10px; background: rgba(239,71,111,0.1); border-left: 4px solid #ef476f; margin: 10px 0; }
        .info { color: #4361ee; padding: 10px; background: rgba(67,97,238,0.1); border-left: 4px solid #4361ee; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .btn { display: inline-block; padding: 10px 20px; background: #4361ee; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .btn:hover { background: #3a0ca3; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🚀 Complete Database Setup</h1>";

$connection = getConnection();

// Function to execute SQL and display result (only this one function is needed)
function executeSQL($connection, $sql, $description) {
    echo "<h3>$description</h3>";
    try {
        if ($connection->query($sql) === TRUE) {
            echo "<div class='success'>✅ Success: Table created/updated</div>";
            return true;
        } else {
            echo "<div class='error'>❌ Error: " . $connection->error . "</div>";
            return false;
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Exception: " . $e->getMessage() . "</div>";
        return false;
    }
}

// REMOVED: The duplicate tableExists function - now using the one from database.php

// Create all required tables
echo "<h2>Creating Required Tables</h2>";

// Create quiz_attempts table if not exists
if (!tableExists('quiz_attempts')) {
    $sql = "CREATE TABLE IF NOT EXISTS quiz_attempts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        quiz_id INT NOT NULL,
        score INT DEFAULT 0,
        percentage DECIMAL(5,2) DEFAULT 0,
        passed BOOLEAN DEFAULT FALSE,
        status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
        started_at TIMESTAMP NULL,
        completed_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_quiz_id (quiz_id),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    executeSQL($connection, $sql, "Creating quiz_attempts table");
} else {
    echo "<div class='success'>✅ quiz_attempts table already exists</div>";
    
    // Add missing columns if needed
    $columns = $connection->query("SHOW COLUMNS FROM quiz_attempts");
    $column_names = [];
    while ($col = $columns->fetch_assoc()) {
        $column_names[] = $col['Field'];
    }
    
    $required_columns = [
        'score' => 'INT DEFAULT 0',
        'percentage' => 'DECIMAL(5,2) DEFAULT 0',
        'passed' => 'BOOLEAN DEFAULT FALSE',
        'status' => "ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress'",
        'started_at' => 'TIMESTAMP NULL',
        'completed_at' => 'TIMESTAMP NULL'
    ];
    
    foreach ($required_columns as $col => $def) {
        if (!in_array($col, $column_names)) {
            $sql = "ALTER TABLE quiz_attempts ADD COLUMN $col $def";
            executeSQL($connection, $sql, "Adding column: $col to quiz_attempts");
        }
    }
}

// Create quiz_user_answers table if not exists
if (!tableExists('quiz_user_answers')) {
    $sql = "CREATE TABLE IF NOT EXISTS quiz_user_answers (
        id INT PRIMARY KEY AUTO_INCREMENT,
        attempt_id INT NOT NULL,
        question_id INT NOT NULL,
        answer TEXT,
        is_correct BOOLEAN DEFAULT FALSE,
        points_earned DECIMAL(5,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
        INDEX idx_attempt_id (attempt_id),
        INDEX idx_question_id (question_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    executeSQL($connection, $sql, "Creating quiz_user_answers table");
} else {
    echo "<div class='success'>✅ quiz_user_answers table already exists</div>";
}

// Create quiz_questions table if not exists
if (!tableExists('quiz_questions')) {
    $sql = "CREATE TABLE IF NOT EXISTS quiz_questions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        quiz_id INT NOT NULL,
        question_text TEXT NOT NULL,
        question_type ENUM('multiple_choice', 'true_false', 'short_answer', 'essay') DEFAULT 'multiple_choice',
        points INT DEFAULT 1,
        order_num INT DEFAULT 0,
        correct_answer TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
        INDEX idx_quiz_id (quiz_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    executeSQL($connection, $sql, "Creating quiz_questions table");
} else {
    echo "<div class='success'>✅ quiz_questions table already exists</div>";
    
    // Add correct_answer column if missing
    $columns = $connection->query("SHOW COLUMNS FROM quiz_questions");
    $column_names = [];
    while ($col = $columns->fetch_assoc()) {
        $column_names[] = $col['Field'];
    }
    
    if (!in_array('correct_answer', $column_names)) {
        $sql = "ALTER TABLE quiz_questions ADD COLUMN correct_answer TEXT AFTER points";
        executeSQL($connection, $sql, "Adding correct_answer column to quiz_questions");
    }
}

// Create quiz_options table if not exists
if (!tableExists('quiz_options')) {
    $sql = "CREATE TABLE IF NOT EXISTS quiz_options (
        id INT PRIMARY KEY AUTO_INCREMENT,
        question_id INT NOT NULL,
        option_text TEXT NOT NULL,
        is_correct BOOLEAN DEFAULT FALSE,
        order_num INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
        INDEX idx_question_id (question_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    executeSQL($connection, $sql, "Creating quiz_options table");
} else {
    echo "<div class='success'>✅ quiz_options table already exists</div>";
}

// Check if quizzes table has all required columns
if (tableExists('quizzes')) {
    $columns = $connection->query("SHOW COLUMNS FROM quizzes");
    $column_names = [];
    while ($col = $columns->fetch_assoc()) {
        $column_names[] = $col['Field'];
    }
    
    $required_quiz_columns = [
        'passing_score' => 'INT DEFAULT 70',
        'total_questions' => 'INT DEFAULT 0',
        'status' => "ENUM('draft', 'published', 'archived') DEFAULT 'draft'"
    ];
    
    foreach ($required_quiz_columns as $col => $def) {
        if (!in_array($col, $column_names)) {
            $sql = "ALTER TABLE quizzes ADD COLUMN $col $def";
            executeSQL($connection, $sql, "Adding column: $col to quizzes");
        }
    }
}

// Insert sample data if no quizzes exist
$quiz_count = $connection->query("SELECT COUNT(*) as count FROM quizzes")->fetch_assoc()['count'];
if ($quiz_count == 0) {
    echo "<h2>Inserting Sample Data</h2>";
    
    // Get admin user or create one
    $admin = $connection->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch_assoc();
    if (!$admin) {
        // Create admin user
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $connection->query("INSERT INTO users (username, email, password, role, first_name, last_name) VALUES ('admin', 'admin@koudjou.com', '$hashed_password', 'admin', 'Admin', 'User')");
        $admin_id = $connection->insert_id;
    } else {
        $admin_id = $admin['id'];
    }
    
    // Insert sample quiz
    $sql = "INSERT INTO quizzes (user_id, title, description, difficulty, duration, passing_score, total_questions, status, created_at) VALUES 
            ($admin_id, 'PHP Fundamentals', 'Test your PHP basics knowledge with this comprehensive quiz', 'beginner', 30, 70, 3, 'published', NOW())";
    $connection->query($sql);
    $quiz_id = $connection->insert_id;
    
    // Insert sample questions
    $questions = [
        [
            'text' => 'What does PHP stand for?',
            'type' => 'multiple_choice',
            'points' => 1,
            'order' => 1,
            'correct' => null
        ],
        [
            'text' => 'PHP is a server-side scripting language.',
            'type' => 'true_false',
            'points' => 1,
            'order' => 2,
            'correct' => 'true'
        ],
        [
            'text' => 'What function is used to output text in PHP?',
            'type' => 'short_answer',
            'points' => 2,
            'order' => 3,
            'correct' => 'echo'
        ]
    ];
    
    foreach ($questions as $q) {
        $correct_value = $q['correct'] ? "'{$q['correct']}'" : "NULL";
        $connection->query("INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num, correct_answer) VALUES 
                           ($quiz_id, '{$q['text']}', '{$q['type']}', {$q['points']}, {$q['order']}, $correct_value)");
        $question_id = $connection->insert_id;
        
        if ($q['type'] == 'multiple_choice') {
            $options = [
                ['Personal Home Page', 0, 1],
                ['PHP: Hypertext Preprocessor', 1, 2],
                ['Private Hosting Protocol', 0, 3],
                ['Public HTML Processor', 0, 4]
            ];
            
            foreach ($options as $opt) {
                $connection->query("INSERT INTO quiz_options (question_id, option_text, is_correct, order_num) VALUES 
                                   ($question_id, '{$opt[0]}', {$opt[1]}, {$opt[2]})");
            }
        }
    }
    
    echo "<div class='success'>✅ Sample quiz data inserted successfully!</div>";
}

// Final verification
echo "<h2>Final Verification</h2>";

$tables_to_check = ['quiz_attempts', 'quiz_user_answers', 'quiz_questions', 'quiz_options', 'quizzes', 'users'];
$all_tables_exist = true;

foreach ($tables_to_check as $table) {
    if (tableExists($table)) {
        $count = $connection->query("SELECT COUNT(*) as count FROM $table")->fetch_assoc()['count'];
        echo "<div class='success'>✅ Table '$table' exists with $count records</div>";
    } else {
        echo "<div class='error'>❌ Table '$table' is missing!</div>";
        $all_tables_exist = false;
    }
}

if ($all_tables_exist) {
    echo "<div class='success' style='font-size: 1.2rem; padding: 20px;'>✅ All tables are set up correctly! You can now use the quiz system.</div>";
    echo "<a href='user/quizzes.php' class='btn'>Go to Quizzes</a>";
} else {
    echo "<div class='error'>❌ Some tables are missing. Please check the errors above.</div>";
}

echo "</div></body></html>";
?>