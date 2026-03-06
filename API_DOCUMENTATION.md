# Quiz & Papers Management API Documentation

## Base URL
```
http://localhost/koudjou-platform/api
```

## Authentication
All endpoints (except public papers) require:
- Valid session (`$_SESSION['user_id']`)
- Admin role for quiz operations (`$_SESSION['user_role'] === 'admin'`)

## Error Response Format
```json
{
    "success": false,
    "message": "Error description",
    "timestamp": "2026-02-26 15:30:45"
}
```

## Success Response Format
```json
{
    "success": true,
    "message": "Operation completed successfully",
    "data": {},
    "timestamp": "2026-02-26 15:30:45"
}
```

---

# Quiz Management Endpoints

## 1. Create Quiz
**Endpoint:** `POST /quizzes/save.php`

**Authentication:** Required (Admin)

**Request Body:**
```json
{
    "title": "General Knowledge Quiz",
    "description": "Test your general knowledge",
    "category": "Science",
    "difficulty": "intermediate",
    "duration": 30,
    "passing_score": 70,
    "is_public": 1,
    "status": "draft"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Quiz created successfully",
    "id": 1
}
```

**Parameters:**
- `title` (string, required): Quiz title (max 200 chars)
- `description` (string): Quiz description (max 1000 chars)
- `category` (string): One of: Science, Mathematics, Literature, History, Technology, Languages, Other
- `difficulty` (string): beginner | intermediate | advanced
- `duration` (integer): 5-180 minutes
- `passing_score` (integer): 0-100 percentage
- `is_public` (integer): 0 or 1
- `status` (string): draft | published | archived

---

## 2. Update Quiz
**Endpoint:** `POST /quizzes/save.php`

**Authentication:** Required (Admin)

**Request Body:**
```json
{
    "id": 1,
    "title": "Updated Quiz Title",
    "description": "Updated description",
    "category": "Mathematics",
    "difficulty": "advanced",
    "duration": 45,
    "passing_score": 75,
    "is_public": 1,
    "status": "published"
}
```

**Response:**
```json
{
    "success": true,
    "message": "Quiz updated successfully",
    "id": 1
}
```

---

## 3. Delete Quiz
**Endpoint:** `POST /quizzes/delete.php`

**Authentication:** Required (Admin)

**Request Body:**
```
id=1
```

**Response:**
```json
{
    "success": true,
    "message": "Quiz deleted successfully"
}
```

**Parameters:**
- `id` (integer, required): Quiz ID to delete

---

## 4. Get Quiz Questions
**Endpoint:** `GET /quizzes/index.php?action=get_questions&quiz_id=1`

**Authentication:** Required (Admin)

**Response:**
```json
{
    "success": true,
    "questions": [
        {
            "id": 1,
            "question_text": "What is the capital of France?",
            "question_type": "multiple_choice",
            "points": 1,
            "options": [
                {
                    "id": 1,
                    "option_text": "Paris",
                    "is_correct": 1
                },
                {
                    "id": 2,
                    "option_text": "London",
                    "is_correct": 0
                }
            ]
        }
    ]
}
```

**Query Parameters:**
- `action` (string): "get_questions" (required)
- `quiz_id` (integer): Quiz ID (required)

---

## 5. Create/Update Question
**Endpoint:** `POST /quizzes/save.php?action=save_question`

**Authentication:** Required (Admin)

**Request Body (Multiple Choice Example):**
```json
{
    "quiz_id": 1,
    "question_text": "What is 2+2?",
    "question_type": "multiple_choice",
    "points": 1,
    "options": [
        {
            "text": "3",
            "is_correct": 0
        },
        {
            "text": "4",
            "is_correct": 1
        },
        {
            "text": "5",
            "is_correct": 0
        }
    ]
}
```

**Request Body (True/False Example):**
```json
{
    "quiz_id": 1,
    "question_text": "The Earth is flat.",
    "question_type": "true_false",
    "points": 1,
    "options": [
        {
            "text": "True",
            "is_correct": 0
        },
        {
            "text": "False",
            "is_correct": 1
        }
    ]
}
```

**Request Body (Short Answer Example):**
```json
{
    "quiz_id": 1,
    "question_text": "Name the largest planet in our solar system.",
    "question_type": "short_answer",
    "points": 2
}
```

**Request Body (Essay Example):**
```json
{
    "quiz_id": 1,
    "question_text": "Explain the theory of evolution.",
    "question_type": "essay",
    "points": 5
}
```

**Response:**
```json
{
    "success": true,
    "message": "Question created successfully",
    "id": 123
}
```

