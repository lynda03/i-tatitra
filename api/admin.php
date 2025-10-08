<?php
require_once '../config/constants.php';
require_once '../controllers/AdminController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $adminController = new AdminController();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'stats':
                    $period = $_GET['period'] ?? '30days';
                    $result = $adminController->getDetailedStats($period);
                    break;
                    
                case 'users':
                    $filters = [
                        'role' => $_GET['role'] ?? null,
                        'status' => $_GET['status'] ?? null,
                        'search' => $_GET['search'] ?? null
                    ];
                    $result = $adminController->getUsers($filters);
                    break;
                    
                case 'courses':
                    $filters = [
                        'type_permis' => $_GET['type_permis'] ?? null,
                        'niveau' => $_GET['niveau'] ?? null,
                        'status' => $_GET['status'] ?? null
                    ];
                    $result = $adminController->getCourses($filters);
                    break;
                    
                case 'questions':
                    $filters = [
                        'difficulte' => $_GET['difficulte'] ?? null,
                        'lecon_id' => $_GET['lecon_id'] ?? null
                    ];
                    $result = $adminController->getQuestions($filters);
                    break;
                    
                case 'export':
                    $type = $_GET['type'] ?? 'users';
                    $format = $_GET['format'] ?? 'csv';
                    $result = $adminController->exportData($type, $format);
                    
                    if ($result['success']) {
                        header('Content-Type: ' . $result['content_type']);
                        header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
                        echo $result['data'];
                        exit();
                    }
                    break;
                    
                default:
                    $result = $adminController->getDashboardStats();
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'create_user':
                    $result = $adminController->createUser($input, $input['_token'] ?? '');
                    break;
                    
                case 'create_course':
                    $result = $adminController->createCourse($input, $input['_token'] ?? '');
                    break;
                    
                case 'create_question':
                    $result = $adminController->createQuestion($input, $input['_token'] ?? '');
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $_GET['id'] ?? null;
            
            if (!$id) {
                throw new Exception('ID requis pour la mise à jour');
            }
            
            switch ($action) {
                case 'update_user':
                    $result = $adminController->updateUser($id, $input, $input['_token'] ?? '');
                    break;
                    
                case 'toggle_user_status':
                    $result = $adminController->toggleUserStatus($id, $input['_token'] ?? '');
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        case 'DELETE':
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $_GET['id'] ?? null;
            
            if (!$id) {
                throw new Exception('ID requis pour la suppression');
            }
            
            switch ($action) {
                case 'delete_user':
                    $result = $adminController->deleteUser($id, $input['_token'] ?? '');
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        default:
            throw new Exception('Méthode HTTP non supportée');
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>