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

if (!isset($data['cards_reviewed']) || !isset($data['total_time'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$userId = $_SESSION['user']['id'];

try {
    $spacedRep = new SpacedRepetition();
    
    // Terminer la session
    $result = $spacedRep->endSession($userId, [
        'cards_reviewed' => $data['cards_reviewed'],
        'cards_correct' => $data['cards_correct'] ?? 0,
        'average_quality' => $data['average_quality'] ?? 0,
        'time_spent' => $data['total_time']
    ]);
    
    if ($result) {
        // Calculer les points bonus de fin de session
        $bonusPoints = 0;
        
        // Bonus pour avoir terminé une session
        $bonusPoints += 10;
        
        // Bonus basé sur le taux de réussite
        if ($data['cards_reviewed'] > 0) {
            $successRate = ($data['cards_correct'] / $data['cards_reviewed']) * 100;
            if ($successRate >= 80) {
                $bonusPoints += 20; // Excellent
            } elseif ($successRate >= 60) {
                $bonusPoints += 10; // Bon
            }
        }
        
        // Bonus pour session longue
        if ($data['total_time'] >= 600) { // 10 minutes ou plus
            $bonusPoints += 15;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Session terminée avec succès',
            'bonus_points' => $bonusPoints,
            'total_points' => $data['points_earned'] + $bonusPoints,
            'session_id' => $result
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la fin de session'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}
