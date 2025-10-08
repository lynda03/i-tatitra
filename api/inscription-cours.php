<?php
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../models/Cours.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$coursId = $_POST['cours_id'] ?? 0;
if (!$coursId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de cours manquant']);
    exit;
}

try {
    $coursModel = new Cours();
    
    // Vérifier que le cours existe
    $cours = $coursModel->getById($coursId);
    if (!$cours) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Cours introuvable']);
        exit;
    }
    
    // Inscrire l'utilisateur
    $result = $coursModel->inscrireUtilisateur($_SESSION['user_id'], $coursId);
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Inscription réussie',
            'points' => 5
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Vous êtes déjà inscrit à ce cours'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur lors de l\'inscription: ' . $e->getMessage()
    ]);
}
?>
