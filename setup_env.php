<?php
/**
 * Environment Setup Helper
 * Makes it easy to configure API keys and environment variables
 */

$envFile = __DIR__ . '/.env';
$envExampleFile = __DIR__ . '/.env.example';

if (!file_exists($envExampleFile)) {
    die("Error: .env.example not found. Cannot proceed with setup.");
}

// Load .env file if it exists
$envVars = [];
if (file_exists($envFile)) {
    $lines = file($envFile);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') continue;
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            $envVars[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Determine current state
$apiKey = getenv('OPENAI_API_KEY') ?: '';
$model = getenv('OPENAI_MODEL') ?: 'gpt-3.5-turbo';
$useMockAi = getenv('USE_MOCK_AI') === 'true';
$envFileExists = file_exists($envFile);
$hasValidApiKey = !empty($apiKey) && substr($apiKey, 0, 3) === 'sk-';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Environment Setup - Koudjou Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .container {
            max-width: 700px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .header i {
            font-size: 2rem;
            color: #667EEA;
        }
        
        .header h1 {
            font-size: 1.8rem;
            color: #1a202c;
        }
        
        .status-group {
            background: #f7fafc;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid #667EEA;
        }
        
        .status-item {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .status-item:last-child {
            margin-bottom: 0;
        }
        
        .status-badge {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            flex-shrink: 0;
        }
        
        .status-badge.active {
            background: #38a169;
        }
        
        .status-badge.inactive {
            background: #cbd5e0;
        }
        
        .status-content {
            flex: 1;
        }
        
        .status-label {
            font-weight: 600;
            color: #1a202c;
            font-size: 0.95rem;
        }
        
        .status-value {
            color: #4a5568;
            font-size: 0.85rem;
            margin-top: 0.25rem;
            font-family: 'Courier New', monospace;
            word-break: break-all;
        }
        
        .section {
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-title i {
            color: #667EEA;
        }
        
        .code-block {
            background: #1a202c;
            color: #a0aec0;
            padding: 1rem;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            overflow-x: auto;
            margin-bottom: 1rem;
        }
        
        .code-block code {
            display: block;
            line-height: 1.6;
        }
        
        .instructions {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .instructions h4 {
            color: #92400e;
            margin-bottom: 0.5rem;
        }
        
        .instructions ol {
            color: #78350f;
            margin-left: 1.5rem;
        }
        
        .instructions li {
            margin-bottom: 0.5rem;
        }
        
        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .btn {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #1a202c;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .info-box {
            background: #dbeafe;
            border-left: 4px solid #3182ce;
            padding: 1rem;
            border-radius: 8px;
            color: #1e40af;
            font-size: 0.9rem;
            margin-top: 1rem;
        }
        
        .warning-box {
            background: #fee2e2;
            border-left: 4px solid #e53e3e;
            padding: 1rem;
            border-radius: 8px;
            color: #991b1b;
            font-size: 0.9rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-gear"></i>
            <h1>Environment Setup</h1>
        </div>
        
        <!-- Current Status -->
        <div class="status-group">
            <div class="status-item">
                <div class="status-badge <?php echo $envFileExists ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-<?php echo $envFileExists ? 'check' : 'times'; ?>"></i>
                </div>
                <div class="status-content">
                    <div class="status-label">.env File</div>
                    <div class="status-value"><?php echo $envFileExists ? 'Found' : 'Not found'; ?></div>
                </div>
            </div>
            
            <div class="status-item">
                <div class="status-badge <?php echo $hasValidApiKey ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-<?php echo $hasValidApiKey ? 'key' : 'times'; ?>"></i>
                </div>
                <div class="status-content">
                    <div class="status-label">OpenAI API Key</div>
                    <div class="status-value">
                        <?php 
                        if ($hasValidApiKey) {
                            echo '✓ Configured (' . substr($apiKey, 0, 7) . '...)';
                        } else {
                            echo '✗ Not configured (using mock AI)';
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <div class="status-item">
                <div class="status-badge <?php echo !$useMockAi ? 'active' : 'inactive'; ?>">
                    <i class="fas fa-<?php echo !$useMockAi ? 'robot' : 'times'; ?>"></i>
                </div>
                <div class="status-content">
                    <div class="status-label">AI Mode</div>
                    <div class="status-value"><?php echo $useMockAi ? 'Mock AI (Offline)' : 'Production Ready'; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Setup Instructions -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-list-ol"></i> Setup Instructions
            </div>
            
            <?php if (!$envFileExists): ?>
            <div class="instructions">
                <h4><i class="fas fa-exclamation-triangle"></i> Action Required</h4>
                <ol>
                    <li>Copy the file <code>.env.example</code> to <code>.env</code> in the project root</li>
                    <li>Open the new <code>.env</code> file in a text editor</li>
                    <li>Replace <code>sk-your-api-key-here</code> with your actual OpenAI API key</li>
                    <li>Save the file</li>
                    <li>Restart your PHP server / XAMPP if needed</li>
                    <li>Refresh this page to verify configuration</li>
                </ol>
            </div>
            <?php else: ?>
            <div class="instructions">
                <h4><i class="fas fa-check-circle"></i> Configuration Found</h4>
                <p>Your .env file is configured. <?php echo $hasValidApiKey ? 'OpenAI API is available.' : 'Currently using mock AI for testing.'; ?></p>
            </div>
            <?php endif; ?>
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i> <strong>Note:</strong> The system works fine with mock AI for testing and development. Only real OpenAI API is needed for production use.
            </div>
        </div>
        
        <!-- Get API Key Section -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-key"></i> Getting Your API Key
            </div>
            
            <ol style="margin-left: 1.5rem; color: #4a5568; line-height: 1.8;">
                <li>Visit <a href="https://platform.openai.com/api-keys" target="_blank" style="color: #667EEA;">https://platform.openai.com/api-keys</a></li>
                <li>Sign in with your OpenAI account</li>
                <li>Click "Create new secret key"</li>
                <li>Copy the generated key (starts with <code>sk-</code>)</li>
                <li>Paste it into your <code>.env</code> file</li>
            </ol>
            
            <div class="warning-box" style="margin-top: 1rem;">
                <i class="fas fa-lock"></i> <strong>Security:</strong> Never commit your .env file to version control. Add it to your .gitignore file.
            </div>
        </div>
        
        <!-- .env File Template -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-file"></i> .env File Template
            </div>
            
            <div class="code-block"><code># OpenAI Configuration
OPENAI_API_KEY=sk-your-api-key-here

# Optional: Override the model
# OPENAI_MODEL=gpt-4

# Optional: Force mock AI mode
# USE_MOCK_AI=false</code></div>
            
            <div class="info-box">
                <i class="fas fa-lightbulb"></i> The .env file is automatically loaded by the PHP application on each request.
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="button-group">
            <a href="admin/academic/quizzes/create.php" class="btn btn-primary">
                <i class="fas fa-arrow-right"></i> Go to AI Quiz Creator
            </a>
            <button class="btn btn-secondary" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh Status
            </button>
        </div>
    </div>
</body>
</html>
