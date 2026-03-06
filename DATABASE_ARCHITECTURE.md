# Koudjou Platform - Complete Database Structure

## Database Architecture Overview

```
╔══════════════════════════════════════════════════════════════════════════════╗
║                     KOUDJOU PLATFORM DATABASE STRUCTURE                      ║
║                           koudjou_platform (MySQL)                           ║
╚══════════════════════════════════════════════════════════════════════════════╝

┌─────────────────────────────────────────────────────────────────────────────┐
│                          AUTHENTICATION & USERS                              │
├─────────────────────────────────────────────────────────────────────────────┤
│  📋 users (user_id, first_name, last_name, email, password, role, status)  │
│     ├─→ ROLES: user, admin, moderator                                       │
│     ├─→ STATUS: active, inactive, suspended, banned                         │
│     └─→ INDEXES: email (unique), status, created_at                         │
│                                                                              │
│  📝 audit_logs (id, user_id, action, description, ip_address, created_at) │
│     └─→ Track all user actions for security                                 │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                         ACADEMIC CONTENT SYSTEM                              │
├─────────────────────────────────────────────────────────────────────────────┤
│  📄 papers (id, user_id→, title, description, content, category, tags)     │
│     ├─→ STATUS: draft, published, archived                                  │
│     ├─→ VISIBILITY: public, private, restricted                             │
│     ├─→ TRACKING: views_count, likes_count, comments_count                  │
│     ├─→ RELATIONS: user_id→users, comments                                  │
│     └─→ FULLTEXT INDEX: title + description                                 │
│                                                                              │
│  💬 comments (id, user_id→, paper_id→, content, likes_count)               │
│     ├─→ RELATIONS: user_id→users, paper_id→papers                           │
│     └─→ CASCADE DELETE: deletes paper → deletes comments                    │
│                                                                              │
│  📊 quizzes (id, user_id→, title, description, category, difficulty)       │
│     ├─→ DIFFICULTY: beginner, intermediate, advanced                        │
│     ├─→ STATUS: draft, published, archived                                  │
│     ├─→ TRACKING: total_questions, passing_score                            │
│     └─→ RELATIONS: user_id→users                                            │
│                                                                              │
│  ❓ quiz_questions (id, quiz_id→, question_text, question_type, points)    │
│     ├─→ TYPE: multiple_choice, true_false, short_answer, essay             │
│     └─→ RELATIONS: quiz_id→quizzes (cascade delete)                         │
│                                                                              │
│  ✓ quiz_options (id, question_id→, option_text, is_correct)                │
│     └─→ RELATIONS: question_id→quiz_questions (cascade delete)              │
│                                                                              │
│  🎯 quiz_attempts (id, user_id→, quiz_id→, score, percentage, status)      │
│     ├─→ STATUS: in_progress, completed, abandoned                           │
│     ├─→ TRACKING: started_at, completed_at, passed (boolean)                │
│     ├─→ RELATIONS: user_id→users, quiz_id→quizzes                           │
│     └─→ INDEX: status (for active quizzes)                                  │
│                                                                              │
│  📌 quiz_user_answers (id, attempt_id→, question_id→, user_answer)         │
│     ├─→ TRACKING: is_correct, points_earned                                 │
│     └─→ RELATIONS: attempt_id→quiz_attempts, question_id→quiz_questions     │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                          COMMUNITY & DISCUSSION                              │
├─────────────────────────────────────────────────────────────────────────────┤
│  🗣️ forum_discussions (id, user_id→, title, content, category)             │
│     ├─→ FLAGS: is_pinned, is_locked                                         │
│     ├─→ TRACKING: views_count, replies_count                                │
│     ├─→ RELATIONS: user_id→users                                            │
│     └─→ FULLTEXT INDEX: title + content                                     │
│                                                                              │
│  💭 forum_replies (id, discussion_id→, user_id→, parent_reply_id→)          │
│     ├─→ THREADING: parent_reply_id for nested replies                       │
│     ├─→ FLAGS: is_solution (solution marked)                                │
│     ├─→ RELATIONS: discussion_id→forum_discussions, user_id→users           │
│     └─→ SELF-RELATION: parent_reply_id→forum_replies (nullable)             │
│                                                                              │
│  ✉️ messages (id, sender_id→, recipient_id→, subject, content)             │
│     ├─→ TRACKING: is_read, read_at                                          │
│     ├─→ RELATIONS: sender_id→users, recipient_id→users                      │
│     └─→ INDEX: recipient_id, is_read (for inbox queries)                    │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                       SUBSCRIPTIONS & PAYMENTS                               │
├─────────────────────────────────────────────────────────────────────────────┤
│  💳 subscription_plans (id, name, description, price, currency, duration)   │
│     ├─→ DEFAULT PLANS: Basic, Professional, Premium, Enterprise             │
│     ├─→ FEATURES: JSON formatted feature list                               │
│     └─→ STATUS: active, inactive                                            │
│                                                                              │
│  🎫 subscriptions (id, user_id→, plan_id→, status, start_date, end_date)   │
│     ├─→ STATUS: active, cancelled, expired, suspended                       │
│     ├─→ AUTO_RENEW: boolean for recurring billing                           │
│     └─→ RELATIONS: user_id→users, plan_id→subscription_plans                │
│                                                                              │
│  💰 payments (id, user_id→, subscription_id→, amount, payment_method)       │
│     ├─→ METHOD: credit_card, debit_card, paypal, bank_transfer, crypto     │
│     ├─→ STATUS: pending, completed, failed, cancelled, refunded             │
│     ├─→ TRACKING: transaction_id (unique), payment_date                     │
│     ├─→ RELATIONS: user_id→users, subscription_id→subscriptions             │
│     └─→ INDEX: transaction_id (unique), status                              │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                      ENGAGEMENT & SOCIAL FEATURES                            │
├─────────────────────────────────────────────────────────────────────────────┤
│  🔔 notifications (id, user_id→, type, title, content, is_read)             │
│     ├─→ TYPE: message, like, comment, mention, achievement, etc.            │
│     ├─→ RELATIONS: user_id→users                                            │
│     ├─→ TRACKING: related_id, related_type, is_read, read_at                │
│     └─→ INDEX: is_read, created_at (for feed queries)                       │
│                                                                              │
│  👍 likes (id, user_id→, target_type, target_id)                            │
│     ├─→ TARGET: paper, comment, reply, etc.                                 │
│     ├─→ UNIQUE: one like per user per target                                │
│     └─→ RELATIONS: user_id→users                                            │
│                                                                              │
│  🤝 user_follows (id, follower_id→, following_id→)                          │
│     ├─→ RELATIONS: follower_id→users, following_id→users                    │
│     ├─→ UNIQUE: prevent duplicate follows                                   │
│     └─→ INDEXES: follower_id, following_id                                  │
└─────────────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────────────┐
│                      ACHIEVEMENTS & GAMIFICATION                             │
├─────────────────────────────────────────────────────────────────────────────┤
│  🏆 achievements (id, name, description, icon, criteria, reward_points)     │
│     ├─→ TYPES: First Paper, Quiz Master, Community Helper, etc.             │
│     └─→ REWARD: points for gamification                                     │
│                                                                              │
│  🎖️ user_achievements (id, user_id→, achievement_id→, earned_at)           │
│     ├─→ UNIQUE: one achievement per user                                    │
│     ├─→ TRACKING: earned_at (timestamp)                                     │
│     └─→ RELATIONS: user_id→users, achievement_id→achievements               │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## Entity Relationship Diagram (ERD)

```
                            ┌─────────────┐
                            │    users    │
                            │  (20 cols)  │
                            └──────┬──────┘
                                   │
                 ┌─────────────────┼─────────────────┐
                 │                 │                 │
                 ▼                 ▼                 ▼
            ┌────────┐      ┌─────────┐      ┌────────────────┐
            │ papers │      │ quizzes │      │subscription_   │
            │        │      │         │      │plans           │
            └───┬────┘      └────┬────┘      └────┬───────────┘
                │                │                │
        ┌───────┴───────┐   ┌────┴────┐      ┌───┴────┐
        │               │   │         │      │        │
        ▼               ▼   ▼         ▼      ▼        ▼
    ┌────────┐   ┌─────────────┐  ┌────────────┐  ┌──────────┐
    │comments│   │quiz_        │  │quiz_       │  │subscriptions
    └────────┘   │questions    │  │attempts    │  └─────┬────┘
                 └──┬──────────┘  └────────────┘        │
                    │                    │              │
                    ▼                    ▼              ▼
              ┌──────────────┐    ┌────────────────┐  ┌────────┐
              │quiz_options  │    │quiz_user_      │  │payments│
              │              │    │answers         │  └────────┘
              └──────────────┘    └────────────────┘

        ┌──────────────────┐         ┌──────────────┐
        │forum_discussions │         │forum_replies │
        └────────┬─────────┘         └──────┬───────┘
                 │                          │
                 ├──────────────────────────┘
                 │
        (parent_reply_id points to forum_replies)

