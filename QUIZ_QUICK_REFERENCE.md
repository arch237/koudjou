# 🎓 Quiz System - Quick Reference Guide

## 📌 For End Users

### Accessing Quizzes
- **URL**: `http://localhost/koudjou-platform/user/quizzes.php`
- **Login Required**: Yes (user account needed)

### How to Take a Quiz
1. Navigate to Quizzes section
2. **Browse** by:
   - Category dropdown (17 options)
   - Difficulty level badges
   - Search bar (title/description)
   - Questions count & duration
3. Click **"Start"** to begin
4. Answer all questions
5. Submit for auto-grading
6. View detailed results

### Quiz Features While Taking
- ⏱️ Timer countdown
- 📍 Question navigation (Previous/Next)
- 🚩 Flag questions for review
- 💾 Auto-save answers
- 🔄 Change answers before submit

### After Completing
- ✅ See instant score & percentage
- 📊 View performance breakdown
- 👀 Review all questions with correct answers
- 🔄 Retake to improve score
- 📈 Track progress in results page

---

## 🛠️ For Administrators

### Accessing Admin Panel
- **URL**: `http://localhost/koudjou-platform/admin/academic/quizzes/`
- **Login Required**: Yes (admin account needed)

### Creating Quizzes

#### Method 1: AI-Assisted (Recommended)
1. Click "Create Quiz with AI"
2. Enter topic (3-500 characters)
3. Select difficulty (Beginner/Intermediate/Advanced)
4. Choose number of questions (1-10)
5. Click "Generate Questions"
6. Review generated questions
7. Click "Save Quiz"
8. Quiz automatically saved to database

#### Method 2: Manual Creation
1. Click "Create Quiz"
2. Enter title (min 5 characters)
3. Add description
4. Set category
5. Choose difficulty
6. Set duration (1-480 minutes)
7. Set passing score (0-100%)
8. Add questions:
   - Enter question text
   - Provide 4 options
   - Mark correct answer
9. Save quiz

### Managing Quizzes
- **View All**: See all created quizzes
- **Edit**: Modify quiz details and questions
- **Delete**: Remove quiz (soft delete)
- **View Stats**: See attempt count and average score
- **Filter**: By status, difficulty, AI-generated

### Analytics
- Monitor which quizzes are most popular
- Track user performance
- Identify difficult questions
- See learning trends

---

## 📊 Quiz Categories (20 Total)

| # | Category | Type | Questions | Duration | Level |
|---|----------|------|-----------|----------|-------|
| 1 | AI & Machine Learning | Advanced | 20 | 50 min | ⚡⚡⚡ |
| 2 | Backend Development | Intermediate | 20 | 50 min | ⚡⚡ |
| 3 | Cloud Services (AWS) | Intermediate | 20 | 45 min | ⚡⚡ |
| 4 | CSS & Styling | Beginner | 20 | 35 min | ⚡ |
| 5 | Database & SQL | Intermediate | 20 | 50 min | ⚡⚡ |
| 6 | MongoDB & NoSQL | Intermediate | 20 | 50 min | ⚡⚡ |
| 7 | Git & Version Control | Intermediate | 20 | 40 min | ⚡⚡ |
| 8 | DevOps & Docker | Advanced | 20 | 50 min | ⚡⚡⚡ |
| 9 | Web Frameworks | Intermediate | 20 | 45 min | ⚡⚡ |
| 10 | HTML Essentials | Beginner | 20 | 30 min | ⚡ |
| 11 | JavaScript Fundamentals | Beginner | 20 | 45 min | ⚡ |
| 12 | JavaScript Advanced | Advanced | 20 | 55 min | ⚡⚡⚡ |
| 13 | Mobile Development | Intermediate | 20 | 45 min | ⚡⚡ |
| 14 | Performance Optimization | Advanced | 20 | 50 min | ⚡⚡⚡ |
| 15 | Python Basics | Beginner | 20 | 40 min | ⚡ |
| 16 | React Essentials | Intermediate | 20 | 50 min | ⚡⚡ |
| 17 | Web Security | Intermediate | 20 | 45 min | ⚡⚡ |
| 18 | Testing & QA | Intermediate | 20 | 45 min | ⚡⚡ |
| 19 | TypeScript | Intermediate | 20 | 50 min | ⚡⚡ |
| 20 | REST APIs | Intermediate | 20 | 45 min | ⚡⚡ |

---

## 💾 Database Schema

### Tables Structure

#### `quizzes` - Quiz metadata
```
id (PK) | user_id | title | description | category | difficulty
duration | passing_score | status | is_ai_generated | total_questions
created_at | updated_at | deleted_at
```

#### `quiz_questions` - Individual questions
```
id (PK) | quiz_id (FK) | question_text | question_type
points | order_num | created_at
```

