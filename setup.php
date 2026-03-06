<?php
/**
 * Koudjou Platform - Setup/Database Initialization
 * Run this file once to create the database and tables
 */

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'koudjou_platform';
$db_port = 3306;

// Suppress errors for connection attempts
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Step 1: Connect to MySQL without database selected
echo "Step 1: Connecting to MySQL server...\n";
$connection = @new mysqli($db_host, $db_user, $db_password, null, $db_port);

if ($connection->connect_error) {
    die("❌ Failed to connect to MySQL: " . $connection->connect_error . "\n");
}
echo "✅ Connected to MySQL server successfully!\n\n";

// Step 2: Create database if it doesn't exist
echo "Step 2: Creating database '$db_name' if it doesn't exist...\n";
$create_db = "CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";

if ($connection->query($create_db) === TRUE) {
    echo "✅ Database created or already exists!\n\n";
} else {
    die("❌ Error creating database: " . $connection->error . "\n");
}

// Step 3: Select the database
echo "Step 3: Selecting database...\n";
if (!$connection->select_db($db_name)) {
    die("❌ Error selecting database: " . $connection->error . "\n");
}
echo "✅ Database selected successfully!\n\n";

// Step 4: Import schema
echo "Step 4: Importing database schema...\n";
$schema_file = __DIR__ . '/database/schema.sql';

if (!file_exists($schema_file)) {
    die("❌ Schema file not found at: $schema_file\n");
}

$sql = file_get_contents($schema_file);

// Split SQL statements and execute them
$statements = array_filter(array_map('trim', explode(';', $sql)));

$executed = 0;
$skipped = 0;

foreach ($statements as $statement) {
    if (empty($statement)) {
        continue;
    }
    
    // Skip comments
    if (strpos(trim($statement), '--') === 0) {
        $skipped++;
        continue;
    }
    
    if ($connection->query($statement) === TRUE) {
        $executed++;
    } else {
        // Log errors but continue (some statements may fail if table exists, etc.)
        error_log("SQL Warning: " . $connection->error . " for statement: " . substr($statement, 0, 100));
        $skipped++;
    }
}

echo "✅ Schema imported! Executed: $executed statements, Skipped: $skipped\n\n";

// Step 5: Create default admin user if none exists
echo "Step 5: Checking for default admin user...\n";
$admin_check = $connection->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$admin_count = $admin_check->fetch_assoc()['count'];

if ($admin_count == 0) {
    echo "   No admin user found. Creating default admin account...\n";
    
    $admin_password = password_hash('admin123', PASSWORD_BCRYPT);
    $admin_insert = "INSERT INTO users (first_name, last_name, email, password, role, status, email_verified) 
                     VALUES ('Admin', 'Account', 'admin@koudjou.local', '$admin_password', 'admin', 'active', 1)";
    
    if ($connection->query($admin_insert) === TRUE) {
        echo "   ✅ Default admin user created!\n";
        echo "   📧 Email: admin@koudjou.local\n";
        echo "   🔐 Password: admin123\n";
        echo "   ⚠️  Please change this password after first login!\n\n";
    } else {
        echo "   ⚠️  Could not create default admin: " . $connection->error . "\n\n";
    }
} else {
    echo "✅ Admin user(s) already exist!\n\n";
}

// Step 6: Verify tables exist
echo "Step 6: Verifying database tables...\n";
$tables_result = $connection->query("SHOW TABLES");
$tables = [];
while ($row = $tables_result->fetch_row()) {
    $tables[] = $row[0];
}

$required_tables = ['users', 'papers', 'quizzes', 'quiz_attempts', 'forum_discussions', 'messages', 'notifications'];
$missing_tables = array_diff($required_tables, $tables);

if (empty($missing_tables)) {
    echo "✅ All required tables exist!\n\n";
    echo "========================================\n";
    echo "✅ DATABASE SETUP COMPLETE!\n";
    echo "========================================\n";
    echo "Your Koudjou Platform is ready to use!\n";
    echo "You can now access the application at:\n";
    echo "🌐 http://localhost/koudjou-platform\n";
    echo "========================================\n";
} else {
    echo "⚠️  Missing tables: " . implode(', ', $missing_tables) . "\n";
    echo "Some features may not work correctly.\n\n";
}

$connection->close();
?>
