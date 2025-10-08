<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Vérifier l'authentification
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$userId = $_SESSION['user']['id'];

try {
    $db->beginTransaction();
    
    // Supprimer toutes les sessions de révision
    $stmt = $db->prepare("DELETE FROM revision_sessions WHERE user_id = ?");
    $stmt->execute([$userId]);
    $sessionsDeleted = $stmt->rowCount();
    
    // Réinitialiser les dates de dernière révision des cartes mais garder les intervalles
    $stmt = $db->prepare("
        UPDATE revision_cards 
        SET last_reviewed_at = NULL
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $cardsUpdated = $stmt->rowCount();
    
    // Mettre à jour les statistiques de gamification
    $stmt = $db->prepare("
        UPDATE user_gamification 
        SET 
            revision_points = 0,
            cards_reviewed_total = 0,
            last_activity = NOW()
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Historique supprimé avec succès',
        'sessions_deleted' => $sessionsDeleted,
        'cards_updated' => $cardsUpdated
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
    ]);
}
