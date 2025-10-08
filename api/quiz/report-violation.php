<?php
/**
 * API pour signaler une violation de sécurité
 */
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../config/database.php';
require_once '../../utils/QuizSecurity.php';

SessionManager::start();

header('Content-Type: application/json');

if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $examId = (int)($input['exam_id'] ?? 0);
    $userId = SessionManager::getUserId();
    $sessionToken = $input['session_token'] ?? '';
    $violationType = $input['violation_type'] ?? '';
    $violationData = $input['violation_data'] ?? [];
    
    if (!$examId || !$sessionToken || !$violationType) {
        throw new Exception('Paramètres manquants');
    }
    
    $security = new QuizSecurity();
    
    // Valider la session
    $sessionCheck = $security->validateExamSession($userId, $examId);
    if (!$sessionCheck['valid']) {
        throw new Exception('Session invalide');
    }
    
    // Détecter et traiter la violation
    $response = $security->detectCheatingAttempt($userId, $examId, $violationType, $violationData);
    
    echo json_encode([
        'success' => true,
        'action' => $response['action'],
        'message' => $response['message']
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
