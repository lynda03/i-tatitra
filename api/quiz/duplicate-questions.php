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
    $pdo->beginTransaction();
    
    // Pour un instructeur, vérifier qu'il a le droit de dupliquer ces questions
    if ($_SESSION['role'] === 'instructor') {
        $placeholders = implode(',', array_fill(0, count($data['question_ids']), '?'));
        
        $checkQuery = "
            SELECT q.* 
            FROM quiz_questions q
            LEFT JOIN exams e ON q.exam_id = e.id
            WHERE q.id IN ($placeholders)
            AND (q.created_by = ? OR e.instructor_id = ?)
        ";
        
        $params = array_merge($data['question_ids'], [$_SESSION['user_id'], $_SESSION['user_id']]);
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute($params);
        
        $questions = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($questions) !== count($data['question_ids'])) {
            $pdo->rollBack();
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Permission refusée pour certaines questions']);
            exit;
        }
    } else {
        // Admin peut dupliquer toutes les questions
        $placeholders = implode(',', array_fill(0, count($data['question_ids']), '?'));
        $query = "SELECT * FROM quiz_questions WHERE id IN ($placeholders)";
        $stmt = $pdo->prepare($query);
        $stmt->execute($data['question_ids']);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Préparer l'insertion des duplicatas
    $insertQuery = "
        INSERT INTO quiz_questions (
            exam_id, question, type, difficulty, points, 
            category, options, correct_answer, explanation, 
            media_url, created_by, created_at
        ) VALUES (
            :exam_id, :question, :type, :difficulty, :points,
            :category, :options, :correct_answer, :explanation,
            :media_url, :created_by, NOW()
        )
    ";
    
    $insertStmt = $pdo->prepare($insertQuery);
    $duplicatedCount = 0;
    $newIds = [];
    
    foreach ($questions as $question) {
        // Ajouter " (Copie)" au titre
        $newQuestion = $question['question'] . ' (Copie)';
        
        $insertStmt->execute([
            ':exam_id' => $question['exam_id'],
            ':question' => $newQuestion,
            ':type' => $question['type'],
            ':difficulty' => $question['difficulty'],
            ':points' => $question['points'],
            ':category' => $question['category'],
            ':options' => $question['options'],
            ':correct_answer' => $question['correct_answer'],
            ':explanation' => $question['explanation'],
            ':media_url' => $question['media_url'],
            ':created_by' => $_SESSION['user_id']
        ]);
        
        $newIds[] = $pdo->lastInsertId();
        $duplicatedCount++;
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "$duplicatedCount question(s) dupliquée(s) avec succès",
        'duplicated_count' => $duplicatedCount,
        'new_ids' => $newIds
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la duplication: ' . $e->getMessage()
    ]);
}
