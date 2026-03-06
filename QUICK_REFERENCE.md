# Quick Reference Guide - Quiz Admin & Papers Management

## For Admins: Using the Quiz Management System

### Accessing the Quiz Admin Panel
1. Log in as an admin
2. Navigate to: Admin Dashboard → Academic → Quizzes
3. URL: `http://localhost/koudjou-platform/admin/academic/quizzes/index.php`

### Creating a New Quiz
1. Click the **"New Quiz"** button (purple button with + icon)
2. Fill in the quiz details:
   - **Title**: Give your quiz a descriptive name
   - **Category**: Select from available categories
   - **Difficulty**: Choose Beginner, Intermediate, or Advanced
   - **Description**: Optional - describe what the quiz covers
   - **Duration**: Set time limit in minutes (5-180)
   - **Passing Score**: Set the % score needed to pass (default 70%)
   - **Status**: Draft (private), Published (public), or Archived
   - **Public**: Toggle to make available to users
3. Click **"Save Quiz"**
4. Your quiz now appears in the grid

### Managing Questions (Adding, Editing, Deleting)
1. Find the quiz you want to manage in the grid
2. Click the **"Questions"** (green) button on the quiz card
3. See list of all questions for this quiz
4. **To add a question:**
   - Click **"Add Question"** button at the bottom
   - Select question type:
     - **Multiple Choice**: Choose the correct option from 4
     - **True/False**: Two predefined options
     - **Short Answer**: Student provides brief text
     - **Essay**: Student writes longer response
   - Enter question text
   - For Multiple Choice/True/False: Add options and check "Correct" for right answer(s)
   - Set points value
   - Click **"Save Question"**
5. **To edit a question:**
   - Click **"Edit"** button on the question
   - Modify details
   - Click **"Save Question"**
6. **To delete a question:**
   - Click **"Delete"** button on the question
   - Confirm deletion

### Searching & Filtering Quizzes
- **Search**: Type quiz title in search box - results filter in real-time
- **Filter by Difficulty**: Select from difficulty dropdown
- **Filter by Status**: Select Draft/Published/Archived
- **Combine filters**: Use multiple filters together
- **Clear**: Clear search box or select "All" to reset filters

### Editing Quiz Details
1. Find the quiz in the grid
2. Click **"Edit"** (blue button) on the quiz card
3. Modify any details:
   - Title, description, category, difficulty
   - Duration, passing score, status, public toggle
4. Click **"Save Quiz"**
5. Quiz metadata is updated immediately

### Deleting a Quiz
1. Find the quiz in the grid
2. Click **"Delete"** (red button) on the quiz card
3. Confirm deletion in popup
4. Quiz and all questions are soft-deleted (not permanently removed)

### Understanding Quiz Status
- **Draft**: Private, not visible to users, can edit freely
- **Published**: Public, users can see and take the quiz
- **Archived**: Hidden from public view, preserved for records

### Question Types Explained
1. **Multiple Choice**
   - Student selects one correct answer from 4 options
   - You mark which option is correct
   - Automatic grading: ✓ if correct, ✗ if wrong

2. **True/False**
   - Student selects True or False
   - You mark which is correct
   - Fastest to grade automatically

3. **Short Answer**
   - Student types brief text response
   - Currently requires manual grading
   - Good for testing understanding

4. **Essay**
   - Student writes longer response
   - Requires manual evaluation
   - Best for critical thinking assessment

---

## For Users: Browsing & Downloading Papers

### Accessing the Papers Library
1. Log in to your account
2. Navigate to: Dashboard → Research Papers
3. Or directly visit: `http://localhost/koudjou-platform/user/papers.php`

### Searching for Papers
1. **By Title/Description**:
   - Type keywords in search box
   - Results update automatically
   
2. **By Category**:
   - Select category from dropdown
   - Shows only papers in that category

3. **Sorting Options**:
   - **Newest First**: Latest papers first
   - **Oldest First**: Earliest papers first
   - **Most Popular**: Most viewed papers
   - **Title (A-Z)**: Alphabetical order

