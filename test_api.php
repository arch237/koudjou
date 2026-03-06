<?php
/**
 * Test API endpoints
 */

// Test registration with unique email
$email = 'testuser' . time() . '@example.com';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/koudjou-platform/api/auth/register.php");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'first_name' => 'Test',
    'last_name' => 'User',
    'email' => $email,
    'password' => 'TestPassword123!',
    'confirm_password' => 'TestPassword123!',
    'expertise' => 'Testing',
    'terms' => 1
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo "Email: $email\n";
echo "HTTP Code: $http_code\n";
echo "Response:\n";
echo $response . "\n";
?>