┌──────────────────────────────────────────────────────────────┐
│                     ENGAGEMENT TABLES                         │
│  likes, notifications, user_follows, user_achievements       │
│  (all connect back to users table)                           │
└──────────────────────────────────────────────────────────────┘
```

---

## Foreign Key Relationships

```
users (id)
├── papers (user_id) - one-to-many (cascade delete)
├── comments (user_id) - one-to-many (cascade delete)
├── quizzes (user_id) - one-to-many (cascade delete)
├── forum_discussions (user_id) - one-to-many (cascade delete)
├── forum_replies (user_id) - one-to-many (cascade delete)
├── messages (sender_id, recipient_id) - many-to-many
├── quiz_attempts (user_id) - one-to-many (cascade delete)
├── subscriptions (user_id) - one-to-many (cascade delete)
├── payments (user_id) - one-to-many (cascade delete)
├── notifications (user_id) - one-to-many (cascade delete)
├── likes (user_id) - one-to-many (cascade delete)
├── user_follows (follower_id, following_id) - many-to-many
├── user_achievements (user_id) - one-to-many (cascade delete)
└── audit_logs (user_id) - one-to-many (set null on delete)

papers (id)
├── comments (paper_id) - one-to-many (cascade delete)
└── likes (target_id) - one-to-many

