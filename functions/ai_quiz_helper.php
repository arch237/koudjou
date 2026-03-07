<?php
/**
 * AI Helper Class for Quiz Generation
 * Generates quiz questions and MCQ options using AI
 */

class AIQuizHelper {
    private $api_key;
    private $model;
    private $timeout;
    
    public function __construct() {
        $this->api_key = OPENAI_API_KEY;
        $this->model = OPENAI_MODEL;
        $this->timeout = AI_TIMEOUT;
    }
    
    /**
     * Generate quiz questions on a specific topic
     * 
     * @param string $topic The topic for questions
     * @param int $count Number of questions to generate (1-10)
     * @param string $difficulty beginner|intermediate|advanced
     * @return array Array of generated questions with options
     */
    public function generateQuestions($topic, $count = 5, $difficulty = 'intermediate') {
        // Validate inputs
        $count = min(max($count, 1), 10);
        $difficulty = in_array($difficulty, ['beginner', 'intermediate', 'advanced']) 
            ? $difficulty 
            : 'intermediate';
        
        // Use mock AI if no API key
        if (USE_MOCK_AI) {
            return $this->generateMockQuestions($topic, $count, $difficulty);
        }
        
        $prompt = $this->buildQuestionPrompt($topic, $count, $difficulty);
        
        try {
            $response = $this->callOpenAI($prompt);
            return $this->parseQuestionResponse($response);
        } catch (Exception $e) {
            error_log("AI Question Generation Error: " . $e->getMessage());
            return $this->generateMockQuestions($topic, $count, $difficulty);
        }
    }
    
    /**
     * Generate answer options for a question
     * 
     * @param string $question The question text
     * @param string $correct_answer The correct answer
     * @param int $total_options Number of options to generate (3-5)
     * @return array Array of answer options with correctness indicator
     */
    public function generateAnswerOptions($question, $correct_answer, $total_options = 4) {
        $total_options = min(max($total_options, 3), 5);
        
        if (USE_MOCK_AI) {
            return $this->generateMockAnswerOptions($correct_answer, $total_options);
        }
        
        $prompt = $this->buildAnswerPrompt($question, $correct_answer, $total_options);
        
        try {
            $response = $this->callOpenAI($prompt);
            return $this->parseAnswerResponse($response, $correct_answer);
        } catch (Exception $e) {
            error_log("AI Answer Generation Error: " . $e->getMessage());
            return $this->generateMockAnswerOptions($correct_answer, $total_options);
        }
    }
    
    /**
     * Build prompt for question generation
     */
    private function buildQuestionPrompt($topic, $count, $difficulty) {
        $difficulty_desc = [
            'beginner' => 'basic concepts and definitions',
            'intermediate' => 'practical applications and understanding',
            'advanced' => 'critical thinking and complex scenarios'
        ];
        
        return <<<PROMPT
Generate exactly $count multiple-choice quiz questions about the topic: "$topic"

Difficulty level: $difficulty (focusing on {$difficulty_desc[$difficulty]})

For each question, provide your response in this exact JSON format:
[
    {
        "question": "The question text here?",
        "correct_answer": "The correct answer option text",
        "incorrect_options": [
            "Incorrect option 1",
            "Incorrect option 2",
            "Incorrect option 3"
        ],
        "explanation": "Brief explanation for the correct answer"
    }
]

Make questions clear, concise, and educational. Ensure incorrect options are plausible but clearly wrong.
Return ONLY valid JSON, no additional text.
PROMPT;
    }
    
    /**
     * Build prompt for answer option generation
     */
    private function buildAnswerPrompt($question, $correct_answer, $total_options) {
        $additional_count = $total_options - 1;
        
        return <<<PROMPT
For the following question and correct answer, generate $additional_count plausible but incorrect alternative answers.

Question: "$question"
Correct Answer: "$correct_answer"

Provide your response in this exact JSON format:
{
    "options": [
        {
            "text": "The correct answer",
            "is_correct": true
        },
        {
            "text": "Plausible incorrect option 1",
            "is_correct": false
        },
        {
            "text": "Plausible incorrect option 2",
            "is_correct": false
        },
        {
            "text": "Plausible incorrect option 3",
            "is_correct": false
        }
    ]
}

Make incorrect options similar in length and style to the correct answer. They should be challenging but clearly wrong upon reflection.
Return ONLY valid JSON, no additional text.
PROMPT;
    }
    