**Parameters:**
- `quiz_id` (integer, required): Quiz ID
- `id` (integer): Question ID (for updates only)
- `question_text` (string, required): The question
- `question_type` (string, required): multiple_choice | true_false | short_answer | essay
- `points` (integer): Points for this question (default: 1)
- `options` (array): Required for multiple_choice and true_false
  - `text` (string): Option text
  - `is_correct` (integer): 0 or 1

---

## 6. Delete Question
**Endpoint:** `POST /quizzes/delete.php?action=delete_question`

**Authentication:** Required (Admin)

**Request Body:**
```
id=123
```

**Response:**
```json
{
    "success": true,
    "message": "Question deleted successfully"
}
```

**Parameters:**
- `id` (integer, required): Question ID to delete

---

# Papers Management Endpoints

## 1. Download Paper
**Endpoint:** `GET /papers/download.php?id=1`

**Authentication:** Required (User)

**Response:** Binary file download

**Query Parameters:**
- `id` (integer, required): Paper ID to download

**Headers Sent:**
```
Content-Type: application/octet-stream
Content-Disposition: attachment; filename="paper_title.pdf"
Content-Length: [file size]
```

**Side Effects:**
- Increments paper view count
- Logs download in system
- Only downloads if paper is published and public

---

# Example Usage

## JavaScript Fetch Examples

### Create a Quiz
```javascript
const formData = new FormData();
formData.append('title', 'My First Quiz');
formData.append('category', 'Science');
formData.append('difficulty', 'beginner');
formData.append('duration', 30);
formData.append('passing_score', 70);
formData.append('status', 'draft');

fetch('/api/quizzes/save.php', {
    method: 'POST',
    body: formData
})
.then(r => r.json())
.then(data => {
    if (data.success) {
        console.log('Quiz created with ID:', data.id);
    } else {
        console.error('Error:', data.message);
    }
});
```

### Add a Multiple Choice Question
```javascript
const formData = new FormData();
formData.append('quiz_id', 1);
formData.append('question_text', 'What is the capital of Japan?');
formData.append('question_type', 'multiple_choice');
formData.append('points', 1);
formData.append('options', JSON.stringify([
    { text: 'Tokyo', is_correct: 1 },
    { text: 'Kyoto', is_correct: 0 },
    { text: 'Osaka', is_correct: 0 },
    { text: 'Hiroshima', is_correct: 0 }
]));

fetch('/api/quizzes/save.php?action=save_question', {
    method: 'POST',
    body: formData
})
.then(r => r.json())
.then(data => {
    if (data.success) {
        console.log('Question created with ID:', data.id);
    }
});
```

### Get All Questions for a Quiz
```javascript
fetch('/api/quizzes/index.php?action=get_questions&quiz_id=1')
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            console.log('Questions:', data.questions);
        }
    });
```

### Delete a Question
```javascript
const formData = new FormData();
formData.append('id', 123);

fetch('/api/quizzes/delete.php?action=delete_question', {
    method: 'POST',
    body: formData
})
.then(r => r.json())
.then(data => {
    if (data.success) {
        console.log('Question deleted');
    }
});
```

### Download a Paper
```javascript
// Simple link click or:
window.location.href = '/api/papers/download.php?id=5';
```

---

# HTTP Status Codes

| Code | Meaning |
|------|---------|
| 200 | OK - Request successful |
| 400 | Bad Request - Invalid parameters |
| 401 | Unauthorized - Login required or admin only |
| 404 | Not Found - Resource doesn't exist |
| 500 | Server Error - Internal error |

---

# Rate Limiting
Currently: No rate limiting implemented

---

# Pagination
Papers API implements pagination:
- 12 results per page
- Use `?page=1` parameter in papers.php
- Total pages available in response

---

# Data Validation Rules

## Quiz Fields
- `title`: 1-200 characters, required
- `description`: 0-1000 characters
- `category`: Must be from predefined list
- `difficulty`: beginner, intermediate, or advanced
- `duration`: 5-180 minutes
- `passing_score`: 0-100 percentage
- `status`: draft, published, or archived

## Question Fields
- `question_text`: 5-1000 characters, required
- `question_type`: multiple_choice, true_false, short_answer, essay
- `points`: 1-100, positive integer
- `options`: Required for multiple choice/true false
  - Count: 2-4 options
  - Text: 1-500 characters
  - At least one must be marked correct

---

# CORS & Security Headers
All JSON responses include:
```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
X-XSS-Protection: 1; mode=block
```

---

# Future Endpoints (Planned)
- `POST /quizzes/attempt` - Submit quiz attempt
- `GET /quizzes/results/:id` - Get quiz results
- POST /papers/rate` - Rate/like papers
- `GET /papers/search` - Advanced paper search
- `POST /quizzes/duplicate` - Clone quiz
- `GET /quizzes/analytics` - Quiz statistics

---

Last Updated: February 26, 2026
Version: 1.0
