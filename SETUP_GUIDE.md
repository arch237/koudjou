# Koudjou Platform - Setup Guide

## Prerequisites
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4+
- MySQL 5.7+

## Installation Steps

### 1. Database Setup

1. Open XAMPP Control Panel and start Apache and MySQL
2. Open phpMyAdmin: http://localhost/phpmyadmin
3. Create a new database (optional - the schema will create it)
4. Import the database schema:
   - Copy the SQL from `database/schema.sql`
   - Paste into phpMyAdmin SQL tab
   - Click "Go"

### 2. Configuration

The database configuration is already set in `config/database.php`:
- Host: localhost
- User: root
- Password: (empty)
- Database: koudjou_platform
- Port: 3306

If your MySQL has a different setup, edit `config/database.php`

### 3. Project Structure

```
koudjou-platform/
├── admin/                  # Admin pages
├── api/                   # API endpoints
│   ├── auth/              # Authentication APIs
│   ├── papers/            # Papers APIs
│   ├── quizzes/           # Quizzes APIs
│   ├── forum/             # Forum APIs
│   └── messages/          # Messages APIs
├── assets/                # Static files
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript
│   ├── images/            # Images
│   └── fonts/             # Fonts
├── auth/                  # Authentication pages
├── config/                # Configuration
├── database/              # Database files
├── functions/             # Business logic functions
│   ├── auth.php
│   ├── papers.php
│   ├── quizzes.php
│   ├── forum.php
│   └── messages.php
├── includes/              # Reusable includes
├── logs/                  # Application logs
├── tests/                 # Test files
├── uploads/               # User uploads
├── user/                  # User pages
└── vendor/                # Third-party libraries
```

## Features Implemented

### Authentication
- ✅ User registration with email validation
- ✅ Secure login with session management
- ✅ Password hashing (BCrypt)
- ✅ Session timeout protection
- ✅ Activity logging

### Papers Management
- ✅ Create, read, update, delete papers
- ✅ File uploads
- ✅ Public/private visibility
- ✅ Like/unlike functionality
- ✅ View counting
- ✅ Search and filtering

### Quizzes
- ✅ Quiz creation and management
- ✅ Multiple question types
- ✅ Quiz attempts tracking
- ✅ Score calculation
- ✅ Passing score validation
- ✅ Achievement tracking

### Forum
- ✅ Create discussions
- ✅ Reply to discussions
- ✅ Like replies
- ✅ Mark solutions
- ✅ Search and filtering
- ✅ Nested replies

### Messages
- ✅ Send private messages
- ✅ Conversation history
- ✅ Unread message tracking
- ✅ Notifications
- ✅ Message search
- ✅ Soft delete

### Database Tables
1. **users** - User accounts and profiles
2. **papers** - Research papers
3. **quizzes** - Quiz management
4. **quiz_questions** - Quiz questions
5. **quiz_options** - Answer options
6. **quiz_attempts** - Quiz results
7. **forum_discussions** - Forum topics
8. **forum_replies** - Discussion replies
9. **messages** - Private messages
10. **notifications** - User notifications
11. **likes** - Likes tracking
12. **comments** - Paper comments
13. **subscriptions** - User subscriptions
14. **payments** - Payment records
15. **user_follows** - User following
16. **achievements** - Achievement badges
17. **user_achievements** - User badges
18. **audit_logs** - Activity logging

## API Endpoints

### Authentication
- `POST /api/auth/login.php` - User login
- `POST /api/auth/register.php` - User registration

### Papers
- `GET /api/papers/index.php?action=list` - Get user papers
- `GET /api/papers/index.php?action=public` - Get public papers
- `GET /api/papers/index.php?action=get&id=1` - Get paper details
- `POST /api/papers/index.php?action=create` - Create paper
- `PUT /api/papers/index.php?id=1` - Update paper
- `DELETE /api/papers/index.php?id=1` - Delete paper
- `POST /api/papers/index.php?action=like` - Like paper
- `POST /api/papers/index.php?action=unlike` - Unlike paper

### Quizzes
- `GET /api/quizzes/index.php?action=get&id=1` - Get quiz
- `GET /api/quizzes/index.php?action=results` - Get user results
- `POST /api/quizzes/index.php?action=create` - Create quiz
- `POST /api/quizzes/index.php?action=add_question` - Add question
- `POST /api/quizzes/index.php?action=start` - Start attempt
- `POST /api/quizzes/index.php?action=submit` - Submit answers

### Forum
- `GET /api/forum/index.php?action=list` - Get discussions
- `GET /api/forum/index.php?action=get&id=1` - Get discussion with replies
- `POST /api/forum/index.php?action=create` - Create discussion
- `POST /api/forum/index.php?action=reply` - Add reply
- `POST /api/forum/index.php?action=like` - Like reply
- `POST /api/forum/index.php?action=mark_solution` - Mark as solution
- `DELETE /api/forum/index.php?action=delete&id=1` - Delete discussion

### Messages
- `GET /api/messages/index.php?action=conversations` - Get conversations
- `GET /api/messages/index.php?action=get_conversation&user_id=1` - Get messages
- `GET /api/messages/index.php?action=unread_count` - Unread count
- `GET /api/messages/index.php?action=notifications` - Get notifications
- `GET /api/messages/index.php?action=search&q=text` - Search messages
- `POST /api/messages/index.php?action=send` - Send message
- `DELETE /api/messages/index.php?action=delete&id=1` - Delete message

## Running the Application

1. Start XAMPP (Apache + MySQL)
2. Navigate to: `http://localhost/koudjou-platform/auth/login.php`
3. Create an account or login
4. Explore the platform!

## Test Credentials (after running schema.sql)

Currently no demo users are pre-loaded. Register a new account to test.

## Security Features

- ✅ Prepared statements to prevent SQL injection
- ✅ Password hashing with BCrypt
- ✅ Session management
- ✅ CSRF protection ready (add tokens as needed)
- ✅ Activity logging
- ✅ User authentication checks
- ✅ Role-based access control

## Next Steps

1. Implement payment processing (Stripe/PayPal)
2. Add email notifications
3. Implement file encryption for uploads
4. Add rate limiting
5. Implement caching
6. Add advanced search
7. Implement real-time notifications
8. Add user reputation system
9. Create admin dashboard
10. Add API documentation

## Troubleshooting

**Database Connection Failed**
- Ensure MySQL is running in XAMPP
- Check database credentials in `config/database.php`
- Verify database exists

**Pages showing blank**
- Enable error reporting in `config/database.php`
- Check PHP logs in XAMPP

**Uploads not working**
- Ensure `uploads/` folder exists and has write permissions
- Check file size limits in `php.ini`

## Support

For issues or questions, check the database logs in `logs/` folder.
