<?php
session_start();
require_once '../../config/database.php';
require_once '../../models/SpacedRepetition.php';

// Vérifier l'authentification
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Obtenir les données POST
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

$userId = $_SESSION['user']['id'];

try {
    $spacedRep = new SpacedRepetition();
    
    // Mettre à jour les paramètres
    $result = $spacedRep->updateUserSettings($userId, $data);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Paramètres mis à jour avec succès'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour des paramètres'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}
