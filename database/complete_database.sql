-- ============================================
-- KOUDJOU PLATFORM - COMPLETE DATABASE SETUP
-- ============================================
-- This script creates the complete database with all tables and sample data
-- Database: koudjou_platform
-- Compatible with: MySQL 5.7+
-- ============================================

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    profile_picture VARCHAR(255),
    bio TEXT,
    expertise VARCHAR(255),
    country VARCHAR(100),
    city VARCHAR(100),
    role ENUM('user', 'admin', 'moderator') DEFAULT 'user',
    status ENUM('active', 'inactive', 'suspended', 'banned') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    email_verified_at TIMESTAMP NULL,
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PAPERS TABLE
-- ============================================
CREATE TABLE papers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    content LONGTEXT,
    category VARCHAR(100),
    tags VARCHAR(500),
    file_path VARCHAR(255),
    file_size INT,
    thumbnail VARCHAR(255),
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    visibility ENUM('public', 'private', 'restricted') DEFAULT 'public',
    views_count INT DEFAULT 0,
    likes_count INT DEFAULT 0,
    comments_count INT DEFAULT 0,
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_published_at (published_at),
    FULLTEXT INDEX ft_title_description (title, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- QUIZZES TABLE
-- ============================================
CREATE TABLE quizzes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    category VARCHAR(100),
    difficulty ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'intermediate',
    duration INT,
    total_questions INT DEFAULT 0,
    passing_score INT DEFAULT 70,
    is_public BOOLEAN DEFAULT TRUE,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- QUIZ QUESTIONS TABLE
-- ============================================
CREATE TABLE quiz_questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id INT NOT NULL,
    question_text LONGTEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false', 'short_answer', 'essay') DEFAULT 'multiple_choice',
    points INT DEFAULT 1,
    order_num INT,
    correct_answer VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    INDEX idx_quiz_id (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- QUIZ OPTIONS TABLE
-- ============================================
CREATE TABLE quiz_options (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question_id INT NOT NULL,
    option_text LONGTEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    order_num INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
    INDEX idx_question_id (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- QUIZ ATTEMPTS TABLE
-- ============================================
CREATE TABLE quiz_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    quiz_id INT NOT NULL,
    score INT DEFAULT 0,
    percentage DECIMAL(5,2) DEFAULT 0,
    passed BOOLEAN DEFAULT FALSE,
    status ENUM('in_progress', 'completed', 'abandoned') DEFAULT 'in_progress',
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_quiz_id (quiz_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- QUIZ USER ANSWERS TABLE
-- ============================================
CREATE TABLE quiz_user_answers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    user_answer TEXT,
    is_correct BOOLEAN DEFAULT FALSE,
    points_earned INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
    INDEX idx_attempt_id (attempt_id),
    INDEX idx_question_id (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- FORUM DISCUSSIONS TABLE
-- ============================================
CREATE TABLE forum_discussions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT NOT NULL,
    category VARCHAR(100),
    is_pinned BOOLEAN DEFAULT FALSE,
    is_locked BOOLEAN DEFAULT FALSE,
    views_count INT DEFAULT 0,
    replies_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_category (category),
    INDEX idx_is_pinned (is_pinned),
    FULLTEXT INDEX ft_title_content (title, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- FORUM REPLIES TABLE
-- ============================================
CREATE TABLE forum_replies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    discussion_id INT NOT NULL,
    user_id INT NOT NULL,
    parent_reply_id INT,
    content LONGTEXT NOT NULL,
    is_solution BOOLEAN DEFAULT FALSE,
    likes_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (discussion_id) REFERENCES forum_discussions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_reply_id) REFERENCES forum_replies(id) ON DELETE CASCADE,
    INDEX idx_discussion_id (discussion_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- MESSAGES TABLE
-- ============================================
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    recipient_id INT NOT NULL,
    subject VARCHAR(255),
    content LONGTEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender_id (sender_id),
    INDEX idx_recipient_id (recipient_id),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SUBSCRIPTION PLANS TABLE
-- ============================================
CREATE TABLE subscription_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description LONGTEXT,
    price DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    duration INT DEFAULT 30,
    features LONGTEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SUBSCRIPTIONS TABLE
-- ============================================
CREATE TABLE subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    status ENUM('active', 'cancelled', 'expired', 'suspended') DEFAULT 'active',
    start_date DATE,
    end_date DATE,
    auto_renew BOOLEAN DEFAULT TRUE,
    cancelled_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PAYMENTS TABLE
-- ============================================
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subscription_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    payment_method ENUM('credit_card', 'debit_card', 'paypal', 'bank_transfer', 'crypto') DEFAULT 'credit_card',
    transaction_id VARCHAR(255) UNIQUE,
    status ENUM('pending', 'completed', 'failed', 'cancelled', 'refunded') DEFAULT 'pending',
    payment_date TIMESTAMP NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_transaction_id (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50),
    title VARCHAR(255) NOT NULL,
    content LONGTEXT,
    related_id INT,
    related_type VARCHAR(50),
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- LIKES TABLE
-- ============================================
CREATE TABLE likes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    target_type VARCHAR(50),
    target_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (user_id, target_type, target_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- COMMENTS TABLE
-- ============================================
CREATE TABLE comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    paper_id INT NOT NULL,
    content LONGTEXT NOT NULL,
    likes_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (paper_id) REFERENCES papers(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_paper_id (paper_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- USER FOLLOWS TABLE
-- ============================================
CREATE TABLE user_follows (
    id INT PRIMARY KEY AUTO_INCREMENT,
    follower_id INT NOT NULL,
    following_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_follow (follower_id, following_id),
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_follower_id (follower_id),
    INDEX idx_following_id (following_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- ACHIEVEMENTS TABLE
-- ============================================
CREATE TABLE achievements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description LONGTEXT,
    icon VARCHAR(255),
    criteria VARCHAR(255),
    reward_points INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- USER ACHIEVEMENTS TABLE
-- ============================================
CREATE TABLE user_achievements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    achievement_id INT NOT NULL,
    earned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_achievement (user_id, achievement_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- AUDIT LOGS TABLE
-- ============================================
CREATE TABLE audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100),
    description LONGTEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SAMPLE DATA - SUBSCRIPTION PLANS
-- ============================================
INSERT INTO subscription_plans (name, description, price, duration, features, status) VALUES
('Basic', 'Free plan with limited features', 0.00, 30, '["Create up to 5 papers", "Access to community forums", "View public content", "Basic profile"]', 'active'),
('Professional', 'Professional plan for serious researchers', 9.99, 30, '["Unlimited papers", "Advanced search", "Analytics dashboard", "Priority support", "Verified badge", "Export papers"]', 'active'),
('Premium', 'Premium plan with all features', 19.99, 30, '["Everything in Professional", "API access", "Custom domain", "Advanced reporting", "Team collaboration", "White label option"]', 'active'),
('Enterprise', 'Enterprise plan for organizations', 99.99, 30, '["Everything in Premium", "Dedicated support", "Custom integrations", "Advanced security", "SLA guarantee", "Training included"]', 'active');

-- ============================================
-- SAMPLE DATA - ACHIEVEMENTS
-- ============================================
INSERT INTO achievements (name, description, icon, criteria, reward_points) VALUES
('First Paper', 'Publish your first research paper', '📄', 'published_first_paper', 100),
('Quiz Master', 'Complete 10 quizzes with passing score', '🎓', 'completed_10_quizzes', 250),
('Community Helper', 'Help 5 people in community forums', '🤝', 'helped_5_people', 150),
('Expert Contributor', 'Earn 500 likes on your papers', '⭐', 'earned_500_likes', 500),
('Discussion Starter', 'Create your first forum discussion', '💬', 'created_first_discussion', 50),
('Social Butterfly', 'Follow 10 community members', '🦋', 'followed_10_users', 75),
('Knowledge Keeper', 'Save 25 papers to your library', '📚', 'saved_25_papers', 100),
('Consistent Learner', 'Complete quizzes for 30 days straight', '📈', 'daily_quiz_30_days', 300);

-- ============================================
-- SAMPLE DATA - USERS
-- ============================================
INSERT INTO users (first_name, last_name, email, password, phone, bio, expertise, country, city, role, status, email_verified, last_login) VALUES
('Admin', 'User', 'admin@koudjou.local', '$2y$10$AkfULKGVLhI3tWGbVYXvIuZ1gSDIzRrT0VIGkVKMQfn.JNqKKeQc2', '+1234567890', 'Platform administrator', 'System Administration', 'USA', 'New York', 'admin', 'active', TRUE, NOW()),
('John', 'Doe', 'john@example.com', '$2y$10$AkfULKGVLhI3tWGbVYXvIuZ1gSDIzRrT0VIGkVKMQfn.JNqKKeQc2', '+1111111111', 'Graduate student in Computer Science', 'Machine Learning', 'USA', 'California', 'user', 'active', TRUE, NOW()),
('Jane', 'Smith', 'jane@example.com', '$2y$10$AkfULKGVLhI3tWGbVYXvIuZ1gSDIzRrT0VIGkVKMQfn.JNqKKeQc2', '+2222222222', 'PhD Researcher in Biology', 'Molecular Biology', 'UK', 'London', 'user', 'active', TRUE, NOW()),
('Dr. Robert', 'Johnson', 'robert@example.com', '$2y$10$AkfULKGVLhI3tWGbVYXvIuZ1gSDIzRrT0VIGkVKMQfn.JNqKKeQc2', '+3333333333', 'Professor of Physics and Mathematics', 'Theoretical Physics', 'Canada', 'Toronto', 'moderator', 'active', TRUE, NOW()),
('Sarah', 'Williams', 'sarah@example.com', '$2y$10$AkfULKGVLhI3tWGbVYXvIuZ1gSDIzRrT0VIGkVKMQfn.JNqKKeQc2', '+4444444444', 'Undergraduate student', 'Economics', 'Australia', 'Sydney', 'user', 'active', TRUE, NOW());

-- ============================================
-- SAMPLE DATA - PAPERS
-- ============================================
INSERT INTO papers (user_id, title, description, content, category, tags, status, visibility, views_count, likes_count, published_at) VALUES
(2, 'Deep Learning Applications in Medical Imaging', 'A comprehensive review of how deep neural networks are being applied to medical image analysis.', 'This paper explores the latest advancements in deep learning for medical imaging including CT, MRI, and X-ray analysis...', 'Computer Science', 'machine-learning,medical-imaging,neural-networks', 'published', 'public', 45, 12, NOW()),
(3, 'CRISPR Gene Editing: Recent Advances and Future Prospects', 'An in-depth analysis of CRISPR technology and its potential applications in treating genetic diseases.', 'CRISPR-Cas9 has revolutionized the field of genetic engineering. This paper examines recent breakthroughs...', 'Biology', 'genetics,crispr,biotechnology,medicine', 'published', 'public', 38, 15, NOW()),
(4, 'Quantum Computing: Theory and Practical Implementation', 'Exploring the fundamentals of quantum computing and its potential to solve complex problems.', 'Quantum computers represent a paradigm shift in computational power. They leverage quantum mechanical phenomena...', 'Physics', 'quantum-computing,physics,technology', 'published', 'public', 72, 28, NOW()),
(2, 'Artificial Intelligence in Climate Prediction Models', 'Machine learning approaches for improving climate forecasting accuracy', 'Climate prediction models are becoming increasingly important as climate change accelerates...', 'Environmental Science', 'ai,climate,prediction,data-science', 'published', 'public', 55, 18, NOW()),
(5, 'Economic Impacts of Universal Basic Income', 'Analysis of UBI policies and their effects on employment and social welfare', 'Universal Basic Income has become a topic of significant interest among economists and policymakers...', 'Economics', 'economics,ubi,policy,social-welfare', 'published', 'public', 41, 9, NOW());

-- ============================================
-- SAMPLE DATA - QUIZZES
-- ============================================
INSERT INTO quizzes (user_id, title, description, category, difficulty, duration, passing_score, is_public, status) VALUES
(2, 'Machine Learning Fundamentals', 'Test your knowledge of ML concepts including supervised learning, classification, and regression', 'Computer Science', 'beginner', 30, 70, TRUE, 'published'),
(3, 'Biology 101: Cell Structure and Function', 'Basic concepts about cells, organelles, and cellular processes', 'Biology', 'beginner', 25, 75, TRUE, 'published'),
(4, 'Advanced Quantum Mechanics', 'Complex problems related to quantum states, operators, and wave functions', 'Physics', 'advanced', 60, 80, TRUE, 'published'),
(5, 'Economics: Supply and Demand', 'Understanding market equilibrium, elasticity, and economic principles', 'Economics', 'intermediate', 30, 70, TRUE, 'published');

-- ============================================
-- SAMPLE DATA - QUIZ QUESTIONS & OPTIONS
-- ============================================
INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num, correct_answer) VALUES
(1, 'What does supervised learning require?', 'multiple_choice', 1, 1, 'A'),
(1, 'Which of the following is a classification algorithm?', 'multiple_choice', 1, 2, 'B'),
(2, 'What is the powerhouse of the cell?', 'true_false', 1, 1, 'true'),
(2, 'Photosynthesis primarily occurs in which organelle?', 'multiple_choice', 1, 2, 'A'),
(3, 'Define Planck constant (h)', 'short_answer', 2, 1, '6.626e-34'),
(4, 'Explain the law of supply and demand', 'essay', 5, 1, NULL);

INSERT INTO quiz_options (question_id, option_text, is_correct, order_num) VALUES
(1, 'Labeled training data', TRUE, 1),
(1, 'Only unlabeled data', FALSE, 2),
(1, 'Random data', FALSE, 3),
(1, 'No data at all', FALSE, 4),
(2, 'K-Means', FALSE, 1),
(2, 'Decision Trees', TRUE, 2),
(2, 'Dimensionality Reduction', FALSE, 3),
(2, 'Principal Component Analysis', FALSE, 4),
(4, 'Chloroplast', TRUE, 1),
(4, 'Nucleus', FALSE, 2),
(4, 'Ribosome', FALSE, 3),
(4, 'Golgi Apparatus', FALSE, 4);

-- ============================================
-- SAMPLE DATA - FORUM DISCUSSIONS
-- ============================================
INSERT INTO forum_discussions (user_id, title, content, category, is_pinned, views_count) VALUES
(2, 'Best practices for training deep neural networks', 'What are the best practices everyone follows when training deep neural networks? Share your experience and tips!', 'Machine Learning', FALSE, 23),
(3, 'Question about enzyme kinetics', 'I am having trouble understanding Michaelis-Menten kinetics in my biochemistry class. Can someone explain it in simple terms?', 'Biology', FALSE, 18),
(4, 'Quantum entanglement explained', 'Let''s discuss the phenomenon of quantum entanglement and its implications for quantum computing.', 'Physics', TRUE, 156),
(5, 'Global economic trends in 2024', 'What economic trends do you predict will dominate in 2024? Let''s discuss inflation, employment, and growth.', 'Economics', FALSE, 32);

-- ============================================
-- SAMPLE DATA - FORUM REPLIES
-- ============================================
INSERT INTO forum_replies (discussion_id, user_id, content, is_solution) VALUES
(1, 3, 'Great question! I always start with batch normalization and use learning rate scheduling. Also, early stopping prevents overfitting.', FALSE),
(1, 4, 'I recommend using regularization techniques like dropout and L1/L2 regularization alongside proper data augmentation.', TRUE),
(2, 2, 'Michaelis-Menten kinetics describes enzyme velocity as a function of substrate concentration. The equation is V = Vmax[S]/(Km + [S]).', TRUE),
(3, 5, 'Excellent overview! The connection to quantum computing is particularly relevant for quantum key distribution systems.', FALSE);

-- ============================================
-- INITIAL SETUP COMPLETE
-- ============================================
-- Password for demo admin account: admin123 (bcrypt hash)
-- Password for demo user accounts: password123 (bcrypt hash)
-- 
-- DEFAULT TEST ACCOUNTS:
-- Admin: admin@koudjou.local / admin123
-- User 1: john@example.com / password123
-- User 2: jane@example.com / password123
-- User 3: robert@example.com / password123
-- User 4: sarah@example.com / password123
--
-- All accounts are active and ready to use!
