<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Credentials • Koudjou</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/animations-enhanced.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        .floating-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .floating-shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .shape-1 {
            width: 300px;
            height: 300px;
            top: -100px;
            left: -100px;
            animation: float 20s infinite;
        }

        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: -50px;
            right: -50px;
            animation: float 15s infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-50px) rotate(180deg); }
        }

        .container {
            max-width: 900px;
            width: 100%;
            animation: fadeInUp 0.8s ease-out;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            animation: slideDown 0.6s ease-out;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.95;
            animation: fadeIn 0.8s ease-out 0.2s both;
        }

        .credentials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .credential-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            animation: scaleIn 0.6s ease-out;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .credential-card:nth-child(1) { animation-delay: 0.1s; }
        .credential-card:nth-child(2) { animation-delay: 0.2s; }
        .credential-card:nth-child(3) { animation-delay: 0.3s; }
        .credential-card:nth-child(4) { animation-delay: 0.4s; }
        .credential-card:nth-child(5) { animation-delay: 0.5s; }

        .credential-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .role-admin {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .role-moderator {
            background: rgba(59, 130, 246, 0.1);
            color: #1d4ed8;
        }

        .role-user {
            background: rgba(34, 197, 94, 0.1);
            color: #15803d;
        }

        .credential-field {
            margin-bottom: 14px;
        }

        .credential-field:last-child {
            margin-bottom: 0;
        }

        .field-label {
            font-size: 0.85rem;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            display: block;
        }

        .field-value {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.95rem;
            color: #333;
            word-break: break-all;
            border: 1px solid #e0e0e0;
            transition: all 0.2s ease;
        }

        .field-value:hover {
            background: #f0f0f0;
            border-color: #667eea;
        }

        .copy-btn {
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease;
            font-size: 0.9rem;
        }

        .copy-btn:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #764ba2;
        }

        .copy-btn.copied {
            color: #10b981;
        }

        .info-box {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.6s ease-out;
        }

        .info-box h3 {
            color: #667eea;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-box p {
            color: #555;
            line-height: 1.6;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }

        .success-message {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: none;
            animation: slideDown 0.3s ease-out;
        }

        .success-message.show {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .password-note {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-top: 10px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .password-note i {
            flex-shrink: 0;
            margin-top: 2px;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.8rem;
            }

            .credentials-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        .footer {
            text-align: center;
            color: rgba(255, 255, 255, 0.8);
            margin-top: 40px;
            font-size: 0.95rem;
        }

        .footer a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }

        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="floating-bg">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
    </div>

    <div class="container">
        <div class="header">
            <h1><i class="fas fa-key"></i> Test Credentials</h1>
            <p>Use these credentials to login and test the platform</p>
        </div>

        <div class="info-box">
            <h3><i class="fas fa-info-circle"></i> Welcome to Koudjou Platform</h3>
            <p>
                The database has been successfully set up with sample data and test accounts. 
                All credentials below are active and ready to use. You can login with any of them to explore different user roles and features.
            </p>
        </div>

        <div class="credentials-grid">
            <!-- Admin Account -->
            <div class="credential-card">
                <div class="card-header">
                    <h3 style="margin: 0; flex: 1; color: #333;">Admin Account</h3>
                    <span class="role-badge role-admin"><i class="fas fa-crown"></i> Admin</span>
                </div>
                <div class="success-message" id="success-1">
                    <i class="fas fa-check-circle"></i> Copied!
                </div>
                <div class="credential-field">
                    <span class="field-label">Email</span>
                    <div class="field-value">
                        <span>admin@koudjou.local</span>
                        <button class="copy-btn" onclick="copyToClipboard('admin@koudjou.local', 1)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="credential-field">
                    <span class="field-label">Password</span>
                    <div class="field-value">
                        <span>admin123</span>
                        <button class="copy-btn" onclick="copyToClipboard('admin123', 1)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="password-note">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Change this password after first login</span>
                    </div>
                </div>
            </div>

            <!-- User 1 -->
            <div class="credential-card">
                <div class="card-header">
                    <h3 style="margin: 0; flex: 1; color: #333;">John Doe</h3>
                    <span class="role-badge role-user"><i class="fas fa-user"></i> User</span>
                </div>
                <div class="success-message" id="success-2">
                    <i class="fas fa-check-circle"></i> Copied!
                </div>
                <div class="credential-field">
                    <span class="field-label">Email</span>
                    <div class="field-value">
                        <span>john@example.com</span>
                        <button class="copy-btn" onclick="copyToClipboard('john@example.com', 2)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="credential-field">
                    <span class="field-label">Password</span>
                    <div class="field-value">
                        <span>password123</span>
                        <button class="copy-btn" onclick="copyToClipboard('password123', 2)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="password-note">
                        <i class="fas fa-lightbulb"></i>
                        <span>AI & Machine Learning enthusiast</span>
                    </div>
                </div>
            </div>

            <!-- User 2 -->
            <div class="credential-card">
                <div class="card-header">
                    <h3 style="margin: 0; flex: 1; color: #333;">Jane Smith</h3>
                    <span class="role-badge role-user"><i class="fas fa-user"></i> User</span>
                </div>
                <div class="success-message" id="success-3">
                    <i class="fas fa-check-circle"></i> Copied!
                </div>
                <div class="credential-field">
                    <span class="field-label">Email</span>
                    <div class="field-value">
                        <span>jane@example.com</span>
                        <button class="copy-btn" onclick="copyToClipboard('jane@example.com', 3)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="credential-field">
                    <span class="field-label">Password</span>
                    <div class="field-value">
                        <span>password123</span>
                        <button class="copy-btn" onclick="copyToClipboard('password123', 3)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="password-note">
                        <i class="fas fa-flask"></i>
                        <span>PhD Researcher in Biology</span>
                    </div>
                </div>
            </div>

            <!-- Moderator -->
            <div class="credential-card">
                <div class="card-header">
                    <h3 style="margin: 0; flex: 1; color: #333;">Dr. Robert</h3>
                    <span class="role-badge role-moderator"><i class="fas fa-shield-alt"></i> Moderator</span>
                </div>
                <div class="success-message" id="success-4">
                    <i class="fas fa-check-circle"></i> Copied!
                </div>
                <div class="credential-field">
                    <span class="field-label">Email</span>
                    <div class="field-value">
                        <span>robert@example.com</span>
                        <button class="copy-btn" onclick="copyToClipboard('robert@example.com', 4)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="credential-field">
                    <span class="field-label">Password</span>
                    <div class="field-value">
                        <span>password123</span>
                        <button class="copy-btn" onclick="copyToClipboard('password123', 4)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="password-note">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Professor of Physics</span>
                    </div>
                </div>
            </div>

            <!-- User 3 -->
            <div class="credential-card">
                <div class="card-header">
                    <h3 style="margin: 0; flex: 1; color: #333;">Sarah Williams</h3>
                    <span class="role-badge role-user"><i class="fas fa-user"></i> User</span>
                </div>
                <div class="success-message" id="success-5">
                    <i class="fas fa-check-circle"></i> Copied!
                </div>
                <div class="credential-field">
                    <span class="field-label">Email</span>
                    <div class="field-value">
                        <span>sarah@example.com</span>
                        <button class="copy-btn" onclick="copyToClipboard('sarah@example.com', 5)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="credential-field">
                    <span class="field-label">Password</span>
                    <div class="field-value">
                        <span>password123</span>
                        <button class="copy-btn" onclick="copyToClipboard('password123', 5)">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="password-note">
                        <i class="fas fa-book"></i>
                        <span>Undergraduate Economics Student</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <a href="auth/login.php" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i>
                Login Now
            </a>
            <a href="auth/register.php" class="btn btn-secondary">
                <i class="fas fa-user-plus"></i>
                Create New Account
            </a>
        </div>

        <div class="footer">
            <p>
                <i class="fas fa-database"></i> Database: koudjou_platform | 
                <i class="fas fa-check"></i> 20 Tables | 
                <i class="fas fa-layer-group"></i> 50+ Sample Records
            </p>
        </div>
    </div>

    <script>
        function copyToClipboard(text, cardId) {
            // Copy to clipboard
            navigator.clipboard.writeText(text).then(() => {
                // Show success message
                const successEl = document.getElementById(`success-${cardId}`);
                successEl.classList.add('show');

                // Hide after 2 seconds
                setTimeout(() => {
                    successEl.classList.remove('show');
                }, 2000);
            }).catch(err => {
                console.error('Failed to copy:', err);
            });
        }

        // Animate on load
        document.querySelectorAll('.credential-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'all 0.6s ease-out';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    </script>
</body>
</html>
