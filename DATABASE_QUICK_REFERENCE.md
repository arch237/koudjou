# Koudjou Platform - Database Quick Reference

## 🚀 QUICK SETUP (30 seconds)

### Method 1: Web Interface (Easiest)
```
1. Open: http://localhost/koudjou-platform/setup_database.php
2. Click "Start Database Setup"
3. Done! ✅
```

### Method 2: phpMyAdmin
```
1. Open: http://localhost/phpmyadmin/
2. Click "Import"
3. Select: database/complete_database.sql
4. Click "Go"
5. Done! ✅
```

### Method 3: Command Line
```bash
mysql -u root < database/complete_database.sql
```

---

## 📋 TEST ACCOUNTS

| Type | Email | Password |
|------|-------|----------|
| **Admin** | admin@koudjou.local | admin123 |
| **User** | john@example.com | password123 |
| **User** | jane@example.com | password123 |
| **Moderator** | robert@example.com | password123 |
| **User** | sarah@example.com | password123 |

---

## 🗄️ DATABASE TABLES (18 Total)

### Authentication & Users
- `users` - User accounts and profiles

### Academic Content
- `papers` - Research papers
- `quizzes` - Quiz definitions
- `quiz_questions` - Individual questions
- `quiz_options` - Multiple choice options
- `quiz_attempts` - Quiz results
- `quiz_user_answers` - User answers to questions

### Community
- `forum_discussions` - Forum topics
- `forum_replies` - Discussion replies
- `messages` - Private messages

### Subscriptions & Payments
- `subscription_plans` - Plan definitions
- `subscriptions` - User subscriptions
- `payments` - Transaction records

### Engagement
- `notifications` - User notifications
- `likes` - Like/upvote records
- `comments` - Paper comments
- `user_follows` - Social connections

### Achievements & Audit
- `achievements` - Badge definitions
- `user_achievements` - Earned badges
- `audit_logs` - Activity log

---

## 📊 INCLUDED SAMPLE DATA

### ✅ 5 Users (with different roles)
### ✅ 5 Papers (academic content)
### ✅ 4 Quizzes (with 6 questions and 12 options)
### ✅ 4 Forum Discussions (with 4 replies)
### ✅ 4 Subscription Plans
### ✅ 8 Achievements
### ✅ All relationships and indexes configured

---

## 🔒 DATABASE CREDENTIALS

```
Host:     localhost
Port:     3306
User:     root
Password: (empty)
Database: koudjou_platform
Charset:  utf8mb4
```

**Location:** `config/database.php`

---

## 🔗 IMPORTANT LINKS

| What | URL |
|------|-----|
| Home Page | http://localhost/koudjou-platform/ |
| Setup Page | http://localhost/koudjou-platform/setup_database.php |
| Login | http://localhost/koudjou-platform/auth/login.php |
| Register | http://localhost/koudjou-platform/auth/register.php |
| Admin Panel | http://localhost/koudjou-platform/admin/ |
| Dashboard | http://localhost/koudjou-platform/user/dashboard.php |
| phpMyAdmin | http://localhost/phpmyadmin/ |

---

## 📁 KEY FILES

| File | Purpose |
|------|---------|
| `database/complete_database.sql` | Complete schema with sample data |
| `config/database.php` | Database configuration |
| `setup_database.php` | Web-based setup interface |
| `api/setup-database.php` | Setup API endpoint |
| `DATABASE_SETUP_GUIDE.md` | Detailed setup guide |

---

## ✨ FEATURES

✅ User authentication & roles (User, Admin, Moderator)
✅ Paper/document management with versioning
✅ Quiz creation with multiple question types
✅ Forum discussions and replies
✅ Private messaging system
✅ Subscription & payment handling
✅ Notification system
✅ Achievement & badge system
✅ User following/social features
✅ Full audit logging
✅ Soft delete support
✅ Activity tracking

---

## 🛠️ TROUBLESHOOTING

| Issue | Solution |
|-------|----------|
| Can't connect to MySQL | Start MySQL in XAMPP |
| Tables not created | Check file permissions |
| Login fails | Use exact test account credentials |
| Password incorrect | Admin: admin123, Users: password123 |
| phpMyAdmin error | Restart MySQL service |

---

## 📞 SUPPORT

- Check: `logs/` folder for error messages
- Review: `config/database.php` settings
- Read: `DATABASE_SETUP_GUIDE.md` for details
- Test: Use phpMyAdmin to verify tables

---

## 📝 NOTES

- All test account passwords are plaintext in this guide for reference
- Actual passwords are stored as bcrypt hashes in database
- The database includes all necessary foreign keys and indexes
- Soft deletes are enabled (deleted_at timestamps)
- Full-text search is configured on papers and forums

---

**Koudjou Platform v1.0** | Last Updated: March 4, 2026
