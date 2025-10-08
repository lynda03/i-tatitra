<?php
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../models/Cours.php';
require_once '../../utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();
SessionManager::requireRole('INSTRUCTEUR');

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    $lessonId = intval($input['lesson_id'] ?? 0);
    
    if (!$lessonId) {
        throw new Exception('ID de leçon manquant');
    }
    
    $coursModel = new Cours();
    
    // Supprimer la leçon
    $coursModel->deleteLesson($lessonId);
    
    $response['success'] = true;
    $response['message'] = 'Leçon supprimée avec succès';
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
