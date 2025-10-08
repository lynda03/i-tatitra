<?php
session_start();
require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier le rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['question_ids']) || !is_array($data['question_ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'IDs de questions manquants']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Pour un instructeur, vérifier qu'il a le droit de supprimer ces questions
    if ($_SESSION['role'] === 'instructor') {
        $placeholders = implode(',', array_fill(0, count($data['question_ids']), '?'));
        
        $checkQuery = "
            SELECT q.id 
            FROM quiz_questions q
            LEFT JOIN exams e ON q.exam_id = e.id
            WHERE q.id IN ($placeholders)
            AND (q.created_by = ? OR e.instructor_id = ?)
        ";
        
        $params = array_merge($data['question_ids'], [$_SESSION['user_id'], $_SESSION['user_id']]);
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute($params);
        
        $allowedIds = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($allowedIds) !== count($data['question_ids'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Permission refusée pour certaines questions']);
            exit;
        }
        
        $questionIds = $allowedIds;
    } else {
        $questionIds = $data['question_ids'];
    }
    
    // Supprimer les questions
    $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
    $deleteQuery = "DELETE FROM quiz_questions WHERE id IN ($placeholders)";
    
    $deleteStmt = $pdo->prepare($deleteQuery);
    $deleteStmt->execute($questionIds);
    
    $deletedCount = $deleteStmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'message' => "$deletedCount question(s) supprimée(s) avec succès",
        'deleted_count' => $deletedCount
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
    ]);
}
