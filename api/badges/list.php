<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Récupérer tous les badges disponibles
    $stmt = $db->prepare("
        SELECT 
            id,
            name,
            description,
            icon,
            rarity,
            points,
            requirement,
            category
        FROM badges
        WHERE active = 1
        ORDER BY 
            FIELD(rarity, 'legendary', 'epic', 'rare', 'uncommon', 'common'),
            points DESC
    ");
    
    $stmt->execute();
    $badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'badges' => $badges
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des badges'
    ]);
}
?>
