<?php
session_start();

// If user is already logged in, redirect to dashboard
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
    <title>Sign Up - Koudjou Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .signup-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            padding: 40px;
        }

        .signup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .signup-header h1 {
            font-size: 2em;
            color: #333;
            margin-bottom: 10px;
        }

        .signup-header p {
            color: #666;
            font-size: 0.95em;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.95em;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95em;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .error-message {
            background-color: #fee;
            border-left: 4px solid #f44;
            color: #c33;
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9em;
            display: none;
        }

        .error-message.show {
            display: block;
        }

        .checkbox {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 20px;
            color: #666;
            font-size: 0.9em;
        }

        .checkbox input {
            width: auto;
            margin-top: 4px;
            cursor: pointer;
        }

        .checkbox a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .checkbox a:hover {
            text-decoration: underline;
        }

        .btn-signup {
            width: 100%;
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .btn-signup:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-signup:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .login-link {
            text-align: center;
            color: #666;
            font-size: 0.95em;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .password-hint {
            font-size: 0.85em;
            color: #999;
            margin-top: 5px;
        }

        @media (max-width: 600px) {
            .signup-container {
                padding: 30px 20px;
            }

            .signup-header h1 {
                font-size: 1.5em;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="signup-header">
            <h1>Join Koudjou</h1>
            <p>Create your account and start sharing knowledge</p>
        </div>

        <div class="error-message" id="error-message"></div>

        <form id="signup-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input 
                        type="text" 
                        id="first_name" 
                        name="first_name" 
                        placeholder="John" 
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input 
                        type="text" 
                        id="last_name" 
                        name="last_name" 
                        placeholder="Doe" 
                        required
                    >
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label for="email">Email Address</label>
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

            <div class="form-row full">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="At least 8 characters" 
                        required
                        autocomplete="new-password"
                    >
                    <div class="password-hint">Must be at least 8 characters long</div>
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        placeholder="Confirm your password" 
                        required
                        autocomplete="new-password"
                    >
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label for="expertise">Area of Expertise</label>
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

            <label class="checkbox">
                <input type="checkbox" name="terms" id="terms" required>
                <span>I agree to the <a href="#terms">Terms of Service</a> and <a href="#privacy">Privacy Policy</a></span>
            </label>

            <button type="submit" class="btn-signup" id="signup-btn">Create Account</button>

            <div class="login-link">
                Already have an account? <a href="login_new.php">Sign in here</a>
            </div>
        </form>
    </div>

    <script>
        const form = document.getElementById('signup-form');
        const signupBtn = document.getElementById('signup-btn');
        const errorDiv = document.getElementById('error-message');
        const inputs = form.querySelectorAll('input, select');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            errorDiv.classList.remove('show');

            // Validation
            const firstName = document.getElementById('first_name').value.trim();
            const lastName = document.getElementById('last_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const expertise = document.getElementById('expertise').value;
            const termsChecked = document.getElementById('terms').checked;

            if (!firstName) {
                showError('Please enter your first name');
                return;
            }

            if (!lastName) {
                showError('Please enter your last name');
                return;
            }

            if (!email || !email.includes('@')) {
                showError('Please enter a valid email address');
                return;
            }

            if (password.length < 8) {
                showError('Password must be at least 8 characters long');
                return;
            }

            if (password !== confirmPassword) {
                showError('Passwords do not match');
                return;
            }

            if (!expertise) {
                showError('Please select your area of expertise');
                return;
            }

            if (!termsChecked) {
                showError('Please accept the Terms of Service and Privacy Policy');
                return;
            }

            signupBtn.disabled = true;
            signupBtn.textContent = 'Creating account...';

            try {
                const formData = new FormData();
                formData.append('first_name', firstName);
                formData.append('last_name', lastName);
                formData.append('email', email);
                formData.append('password', password);
                formData.append('confirm_password', confirmPassword);
                formData.append('expertise', expertise);

                const response = await fetch('../api/auth/register.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    signupBtn.textContent = 'Redirecting...';
                    window.location.href = '../user/dashboard.php';
                } else {
                    showError(data.message || 'Registration failed. Please try again.');
                    signupBtn.disabled = false;
                    signupBtn.textContent = 'Create Account';
                }
            } catch (error) {
                showError('An error occurred. Please try again later.');
                console.error('Error:', error);
                signupBtn.disabled = false;
                signupBtn.textContent = 'Create Account';
            }
        });

        function showError(message) {
            errorDiv.textContent = message;
            errorDiv.classList.add('show');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Remove error on input
        inputs.forEach(input => {
            input.addEventListener('input', () => {
                if (errorDiv.classList.contains('show')) {
                    errorDiv.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>
