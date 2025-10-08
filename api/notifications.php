<?php
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../models/Notification.php';
require_once '../utils/Security.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

SessionManager::start();
SessionManager::requireAuth();

try {
    $notificationModel = new Notification();
    $userId = SessionManager::getUserId();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'unread_count':
                    $count = $notificationModel->getUnreadCount($userId);
                    $result = [
                        'success' => true,
                        'data' => ['count' => $count]
                    ];
                    break;
                    
                case 'recent':
                    $limit = $_GET['limit'] ?? 5;
                    $notifications = $notificationModel->getRecentNotifications($userId, $limit);
                    $result = [
                        'success' => true,
                        'data' => $notifications
                    ];
                    break;
                    
                default:
                    $limit = $_GET['limit'] ?? 20;
                    $offset = $_GET['offset'] ?? 0;
                    $notifications = $notificationModel->getUserNotifications($userId, $limit, $offset);
                    $result = [
                        'success' => true,
                        'data' => $notifications
                    ];
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!Security::verifyCSRFToken($input['_token'] ?? '')) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            switch ($action) {
                case 'mark_read':
                    $notificationId = $input['notification_id'] ?? null;
                    if (!$notificationId) {
                        throw new Exception('ID de notification requis');
                    }
                    
                    $notificationModel->markAsRead($notificationId, $userId);
                    $result = [
                        'success' => true,
                        'message' => 'Notification marquée comme lue'
                    ];
                    break;
                    
                case 'mark_all_read':
                    $notificationModel->markAllAsRead($userId);
                    $result = [
                        'success' => true,
                        'message' => 'Toutes les notifications marquées comme lues'
                    ];
                    break;
                    
                default:
                    throw new Exception('Action non reconnue');
            }
            break;
            
        case 'DELETE':
            $input = json_decode(file_get_contents('php://input'), true);
            $notificationId = $_GET['id'] ?? null;
            
            if (!$notificationId) {
                throw new Exception('ID de notification requis');
            }
            
            if (!Security::verifyCSRFToken($input['_token'] ?? '')) {
                throw new Exception(ERROR_MESSAGES['INVALID_TOKEN']);
            }
            
            $notificationModel->delete($notificationId, $userId);
            $result = [
                'success' => true,
                'message' => 'Notification supprimée'
            ];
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