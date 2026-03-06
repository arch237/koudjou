<?php
/**
 * Create Admin User
 */

require_once __DIR__ . '/config/database.php';

// Admin user details
$first_name = 'Test';
$last_name = 'Admin';
$email = 'testadmin@koudjou.local';
$password = 'TestAdmin123!'; // Strong password
$role = 'admin';
$status = 'active';

// Check if admin already exists
$existingAdmin = getRow("SELECT id FROM users WHERE email = ?", [$email], 's');

if ($existingAdmin) {
    echo "✅ Admin user already exists with email: $email\n";
    echo "📧 Email: $email\n";
    echo "🔐 Password: Admin123!\n";
    exit;
}

try {
    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    
    // Insert admin user
    $adminData = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'password' => $hashedPassword,
        'role' => $role,
        'status' => $status,
        'email_verified' => 1,
        'expertise' => 'Platform Administrator',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $userId = insertData('users', $adminData);
    
    if ($userId) {
        echo "✅ Admin user created successfully!\n";
        echo "========================================\n";
        echo "📧 Email: $email\n";
        echo "🔐 Password: $password\n";
        echo "👤 Name: $first_name $last_name\n";
        echo "🎭 Role: Admin\n";
        echo "📍 Status: Active\n";
        echo "========================================\n";
        echo "\n✨ You can now login with these credentials!\n";
        echo "   Admin capabilities:\n";
        echo "   - Manage papers (create, edit, delete)\n";
        echo "   - Manage quizzes (create, edit, delete)\n";
        echo "   - Manage users (update roles, status, delete)\n";
        echo "   - Access admin dashboard\n";
    } else {
        echo "❌ Failed to create admin user\n";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
