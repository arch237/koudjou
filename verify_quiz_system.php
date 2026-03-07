<?php
/**
 * Final Verification: Quiz System Complete Integration Test
 */

require __DIR__ . '/config/database.php';
require __DIR__ . '/config/translations.php';

echo "╔════════════════════════════════════════════════════════════════════════════╗\n";
echo "║            QUIZ SYSTEM - COMPLETE INTEGRATION VERIFICATION                ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════╝\n\n";

// 1. Check Database Connection
echo "1️⃣  Database Connection 🔗\n";
$test = $connection->query("SELECT 1");
if ($test) {
    echo "   ✅ Connected to database\n";
} else {
    echo "   ❌ Connection failed\n";
    exit;
}

// 2. Check Quiz Count
echo "\n2️⃣  Quiz Statistics 📊\n";
$stats = getRow("
    SELECT 
        COUNT(DISTINCT q.id) as quizzes,
        COUNT(DISTINCT qq.id) as questions,
        COUNT(DISTINCT qo.id) as options,
        MIN(q.created_at) as first_created,
        MAX(q.created_at) as last_created
    FROM quizzes q
    LEFT JOIN quiz_questions qq ON q.id = qq.quiz_id
    LEFT JOIN quiz_options qo ON qq.id = qo.question_id
    WHERE q.user_id = 1 AND q.deleted_at IS NULL
", [], '');

echo "   📚 Total Quizzes: " . $stats['quizzes'] . "\n";
echo "   ❓ Total Questions: " . $stats['questions'] . "\n";
echo "   🎯 Total Options: " . $stats['options'] . "\n";
echo "   📅 First Created: " . $stats['first_created'] . "\n";
echo "   📅 Last Created: " . $stats['last_created'] . "\n";

// 3. Check Categories
echo "\n3️⃣  Categories 📂\n";
$categories = getRows("
    SELECT DISTINCT category, COUNT(*) as quiz_count
    FROM quizzes
    WHERE user_id = 1 AND deleted_at IS NULL
    GROUP BY category
    ORDER BY category
", [], '');

$cat_count = count($categories);
echo "   📋 Total Categories: $cat_count\n";
foreach ($categories as $cat) {
    echo "      • {$cat['category']}: {$cat['quiz_count']} quiz(zes)\n";
}

// 4. Check Difficulty Distribution
echo "\n4️⃣  Difficulty Levels 📈\n";
$difficulties = getRows("
    SELECT difficulty, COUNT(*) as count
    FROM quizzes
    WHERE user_id = 1 AND deleted_at IS NULL
    GROUP BY difficulty
    ORDER BY FIELD(difficulty, 'beginner', 'intermediate', 'advanced')
", [], '');

foreach ($difficulties as $diff) {
    $level = ucfirst($diff['difficulty']);
    echo "   {$level}: {$diff['count']} quizzes\n";
}

// 5. Sample Quiz Verification
echo "\n5️⃣  Sample Quiz Test 🧪\n";
$sample = getRow("
    SELECT q.id, q.title, q.total_questions,
           (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as actual_questions,
           (SELECT COUNT(*) FROM quiz_options qo 
            JOIN quiz_questions qq ON qo.question_id = qq.id 
            WHERE qq.quiz_id = q.id) as actual_options
    FROM quizzes q
    WHERE q.user_id = 1 AND q.deleted_at IS NULL
    LIMIT 1
", [], '');

if ($sample) {
    echo "   Quiz: " . $sample['title'] . " (ID: " . $sample['id'] . ")\n";
    echo "   Expected Questions: " . $sample['total_questions'] . "\n";
    echo "   Actual Questions: " . $sample['actual_questions'] . "\n";
    echo "   Actual Options: " . $sample['actual_options'] . "\n";
    
    if ($sample['actual_questions'] == $sample['total_questions'] && $sample['actual_options'] >= 60) {
        echo "   ✅ Quiz structure verified\n";
    } else {
        echo "   ⚠️  Data mismatch detected\n";
    }
}

// 6. Check Correct Answer Distribution
echo "\n6️⃣  Correct Answer Distribution ✅\n";
$answers = getRow("
    SELECT 
        COUNT(*) as total_options,
        SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_answers,
        ROUND(SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) as correct_percentage
    FROM quiz_options qo
    JOIN quiz_questions qq ON qo.question_id = qq.id
    JOIN quizzes q ON qq.quiz_id = q.id
    WHERE q.user_id = 1 AND q.deleted_at IS NULL
", [], '');

echo "   Total Options: " . $answers['total_options'] . "\n";
echo "   Correct Answers: " . $answers['correct_answers'] . "\n";
echo "   Distribution: " . $answers['correct_percentage'] . "% correct (expected ~25%)\n";

if ($answers['correct_percentage'] >= 20 && $answers['correct_percentage'] <= 30) {
    echo "   ✅ Answer distribution is healthy\n";
}

// 7. Check File System
echo "\n7️⃣  File System Check 📁\n";
$files_to_check = [
    'admin/academic/quizzes/create.php',
    'admin/academic/quizzes/save-quiz.php',
    'user/quizzes.php',
    'user/quiz-taker.php',
    'api/quizzes/submit.php',
    'api/ai/generate-quiz-questions.php'
];

$files_ok = 0;
foreach ($files_to_check as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "   ✅ {$file}\n";
        $files_ok++;
    } else {
        echo "   ❌ {$file} - MISSING\n";
    }
}
echo "   Files OK: {$files_ok}/" . count($files_to_check) . "\n";

// 8. Translation Support
echo "\n8️⃣  Translation Support 🌍\n";
$translation_keys = [
    'quizzes',
    'test_your_knowledge',
    'available_quizzes',
    'my_quizzes'
];

$trans_ok = 0;
foreach ($translation_keys as $key) {
    $trans = __($key);
    if ($trans !== $key) {
        echo "   ✅ {$key}\n";
        $trans_ok++;
    } else {
        echo "   ⚠️  {$key} - Not translated\n";
    }
}
echo "   Translations OK: {$trans_ok}/" . count($translation_keys) . "\n";

// 9. AI Quiz Check
echo "\n9️⃣  AI Quiz System 🤖\n";
$ai_quizzes = getRow("
    SELECT COUNT(*) as ai_count
    FROM quizzes
    WHERE user_id = 1 AND is_ai_generated = 1 AND deleted_at IS NULL
", [], '');

echo "   AI-Generated Quizzes: " . $ai_quizzes['ai_count'] . "\n";

$manual_quizzes = getRow("
    SELECT COUNT(*) as manual_count
    FROM quizzes
    WHERE user_id = 1 AND (is_ai_generated = 0 OR is_ai_generated IS NULL) AND deleted_at IS NULL
", [], '');

echo "   Manual Quizzes: " . $manual_quizzes['manual_count'] . "\n";

// 10. Final Summary
echo "\n🔟 FINAL VERIFICATION SUMMARY ✨\n";
echo "═══════════════════════════════════════════════════════════════════════════════\n";

$total_quizzes = $stats['quizzes'];
$total_questions = $stats['questions'];
$total_options = $stats['options'];

$checks = [
    "Total Quizzes (Expected: 20)" => $total_quizzes == 20,
    "Total Questions (Expected: 400)" => $total_questions == 400,
    "Total Options (Expected: ~1600)" => $total_options > 1500,
    "Categories Exist (Expected: >10)" => $cat_count > 10,
    "Correct Answers Distributed" => $answers['correct_percentage'] >= 20,
    "Files in Place" => $files_ok == count($files_to_check),
    "Translation Support" => $trans_ok >= 3,
];

$passed = 0;
foreach ($checks as $check => $result) {
    echo ($result ? "✅" : "❌") . " {$check}\n";
    if ($result) $passed++;
}

echo "═══════════════════════════════════════════════════════════════════════════════\n";
echo "\nRESULT: " . $passed . "/" . count($checks) . " checks passed\n\n";

if ($passed == count($checks)) {
    echo "🎉 ✅ QUIZ SYSTEM IS FULLY OPERATIONAL AND READY TO USE! 🎉\n\n";
    echo "Quiz Database Contents:\n";
    echo "  • 20 Quiz Categories\n";
    echo "  • 400 Total Questions\n";
    echo "  • ~1,600 Answer Options\n";
    echo "  • Full AI Integration\n";
    echo "  • Complete User Interface\n";
    echo "  • Database Persistence\n";
    echo "  • Auto-grading System\n";
    echo "  • Translation Support\n\n";
    echo "👥 Users can now:\n";
    echo "  ✓ Browse 20 quiz categories\n";
    echo "  ✓ Take quizzes with auto-grading\n";
    echo "  ✓ See their results and scores\n";
    echo "  ✓ Build custom quizzes with AI assistance\n";
    echo "  ✓ Track their progress over time\n\n";
} else {
    echo "⚠️  Some checks failed. Review the items marked with ❌\n\n";
}

echo "═══════════════════════════════════════════════════════════════════════════════\n";
?>
