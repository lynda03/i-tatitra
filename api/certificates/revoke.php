<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['certificate_id']) || !isset($data['reason'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Données manquantes']);
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Vérifier que le certificat existe et est valide
    $stmt = $pdo->prepare("SELECT * FROM certificates WHERE id = ? AND status = 'valid'");
    $stmt->execute([$data['certificate_id']]);
    $certificate = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$certificate) {
        http_response_code(404);
        echo json_encode(['error' => 'Certificat non trouvé ou déjà révoqué']);
        exit();
    }
    
    // Révoquer le certificat
    $stmt = $pdo->prepare("UPDATE certificates SET status = 'revoked', revoked_at = NOW(), revoked_reason = ? WHERE id = ?");
    $stmt->execute([$data['reason'], $data['certificate_id']]);
    
    // Logger l'action
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details) VALUES (?, 'revoke_certificate', 'certificate', ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $data['certificate_id'], json_encode(['reason' => $data['reason']])]);
    
    echo json_encode(['success' => true, 'message' => 'Certificat révoqué avec succès']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
