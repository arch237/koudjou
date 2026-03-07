@echo off
REM Setup .env file for Koudjou Platform AI Configuration
REM This script creates a .env file from .env.example template

setlocal enabledelayedexpansion

cd /d "%~dp0"

echo.
echo ========================================
echo  Koudjou Platform - AI Configuration
echo ========================================
echo.

REM Check if .env.example exists
if not exist ".env.example" (
    echo ERROR: .env.example not found!
    echo Please run this script from the Koudjou Platform root directory.
    pause
    exit /b 1
)

REM Check if .env already exists
if exist ".env" (
    echo.
    echo [i] .env file already exists.
    echo.
    set /p overwrite="Overwrite existing .env? (y/n): "
    if /i not "!overwrite!"=="y" (
        echo Setup cancelled.
        pause
        exit /b 0
    )
)

REM Copy .env.example to .env
copy ".env.example" ".env" >nul
if errorlevel 1 (
    echo ERROR: Failed to create .env file!
    pause
    exit /b 1
)

echo [OK] .env file created successfully!
echo.
echo ========================================
echo  Next Steps:
echo ========================================
echo.
echo 1. EDIT THE .env FILE:
echo    - Open: .env
echo    - Find: OPENAI_API_KEY=sk-your-api-key-here
echo    - Replace with your real OpenAI API key
echo.
echo 2. GET YOUR API KEY:
echo    - Visit: https://platform.openai.com/api-keys
echo    - Create a new secret key
echo    - Copy and paste it into .env file
echo.
echo 3. RESTART XAMPP (optional but recommended):
echo    - Stop all XAMPP modules
echo    - Start them again
echo.
echo 4. VERIFY SETUP (browser):
echo    - Visit: http://localhost/koudjou-platform/setup_env.php
echo.
echo ========================================
echo.
echo For more information, see: AI_SETUP_GUIDE.md
echo.
pause
