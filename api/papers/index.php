<?php
/**
 * Papers API Endpoints
 */

session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';
require_once __DIR__ . '/../../functions/papers.php';

header('Content-Type: application/json');

requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];

try {
    switch ($method) {
        case 'POST':
            if ($action === 'create') {
                // Only admins can create papers
                $userRole = $_SESSION['role'] ?? 'user';
                if ($userRole !== 'admin') {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Only admins can create papers']);
                    exit;
                }
                
                $data = [
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'content' => $_POST['content'] ?? '',
                    'category' => $_POST['category'] ?? '',
                    'tags' => $_POST['tags'] ?? '',
                    'status' => $_POST['status'] ?? 'draft',
                    'visibility' => $_POST['visibility'] ?? 'public'
                ];
                
                $result = createPaper($userId, $data);
                
                if ($result['success'] && isset($_FILES['file'])) {
                    uploadPaperFile($_FILES['file'], $result['paper_id'], $userId);
                }
                
                echo json_encode($result);
            } elseif ($action === 'like') {
                $paperId = $_POST['paper_id'] ?? 0;
                $result = likePaper($paperId, $userId);
                echo json_encode($result);
            } elseif ($action === 'unlike') {
                $paperId = $_POST['paper_id'] ?? 0;
                $result = unlikePaper($paperId, $userId);
                echo json_encode($result);
            }
            break;
            
        case 'GET':
            if ($action === 'list') {
                $page = $_GET['page'] ?? 1;
                $result = getUserPapers($userId, $page);
                echo json_encode(['success' => true, 'data' => $result]);
            } elseif ($action === 'public') {
                $page = $_GET['page'] ?? 1;
                $search = $_GET['search'] ?? '';
                $result = getPublicPapers($page, 10, $search);
                echo json_encode(['success' => true, 'data' => $result]);
            } elseif ($action === 'get') {
                $paperId = $_GET['id'] ?? 0;
                $paper = getPaper($paperId);
                incrementPaperViews($paperId);
                echo json_encode(['success' => true, 'data' => $paper]);
            }
            break;
            
        case 'PUT':
            $paperId = $_GET['id'] ?? 0;
            parse_str(file_get_contents("php://input"), $_PUT);
            
            $data = [
                'title' => $_PUT['title'] ?? '',
                'description' => $_PUT['description'] ?? '',
                'content' => $_PUT['content'] ?? '',
                'category' => $_PUT['category'] ?? '',
                'tags' => $_PUT['tags'] ?? '',
                'status' => $_PUT['status'] ?? 'draft',
                'visibility' => $_PUT['visibility'] ?? 'public'
            ];
            
            $result = updatePaper($paperId, $userId, $data);
            echo json_encode($result);
            break;
            
        case 'DELETE':
            $paperId = $_GET['id'] ?? 0;
            $result = deletePaper($paperId, $userId);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
