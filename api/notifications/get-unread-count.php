<?php
/**
 * API pour obtenir le nombre de notifications non lues
 */
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../config/database.php';

SessionManager::start();

header('Content-Type: application/json');

if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

try {
    $userId = SessionManager::getUserId();
    $db = Database::getInstance();
    
    $sql = "SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND is_read = 0";
    
    $stmt = $db->query($sql, [$userId]);
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'count' => (int)$result['count']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur'
    ]);
}
?>
