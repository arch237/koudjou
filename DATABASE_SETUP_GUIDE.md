# Koudjou Platform - Complete Database Setup Guide

## Overview
This guide provides comprehensive instructions for setting up the complete Koudjou Platform database with all tables, relationships, and sample data.

## Quick Start (Recommended)

### Option 1: Using the Web Setup Interface (Easiest)

1. **Start XAMPP**
   - Open XAMPP Control Panel
   - Click "Start" for Apache and MySQL

2. **Access the Setup Page**
   - Open your browser
   - Navigate to: `http://localhost/koudjou-platform/setup_database.php`
   - Click the "Start Database Setup" button
   - Wait for confirmation message

3. **Done!**
   - You'll receive test account credentials
   - The database is now fully configured

### Option 2: Using phpMyAdmin

1. **Open phpMyAdmin**
   - URL: `http://localhost/phpmyadmin/`
   - Login with default credentials (usually no password for root)

2. **Import the SQL File**
   - Click on "Import" tab at the top
   - Select the file: `database/complete_database.sql`
   - Click "Go"
   - Wait for the import to complete

3. **Verify**
   - Check that database `koudjou_platform` was created
   - All 18 tables should appear in the left sidebar

### Option 3: Using Command Line

```bash
# Navigate to the project directory
cd C:\xampp\htdocs\koudjou-platform

# Import the database
mysql -u root -p < database/complete_database.sql

# Enter password when prompted (press Enter for no password)
```

## Database Structure

### Core Tables

#### 1. **users** - User Accounts & Profiles
- Stores user information, credentials, and profile data
- Columns: id, first_name, last_name, email, password, phone, bio, expertise, country, city, role, status, etc.
- Roles: user, admin, moderator
- Statuses: active, inactive, suspended, banned

#### 2. **papers** - Research Papers/Articles
- Academic papers uploaded by users
- Columns: id, user_id, title, description, content, category, tags, file_path, status, visibility, views_count, likes_count, comments_count, etc.
- Status: draft, published, archived
- Visibility: public, private, restricted

#### 3. **quizzes** - Quiz Management
- Quiz definitions and metadata
- Columns: id, user_id, title, description, category, difficulty, duration, total_questions, passing_score, is_public, status

#### 4. **quiz_questions** - Quiz Questions
- Individual questions within quizzes
- Columns: id, quiz_id, question_text, question_type, points, order_num, correct_answer
- Question types: multiple_choice, true_false, short_answer, essay

#### 5. **quiz_options** - Answer Options
- Multiple choice or true/false options
- Columns: id, question_id, option_text, is_correct, order_num

#### 6. **quiz_attempts** - Quiz Results
- User quiz attempt history and scores
- Columns: id, user_id, quiz_id, score, percentage, passed, status, started_at, completed_at
- Status: in_progress, completed, abandoned

#### 7. **quiz_user_answers** - Individual Question Answers
- User's answers to specific questions
- Columns: id, attempt_id, question_id, user_answer, is_correct, points_earned

### Community Tables

#### 8. **forum_discussions** - Forum Topics
- Main discussion threads
- Columns: id, user_id, title, content, category, is_pinned, is_locked, views_count, replies_count

#### 9. **forum_replies** - Discussion Replies
- Replies to forum discussions
- Columns: id, discussion_id, user_id, parent_reply_id, content, is_solution, likes_count

#### 10. **messages** - Private Messages
- Direct messages between users
- Columns: id, sender_id, recipient_id, subject, content, is_read, read_at

### Subscription & Payment Tables

#### 11. **subscription_plans** - Plan Definitions
- Available subscription tiers
- Columns: id, name, description, price, currency, duration, features, status
- Default Plans: Basic (Free), Professional ($9.99), Premium ($19.99), Enterprise ($99.99)

#### 12. **subscriptions** - User Subscriptions
- Active user subscriptions
- Columns: id, user_id, plan_id, status, start_date, end_date, auto_renew, cancelled_at
- Status: active, cancelled, expired, suspended

#### 13. **payments** - Payment Records
- Transaction history
- Columns: id, user_id, subscription_id, amount, currency, payment_method, transaction_id, status, payment_date, notes
- Status: pending, completed, failed, cancelled, refunded

### Engagement Tables

#### 14. **notifications** - User Notifications
- Activity notifications and alerts
- Columns: id, user_id, type, title, content, related_id, related_type, is_read, read_at
- Types: message, like, comment, mention, etc.

#### 15. **likes** - Engagement Tracking
- Like/upvote records
- Columns: id, user_id, target_type, target_id
- Unique constraint: one like per user per target

#### 16. **comments** - Paper Comments
- Comments on papers
- Columns: id, user_id, paper_id, content, likes_count

#### 17. **user_follows** - Social Connections
- User following relationships
- Columns: id, follower_id, following_id
- Unique constraint: prevent duplicate follows

### Achievement & Audit Tables

#### 18. **achievements** - Achievement Definitions
- Available badges and achievements
- Columns: id, name, description, icon, criteria, reward_points
- Default achievements: First Paper, Quiz Master, Community Helper, Expert Contributor, etc.

#### 19. **user_achievements** - User Badges
- Earned achievements per user
- Columns: id, user_id, achievement_id, earned_at
- Unique constraint: one achievement per user