#### `quiz_options` - Answer options
```
id (PK) | question_id (FK) | option_text | is_correct
order_num | created_at
```

#### `quiz_attempts` - User attempts
```
id (PK) | user_id (FK) | quiz_id (FK) | score | percentage
status | started_at | completed_at
```

#### `quiz_user_answers` - Answer tracking
```
id (PK) | attempt_id (FK) | question_id (FK) | selected_option_id (FK)
```

---

## 🔧 API Endpoints

### Quiz Generation (Admin Only)
```
POST /api/ai/generate-quiz-questions.php
Body: {
  "topic": "string (3-500 chars)",
  "count": "int (1-10)",
  "difficulty": "beginner|intermediate|advanced"
}
Response: {
  "success": bool,
  "data": {
    "topic": "string",
    "questions": [{
      "question": "string",
      "correct_answer": "string",
      "incorrect_options": ["string", "string", "string"],
      "explanation": "string"
    }]
  }
}
```

### Submit Quiz (Public)
```
POST /api/quizzes/submit.php
Body: {
  "quiz_id": "int",
  "answers": {
    "question_id": "option_id",
    ...
  }
}
Response: {
  "success": bool,
  "score": int,
  "percentage": float,
  "correct": int,
  "total": int
}
```

---

## 🎨 UI/UX Features

### Quiz Browser
- ✨ Gradient header with icons
- 📱 Responsive grid (3 cols desktop, 1 col mobile)
- 🏷️ Category and difficulty badges
- 📊 Question count & time estimate
- 👥 Popularity indicator (attempts count)
- 🔍 Search and filter system
- ✅ Completion status tracking

### Quiz Taking Interface
- ⏱️ Real-time timer
- 📍 Question progress indicator
- 🖱️ One-click option selection
- 💾 Auto-save functionality
- 🚩 Flag for review
- ➡️ Navigation buttons
- 📋 Question list sidebar

### Results Display
- 📈 Score and percentage
- ✅ Correct/incorrect breakdown
- 🎯 Passing indicator
- 👀 Answer review with explanations
- 📊 Performance comparison

---

## 🚀 Configuration

### Environment Variables (.env)
```
OPENAI_API_KEY=sk-xxxxxxxxxxxx
OPENAI_MODEL=gpt-3.5-turbo
USE_MOCK_AI=false
```

### AI Configuration (/config/ai.php)
```php
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY'));
define('OPENAI_MODEL', getenv('OPENAI_MODEL') ?: 'gpt-3.5-turbo');
define('USE_MOCK_AI', getenv('USE_MOCK_AI') === 'true');
```

---

## 📝 Translation Keys

### Quizzes
- `quizzes` - "Quizzes"
- `test_your_knowledge` - "Test Your Knowledge"
- `available_quizzes` - "Available Quizzes"
- `my_quizzes` - "My Quizzes"
- `create_quiz` - "Create Quiz"
- `take_quiz` - "Take Quiz"

### UI
- `questions` - "questions"
- `minutes` - "minutes"
- `attempts` - "Attempts"
- `edit` - "Edit"
- `delete` - "Delete"

---

## 🐛 Troubleshooting

### Quiz not appearing?
- Check quiz `status = 'published'`
- Verify `deleted_at IS NULL`
- Ensure user has proper permissions

### AI generation failing?
- Check `OPENAI_API_KEY` is valid
- Verify API key has credits
- Check network connectivity
- Try `USE_MOCK_AI=true` for testing

### Auto-grading not working?
- Verify `is_correct` flag is set on options
- Ensure quiz is submitted properly
- Check database connection
- Review error logs

### Translation not showing?
- Verify key exists in `translations.php`
- Check language session variable
- Clear browser cache
- Verify `config/translations.php` is loaded

---

## 📊 Monitoring & Analytics

### Key Metrics to Track
1. **Usage Metrics**
   - Quiz completion rate
   - Average attempt count per quiz
   - Most popular categories

2. **Performance Metrics**
   - Average scores by category
   - Difficulty distribution
   - Time to complete

3. **User Metrics**
   - Active users taking quizzes
   - Learning paths followed
   - Progress over time

---

## ✅ Testing Checklist

- [ ] Can browse all 20 quiz categories
- [ ] Filter by difficulty works
- [ ] Search function finds quizzes
- [ ] Can start and complete a quiz
- [ ] Auto-grading shows correct answers
- [ ] Results display properly
- [ ] Can retake quizzes
- [ ] AI quiz generation works
- [ ] Dark mode works
- [ ] Mobile responsive
- [ ] All translations load
- [ ] Database persists data

---

## 📞 Support

For issues or questions:
1. Check the verification script: `php verify_quiz_system.php`
2. Review logs in `/logs/`
3. Check database integrity in `/database/`
4. Consult documentation in `/docs/`

---

**System Status**: ✅ OPERATIONAL & READY

Last Updated: March 7, 2026
