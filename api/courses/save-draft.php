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
    
    // Récupérer l'ID du cours depuis l'URL ou le formulaire
    $courseId = intval($_POST['course_id'] ?? $_GET['id'] ?? 0);
    
    if (!$courseId) {
        throw new Exception('ID de cours manquant');
    }
    
    $userId = SessionManager::getUserId();
    $coursModel = new Cours();
    
    // Vérifier que le cours appartient à l'instructeur
    $course = $coursModel->getById($courseId);
    if (!$course || $course['instructeur_id'] != $userId) {
        throw new Exception('Accès non autorisé');
    }
    
    // Préparer les données du brouillon
    $draftData = [];
    
    if (isset($_POST['titre'])) {
        $draftData['titre'] = Security::sanitize($_POST['titre']);
    }
    if (isset($_POST['description'])) {
        $draftData['description'] = Security::sanitize($_POST['description']);
    }
    if (isset($_POST['categorie'])) {
        $draftData['categorie'] = Security::sanitize($_POST['categorie']);
    }
    if (isset($_POST['niveau'])) {
        $draftData['niveau'] = Security::sanitize($_POST['niveau']);
    }
    if (isset($_POST['duree_heures'])) {
        $draftData['duree_heures'] = intval($_POST['duree_heures']);
    }
    if (isset($_POST['prix'])) {
        $draftData['prix'] = floatval($_POST['prix']);
    }
    if (isset($_POST['image_url'])) {
        $draftData['image_url'] = Security::sanitize($_POST['image_url']);
    }
    
    // Garder le statut brouillon lors de la sauvegarde automatique
    $draftData['statut'] = 'brouillon';
    
    // Mettre à jour le cours
    $coursModel->update($courseId, $draftData);
    
    $response['success'] = true;
    $response['message'] = 'Brouillon sauvegardé';
    $response['timestamp'] = date('H:i:s');
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
