#!/bin/bash
# Auto-commit and push script for Koudjou Platform
# Run this script whenever you make changes to push them to GitHub

timestamp=$(date '+%Y-%m-%d %H:%M:%S')
message="${1:-Auto-commit from development: $timestamp}"

echo "🔄 Syncing changes to GitHub..."
echo "📝 Commit message: $message"

git add .
git commit -m "$message"
git push origin main

if [ $? -eq 0 ]; then
    echo "✅ Changes successfully pushed to GitHub!"
else
    echo "❌ Push failed. Check your internet connection or GitHub credentials."
fi
