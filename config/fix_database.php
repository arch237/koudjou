<?php
// fix_database.php
require_once __DIR__ . '/config/database.php';

echo "<h1>Fixing Database Tables</h1>";

$connection = getConnection();

// Check if quiz_user_answers table exists
$result = $connection->query("SHOW TABLES LIKE 'quiz_user_answers'");
if ($result->num_rows == 0) {
    echo "<p>❌ quiz_user_answers table is missing. Creating...</p>";
    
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
    
    if ($connection->query($sql) === TRUE) {
        echo "<p>✅ quiz_user_answers table created successfully!</p>";
    } else {
        echo "<p>❌ Error creating table: " . $connection->error . "</p>";
    }
} else {
    echo "<p>✅ quiz_user_answers table already exists.</p>";
}

// Check quiz_attempts columns
echo "<h2>Checking quiz_attempts columns:</h2>";
$columns = $connection->query("SHOW COLUMNS FROM quiz_attempts");
$column_names = [];
while ($col = $columns->fetch_assoc()) {
    $column_names[] = $col['Field'];
}

$required_columns = ['score', 'percentage', 'passed', 'started_at', 'completed_at'];
foreach ($required_columns as $col) {
    if (!in_array($col, $column_names)) {
        echo "<p>❌ Column '$col' is missing. Adding...</p>";
        
        $type = '';
        if ($col == 'score') $type = 'INT DEFAULT 0';
        elseif ($col == 'percentage') $type = 'DECIMAL(5,2) DEFAULT 0';
        elseif ($col == 'passed') $type = 'BOOLEAN DEFAULT FALSE';
        elseif ($col == 'started_at') $type = 'TIMESTAMP NULL';
        elseif ($col == 'completed_at') $type = 'TIMESTAMP NULL';
        
        $alter_sql = "ALTER TABLE quiz_attempts ADD COLUMN IF NOT EXISTS $col $type";
        if ($connection->query($alter_sql) === TRUE) {
            echo "<p>✅ Column '$col' added successfully!</p>";
        } else {
            echo "<p>❌ Error adding column: " . $connection->error . "</p>";
        }
    } else {
        echo "<p>✅ Column '$col' already exists.</p>";
    }
}

echo "<h2>Current tables in database:</h2>";
$tables = $connection->query("SHOW TABLES");
echo "<ul>";
while ($table = $tables->fetch_array()) {
    echo "<li>" . $table[0] . "</li>";
}
echo "</ul>";

echo "<p><a href='user/quizzes.php'>Go to Quizzes</a></p>";
?>