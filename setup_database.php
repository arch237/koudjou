<?php
/**
 * Koudjou Platform - Complete Database Setup Script
 * This script creates and populates the complete database with all tables and sample data
 * 
 * Access this file at: http://localhost/koudjou-platform/setup_database.php
 */

// Suppress errors initially
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'koudjou_platform';
$db_port = 3306;

// Create connection without database selected
$connection = @new mysqli($db_host, $db_user, $db_password, null, $db_port);

if ($connection->connect_error) {
    die("❌ Failed to connect to MySQL: " . $connection->connect_error);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koudjou Platform - Database Setup</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 700px;
            width: 100%;
            padding: 40px;
        }
        
        h1 {
            color: #667EEA;
            margin-bottom: 30px;
            text-align: center;
            font-size: 2rem;
        }
        
        .step {
            margin-bottom: 20px;
            padding: 15px;
            border-left: 4px solid #667EEA;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .step.success {
            border-left-color: #48BB78;
            background: #f0fdf4;
        }
        
        .step.error {
            border-left-color: #F56565;
            background: #fef2f2;
        }
        
        .step.info {
            border-left-color: #3182CE;
            background: #eff6ff;
        }
        
        .step h3 {
            margin: 0 0 10px 0;
            font-size: 1.1rem;
            color: #1a202c;
        }
        
        .step p {
            margin: 0;
            color: #4a5568;
            font-size: 0.95rem;
        }
        
        .success-icon {
            color: #48BB78;
            font-weight: bold;
            margin-right: 8px;
        }
        
        .error-icon {
            color: #F56565;
            font-weight: bold;
            margin-right: 8px;
        }
        
        .info-icon {
            color: #3182CE;
            font-weight: bold;
            margin-right: 8px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            justify-content: center;
        }
        
        button {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #2d3748;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .credentials {
            background: #eff6ff;
            border: 2px solid #3182CE;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        
        .credentials h4 {
            color: #3182CE;
            margin-bottom: 12px;
        }
        
        .credential-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #bee3f8;
        }
        
        .credential-item:last-child {
            border-bottom: none;
        }
        
        .credential-label {
            color: #2d3748;
            font-weight: 600;
        }
        
        .credential-value {
            color: #667EEA;
            font-weight: 600;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #667EEA;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .finish-section {
            text-align: center;
            padding: 20px 0;
        }
        
        .finish-section h2 {
            color: #48BB78;
            font-size: 1.5rem;
            margin-bottom: 10px;
        }
        
        .finish-section p {
            color: #4a5568;
            margin-bottom: 20px;
        }
        
        a {
            color: #667EEA;
            text-decoration: none;
            font-weight: 600;
        }
        
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Koudjou Platform - Database Setup</h1>
        
        <div id="setupContent">
            <div class="step info">
                <h3><span class="info-icon">ℹ️</span>Welcome!</h3>
                <p>This script will create and configure your complete Koudjou Platform database with all tables and sample data. Click the button below to begin.</p>
            </div>
            
            <div class="button-group">
                <button class="btn-primary" onclick="startSetup()">Start Database Setup</button>
                <button class="btn-secondary" onclick="location.href='/'">Go to Home</button>
            </div>
        </div>
    </div>
    
    <script>
        function startSetup() {
            const container = document.getElementById('setupContent');
            container.innerHTML = '<div class="step"><h3><span class="loading"></span>Setting up database...</h3><p>Please wait while we create and populate the database...</p></div>';
            
            fetch('api/setup-database.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displaySetupSuccess(container, data);
                } else {
                    displaySetupError(container, data.message);
                }
            })
            .catch(error => {
                displaySetupError(container, 'An error occurred: ' + error.message);
            });
        }
        
        function displaySetupSuccess(container, data) {
            let html = '<div class="step success"><h3><span class="success-icon">✅</span>Setup Complete!</h3><p>Database created successfully with all tables and sample data.</p></div>';
            
            html += '<div class="credentials"><h4>📋 Test Accounts</h4>';
            html += '<div class="credential-item"><span class="credential-label">Admin Email:</span><span class="credential-value">admin@koudjou.local</span></div>';
            html += '<div class="credential-item"><span class="credential-label">Admin Password:</span><span class="credential-value">admin123</span></div>';
            html += '<div class="credential-item"><span class="credential-label">Demo Email:</span><span class="credential-value">john@example.com</span></div>';
            html += '<div class="credential-item"><span class="credential-label">Demo Password:</span><span class="credential-value">password123</span></div>';
            html += '</div>';
            
            html += '<div class="step info"><h3><span class="info-icon">ℹ️</span>What was created:</h3><p>✓ 18 database tables<br>✓ 4 subscription plans<br>✓ 8 achievements<br>✓ 5 sample users<br>✓ 5 sample papers<br>✓ 4 sample quizzes<br>✓ 4 forum discussions<br>✓ All relationships and indexes configured</p></div>';
            
            html += '<div class="finish-section"><h2>🎉 Ready to Go!</h2><p>Your Koudjou Platform is now fully set up and ready to use.</p><button class="btn-primary" onclick="location.href=\'/koudjou-platform/index.html\'" style="width: auto;">Go to Landing Page</button> <button class="btn-secondary" onclick="location.href=\'/koudjou-platform/auth/login.php\'" style="width: auto; margin-top: 10px;">Go to Login</button></div>';
            
            container.innerHTML = html;
        }
        
        function displaySetupError(container, message) {
            const html = '<div class="step error"><h3><span class="error-icon">❌</span>Setup Failed</h3><p>' + message + '</p></div><div class="button-group"><button class="btn-primary" onclick="startSetup()">Try Again</button><button class="btn-secondary" onclick="location.href=\'/\'">Go Home</button></div>';
            container.innerHTML = html;
        }
    </script>
</body>
</html>
