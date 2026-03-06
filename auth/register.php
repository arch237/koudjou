<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ../user/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Koudjou • Create Account</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/unified.css">
    <link rel="stylesheet" href="../assets/css/animations-enhanced.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #0f0f1a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        .gradient-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            z-index: -2;
        }

        .gradient-bg::before {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 50%);
            animation: rotate 30s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .floating-particles {
            position: fixed;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            pointer-events: none;
        }

        .particle:nth-child(1) {
            width: 300px;
            height: 300px;
            top: -100px;
            left: -100px;
            animation: float 20s infinite;
        }

        .particle:nth-child(2) {
            width: 200px;
            height: 200px;
            bottom: -50px;
            right: -50px;
            animation: float 15s infinite reverse;
        }

        .particle:nth-child(3) {
            width: 150px;
            height: 150px;
            top: 50%;
            left: 20%;
            animation: float 25s infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-50px) rotate(180deg); }
        }

        /* Main Container */
        .signup-wrapper {
            width: 100%;
            max-width: 1100px;
            position: relative;
            z-index: 10;
            animation: scale-in 0.6s ease-out;
        }

        @keyframes scale-in {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .signup-container {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            display: flex;
        }

        /* Left Side - Info Panel */
        .info-panel {
            width: 380px;
            background: linear-gradient(145deg, #667eea, #764ba2);
            padding: 40px;
            color: white;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        .info-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at top right, rgba(255,255,255,0.2) 0%, transparent 70%);
            animation: glow 4s ease-in-out infinite;
        }

        @keyframes glow {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .info-content {
            position: relative;
            z-index: 2;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            font-size: 0.95rem;
            margin-bottom: 40px;
            transition: all 0.3s;
        }

        .back-link:hover {
            gap: 15px;
            color: white;
        }

        .info-icon {
            font-size: 3.5rem;
            margin-bottom: 30px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .info-panel h2 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 15px;
            line-height: 1.3;
        }

        .info-panel p {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .benefits {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .benefit-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s;
            animation: slide-in 0.5s ease-out both;
        }

        .benefit-item:hover {
            transform: translateX(10px);
            background: rgba(255, 255, 255, 0.15);
        }

        .benefit-item:nth-child(1) { animation-delay: 0.1s; }
        .benefit-item:nth-child(2) { animation-delay: 0.2s; }
        .benefit-item:nth-child(3) { animation-delay: 0.3s; }
        .benefit-item:nth-child(4) { animation-delay: 0.4s; }

        @keyframes slide-in {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .benefit-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .benefit-text {
            flex: 1;
        }

        .benefit-text strong {
            display: block;
            margin-bottom: 3px;
            font-size: 1rem;
        }

        .benefit-text span {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .testimonial {
            margin-top: auto;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fade-up 0.8s ease-out 0.5s both;
        }

        @keyframes fade-up {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .testimonial p {
            font-size: 0.95rem;
            font-style: italic;
            margin-bottom: 15px;
            opacity: 0.95;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .author-avatar {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .author-info strong {
            display: block;
            font-size: 0.95rem;
            margin-bottom: 2px;
        }

        .author-info span {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        /* Right Side - Form */
        .form-panel {
            flex: 1;
            padding: 50px;
            background: white;
            max-height: 90vh;
            overflow-y: auto;
        }

        .form-panel::-webkit-scrollbar {
            width: 8px;
        }

        .form-panel::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .form-panel::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        .form-header {
            margin-bottom: 35px;
            animation: fade-in 0.6s ease-out;
        }

        @keyframes fade-in {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .form-header h1 {
            font-size: 2.5rem;
            color: #1a1a2e;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .form-header p {
            color: #666;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-header p i {
            color: #667eea;
        }

        /* Progress Bar */
        .progress-container {
            margin-bottom: 30px;
            animation: fade-in 0.6s ease-out 0.1s both;
        }

        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .step {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #999;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .step.active {
            color: #667eea;
        }

        .step.completed {
            color: #10b981;
        }

        .step i {
            font-size: 1rem;
        }

        .progress-bar {
            width: 100%;
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        /* Error Message */
        .error-container {
            background: #fee;
            border-left: 4px solid #f44;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: shake 0.5s ease-in-out;
            display: none;
        }

        .error-container.show {
            display: flex;
        }

        .error-container i:first-child {
            color: #f44;
            font-size: 1.2rem;
        }

        .error-container span {
            color: #c33;
            font-size: 0.95rem;
            font-weight: 500;
            flex: 1;
        }

        .close-error {
            color: #c33;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s;
        }

        .close-error:hover {
            opacity: 1;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Form */
        .signup-form {
            animation: fade-in 0.6s ease-out 0.2s both;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: #667eea;
            margin-right: 8px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            color: #999;
            font-size: 1.1rem;
            transition: all 0.3s;
            pointer-events: none;
        }

        .input-wrapper .toggle-password {
            position: absolute;
            right: 16px;
            left: auto;
            color: #999;
            cursor: pointer;
            pointer-events: all;
            z-index: 10;
        }

        .input-wrapper .toggle-password:hover {
            color: #667eea;
        }

        .input-wrapper input,
        .input-wrapper select {
            width: 100%;
            padding: 14px 20px 14px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            background: #fafafa;
        }

        .input-wrapper select {
            appearance: none;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23999' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><polyline points='6 9 12 15 18 9'/></svg>");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 40px;
        }

        .input-wrapper input:focus,
        .input-wrapper select:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }

        .input-wrapper input:focus + i,
        .input-wrapper select:focus + i {
            color: #667eea;
            transform: scale(1.1);
        }

        .password-strength {
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .strength-bars {
            display: flex;
            gap: 4px;
            flex: 1;
        }

        .strength-bar {
            height: 4px;
            flex: 1;
            background: #e0e0e0;
            border-radius: 2px;
            transition: all 0.3s;
        }

        .strength-bar.active:nth-child(1) { background: #f44; }
        .strength-bar.active:nth-child(2) { background: #ff9800; }
        .strength-bar.active:nth-child(3) { background: #ffc107; }
        .strength-bar.active:nth-child(4) { background: #10b981; }

        .strength-text {
            font-size: 0.85rem;
            color: #666;
            min-width: 80px;
        }

        /* Terms Checkbox */
        .terms-group {
            margin: 25px 0;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            cursor: pointer;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            accent-color: #667eea;
            cursor: pointer;
        }

        .checkbox-text {
            font-size: 0.95rem;
            color: #666;
            line-height: 1.5;
        }

        .checkbox-text a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .checkbox-text a:hover {
            text-decoration: underline;
        }

        /* Submit Button */
        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .submit-btn:hover::before {
            width: 400px;
            height: 400px;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .submit-btn i {
            font-size: 1.1rem;
            transition: transform 0.3s;
        }

        .submit-btn:hover:not(:disabled) i {
            transform: translateX(5px);
        }

        .btn-loader {
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
            display: none;
        }

        .submit-btn.loading .btn-text {
            display: none;
        }

        .submit-btn.loading .btn-loader {
            display: inline-block;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Login Link */
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
            font-size: 0.95rem;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .login-link a:hover {
            color: #764ba2;
            gap: 8px;
        }

        .login-link a i {
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 968px) {
            .signup-container {
                flex-direction: column;
            }

            .info-panel {
                width: 100%;
                padding: 30px;
            }

            .form-panel {
                padding: 30px;
                max-height: none;
            }
        }

        @media (max-width: 768px) {
            .signup-wrapper {
                padding: 10px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .form-header h1 {
                font-size: 2rem;
            }

            .info-panel h2 {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 480px) {
            .form-panel {
                padding: 20px;
            }

            .benefit-item {
                padding: 10px;
            }

            .checkbox-wrapper {
                flex-wrap: wrap;
            }
        }

        /* Success Animation */
        @keyframes success-pulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 20px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .success-animation {
            animation: success-pulse 0.5s ease-in-out;
        }
    </style>
</head>
<body>
    <div class="gradient-bg"></div>
    <div class="floating-particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <div class="signup-wrapper">
        <div class="signup-container">
            <!-- Left Info Panel -->
            <div class="info-panel">
                <div class="info-content">
                    <a href="login.php" class="back-link">
                        <i class="fas fa-arrow-left"></i>
                        <span>Back to login</span>
                    </a>

                    <div class="info-icon">
                        <i class="fas fa-rocket"></i>
                    </div>

                    <h2>Start your journey</h2>
                    <p>Join thousands of researchers and learners already growing with Koudjou.</p>

                    <div class="benefits">
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-infinity"></i>
                            </div>
                            <div class="benefit-text">
                                <strong>Unlimited access</strong>
                                <span>To all research papers and quizzes</span>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="benefit-text">
                                <strong>Global network</strong>
                                <span>Connect with experts worldwide</span>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-certificate"></i>
                            </div>
                            <div class="benefit-text">
                                <strong>Earn recognition</strong>
                                <span>Get certificates and badges</span>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="benefit-text">
                                <strong>Save time</strong>
                                <span>AI-powered recommendations</span>
                            </div>
                        </div>
                    </div>

                    <div class="testimonial">
                        <p>"Koudjou transformed how I share and discover research. The community is incredibly supportive!"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="author-info">
                                <strong>Dr. Sarah Chen</strong>
                                <span>AI Researcher</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Form Panel -->
            <div class="form-panel">
                <div class="form-header">
                    <h1>Create account</h1>
                    <p>
                        <i class="fas fa-sparkles"></i>
                        Join the community in seconds
                    </p>
                </div>

                <!-- Progress Indicator -->
                <div class="progress-container">
                    <div class="progress-steps">
                        <span class="step active" id="step1">
                            <i class="fas fa-user"></i>
                            Account
                        </span>
                        <span class="step" id="step2">
                            <i class="fas fa-graduation-cap"></i>
                            Expertise
                        </span>
                        <span class="step" id="step3">
                            <i class="fas fa-check-circle"></i>
                            Complete
                        </span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill" style="width: 33%"></div>
                    </div>
                </div>

                <!-- Error Message -->
                <div class="error-container" id="error-container">
                    <i class="fas fa-exclamation-circle"></i>
                    <span id="error-message"></span>
                    <i class="fas fa-times close-error" onclick="hideError()"></i>
                </div>

                <!-- Signup Form -->
                <form class="signup-form" id="signup-form">
                    <!-- Step 1: Account Details -->
                    <div class="form-step" id="step-1">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">
                                    <i class="fas fa-user"></i>
                                    First Name
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-user"></i>
                                    <input 
                                        type="text" 
                                        id="first_name" 
                                        name="first_name" 
                                        placeholder="John" 
                                        required
                                    >
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="last_name">
                                    <i class="fas fa-user"></i>
                                    Last Name
                                </label>
                                <div class="input-wrapper">
                                    <i class="fas fa-user"></i>
                                    <input 
                                        type="text" 
                                        id="last_name" 
                                        name="last_name" 
                                        placeholder="Doe" 
                                        required
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="email">
                                <i class="fas fa-envelope"></i>
                                Email Address
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-envelope"></i>
                                <input 
                                    type="email" 
                                    id="email" 
                                    name="email" 
                                    placeholder="your@email.com" 
                                    required
                                    autocomplete="email"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Password & Expertise -->
                    <div class="form-step" id="step-2" style="display: none;">
                        <div class="form-group full-width">
                            <label for="password">
                                <i class="fas fa-key"></i>
                                Password
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock"></i>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Create a strong password" 
                                    required
                                    autocomplete="new-password"
                                >
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('password')"></i>
                            </div>
                            <div class="password-strength" id="password-strength">
                                <div class="strength-bars">
                                    <div class="strength-bar"></div>
                                    <div class="strength-bar"></div>
                                    <div class="strength-bar"></div>
                                    <div class="strength-bar"></div>
                                </div>
                                <span class="strength-text">Enter password</span>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="confirm_password">
                                <i class="fas fa-key"></i>
                                Confirm Password
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock"></i>
                                <input 
                                    type="password" 
                                    id="confirm_password" 
                                    name="confirm_password" 
                                    placeholder="Confirm your password" 
                                    required
                                    autocomplete="new-password"
                                >
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="expertise">
                                <i class="fas fa-graduation-cap"></i>
                                Area of Expertise
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-brain"></i>
                                <select id="expertise" name="expertise" required>
                                    <option value="">Select your expertise</option>
                                    <option value="ai-ml">AI & Machine Learning</option>
                                    <option value="data-science">Data Science</option>
                                    <option value="programming">Programming</option>
                                    <option value="web-dev">Web Development</option>
                                    <option value="biology">Biology & Life Sciences</option>
                                    <option value="physics">Physics</option>
                                    <option value="chemistry">Chemistry</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="role">
                                <i class="fas fa-user-tag"></i>
                                Register as
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-user"></i>
                                <select id="role" name="role" required>
                                    <option value="user">User</option>
                                    <option value="moderator">Moderator</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Terms & Completion -->
                    <div class="form-step" id="step-3" style="display: none;">
                        <div class="terms-group">
                            <label class="checkbox-wrapper">
                                <input type="checkbox" name="terms" id="terms" required>
                                <span class="checkbox-text">
                                    I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. 
                                    I confirm that I am at least 16 years old.
                                </span>
                            </label>
                        </div>

                        <div class="terms-group">
                            <label class="checkbox-wrapper">
                                <input type="checkbox" name="newsletter" id="newsletter">
                                <span class="checkbox-text">
                                    I'd like to receive updates about new features and research opportunities 
                                    (optional, unsubscribe anytime)
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="form-nav">
                        <button type="button" class="btn-nav" id="prev-btn" style="display: none;" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i>
                            Back
                        </button>
                        <button type="button" class="btn-nav btn-next" id="next-btn" onclick="nextStep()">
                            Next
                            <i class="fas fa-arrow-right"></i>
                        </button>
                        <button type="submit" class="submit-btn" id="submit-btn" style="display: none;">
                            <span class="btn-text">Create Account</span>
                            <span class="btn-loader"></span>
                            <i class="fas fa-rocket"></i>
                        </button>
                    </div>
                </form>

                <style>
                    .form-nav {
                        display: flex;
                        gap: 15px;
                        margin-top: 30px;
                    }

                    .btn-nav {
                        flex: 1;
                        padding: 14px;
                        border: 2px solid #e0e0e0;
                        border-radius: 12px;
                        background: white;
                        color: #666;
                        font-size: 1rem;
                        font-weight: 600;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 8px;
                        transition: all 0.3s;
                    }

                    .btn-nav:hover {
                        border-color: #667eea;
                        color: #667eea;
                        transform: translateY(-2px);
                        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.15);
                    }

                    .btn-nav.btn-next {
                        background: linear-gradient(135deg, #667eea, #764ba2);
                        border: none;
                        color: white;
                    }

                    .btn-nav.btn-next:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
                    }

                    .btn-nav i {
                        font-size: 1rem;
                    }

                    .btn-nav:disabled {
                        opacity: 0.5;
                        cursor: not-allowed;
                    }

                    .btn-nav:disabled:hover {
                        transform: none;
                        box-shadow: none;
                    }
                </style>

                <div class="login-link">
                    Already have an account? 
                    <a href="login.php">
                        <span>Sign in here</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form steps
        let currentStep = 1;
        const totalSteps = 3;

        const step1 = document.getElementById('step-1');
        const step2 = document.getElementById('step-2');
        const step3 = document.getElementById('step-3');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const submitBtn = document.getElementById('submit-btn');
        const progressFill = document.getElementById('progress-fill');
        const stepIndicators = [
            document.getElementById('step1'),
            document.getElementById('step2'),
            document.getElementById('step3')
        ];

        function updateSteps() {
            // Update form visibility
            step1.style.display = currentStep === 1 ? 'block' : 'none';
            step2.style.display = currentStep === 2 ? 'block' : 'none';
            step3.style.display = currentStep === 3 ? 'block' : 'none';

            // Update buttons
            prevBtn.style.display = currentStep > 1 ? 'flex' : 'none';
            if (currentStep === totalSteps) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'flex';
            } else {
                nextBtn.style.display = 'flex';
                submitBtn.style.display = 'none';
            }

            // Update progress bar
            const progress = (currentStep / totalSteps) * 100;
            progressFill.style.width = progress + '%';

            // Update step indicators
            stepIndicators.forEach((indicator, index) => {
                indicator.classList.remove('active', 'completed');
                if (index + 1 === currentStep) {
                    indicator.classList.add('active');
                } else if (index + 1 < currentStep) {
                    indicator.classList.add('completed');
                }
            });
        }

        function nextStep() {
            if (currentStep < totalSteps) {
                // Validate current step
                if (currentStep === 1) {
                    const firstName = document.getElementById('first_name').value.trim();
                    const lastName = document.getElementById('last_name').value.trim();
                    const email = document.getElementById('email').value.trim();

                    if (!firstName) {
                        showError('Please enter your first name');
                        document.getElementById('first_name').focus();
                        return;
                    }
                    if (!lastName) {
                        showError('Please enter your last name');
                        document.getElementById('last_name').focus();
                        return;
                    }
                    if (!email || !email.includes('@')) {
                        showError('Please enter a valid email address');
                        document.getElementById('email').focus();
                        return;
                    }
                }

                if (currentStep === 2) {
                    const password = document.getElementById('password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    const expertise = document.getElementById('expertise').value;

                    if (password.length < 8) {
                        showError('Password must be at least 8 characters long');
                        document.getElementById('password').focus();
                        return;
                    }
                    if (password !== confirmPassword) {
                        showError('Passwords do not match');
                        document.getElementById('confirm_password').focus();
                        return;
                    }
                    if (!expertise) {
                        showError('Please select your area of expertise');
                        document.getElementById('expertise').focus();
                        return;
                    }
                }

                currentStep++;
                updateSteps();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        function prevStep() {
            if (currentStep > 1) {
                currentStep--;
                updateSteps();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthBars = document.querySelectorAll('.strength-bar');
        const strengthText = document.querySelector('.strength-text');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            
            strengthBars.forEach((bar, index) => {
                if (index < strength.score) {
                    bar.classList.add('active');
                } else {
                    bar.classList.remove('active');
                }
            });
            
            strengthText.textContent = strength.message;
        });

        function checkPasswordStrength(password) {
            let score = 0;
            let message = 'Weak';

            if (password.length >= 8) score++;
            if (password.length >= 12) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;

            if (score <= 2) message = 'Weak';
            else if (score <= 4) message = 'Medium';
            else message = 'Strong';

            return { score: Math.min(score, 4), message };
        }

        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = event.currentTarget;
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Error handling
        const errorContainer = document.getElementById('error-container');
        const errorMessage = document.getElementById('error-message');

        function hideError() {
            errorContainer.classList.remove('show');
        }

        function showError(message) {
            errorMessage.textContent = message;
            errorContainer.classList.add('show');
            
            setTimeout(() => {
                errorContainer.classList.remove('show');
            }, 5000);
        }

        // Form submission
        const form = document.getElementById('signup-form');
        const signupBtn = document.getElementById('submit-btn');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            hideError();

            // Final validation
            if (!document.getElementById('terms').checked) {
                showError('Please accept the Terms of Service and Privacy Policy');
                return;
            }

            signupBtn.disabled = true;
            signupBtn.classList.add('loading');

            try {
                const formData = new FormData();
                formData.append('first_name', document.getElementById('first_name').value.trim());
                formData.append('last_name', document.getElementById('last_name').value.trim());
                formData.append('email', document.getElementById('email').value.trim());
                formData.append('password', document.getElementById('password').value);
                formData.append('confirm_password', document.getElementById('confirm_password').value);
                formData.append('expertise', document.getElementById('expertise').value);
                formData.append('terms', document.getElementById('terms').checked ? '1' : '0');
                formData.append('newsletter', document.getElementById('newsletter').checked ? '1' : '0');
                formData.append('role', document.getElementById('role').value);

                const response = await fetch('../api/auth/register.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Success animation
                    signupBtn.classList.remove('loading');
                    signupBtn.innerHTML = '<i class="fas fa-check"></i> Account Created!';
                    signupBtn.classList.add('success-animation');
                    const redirectUrl = data.redirect || '../user/dashboard.php';
                    setTimeout(() => {
                        window.location.href = redirectUrl;
                    }, 1000);
                } else {
                    showError(data.message || 'Registration failed. Please try again.');
                    signupBtn.disabled = false;
                    signupBtn.classList.remove('loading');
                }
            } catch (error) {
                showError('Connection error. Please try again later.');
                console.error('Error:', error);
                signupBtn.disabled = false;
                signupBtn.classList.remove('loading');
            }
        });

        // Input focus effects
        const inputs = document.querySelectorAll('.input-wrapper input, .input-wrapper select');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                const icon = input.parentElement.querySelector('i:first-child');
                if (icon) icon.style.color = '#667eea';
            });
            
            input.addEventListener('blur', () => {
                const icon = input.parentElement.querySelector('i:first-child');
                if (icon && !input.value) {
                    icon.style.color = '#999';
                }
            });
        });

        // Initialize
        updateSteps();
    </script>
</body>
</html>