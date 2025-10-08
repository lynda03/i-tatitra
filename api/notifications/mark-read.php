<?php
header('Content-Type: application/json');
session_start();
require_once '../../config/database.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

try {
    $pdo = Database::getInstance()->getConnection();
    
    if (isset($data['notification_id'])) {
        // Marquer une notification spécifique comme lue
        $notification_id = intval($data['notification_id']);
        
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        $result = $stmt->execute([$notification_id, $user_id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Notification marquée comme lue']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Impossible de marquer la notification']);
        }
        
    } elseif (isset($data['mark_all']) && $data['mark_all'] === true) {
        // Marquer toutes les notifications comme lues
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE user_id = ? AND is_read = 0
        ");
        $result = $stmt->execute([$user_id]);
        
        $affected_rows = $stmt->rowCount();
        
        echo json_encode([
            'success' => true, 
            'message' => $affected_rows . ' notification(s) marquée(s) comme lue(s)',
            'affected_rows' => $affected_rows
        ]);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    }
    
} catch (PDOException $e) {
    error_log('Erreur lors de la mise à jour des notifications: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
}
?>
