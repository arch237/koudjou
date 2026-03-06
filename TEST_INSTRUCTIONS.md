# Quick Test Guide - Verify Everything Works

## What Was Fixed
- ✅ Quiz admin page database error 
- ✅ Question management SQL queries
- ✅ Papers browsing for users
- ✅ Paper download functionality

---

## Step-by-Step Testing

### Test 1: Quiz Admin Page Loads
1. Log in as admin
2. Go to: Admin Dashboard → Academic → Quizzes
3. **Expected:** Page loads with list of quizzes (if any exist)
4. **Should NOT see:** Database error about `deleted_at`

### Test 2: Create a New Quiz
1. Click "New Quiz" button
2. Fill in:
   - Title: "Test Quiz"
   - Category: "Science"
   - Difficulty: "Beginner"
   - Status: "Draft"
3. Click "Save Quiz"
4. **Expected:** Quiz appears in grid, no errors

### Test 3: Manage Questions
1. Click "Questions" button on the quiz card
2. Click "Add Question"
3. Select question type: "Multiple Choice"
4. Fill in:
   - Question: "What is 2+2?"
   - Option 1: "3"
   - Option 2: "4" (mark as correct ✓)
   - Option 3: "5"
   - Option 4: "6"
5. Click "Save Question"
6. **Expected:** Question appears in list, quiz count updates to 1

### Test 4: Delete Question
1. In question list, click "Delete" on a question
2. Confirm deletion
3. **Expected:** Question removed, count decrements

### Test 5: Browse Papers as User
1. Log in as regular user
2. Go to: Dashboard → Research Papers (or `/user/papers.php`)
3. **Expected:** Paper grid loads (if papers exist)
4. Search box should work
5. Category filter should work
6. Sort dropdown should work

### Test 6: Search Papers
1. Type a keyword in search box
2. Hit Enter or wait for real-time filter
3. **Expected:** Papers filtered to matching results

### Test 7: View Paper Details
1. Click "View" on any paper card
2. **Expected:** Modal pops up with:
   - Paper title
   - Author name
   - Category
   - Publication date
   - Description
   - Abstract
   - Download button

### Test 8: Download Paper
1. In paper details modal, click "Download Paper"
2. **Expected:** File downloads with no errors

---

## If Something Doesn't Work

### Quiz Admin Page Shows Error
- Check browser console (F12) for error messages
- Verify you're logged in as admin
- Try refresh page with Ctrl+Shift+R (hard refresh)

### Can't Add Questions
- Verify you have a quiz created first
- Check that question type is selected
- Try adding a simple true/false question first

### Papers Page Won't Load
- Make sure you're logged in
- Check if papers exist in database
- Try creating/publishing a paper first
- Check browser console for errors

### Download Doesn't Work
- Verify paper has file attached
- Check file exists in `/uploads/papers/`
- Try different browser
- Check file permissions

---

## Quick SQL Checks (for debugging)

Run these in phpMyAdmin if needed:

```sql
-- Check if quizzes exist
SELECT COUNT(*) FROM quizzes WHERE deleted_at IS NULL;

-- Check if questions exist for a quiz
SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = 1;

-- Check if papers exist and are published
SELECT COUNT(*) FROM papers WHERE status = 'published' AND visibility = 'public';

-- List all papers with files
SELECT id, title, file_path FROM papers WHERE file_path IS NOT NULL;
```

---

## Expected Results After Fixes

✅ Quiz admin page: **Loads without database errors**
✅ Create quiz: **Works, quiz appears in grid**
✅ Manage questions: **All question types work**
✅ Delete questions: **Questions removed, count updates**
✅ Browse papers: **Grid displays papers**
✅ Search papers: **Real-time filtering works**
✅ Download papers: **Files download successfully**

---

## Known Issues (Not Fixed Yet)

- Question editing doesn't populate existing data
- No quiz attempt/grading system yet
- No paper commenting system
- No real-time quiz feedback

---

## Contact/Support

If issues persist:
1. Check [BUG_FIXES_REPORT.md](BUG_FIXES_REPORT.md) for details
2. Review error messages in browser console
3. Check server logs at `/logs/`
4. Enable debug mode in config for more details

---

Date: February 26, 2026
Status: All critical issues fixed ✅