### Viewing Paper Details
1. Find paper in grid
2. Click **"View"** button
3. Modal popup shows:
   - Full title and category
   - Author name
   - Publication date
   - View count
   - Complete description
   - Abstract
   - Download button (if file attached)

### Downloading Papers
1. Locate paper card
2. **Option A**: Click **"Download"** button directly (if file exists)
3. **Option B**: Click **"View"** → then **"Download Paper"** button
4. File downloads to your device
5. System tracks download as a "view"

### Navigation & Pagination
- **Pages**: Navigate between pages using pagination buttons
- **First/Last**: Jump to first or last page
- **Previous/Next**: Move to adjacent pages
- **Direct**: Click page number to go directly there

### Paper Card Information
Each card displays:
- **Title** with category badge
- **Author** name
- **Description** (preview)
- **Views** count
- **Likes** count
- **Publishing date**
- **View & Download** buttons

### Filtering Combinations
- Search + Category filter together
- All filters + Sort option
- Results update instantly as you adjust filters

---

## UI Elements & Controls

### Color Coding
- **Purple (Primary)**: Main actions - New, Save, View
- **Green (Secondary)**: Question management
- **Red (Danger)**: Delete operations
- **Blue (Info)**: Edit operations
- **Gray**: Cancel/secondary options

### Status Badges
- **Yellow Badge**: Draft status
- **Green Badge**: Published status  
- **Gray Badge**: Archived status

### Icons Used
- **+**: Add/Create new
- **📝**: Edit
- **🗑**: Delete
- **👁**: View
- **⬇**: Download
- **📘**: Book/Papers
- **❓**: Questions/Quiz
- **📅**: Date/Time info
- **👁‍🗨**: View count
- **❤**: Likes/Favorites

---

## Tips & Best Practices

### For Quiz Creation
✅ **DO:**
- Use clear, specific question wording
- Provide balanced multiple choice options
- Set appropriate difficulty levels
- Allow adequate time for quiz attempt
- Review questions before publishing
- Keep quizzes to 10-25 questions for engagement

❌ **DON'T:**
- Use overly complex sentences
- Make obvious correct answers
- Leave questions with no correct answer
- Set unrealistic time limits
- Mix difficulty levels without gradation
- Publish without testing

### For Papers
✅ **DO:**
- Upload complete, final versions only
- Include meaningful descriptions
- Categorize papers correctly
- Add abstracts when relevant
- Update papers regularly

❌ **DON'T:**
- Upload draft versions
- Use unclear file names
- Leave descriptions empty
- Upload unformatted documents
- Delete papers users are accessing

---

## Troubleshooting

### Quiz Not Appearing
1. Check status is "Published" (not Draft)
2. Verify "Public" toggle is enabled
3. Refresh page or clear browser cache
4. Verify quiz has been saved (check creation date)

### Questions Not Showing
1. Click "Questions" button to refresh list
2. Verify questions are added (not in draft)
3. Check for deleted_at timestamp

### Can't Download Paper
1. Verify paper status is "Published"
2. Check visibility is "Public"
3. Verify file exists (download button visible)
4. Try different browser if error persists

### Modal Not Opening
1. Check browser console for JavaScript errors
2. Ensure JavaScript is enabled
3. Try refreshing page
4. Try different browser

---

## Keyboard Shortcuts (Planned)
- `S` - Focus search box
- `Escape` - Close modals
- `Enter` - Submit forms
- (More coming in next update)

---

## Performance Tips
- Search filters as you type for faster results
- Use category filters before searching
- Papers grid loads 12 at a time (pagination prevents slowdown)
- Question management opens as modal only when needed

---

## Data Privacy
- Quiz attempts are tracked (future feature)
- Paper downloads are logged as views
- User sessions are secure and encrypted
- Admin functions audit-logged
- Soft deletes preserve data history

---

## Support & Reporting Issues
If you encounter issues:
1. Check your browser console (F12) for errors
2. Clear cache and try again
3. Report with:
   - What you were trying to do
   - What happened
   - Your browser/device info
4. Include error messages from console

---

Last Updated: February 26, 2026
Version: 1.0
