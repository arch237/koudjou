<?php
/**
 * AI Configuration for Koudjou Platform
 */

// Auto-load .env file if it exists
$envFile = realpath(__DIR__ . '/../.env');
if ($envFile && file_exists($envFile)) {
    $lines = file($envFile);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') continue;
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            if (!getenv($key)) {
                putenv("$key=$value");
            }
        }
    }
}

// AI Service Configuration
define('AI_PROVIDER', 'openai'); // 'openai', 'google', 'local'
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: ''); // Set in environment variables or .env
define('OPENAI_MODEL', getenv('OPENAI_MODEL') ?: 'gpt-3.5-turbo');
define('OPENAI_API_URL', 'https://api.openai.com/v1/chat/completions');
define('OPENAI_MAX_TOKENS', 2000);

// Local mock AI (for testing without API key)
define('USE_MOCK_AI', getenv('USE_MOCK_AI') === 'true' || !OPENAI_API_KEY || OPENAI_API_KEY === '');

// AI Request Configuration
define('AI_TIMEOUT', 30);
define('AI_RETRIES', 2);

// Rate limiting
define('AI_REQUESTS_PER_MINUTE', 20);
define('AI_DAILY_LIMIT', 500);
