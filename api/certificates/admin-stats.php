<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Statistiques globales
    $stats = [
        'total' => 0,
        'valid' => 0,
        'revoked' => 0,
        'expired' => 0
    ];
    
    // Total des certificats
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM certificates");
    $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Certificats valides
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM certificates WHERE status = 'valid' AND (expires_at IS NULL OR expires_at > NOW())");
    $stats['valid'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Certificats révoqués
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM certificates WHERE status = 'revoked'");
    $stats['revoked'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Certificats expirés
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM certificates WHERE status = 'valid' AND expires_at IS NOT NULL AND expires_at <= NOW()");
    $stats['expired'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo json_encode($stats);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
