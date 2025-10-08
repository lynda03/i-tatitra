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
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Récupérer tous les templates
        $stmt = $pdo->query("SELECT * FROM certificate_templates ORDER BY created_at DESC");
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['templates' => $templates]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Créer un nouveau template
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['name']) || !isset($data['type']) || !isset($data['html_template'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Données manquantes']);
            exit();
        }
        
        $stmt = $pdo->prepare("INSERT INTO certificate_templates (name, type, html_template, css_styles, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$data['name'], $data['type'], $data['html_template'], $data['css_styles'] ?? '']);
        
        echo json_encode(['success' => true, 'message' => 'Template créé avec succès', 'id' => $pdo->lastInsertId()]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Mettre à jour un template
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID du template manquant']);
            exit();
        }
        
        $stmt = $pdo->prepare("UPDATE certificate_templates SET name = ?, type = ?, html_template = ?, css_styles = ? WHERE id = ?");
        $stmt->execute([$data['name'], $data['type'], $data['html_template'], $data['css_styles'] ?? '', $data['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Template mis à jour avec succès']);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Supprimer un template
        $id = $_GET['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID du template manquant']);
            exit();
        }
        
        $stmt = $pdo->prepare("DELETE FROM certificate_templates WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Template supprimé avec succès']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
