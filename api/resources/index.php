<?php
/**
 * Online Resources API Endpoint
 * Provides access to online educational resources and APIs
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session
session_start();

// Required files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';

// Set headers
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit();
}

// Get request parameters
$action = $_GET['action'] ?? 'list';
$query = $_GET['q'] ?? '';
$category = $_GET['category'] ?? 'all';

try {
    switch ($action) {
        case 'search':
            // Search online resources
            $results = searchOnlineResources($query, $category);
            echo json_encode([
                'success' => true,
                'results' => $results
            ]);
            break;

        case 'categories':
            // Get available categories
            echo json_encode([
                'success' => true,
                'categories' => [
                    'academic' => 'Academic Papers & Research',
                    'tutorials' => 'Tutorials & Guides',
                    'videos' => 'Educational Videos',
                    'tools' => 'Development Tools',
                    'news' => 'Technology News',
                    'books' => 'Online Books & Documentation'
                ]
            ]);
            break;

        case 'featured':
            // Get featured resources
            echo json_encode([
                'success' => true,
                'resources' => getFeaturedResources()
            ]);
            break;

        default:
            // List available resource types
            echo json_encode([
                'success' => true,
                'resources' => [
                    [
                        'id' => 'academic_search',
                        'title' => 'Academic Search',
                        'description' => 'Search academic papers and research articles',
                        'category' => 'academic',
                        'url' => '#',
                        'type' => 'search'
                    ],
                    [
                        'id' => 'tutorial_search',
                        'title' => 'Tutorial Search',
                        'description' => 'Find programming tutorials and guides',
                        'category' => 'tutorials',
                        'url' => '#',
                        'type' => 'search'
                    ],
                    [
                        'id' => 'video_library',
                        'title' => 'Video Library',
                        'description' => 'Access educational videos and courses',
                        'category' => 'videos',
                        'url' => '#',
                        'type' => 'browse'
                    ],
                    [
                        'id' => 'dev_tools',
                        'title' => 'Developer Tools',
                        'description' => 'Browse development tools and resources',
                        'category' => 'tools',
                        'url' => '#',
                        'type' => 'browse'
                    ]
                ]
            ]);
            break;
    }

} catch (Exception $e) {
    error_log('Resources API error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to access online resources'
    ]);
}

/**
 * Search online resources
 */
function searchOnlineResources($query, $category) {
    // This is a mock implementation - in a real system, you would integrate with APIs like:
    // - Google Scholar API
    // - YouTube Data API
    // - GitHub API
    // - Stack Exchange API
    // - etc.

    $results = [];

    if (empty($query)) {
        return $results;
    }

    // Mock results based on category
    switch ($category) {
        case 'academic':
            $results = [
                [
                    'id' => 'mock_paper_1',
                    'title' => 'Advanced Machine Learning Techniques',
                    'description' => 'A comprehensive study on modern ML algorithms and their applications.',
                    'url' => 'https://scholar.google.com/mock-paper-1',
                    'source' => 'Google Scholar',
                    'type' => 'academic',
                    'published_date' => '2023-12-15'
                ],
                [
                    'id' => 'mock_paper_2',
                    'title' => 'Web Development Best Practices',
                    'description' => 'Research on modern web development methodologies and frameworks.',
                    'url' => 'https://scholar.google.com/mock-paper-2',
                    'source' => 'Google Scholar',
                    'type' => 'academic',
                    'published_date' => '2023-11-20'
                ]
            ];
            break;

        case 'tutorials':
            $results = [
                [
                    'id' => 'mock_tutorial_1',
                    'title' => 'Complete PHP Guide for Beginners',
                    'description' => 'Step-by-step tutorial covering PHP fundamentals to advanced concepts.',
                    'url' => 'https://tutorialsite.com/php-guide',
                    'source' => 'TutorialSite',
                    'type' => 'tutorial',
                    'difficulty' => 'beginner'
                ],
                [
                    'id' => 'mock_tutorial_2',
                    'title' => 'JavaScript ES6+ Features',
                    'description' => 'Learn modern JavaScript features and best practices.',
                    'url' => 'https://tutorialsite.com/js-es6',
                    'source' => 'TutorialSite',
                    'type' => 'tutorial',
                    'difficulty' => 'intermediate'
                ]
            ];
            break;

        case 'videos':
            $results = [
                [
                    'id' => 'mock_video_1',
                    'title' => 'Introduction to React Development',
                    'description' => 'Complete course on building modern React applications.',
                    'url' => 'https://youtube.com/watch?v=mock-video-1',
                    'source' => 'YouTube',
                    'type' => 'video',
                    'duration' => '2:30:00',
                    'views' => '150000'
                ]
            ];
            break;

        case 'tools':
            $results = [
                [
                    'id' => 'mock_tool_1',
                    'title' => 'Visual Studio Code',
                    'description' => 'Powerful code editor with extensive plugin ecosystem.',
                    'url' => 'https://code.visualstudio.com/',
                    'source' => 'Microsoft',
                    'type' => 'tool',
                    'category' => 'editor'
                ],
                [
                    'id' => 'mock_tool_2',
                    'title' => 'GitHub',
                    'description' => 'Version control and collaboration platform for developers.',
                    'url' => 'https://github.com/',
                    'source' => 'Microsoft',
                    'type' => 'tool',
                    'category' => 'version-control'
                ]
            ];
            break;

        default:
            // General search across all categories
            $results = [
                [
                    'id' => 'mock_general_1',
                    'title' => 'Programming Fundamentals',
                    'description' => 'Essential concepts every developer should know.',
                    'url' => 'https://example.com/programming-fundamentals',
                    'source' => 'Example Site',
                    'type' => 'general'
                ]
            ];
            break;
    }

    // Filter results by query
    if (!empty($query)) {
        $results = array_filter($results, function($result) use ($query) {
            $search_text = strtolower($result['title'] . ' ' . $result['description']);
            return strpos($search_text, strtolower($query)) !== false;
        });
    }

    return array_values($results);
}

/**
 * Get featured resources
 */
function getFeaturedResources() {
    return [
        [
            'id' => 'featured_1',
            'title' => 'MDN Web Docs',
            'description' => 'Comprehensive web development documentation and tutorials.',
            'url' => 'https://developer.mozilla.org/',
            'category' => 'documentation',
            'featured' => true
        ],
        [
            'id' => 'featured_2',
            'title' => 'Stack Overflow',
            'description' => 'Q&A community for programmers.',
            'url' => 'https://stackoverflow.com/',
            'category' => 'community',
            'featured' => true
        ],
        [
            'id' => 'featured_3',
            'title' => 'GitHub',
            'description' => 'Code hosting and collaboration platform.',
            'url' => 'https://github.com/',
            'category' => 'tools',
            'featured' => true
        ],
        [
            'id' => 'featured_4',
            'title' => 'freeCodeCamp',
            'description' => 'Free coding tutorials and certifications.',
            'url' => 'https://www.freecodecamp.org/',
            'category' => 'education',
            'featured' => true
        ]
    ];
}
?>