quizzes (id)
├── quiz_questions (quiz_id) - one-to-many (cascade delete)
└── quiz_attempts (quiz_id) - one-to-many (cascade delete)

quiz_questions (id)
├── quiz_options (question_id) - one-to-many (cascade delete)
└── quiz_user_answers (question_id) - one-to-many (cascade delete)

quiz_attempts (id)
└── quiz_user_answers (attempt_id) - one-to-many (cascade delete)

forum_discussions (id)
├── forum_replies (discussion_id) - one-to-many (cascade delete)
└── likes (target_id) - one-to-many

forum_replies (id)
├── forum_replies (parent_reply_id) - self-referencing (cascade delete)
└── likes (target_id) - one-to-many

subscription_plans (id)
└── subscriptions (plan_id) - one-to-many (cascade delete)

subscriptions (id)
└── payments (subscription_id) - one-to-many (set null on delete)

achievements (id)
└── user_achievements (achievement_id) - one-to-many (cascade delete)
```

---

## Indexes Overview

```
PRIMARY INDEXES (All Tables)
├── users.id
├── papers.id
├── quizzes.id
├── ... (all tables)
└── Total: 20 primary keys

UNIQUE INDEXES
├── users.email
├── likes.unique_like (user_id, target_type, target_id)
├── user_follows.unique_follow (follower_id, following_id)
├── user_achievements.unique_achievement (user_id, achievement_id)
├── payments.transaction_id
└── Total: 5+ unique constraints

FOREIGN KEY INDEXES
├── papers.user_id
├── comments.user_id, paper_id
├── quiz_attempts.user_id, quiz_id
├── subscriptions.user_id, plan_id
├── ... (all foreign keys)
└── Total: 25+ FK indexes

FULLTEXT INDEXES
├── papers (title, description)
└── forum_discussions (title, content)

PERFORMANCE INDEXES
├── users.status
├── papers.status, published_at
├── quizzes.category
├── quiz_attempts.status
├── messages.recipient_id, is_read
├── notifications.is_read, created_at
├── user_follows.follower_id, following_id
├── audit_logs.user_id, action, created_at
└── Total: 15+ performance indexes
```

---

## Data Types & Constraints

### Text Fields
- `VARCHAR(255)` - Titles, names, short text
- `LONGTEXT` - Content, descriptions, large text
- `TEXT` - Notes, user agent data

### Numeric Fields
- `INT` - IDs, counts, points
- `DECIMAL(10,2)` - Prices, amounts
- `DECIMAL(5,2)` - Percentages

### Boolean Fields
- `BOOLEAN` - Flags (is_read, is_correct, is_pinned, etc.)
- `ENUM` - Status values

### Temporal Fields
- `TIMESTAMP DEFAULT CURRENT_TIMESTAMP` - Created at
- `TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE` - Updated at
- `TIMESTAMP NULL` - Optional dates (deleted_at, read_at, etc.)
- `DATE` - Subscription dates

---

## Storage Engine & Charset

All tables use:
- **Storage Engine:** InnoDB (for transactions & referential integrity)
- **Charset:** utf8mb4 (full Unicode support including emojis)
- **Collation:** utf8mb4_unicode_ci (case-insensitive, accents-insensitive)

---

## Summary Statistics

```
╔═══════════════════════════════════════════════════════════════╗
║                   DATABASE STATISTICS                         ║
╠═══════════════════════════════════════════════════════════════╣
║ Total Tables                                      │ 20        ║
║ Total Columns                                     │ 200+      ║
║ Primary Keys                                      │ 20        ║
║ Foreign Keys                                      │ 25+       ║
║ Unique Constraints                                │ 5+        ║
║ Indexes                                           │ 50+       ║
║ FULLTEXT Indexes                                  │ 2         ║
║                                                              ║
║ Default Sample Records                                       ║
║ ├─ Users                                          │ 5         ║
║ ├─ Papers                                         │ 5         ║
║ ├─ Quizzes                                        │ 4         ║
║ ├─ Quiz Questions                                 │ 6         ║
║ ├─ Quiz Options                                   │ 12+       ║
║ ├─ Forum Discussions                              │ 4         ║
║ ├─ Forum Replies                                  │ 4         ║
║ ├─ Subscription Plans                             │ 4         ║
║ ├─ Achievements                                   │ 8         ║
║ └─ Total Sample Records                           │ 50+       ║
╚═══════════════════════════════════════════════════════════════╝
```

---

## Performance Characteristics

- **Query Performance:** Optimized with strategic indexing
- **Insert Performance:** Efficient with proper constraints
- **Update Performance:** Minimal overhead from triggers/logging
- **Scalability:** Ready for thousands of users
- **Data Integrity:** Foreign keys ensure referential integrity
- **Availability:** InnoDB provides ACID compliance

---

**Database Design Complete and Optimized for Production Use** ✅
