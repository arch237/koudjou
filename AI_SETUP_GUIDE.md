# AI Quiz System - Environment Setup Guide

## Quick Start (5 minutes)

### Option 1: Mock AI (Testing/Development) ✅ NO SETUP NEEDED
The system works **out of the box** with mock AI for testing. No API key required.

```
Just start using the AI Quiz Creator - it will generate sample questions automatically!
```

### Option 2: Real OpenAI API (Production) 
For real AI-powered quiz generation with OpenAI:

## Setup Steps

### 1. Copy .env File
```bash
# In your project root directory, copy the example file:
cp .env.example .env

# Or manually create .env with the same content as .env.example
```

**Windows (using File Explorer):**
- Navigate to `c:\xampp\htdocs\koudjou-platform`
- Right-click `.env.example` → "Copy"
- Right-click in empty area → "Paste"
- Rename the file from `.env.example` to `.env`

**OR** use Command Prompt:
```cmd
cd c:\xampp\htdocs\koudjou-platform
copy .env.example .env
```

### 2. Get OpenAI API Key
1. Visit: https://platform.openai.com/api-keys
2. Sign in with your OpenAI account (create one if needed)
3. Click **"Create new secret key"**
4. Copy the generated key (starts with `sk-`)
5. Save it somewhere safe - you won't see it again!

### 3. Add API Key to .env
Edit your newly created `.env` file:

**Original:**
```
OPENAI_API_KEY=sk-your-api-key-here
```

**Updated:**
```
OPENAI_API_KEY=sk-proj-1234567890abcdefg...
```

### 4. Save and Restart (if needed)
- Save the `.env` file
- Restart XAMPP or your PHP server (often required for environment changes)

### 5. Verify Configuration
Visit: `http://localhost/koudjou-platform/setup_env.php`

You should see:
- ✅ .env File: Found
- ✅ OpenAI API Key: Configured
- ✅ AI Mode: Production Ready

## Usage

### For Admins:
1. Log in to the admin dashboard
2. Go to **Academic → Quizzes**
3. Click **"Create with AI"** button
4. Enter topic, select difficulty and question count
5. AI generates questions in seconds!

### Test Endpoint (Command Line)
```bash
# Test question generation
curl -X POST http://localhost/koudjou-platform/api/ai/generate-quiz-questions.php \
  -H "Content-Type: application/json" \
  -d '{"topic": "Biology", "count": 3, "difficulty": "beginner"}'
```

## Configuration File (.env)

```ini
# Your OpenAI API key (starts with sk-)
OPENAI_API_KEY=sk-your-api-key-here

# Optional: Use a different OpenAI model
# OPENAI_MODEL=gpt-4

# Optional: Force mock AI mode (for testing)
# USE_MOCK_AI=true
```

## Troubleshooting

### Q: I see "Mock AI" but want real OpenAI?
- Verify your API key in `.env` starts with `sk-`
- Restart your XAMPP server
- Check the `setup_env.php` page for status

### Q: Getting "429 Too Many Requests" errors?
- You've hit OpenAI's rate limit
- Wait a few minutes before trying again
- Check your OpenAI billing: https://platform.openai.com/account/billing/overview

### Q: API key seems wrong?
- Verify it starts with `sk-`
- Ensure there are no extra spaces in `.env`
- Go to https://platform.openai.com/api-keys and regenerate if needed

### Q: File permissions error?
- Make sure `config/ai.php` has read permissions
- Make sure `.env` file exists and is readable

## Security Notes

⚠️ **IMPORTANT:**
- **Never** commit `.env` file to git repository
- **Never** share your API key publicly
- Only admins can access AI quiz creation features
- All API requests are server-side (key never exposed to frontend)

## Pricing

OpenAI API is **pay-as-you-go**:
- GPT-3.5-turbo: ~$0.0015 per 1K tokens generated
- A typical quiz generation: ~$0.01-0.05
- Set spending limits in your OpenAI account: https://platform.openai.com/account/billing/limits

## Additional Resources

- **Setup Helper**: http://localhost/koudjou-platform/setup_env.php
- **OpenAI API Docs**: https://platform.openai.com/docs/api-reference
- **OpenAI Pricing**: https://openai.com/pricing

## Support

For issues with:
- **API Keys**: Check OpenAI's platform
- **PHP Configuration**: Check `config/ai.php`
- **Feature Request**: Contact the development team
