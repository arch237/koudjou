<?php
// Simple test script to verify database setup
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'koudjou_platform';

try {
    // Connect to MySQL
    $connection = new mysqli($db_host, $db_user, $db_password);
    
    if ($connection->connect_error) {
        die("Connection failed: " . $connection->connect_error);
    }
    
    // Select database
    $connection->select_db($db_name);
    
    // Check tables
    $result = $connection->query('SHOW TABLES');
    $tables = array();
    
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }
    
    echo "<pre>";
    echo "✅ Database Connection: SUCCESS\n";
    echo "Database: " . $db_name . "\n\n";
    echo "Tables Created (" . count($tables) . "):\n";
    foreach ($tables as $table) {
        echo "  ✓ $table\n";
    }
    
    // Check for quiz_options specifically
    if (in_array('quiz_options', $tables)) {
        echo "\n✅ quiz_options table exists\n";
    } else {
        echo "\n❌ quiz_options table NOT found\n";
    }
    
    // Count records in each table
    echo "\n\nRecord Count:\n";
    foreach ($tables as $table) {
        $count = $connection->query("SELECT COUNT(*) as cnt FROM $table")->fetch_assoc()['cnt'];
        echo "  $table: $count records\n";
    }
    
    $connection->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
