<?php
/**
 * Database Setup API Endpoint
 * Handles database creation and population
 */

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'koudjou_platform';
$db_port = 3306;

// Set response header
header('Content-Type: application/json');

try {
    // Step 1: Connect to MySQL without database selected
    $connection = new mysqli($db_host, $db_user, $db_password, null, $db_port);
    
    if ($connection->connect_error) {
        throw new Exception("Failed to connect to MySQL: " . $connection->connect_error);
    }
    
    // Step 2: Create database if it doesn't exist
    $create_db = "CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if (!$connection->query($create_db)) {
        throw new Exception("Error creating database: " . $connection->error);
    }
    
    // Step 3: Select the database
    if (!$connection->select_db($db_name)) {
        throw new Exception("Error selecting database: " . $connection->error);
    }
    
    // Step 3.5: Disable foreign key checks and drop existing tables
    $connection->query('SET FOREIGN_KEY_CHECKS=0');
    $result = $connection->query('SHOW TABLES');
    if ($result) {
        while ($row = $result->fetch_row()) {
            $connection->query('DROP TABLE IF EXISTS ' . $row[0]);
        }
    }
    
    // Step 4: Import schema
    $schema_file = dirname(__DIR__) . '/database/complete_database.sql';
    
    if (!file_exists($schema_file)) {
        throw new Exception("Schema file not found at: $schema_file");
    }
    
    $sql = file_get_contents($schema_file);
    
    // Split SQL statements more carefully
    $statements = array();
    $current_statement = '';
    $lines = explode("\n", $sql);
    
    foreach ($lines as $line) {
        $line = trim($line);
        
        // Skip empty lines and comments
        if (empty($line) || substr($line, 0, 2) === '--') {
            continue;
        }
        
        $current_statement .= ' ' . $line;
        
        if (substr($line, -1) === ';') {
            $statements[] = trim($current_statement);
            $current_statement = '';
        }
    }
    
    $executed = 0;
    $skipped = 0;
    
    foreach ($statements as $statement) {
        if (empty($statement)) {
            continue;
        }
        
        // Remove trailing semicolon
        $statement = rtrim($statement, ';');
        
        if ($connection->query($statement) === TRUE) {
            $executed++;
        } else {
            // Log errors but continue
            error_log("SQL Error: " . $connection->error . " for statement: " . substr($statement, 0, 100));
            $skipped++;
        }
    }
    
    // Re-enable foreign key checks
    $connection->query('SET FOREIGN_KEY_CHECKS=1');
    
    // Success response
    echo json_encode([
        'success' => true,
        'message' => "Database setup complete!",
        'executed' => $executed,
        'skipped' => $skipped,
        'credentials' => [
            'admin_email' => 'admin@koudjou.local',
            'admin_password' => 'admin123',
            'demo_email' => 'john@example.com',
            'demo_password' => 'password123'
        ]
    ]);
    
    $connection->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
