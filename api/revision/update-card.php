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

if (!isset($data['card_id']) || !isset($data['quality']) || !isset($data['time_spent'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$userId = $_SESSION['user']['id'];
$cardId = $data['card_id'];
$quality = intval($data['quality']);
$timeSpent = intval($data['time_spent']);

// Valider la qualité (1-5)
if ($quality < 1 || $quality > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Qualité invalide']);
    exit();
}

try {
    $spacedRep = new SpacedRepetition();
    
    // Mettre à jour la carte
    $result = $spacedRep->updateCard($cardId, $userId, $quality, $timeSpent);
    
    if ($result) {
        // Calculer les points gagnés
        $points = 0;
        if ($quality >= 3) {
            $points = 5; // Points de base
            if ($quality == 5) {
                $points = 10; // Bonus pour réponse facile
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Carte mise à jour',
            'points' => $points,
            'next_review' => $result['next_review_date'] ?? null
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}
