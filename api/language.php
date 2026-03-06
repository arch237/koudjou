<?php
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$language = $input['language'] ?? '';

if (!in_array($language, ['en', 'fr'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid language']);
    exit;
}

// Store language preference in session (works for all users)
$_SESSION['lang'] = $language;

echo json_encode(['success' => true, 'message' => 'Language updated successfully']);
?>