#### 20. **audit_logs** - Activity Logging
- System activity and audit trail
- Columns: id, user_id, action, description, ip_address, user_agent, created_at

## Sample Data Included

### Test Users (5 total)
```
Admin User
  Email: admin@koudjou.local
  Password: admin123
  Role: Admin

John Doe
  Email: john@example.com
  Password: password123
  Role: User
  Expertise: Machine Learning

Jane Smith
  Email: jane@example.com
  Password: password123
  Role: User
  Expertise: Molecular Biology

Dr. Robert Johnson
  Email: robert@example.com
  Password: password123
  Role: Moderator
  Expertise: Theoretical Physics

Sarah Williams
  Email: sarah@example.com
  Password: password123
  Role: User
  Expertise: Economics
```

### Sample Papers (5 total)
- Deep Learning Applications in Medical Imaging
- CRISPR Gene Editing: Recent Advances and Future Prospects
- Quantum Computing: Theory and Practical Implementation
- Artificial Intelligence in Climate Prediction Models
- Economic Impacts of Universal Basic Income

### Sample Quizzes (4 total)
- Machine Learning Fundamentals
- Biology 101: Cell Structure and Function
- Advanced Quantum Mechanics
- Economics: Supply and Demand

### Sample Forum Discussions (4 total)
- Best practices for training deep neural networks
- Question about enzyme kinetics
- Quantum entanglement explained
- Global economic trends in 2024

### Subscription Plans (4 total)
1. **Basic** - Free, limited features
2. **Professional** - $9.99/month
3. **Premium** - $19.99/month
4. **Enterprise** - $99.99/month

### Achievements (8 total)
- First Paper (100 points)
- Quiz Master (250 points)
- Community Helper (150 points)
- Expert Contributor (500 points)
- Discussion Starter (50 points)
- Social Butterfly (75 points)
- Knowledge Keeper (100 points)
- Consistent Learner (300 points)

## Key Features

### Security
- ✅ Password hashing with bcrypt
- ✅ Prepared statements for SQL injection prevention
- ✅ User role-based access control
- ✅ Email verification fields
- ✅ Two-factor authentication support
- ✅ Activity audit logging

### Relationships
- ✅ Foreign keys with cascade delete
- ✅ Proper indexing for performance
- ✅ Unique constraints to prevent duplicates
- ✅ Full-text search indexes on papers and forum discussions

### Data Integrity
- ✅ UTF-8MB4 charset for full Unicode support
- ✅ Soft deletes with deleted_at timestamps
- ✅ Audit trail for all changes
- ✅ Status tracking for all major entities
- ✅ Timestamps for created_at and updated_at

## Database Configuration

The database is configured with:
- **Host:** localhost
- **Port:** 3306
- **User:** root
- **Password:** (empty)
- **Database:** koudjou_platform
- **Charset:** utf8mb4
- **Collation:** utf8mb4_unicode_ci

If your MySQL setup is different, edit: `config/database.php`

## Troubleshooting

### Database Connection Failed
- Ensure MySQL is running in XAMPP Control Panel
- Check credentials in `config/database.php`
- Verify database exists: `SHOW DATABASES;`

### Tables Not Created
- Check file permissions for `database/complete_database.sql`
- Ensure SQL file is not corrupted
- Try importing manually via phpMyAdmin

### Passwords Not Working
- Default password hash is for "admin123" and "password123"
- Use these exact passwords to login
- To set custom passwords, update the user records in phpMyAdmin

### Foreign Key Errors
- Ensure InnoDB storage engine is enabled
- Check that referenced tables exist
- Verify field types match (INT to INT)

### Performance Issues
- Run `ANALYZE TABLE` on frequently queried tables
- Check indexes with `SHOW INDEX FROM table_name`
- Monitor slow queries in MySQL logs

## Next Steps

1. **Login to the Platform**
   - Navigate to: `http://localhost/koudjou-platform/auth/login.php`
   - Use one of the test accounts above

2. **Explore Admin Panel**
   - Login as admin@koudjou.local
   - Access: `http://localhost/koudjou-platform/admin/`

3. **Customize Settings**
   - Edit `config/database.php` for custom configuration
   - Update `APP_URL` if hosting on different domain

4. **Create Your Content**
   - Upload papers
   - Create quizzes
   - Start forum discussions
   - Invite other users

## Maintenance

### Regular Backups
```bash
# Backup database
mysqldump -u root koudjou_platform > backup_$(date +%Y%m%d).sql

# Restore database
mysql -u root koudjou_platform < backup_20240304.sql
```

### Optimize Tables
```sql
-- Run in phpMyAdmin SQL tab
OPTIMIZE TABLE users;
OPTIMIZE TABLE papers;
OPTIMIZE TABLE quizzes;
-- ... etc for other tables
```

### Check Database Health
```sql
-- Check for errors
CHECK TABLE users;
CHECK TABLE papers;
-- ... etc
```

## Support

For issues or questions:
1. Check the logs in `logs/` folder
2. Review database error messages
3. Check `config/database.php` configuration
4. Consult MySQL documentation

## Additional Resources

- **Database Files Location:** `/database/`
- **Schema File:** `/database/complete_database.sql`
- **Config File:** `/config/database.php`
- **Setup Script:** `/setup_database.php`
- **phpMyAdmin:** http://localhost/phpmyadmin/

---

**Database Last Updated:** March 4, 2026
**Koudjou Platform v1.0**
