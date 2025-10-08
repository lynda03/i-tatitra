<?php
header('Content-Type: application/json');

require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/session.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

try {
    $resourceId = intval($_GET['id'] ?? 0);
    
    if (!$resourceId) {
        throw new Exception('ID de ressource invalide');
    }
    
    // Vérifier que la ressource appartient à l'utilisateur
    $sql = "SELECT fichier_url, instructeur_id FROM ressources WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$resourceId]);
    $resource = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resource) {
        throw new Exception('Ressource introuvable');
    }
    
    // Vérifier les permissions
    if ($resource['instructeur_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
        throw new Exception('Vous n\'avez pas les droits pour supprimer cette ressource');
    }
    
    // Supprimer le fichier physique
    $filePath = '../../' . $resource['fichier_url'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Supprimer de la base de données (les téléchargements seront supprimés en cascade)
    $sql = "DELETE FROM ressources WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$resourceId]);
    
    if (!$result) {
        throw new Exception('Erreur lors de la suppression');
    }
    
    // Logging de l'action
    $log_sql = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details) 
                VALUES (?, 'delete', 'resource', ?, ?)";
    $log_stmt = $pdo->prepare($log_sql);
    $log_stmt->execute([
        $_SESSION['user_id'],
        $resourceId,
        json_encode(['fichier' => $resource['fichier_url']])
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Ressource supprimée avec succès'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
