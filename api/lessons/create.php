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
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }
    
    // Vérifier le token CSRF
    if (!isset($_POST[CSRF_TOKEN_NAME]) || !SessionManager::validateCSRFToken($_POST[CSRF_TOKEN_NAME])) {
        throw new Exception('Token CSRF invalide');
    }
    
    // Valider les données
    $chapterId = intval($_POST['chapter_id'] ?? 0);
    $titre = Security::sanitize($_POST['lesson_titre'] ?? '');
    $type = Security::sanitize($_POST['lesson_type'] ?? 'texte');
    $contenu = Security::sanitize($_POST['lesson_contenu'] ?? '');
    $duree = intval($_POST['lesson_duree'] ?? 10);
    $ordre = intval($_POST['lesson_ordre'] ?? 1);
    
    if (!$chapterId || !$titre) {
        throw new Exception('Données manquantes');
    }
    
    $coursModel = new Cours();
    
    // Créer la leçon
    $data = [
        'chapitre_id' => $chapterId,
        'titre' => $titre,
        'type_contenu' => $type,
        'contenu' => $contenu,
        'duree_minutes' => $duree,
        'ordre' => $ordre
    ];
    
    $lessonId = $coursModel->addLesson($data);
    
    $response['success'] = true;
    $response['message'] = 'Leçon créée avec succès';
    $response['lesson_id'] = $lessonId;
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
