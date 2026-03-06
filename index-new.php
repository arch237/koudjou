<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koudjou - Academic Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/unified.css">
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
            background: #0f0f1a;
            color: #333;
        }

        /* Navigation */
        nav {
            background: rgba(255, 255, 255, 0.98);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-links a {
            color: #666;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .nav-links a:hover {
            color: #667eea;
        }

        /* Hero Section */
        .hero {
            min-height: 90vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="white" opacity="0.1"/><circle cx="80" cy="80" r="2" fill="white" opacity="0.1"/></svg>');
            background-size: 50px 50px;
            animation: bgParallax 20s linear infinite;
        }

        .hero-content {
            text-align: center;
            color: white;
            max-width: 800px;
            position: relative;
            z-index: 2;
            animation: fadeInUp 0.8s ease-out;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.2rem;
            opacity: 0.95;
            margin-bottom: 40px;
            line-height: 1.6;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            animation: slideUp 0.6s ease-out 0.3s both;
        }

        .btn {
            padding: 16px 36px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-primary {
            background: white;
            color: #667eea;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-3px);
        }

        /* Features Section */
        .features {
            padding: 80px 40px;
            background: white;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 60px;
            color: #333;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-card {
            padding: 30px;
            background: #f8f9fa;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease-out;
            border: 1px solid #e0e0e0;
        }

        .feature-card:nth-child(1) { animation-delay: 0.1s; }
        .feature-card:nth-child(2) { animation-delay: 0.2s; }
        .feature-card:nth-child(3) { animation-delay: 0.3s; }
        .feature-card:nth-child(4) { animation-delay: 0.4s; }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(102, 126, 234, 0.1);
            border-color: #667eea;
        }

        .feature-icon {
            font-size: 2.5rem;
            color: #667eea;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        .feature-card h3 {
            font-size: 1.3rem;
            margin-bottom: 12px;
            color: #333;
        }

        .feature-card p {
            color: #666;
            line-height: 1.6;
        }

        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 80px 40px;
            text-align: center;
            color: white;
        }

        .cta h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }

        .cta p {
            font-size: 1.2rem;
            margin-bottom: 40px;
            opacity: 0.95;
        }

        /* Dashboard Cards */
        .dashboard-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 40px;
            background: white;
        }

        .dashboard-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            animation: scaleIn 0.6s ease-out;
            border: 2px solid transparent;
        }

        .dashboard-card:nth-child(1) { animation-delay: 0.1s; }
        .dashboard-card:nth-child(2) { animation-delay: 0.2s; }
        .dashboard-card:nth-child(3) { animation-delay: 0.3s; }
        .dashboard-card:nth-child(4) { animation-delay: 0.4s; }

        .dashboard-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(102, 126, 234, 0.2);
            border-color: #667eea;
        }

        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .dashboard-card h3 {
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .dashboard-card p {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 15px;
        }

        .card-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #667eea;
            font-weight: 600;
        }

        /* Footer */
        footer {
            background: #1a1a2e;
            color: white;
            padding: 40px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.5rem;
            }

            .nav-links {
                gap: 15px;
            }

            .features {
                padding: 40px 20px;
            }

            .dashboard-links {
                grid-template-columns: 1fr;
                padding: 40px 20px;
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            Koudjou
        </div>
        <div class="nav-links">
            <a href="#features">Features</a>
            <a href="credentials.php">Test Accounts</a>
            <a href="auth/login.php">Login</a>
            <a href="auth/register.php" style="color: #667eea; font-weight: 600;">Sign Up</a>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <h1>Welcome to Koudjou</h1>
            <p>A comprehensive academic platform for sharing research, collaborating on projects, and building a global community of scholars.</p>
            <div class="hero-buttons">
                <a href="auth/login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </a>
                <a href="credentials.php" class="btn btn-secondary">
                    <i class="fas fa-key"></i>
                    View Test Credentials
                </a>
                <a href="auth/register.php" class="btn btn-secondary">
                    <i class="fas fa-user-plus"></i>
                    Register
                </a>
            </div>
        </div>
    </section>

    <section id="features" class="features">
        <h2 class="section-title">Platform Features</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-file-alt"></i></div>
                <h3>Research Papers</h3>
                <p>Share and discover academic papers with a global research community</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-quiz"></i></div>
                <h3>Interactive Quizzes</h3>
                <p>Test your knowledge with comprehensive quizzes and assessments</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-comments"></i></div>
                <h3>Discussion Forums</h3>
                <p>Engage in meaningful discussions with peers and experts</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-trophy"></i></div>
                <h3>Achievements</h3>
                <p>Earn badges and recognition for your contributions</p>
            </div>
        </div>
    </section>

    <section class="dashboard-links">
        <a href="credentials.php" class="dashboard-card">
            <div class="card-icon"><i class="fas fa-key"></i></div>
            <h3>Test Credentials</h3>
            <p>View all test account credentials and quick login options</p>
            <span class="card-link">View Credentials <i class="fas fa-arrow-right"></i></span>
        </a>

        <a href="setup_database.php" class="dashboard-card">
            <div class="card-icon"><i class="fas fa-database"></i></div>
            <h3>Database Setup</h3>
            <p>Complete database setup with one click</p>
            <span class="card-link">Setup Database <i class="fas fa-arrow-right"></i></span>
        </a>

        <a href="test_setup.php" class="dashboard-card">
            <div class="card-icon"><i class="fas fa-check-circle"></i></div>
            <h3>Verify Setup</h3>
            <p>Check database status and verify all tables</p>
            <span class="card-link">Verify Setup <i class="fas fa-arrow-right"></i></span>
        </a>

        <a href="auth/login.php" class="dashboard-card">
            <div class="card-icon"><i class="fas fa-sign-in-alt"></i></div>
            <h3>Login</h3>
            <p>Access your account with your credentials</p>
            <span class="card-link">Go to Login <i class="fas fa-arrow-right"></i></span>
        </a>
    </section>

    <section class="cta">
        <h2>Ready to Get Started?</h2>
        <p>Join thousands of researchers and students on Koudjou Platform</p>
        <a href="auth/register.php" class="btn btn-primary" style="color: #667eea;">
            <i class="fas fa-user-plus"></i>
            Create Your Account Today
        </a>
    </section>

    <footer>
        <p>&copy; 2026 Koudjou Platform. All rights reserved.</p>
        <p style="font-size: 0.9rem; opacity: 0.8; margin-top: 10px;">
            <i class="fas fa-database"></i> Database: Setup Complete | 
            <i class="fas fa-check"></i> All Features Enabled | 
            <i class="fas fa-shield-alt"></i> Secure & Ready
        </p>
    </footer>

    <script>
        // Add smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>
