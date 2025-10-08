<?php
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../config/database.php';
require_once '../../utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = SessionManager::getUserId();
    $lessonId = intval($input['lesson_id'] ?? 0);
    $notes = Security::sanitize($input['notes'] ?? '');
    
    if (!$lessonId) {
        throw new Exception('ID de leçon manquant');
    }
    
    $db = Database::getInstance()->getConnection();
    
    // Vérifier si des notes existent déjà
    $checkSql = "SELECT id FROM user_lesson_notes WHERE user_id = ? AND lesson_id = ?";
    $stmt = $db->prepare($checkSql);
    $stmt->execute([$userId, $lessonId]);
    
    if ($stmt->fetch()) {
        // Mettre à jour les notes existantes
        $sql = "UPDATE user_lesson_notes SET notes = ?, updated_at = NOW() WHERE user_id = ? AND lesson_id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$notes, $userId, $lessonId]);
    } else {
        // Créer de nouvelles notes
        $sql = "INSERT INTO user_lesson_notes (user_id, lesson_id, notes, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())";
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $lessonId, $notes]);
    }
    
    $response['success'] = true;
    $response['message'] = 'Notes sauvegardées';
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
