<?php
/**
 * Test Login API
 */

// Test login
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/koudjou-platform/api/auth/login.php");
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'email' => 'testuser1772139487@example.com',
    'password' => 'TestPassword123!',
    'remember' => 1
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

echo "HTTP Code: $http_code\n";
echo "Response:\n";
echo $response . "\n";
?>
