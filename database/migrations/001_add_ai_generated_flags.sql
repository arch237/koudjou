-- Add is_ai_generated column to quizzes table if it doesn't exist
ALTER TABLE quizzes ADD COLUMN is_ai_generated BOOLEAN DEFAULT FALSE AFTER status;
ALTER TABLE quizzes ADD COLUMN ai_prompt_used VARCHAR(500) NULL AFTER is_ai_generated;

-- Verify the quizzes table structure
-- DESC quizzes;