    /**
     * Call OpenAI API
     */
    private function callOpenAI($prompt) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => OPENAI_API_URL,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->api_key,
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert quiz question writer. Generate clear, accurate, and educationally sound multiple-choice questions.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => OPENAI_MAX_TOKENS,
            ])
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception("API Request Error: $error");
        }
        
        if ($http_code !== 200) {
            throw new Exception("API Error (Code $http_code): $response");
        }
        
        $data = json_decode($response, true);
        
        if (!$data || empty($data['choices'])) {
            throw new Exception("Invalid API Response");
        }
        
        return $data['choices'][0]['message']['content'] ?? '';
    }
    
    /**
     * Parse question generation response
     */
    private function parseQuestionResponse($response) {
        try {
            // Try to extract JSON from response
            $json = json_decode($response, true);
            
            if (!is_array($json)) {
                throw new Exception("Invalid JSON format");
            }
            
            $questions = [];
            
            foreach ($json as $item) {
                if (empty($item['question']) || empty($item['correct_answer'])) {
                    continue;
                }
                
                $questions[] = [
                    'question' => trim($item['question']),
                    'correct_answer' => trim($item['correct_answer']),
                    'incorrect_options' => array_map('trim', $item['incorrect_options'] ?? []),
                    'explanation' => trim($item['explanation'] ?? '')
                ];
            }
            
            return $questions;
        } catch (Exception $e) {
            error_log("Parse Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Parse answer generation response
     */
    private function parseAnswerResponse($response, $correct_answer) {
        try {
            $data = json_decode($response, true);
            
            if (!isset($data['options']) || !is_array($data['options'])) {
                throw new Exception("Invalid response format");
            }
            
            // Shuffle options
            $options = $data['options'];
            shuffle($options);
            
            return $options;
        } catch (Exception $e) {
            error_log("Parse Error: " . $e->getMessage());
            return $this->generateMockAnswerOptions($correct_answer);
        }
    }
    
    /**
     * Generate mock questions (without API)
     */
    private function generateMockQuestions($topic, $count, $difficulty) {
        $questions = [];
        
        $templates = [
            [
                'q' => 'What is the primary definition of {topic}?',
                'a' => 'The fundamental concept underlying {topic}',
                'opts' => ['A secondary aspect of {topic}', 'An outcome of {topic}', 'An alternative term']
            ],
            [
                'q' => 'Why is {topic} important in modern applications?',
                'a' => 'It provides essential foundation for current practices',
                'opts' => ['It is no longer relevant', 'It was replaced by newer methods', 'It is only theoretical']
            ],
            [
                'q' => 'How would you apply {topic} in a real-world scenario?',
                'a' => 'By implementing its principles systematically and thoughtfully',
                'opts' => ['By ignoring best practices', 'By using outdated methods', 'By applying randomly']
            ],
            [
                'q' => 'Which of these is a key characteristic of {topic}?',
                'a' => 'It requires careful consideration and planning',
                'opts' => ['It is always simple', 'It never changes', 'It requires no expertise']
            ],
            [
                'q' => 'What would be the consequence of misunderstanding {topic}?',
                'a' => 'Significant errors in implementation and outcomes',
                'opts' => ['No real impact', 'Only minor issues', 'Complete success guaranteed']
            ]
        ];
        
        for ($i = 0; $i < $count; $i++) {
            $template = $templates[$i % count($templates)];
            $questions[] = [
                'question' => str_replace('{topic}', $topic, $template['q']),
                'correct_answer' => str_replace('{topic}', $topic, $template['a']),
                'incorrect_options' => array_map(
                    fn($o) => str_replace('{topic}', $topic, $o),
                    $template['opts']
                ),
                'explanation' => 'This is the most accurate and comprehensive answer regarding ' . strtolower($topic)
            ];
        }
        
        return $questions;
    }
    
    /**
     * Generate mock answer options (without API)
     */
    private function generateMockAnswerOptions($correct_answer, $total_options = 4) {
        $options = [
            ['text' => $correct_answer, 'is_correct' => true],
        ];
        
        // Generate plausible incorrect options
        $incorrect_starters = [
            'The opposite of what the question asks for',
            'A related but different concept',
            'A common misconception about the topic',
            'An outdated understanding',
            'An overly specific related point'
        ];
        
        for ($i = 1; $i < $total_options; $i++) {
            $options[] = [
                'text' => $incorrect_starters[$i - 1] . ' regarding ' . substr($correct_answer, 0, 30) . '...',
                'is_correct' => false
            ];
        }
        
        shuffle($options);
        return $options;
    }
}

?>
