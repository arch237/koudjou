<?php
// fix_database_complete.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Fix Tool</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        .success { color: green; padding: 10px; background: #e8f5e9; border-left: 4px solid green; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #ffebee; border-left: 4px solid red; margin: 10px 0; }
        .info { color: blue; padding: 10px; background: #e3f2fd; border-left: 4px solid blue; margin: 10px 0; }
        h1, h2 { color: #333; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔧 Database Fix Tool</h1>";

$connection = getConnection();

// Function to execute SQL and display result
function executeSQL($connection, $sql, $description) {
    echo "<h3>$description</h3>";
    try {
        if ($connection->query($sql) === TRUE) {
            echo "<div class='success'>✅ Success: " . $connection->affected_rows . " rows affected</div>";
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

// Check if table exists
function tableExists($connection, $table) {
    $result = $connection->query("SHOW TABLES LIKE '$table'");
    return $result->num_rows > 0;
}

// Display current tables
echo "<h2>Current Tables in Database</h2>";
$tables = $connection->query("SHOW TABLES");
echo "<ul>";
$existing_tables = [];
while ($table = $tables->fetch_array()) {
    echo "<li>" . $table[0] . "</li>";
    $existing_tables[] = $table[0];
}
echo "</ul>";

// Create quiz_user_answers table if it doesn't exist
if (!tableExists($connection, 'quiz_user_answers')) {
    echo "<div class='info'>ℹ️ Creating missing table: quiz_user_answers</div>";
    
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

// Check and fix quiz_attempts table structure
echo "<h2>Checking quiz_attempts table structure</h2>";

// Get current columns in quiz_attempts
$columns = $connection->query("SHOW COLUMNS FROM quiz_attempts");
$column_names = [];
while ($col = $columns->fetch_assoc()) {
    $column_names[] = $col['Field'];
}

$required_columns = [
    'score' => 'INT DEFAULT 0',
    'percentage' => 'DECIMAL(5,2) DEFAULT 0',
    'passed' => 'BOOLEAN DEFAULT FALSE',
    'started_at' => 'TIMESTAMP NULL',
    'completed_at' => 'TIMESTAMP NULL',
    'status' => "ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress'"
];

foreach ($required_columns as $column => $definition) {
    if (!in_array($column, $column_names)) {
        $sql = "ALTER TABLE quiz_attempts ADD COLUMN $column $definition";
        executeSQL($connection, $sql, "Adding column: $column");
    } else {
        echo "<div class='success'>✅ Column '$column' already exists</div>";
    }
}

// Check and fix quiz_questions table for correct_answer column
$columns = $connection->query("SHOW COLUMNS FROM quiz_questions");
$column_names = [];
while ($col = $columns->fetch_assoc()) {
    $column_names[] = $col['Field'];
}

if (!in_array('correct_answer', $column_names)) {
    $sql = "ALTER TABLE quiz_questions ADD COLUMN correct_answer TEXT AFTER points";
    executeSQL($connection, $sql, "Adding correct_answer column to quiz_questions");
}

// Create indexes for better performance
echo "<h2>Creating indexes for better performance</h2>";

$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_quiz_attempts_user ON quiz_attempts(user_id, quiz_id)",
    "CREATE INDEX IF NOT EXISTS idx_quiz_attempts_completed ON quiz_attempts(completed_at)",
    "CREATE INDEX IF NOT EXISTS idx_quiz_questions_quiz ON quiz_questions(quiz_id)",
    "CREATE INDEX IF NOT EXISTS idx_quiz_options_question ON quiz_options(question_id)"
];

foreach ($indexes as $sql) {
    try {
        $connection->query($sql);
        echo "<div class='success'>✅ Index created (if not exists)</div>";
    } catch (Exception $e) {
        // Ignore errors if index already exists
        echo "<div class='info'>ℹ️ Index may already exist</div>";
    }
}

// Insert sample data for testing if needed
echo "<h2>Inserting sample data for testing</h2>";

// Check if we have any quizzes
$quiz_count = $connection->query("SELECT COUNT(*) as count FROM quizzes")->fetch_assoc()['count'];

if ($quiz_count == 0) {
    // Get admin user
    $admin = $connection->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch_assoc();
    $admin_id = $admin ? $admin['id'] : 1;
    
    // Insert sample quiz
    $sql = "INSERT INTO quizzes (user_id, title, description, difficulty, duration, passing_score, total_questions, status, created_at) VALUES 
            ($admin_id, 'PHP Fundamentals', 'Test your PHP basics knowledge', 'beginner', 30, 70, 3, 'published', NOW())";
    $connection->query($sql);
    $quiz_id = $connection->insert_id;
    
    // Insert sample questions
    $questions_sql = [
        "INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num, correct_answer) VALUES 
         ($quiz_id, 'What does PHP stand for?', 'multiple_choice', 1, 1, NULL)",
        "INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num, correct_answer) VALUES 
         ($quiz_id, 'PHP is a server-side scripting language.', 'true_false', 1, 2, 'true')",
        "INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num, correct_answer) VALUES 
         ($quiz_id, 'What function is used to output text in PHP?', 'short_answer', 2, 3, 'echo')"
    ];
    
    foreach ($questions_sql as $sql) {
        $connection->query($sql);
    }
    
    // Get the first question id for options
    $question_id = $connection->query("SELECT id FROM quiz_questions WHERE quiz_id = $quiz_id AND question_type = 'multiple_choice' LIMIT 1")->fetch_assoc()['id'];
    
    // Insert options for multiple choice
    $options_sql = [
        "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num) VALUES ($question_id, 'Personal Home Page', 0, 1)",
        "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num) VALUES ($question_id, 'PHP: Hypertext Preprocessor', 1, 2)",
        "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num) VALUES ($question_id, 'Private Hosting Protocol', 0, 3)",
        "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num) VALUES ($question_id, 'Public HTML Processor', 0, 4)"
    ];
    
    foreach ($options_sql as $sql) {
        $connection->query($sql);
    }
    
    echo "<div class='success'>✅ Sample quiz data inserted</div>";
} else {
    echo "<div class='success'>✅ Quiz data already exists</div>";
}

// Final verification
echo "<h2>Final Verification</h2>";

$tables_to_check = ['quiz_user_answers', 'quiz_attempts', 'quiz_questions', 'quiz_options'];
foreach ($tables_to_check as $table) {
    if (tableExists($connection, $table)) {
        $count = $connection->query("SELECT COUNT(*) as count FROM $table")->fetch_assoc()['count'];
        echo "<div class='success'>✅ Table '$table' exists with $count records</div>";
    } else {
        echo "<div class='error'>❌ Table '$table' is still missing!</div>";
    }
}

echo "<h2>✅ Database fix completed!</h2>";
echo "<p><a href='user/quizzes.php' style='display: inline-block; padding: 10px 20px; background: #4361ee; color: white; text-decoration: none; border-radius: 5px;'>Go to Quizzes</a></p>";

echo "</body></html>";
?>