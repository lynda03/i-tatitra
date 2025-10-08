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
        // Récupérer tous les critères
        $stmt = $pdo->query("
            SELECT cc.*, c.title as course_title 
            FROM certificate_criteria cc
            JOIN courses c ON cc.course_id = c.id
            ORDER BY c.title
        ");
        $criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['criteria' => $criteria]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Créer ou mettre à jour des critères
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['course_id']) || !isset($data['min_score']) || !isset($data['min_completion'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Données manquantes']);
            exit();
        }
        
        // Vérifier si des critères existent déjà pour ce cours
        $stmt = $pdo->prepare("SELECT id FROM certificate_criteria WHERE course_id = ?");
        $stmt->execute([$data['course_id']]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Mettre à jour
            $stmt = $pdo->prepare("
                UPDATE certificate_criteria 
                SET min_score = ?, min_completion = ?, min_time_minutes = ?, updated_at = NOW()
                WHERE course_id = ?
            ");
            $stmt->execute([
                $data['min_score'],
                $data['min_completion'],
                $data['min_time_minutes'],
                $data['course_id']
            ]);
            $message = 'Critères mis à jour avec succès';
        } else {
            // Créer
            $stmt = $pdo->prepare("
                INSERT INTO certificate_criteria (course_id, min_score, min_completion, min_time_minutes, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $data['course_id'],
                $data['min_score'],
                $data['min_completion'],
                $data['min_time_minutes']
            ]);
            $message = 'Critères créés avec succès';
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Supprimer des critères
        $id = $_GET['id'] ?? null;
        
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID des critères manquant']);
            exit();
        }
        
        $stmt = $pdo->prepare("DELETE FROM certificate_criteria WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Critères supprimés avec succès']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
