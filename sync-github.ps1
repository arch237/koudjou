#!/usr/bin/env pwsh
# Auto-commit and push script for Koudjou Platform (PowerShell)
# Usage: .\sync-github.ps1 "Your commit message"

param(
    [string]$message = "Auto-commit from development: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')"
)

Write-Host "🔄 Syncing changes to GitHub..." -ForegroundColor Cyan
Write-Host "📝 Commit message: $message" -ForegroundColor Yellow

& 'C:\Program Files\Git\bin\git.exe' add .
& 'C:\Program Files\Git\bin\git.exe' commit -m $message
& 'C:\Program Files\Git\bin\git.exe' push origin main

if ($LASTEXITCODE -eq 0) {
    Write-Host "✅ Changes successfully pushed to GitHub!" -ForegroundColor Green
} else {
    Write-Host "❌ Push failed. Check your internet connection or GitHub credentials." -ForegroundColor Red
}
