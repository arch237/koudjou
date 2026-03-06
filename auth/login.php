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
    <title>Welcome Back • Koudjou</title>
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

        .gradient-bg::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.05"><path d="M10,10 L90,10 L90,90 L10,90 Z" fill="none" stroke="white" stroke-width="1"/><circle cx="50" cy="50" r="5" fill="white"/></svg>');
            background-size: 50px 50px;
            animation: float 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes float {
            0% { transform: translateY(0) translateX(0); }
            25% { transform: translateY(-20px) translateX(20px); }
            50% { transform: translateY(0) translateX(40px); }
            75% { transform: translateY(20px) translateX(20px); }
            100% { transform: translateY(0) translateX(0); }
        }

        .floating-shapes {
            position: fixed;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .shape {
            position: absolute;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            animation: float-shape 15s infinite;
        }

        .shape:nth-child(1) {
            width: 300px;
            height: 300px;
            top: -150px;
            left: -150px;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 200px;
            height: 200px;
            bottom: -100px;
            right: -100px;
            animation-delay: 5s;
        }

        .shape:nth-child(3) {
            width: 150px;
            height: 150px;
            bottom: 50%;
            right: 10%;
            animation-delay: 2s;
        }

        @keyframes float-shape {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
        }

        /* Main Container */
        .login-wrapper {
            width: 100%;
            max-width: 1300px;
            padding: 20px;
            position: relative;
            z-index: 10;
        }

        .login-container {
            display: flex;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slide-up 0.8s ease-out;
            transform-origin: center;
        }

        @keyframes slide-up {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Left Side - Branding */
        .brand-section {
            flex: 1;
            background: linear-gradient(145deg, #667eea, #764ba2);
            padding: 60px 50px;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .brand-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at top right, rgba(255,255,255,0.3) 0%, transparent 60%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .brand-content {
            position: relative;
            z-index: 2;
        }

        .brand-icon {
            font-size: 4rem;
            margin-bottom: 30px;
            animation: bounce 2s ease-in-out infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .brand-section h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 15px;
            letter-spacing: -1px;
            line-height: 1.2;
            animation: fade-in-right 0.8s ease-out 0.2s both;
        }

        .brand-section h1 span {
            background: linear-gradient(135deg, #fff, #e0e0ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        .brand-tagline {
            font-size: 1.2rem;
            opacity: 0.95;
            margin-bottom: 40px;
            line-height: 1.6;
            max-width: 400px;
            animation: fade-in-right 0.8s ease-out 0.3s both;
        }

        .feature-list {
            display: flex;
            flex-direction: column;
            gap: 25px;
            margin-bottom: 40px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transform: translateX(0);
            transition: all 0.3s ease;
            animation: slide-in-left 0.8s ease-out both;
        }

        .feature-item:hover {
            transform: translateX(10px);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .feature-item:nth-child(1) { animation-delay: 0.4s; }
        .feature-item:nth-child(2) { animation-delay: 0.5s; }
        .feature-item:nth-child(3) { animation-delay: 0.6s; }
        .feature-item:nth-child(4) { animation-delay: 0.7s; }

        .feature-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }

        .feature-item:hover .feature-icon {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1) rotate(5deg);
        }

        .feature-text h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .feature-text p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .stats {
            display: flex;
            gap: 30px;
            margin-top: 20px;
            animation: fade-in-up 0.8s ease-out 0.8s both;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        @keyframes fade-in-right {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slide-in-left {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fade-in-up {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Right Side - Form */
        .form-section {
            flex: 1;
            padding: 60px 50px;
            background: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header {
            margin-bottom: 40px;
            animation: fade-in 0.8s ease-out 0.2s both;
        }

        @keyframes fade-in {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .form-header h2 {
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

        /* Error Message */
        .error-container {
            background: #fee;
            border-left: 4px solid #f44;
            border-radius: 10px;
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

        .error-container i {
            color: #f44;
            font-size: 1.2rem;
        }

        .error-container span {
            color: #c33;
            font-size: 0.95rem;
            font-weight: 500;
            flex: 1;
        }

        .error-container .close-error {
            color: #c33;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s;
        }

        .error-container .close-error:hover {
            opacity: 1;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Form */
        .login-form {
            animation: fade-in 0.8s ease-out 0.3s both;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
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

        .input-wrapper input {
            width: 100%;
            padding: 15px 20px 15px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 14px;
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            background: #fafafa;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .input-wrapper input:focus + i {
            color: #667eea;
            transform: scale(1.1);
        }

        .input-wrapper input::placeholder {
            color: #aaa;
            font-weight: 300;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            color: #999;
            cursor: pointer;
            transition: all 0.3s;
            z-index: 10;
        }

        .toggle-password:hover {
            color: #667eea;
        }

        /* Form Options */
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 0.95rem;
            cursor: pointer;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
            cursor: pointer;
        }

        .forgot-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .forgot-link:hover {
            color: #764ba2;
            gap: 8px;
        }

        .forgot-link i {
            font-size: 0.9rem;
        }

        /* Login Button */
        .login-btn {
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

        .login-btn::before {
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

        .login-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .login-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.3);
        }

        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .login-btn i {
            font-size: 1.1rem;
            transition: transform 0.3s;
        }

        .login-btn:hover:not(:disabled) i {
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

        .login-btn.loading .btn-text {
            display: none;
        }

        .login-btn.loading .btn-loader {
            display: inline-block;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Divider */
        .divider {
            text-align: center;
            margin: 30px 0;
            position: relative;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: calc(50% - 70px);
            height: 1px;
            background: #e0e0e0;
        }

        .divider::before {
            left: 0;
        }

        .divider::after {
            right: 0;
        }

        .divider span {
            background: white;
            padding: 0 20px;
            color: #999;
            font-size: 0.9rem;
            position: relative;
            z-index: 2;
        }

        /* Social Login */
        .social-login {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }

        .social-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            background: white;
            color: #666;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .social-btn:hover {
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.15);
        }

        .social-btn i {
            font-size: 1.2rem;
        }

        .social-btn.google:hover i {
            color: #DB4437;
        }

        .social-btn.github:hover i {
            color: #333;
        }

        /* Signup Link */
        .signup-link {
            text-align: center;
            color: #666;
            font-size: 0.95rem;
        }

        .signup-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .signup-link a:hover {
            color: #764ba2;
            gap: 8px;
        }

        .signup-link a i {
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .login-container {
                flex-direction: column;
            }

            .brand-section {
                padding: 40px;
            }

            .form-section {
                padding: 40px;
            }

            .brand-section h1 {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 768px) {
            .login-wrapper {
                padding: 10px;
            }

            .login-container {
                border-radius: 20px;
            }

            .brand-section {
                padding: 30px 20px;
            }

            .form-section {
                padding: 30px 20px;
            }

            .form-header h2 {
                font-size: 2rem;
            }

            .feature-list {
                gap: 15px;
            }

            .feature-item {
                padding: 12px 15px;
            }

            .stats {
                flex-wrap: wrap;
                gap: 20px;
            }

            .social-login {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .brand-section h1 {
                font-size: 2rem;
            }

            .form-options {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="gradient-bg"></div>
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="login-wrapper">
        <div class="login-container">
            <!-- Left Side - Branding -->
            <div class="brand-section">
                <div class="brand-content">
                    <div class="brand-icon">
                        <i class="fas fa-brain"></i>
                    </div>
                    <h1>
                        <span>Koudjou</span>
                    </h1>
                    <p class="brand-tagline">
                        Where knowledge meets innovation. Join a global community of researchers and learners.
                    </p>

                    <div class="feature-list">
                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fas fa-share-alt"></i>
                            </div>
                            <div class="feature-text">
                                <h3>Share Research</h3>
                                <p>Publish and discover cutting-edge research</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="feature-text">
                                <h3>Interactive Learning</h3>
                                <p>Take quizzes and test your knowledge</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div class="feature-text">
                                <h3>Expert Discussions</h3>
                                <p>Connect with field experts worldwide</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div class="feature-text">
                                <h3>Achievements</h3>
                                <p>Earn recognition for your contributions</p>
                            </div>
                        </div>
                    </div>

                    <div class="stats">
                        <div class="stat-item">
                            <span class="stat-number">50K+</span>
                            <span class="stat-label">Researchers</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">10K+</span>
                            <span class="stat-label">Papers</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">100+</span>
                            <span class="stat-label">Countries</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side - Form -->
            <div class="form-section">
                <div class="form-header">
                    <h2>Welcome Back</h2>
                    <p>
                        <i class="fas fa-lock"></i>
                        Sign in to continue your journey
                    </p>
                </div>

                <!-- Error Message -->
                <div class="error-container" id="error-container">
                    <i class="fas fa-exclamation-circle"></i>
                    <span id="error-message"></span>
                    <i class="fas fa-times close-error" onclick="hideError()"></i>
                </div>

                <!-- Login Form -->
                <form class="login-form" id="login-form">
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope" style="margin-right: 8px; color: #667eea;"></i>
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

                    <div class="form-group">
                        <label for="password">
                            <i class="fas fa-key" style="margin-right: 8px; color: #667eea;"></i>
                            Password
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Enter your password" 
                                required
                                autocomplete="current-password"
                            >
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('password')"></i>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember" id="remember">
                            <span>Remember me</span>
                        </label>
                        <a href="#forgot" class="forgot-link">
                            <span>Forgot password?</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <button type="submit" class="login-btn" id="login-btn">
                        <span class="btn-text">Sign In</span>
                        <span class="btn-loader"></span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="divider">
                    <span>OR CONTINUE WITH</span>
                </div>

                <div class="social-login">
                    <button class="social-btn google">
                        <i class="fab fa-google"></i>
                        Google
                    </button>
                    <button class="social-btn github">
                        <i class="fab fa-github"></i>
                        GitHub
                    </button>
                </div>

                <p class="signup-link">
                    Don't have an account? 
                    <a href="register.php">
                        <span>Create account</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </p>

                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0; text-align: center;">
                    <p style="font-size: 0.9rem; color: #666; margin-bottom: 10px;">Need test credentials?</p>
                    <a href="../credentials.php" style="
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        padding: 10px 16px;
                        background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
                        color: white;
                        text-decoration: none;
                        border-radius: 8px;
                        font-size: 0.9rem;
                        font-weight: 600;
                        transition: all 0.3s ease;
                    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 10px 20px rgba(102,126,234,0.3)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                        <i class="fas fa-key"></i>
                        <span>View Test Credentials</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('login-form');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const loginBtn = document.getElementById('login-btn');
        const errorContainer = document.getElementById('error-container');
        const errorMessage = document.getElementById('error-message');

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

        // Hide error
        function hideError() {
            errorContainer.classList.remove('show');
        }

        // Show error
        function showError(message) {
            errorMessage.textContent = message;
            errorContainer.classList.add('show');
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                errorContainer.classList.remove('show');
            }, 5000);
        }

        // Remove error on input
        emailInput.addEventListener('input', hideError);
        passwordInput.addEventListener('input', hideError);

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            hideError();

            if (!emailInput.value.trim()) {
                showError('Please enter your email address');
                emailInput.focus();
                return;
            }

            if (!passwordInput.value) {
                showError('Please enter your password');
                passwordInput.focus();
                return;
            }

            loginBtn.disabled = true;
            loginBtn.classList.add('loading');

            try {
                const formData = new FormData();
                formData.append('email', emailInput.value.trim());
                formData.append('password', passwordInput.value);

                const response = await fetch('../api/auth/login.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Success animation
                    loginBtn.innerHTML = '<i class="fas fa-check"></i> Success!';
                    loginBtn.style.background = 'linear-gradient(135deg, #10b981, #059669)';
                    
                    setTimeout(() => {
                        // Use the redirect URL from the API response
                        window.location.href = data.redirect || '../user/dashboard.php';
                    }, 500);
                } else {
                    showError(data.message || 'Login failed. Please check your credentials.');
                    loginBtn.disabled = false;
                    loginBtn.classList.remove('loading');
                }
            } catch (error) {
                showError('Connection error. Please try again later.');
                console.error('Error:', error);
                loginBtn.disabled = false;
                loginBtn.classList.remove('loading');
            }
        });

        // Add floating label effect
        const inputs = document.querySelectorAll('.input-wrapper input');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.querySelector('i:first-child').style.color = '#667eea';
            });
            
            input.addEventListener('blur', () => {
                if (!input.value) {
                    input.parentElement.querySelector('i:first-child').style.color = '#999';
                }
            });
        });
    </script>
</body>
</html>