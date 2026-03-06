# GitHub Sync Guide for Koudjou Platform

## Automatic Sync Methods

### Method 1: PowerShell Script (Recommended for Windows)
Run this command in PowerShell whenever you make changes:

```powershell
.\sync-github.ps1 "Your custom commit message"
```

Or without a custom message (uses auto-generated timestamp):
```powershell
.\sync-github.ps1
```

### Method 2: Bash Script (For Git Bash)
Run this command whenever you make changes:

```bash
./sync-github.sh "Your custom commit message"
```

### Method 3: Manual Git Commands
```bash
git add .
git commit -m "Your commit message"
git push origin main
```

### Method 4: VS Code Built-in Git Integration (Easiest)
1. Open VS Code **Source Control** panel (Ctrl+Shift+G)
2. Stage changes by clicking the **+** icon
3. Type a commit message in the input field
4. Click the **Commit** button (checkmark icon)
5. Click the **Sync Changes** button to push to GitHub

---

## Notes
- Replace `"Your custom commit message"` with a descriptive message about what changed
- The scripts will commit all changes in the project
- Make sure you have internet connection before pushing
- Your GitHub credentials must be configured
- The repository URL is: `https://github.com/arch237/koudjou.git`

## Quick Reference
| Action | Command |
|--------|---------|
| Check status | `git status` |
| View changes | `git diff` |
| View commit history | `git log --oneline` |
| Undo last commit | `git reset HEAD~1` |
| Pull latest changes | `git pull origin main` |
