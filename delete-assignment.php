<?php
session_start();
require_once 'config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'INSTRUCTEUR' && $_SESSION['role'] !== 'ADMIN')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID du devoir manquant']);
    exit;
}

try {
    $pdo = Database::getInstance();
    
    // Vérifier que le devoir appartient à l'instructeur
    $stmt = $pdo->prepare("
        SELECT instructor_id 
        FROM assignments 
        WHERE id = ?
    ");
    $stmt->execute([$data['id']]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$assignment) {
        echo json_encode(['success' => false, 'message' => 'Devoir introuvable']);
        exit;
    }
    
    // Vérifier que l'utilisateur est bien le propriétaire ou un admin
    if ($_SESSION['role'] !== 'ADMIN' && $assignment['instructor_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Non autorisé à supprimer ce devoir']);
        exit;
    }
    
    // Supprimer le devoir (les soumissions seront supprimées en cascade)
    $stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ?");
    $stmt->execute([$data['id']]);
    
    echo json_encode(['success' => true, 'message' => 'Devoir supprimé avec succès']);
    
} catch (PDOException $e) {
    error_log("Erreur lors de la suppression du devoir: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression du devoir']);
}
?>
