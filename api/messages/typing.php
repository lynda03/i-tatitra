<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance()->getConnection();
    
    if ($method === 'POST') {
        // Signaler qu'un utilisateur est en train de taper
        $data = json_decode(file_get_contents('php://input'), true);
        $recipientId = $data['recipient_id'] ?? null;
        
        if (!$recipientId) {
            echo json_encode(['success' => false, 'message' => 'Destinataire manquant']);
            exit;
        }
        
        // Stocker l'indicateur de frappe dans une table temporaire ou cache
        // Pour simplifier, on utilise une table simple
        $stmt = $db->prepare("
            INSERT INTO typing_indicators (user_id, recipient_id, updated_at) 
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE updated_at = NOW()
        ");
        $stmt->execute([$userId, $recipientId]);
        
        echo json_encode(['success' => true]);
        
    } elseif ($method === 'GET') {
        // Récupérer qui est en train de taper pour l'utilisateur actuel
        $stmt = $db->prepare("
            SELECT u.nom, u.prenom, ti.user_id
            FROM typing_indicators ti
            JOIN users u ON ti.user_id = u.id
            WHERE ti.recipient_id = ?
            AND ti.updated_at > DATE_SUB(NOW(), INTERVAL 5 SECOND)
        ");
        $stmt->execute([$userId]);
        $typingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'typing_users' => $typingUsers
        ]);
        
    } elseif ($method === 'DELETE') {
        // Arrêter l'indicateur de frappe
        $data = json_decode(file_get_contents('php://input'), true);
        $recipientId = $data['recipient_id'] ?? null;
        
        $stmt = $db->prepare("
            DELETE FROM typing_indicators 
            WHERE user_id = ? AND recipient_id = ?
        ");
        $stmt->execute([$userId, $recipientId]);
        
        echo json_encode(['success' => true]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
