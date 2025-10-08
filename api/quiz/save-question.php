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

// Validation des données requises
if (empty($data['question']) || empty($data['type']) || empty($data['difficulty'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Si c'est une mise à jour
    if (!empty($data['id'])) {
        // Vérifier que l'utilisateur a le droit de modifier cette question
        $checkStmt = $pdo->prepare("
            SELECT q.id 
            FROM quiz_questions q
            LEFT JOIN exams e ON q.exam_id = e.id
            WHERE q.id = :id 
            AND (q.created_by = :user_id OR e.instructor_id = :user_id2 OR :role = 'admin')
        ");
        $checkStmt->execute([
            ':id' => $data['id'],
            ':user_id' => $_SESSION['user_id'],
            ':user_id2' => $_SESSION['user_id'],
            ':role' => $_SESSION['role']
        ]);
        
        if (!$checkStmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Permission refusée']);
            exit;
        }
        
        // Mise à jour
        $stmt = $pdo->prepare("
            UPDATE quiz_questions 
            SET question = :question,
                type = :type,
                difficulty = :difficulty,
                points = :points,
                category = :category,
                options = :options,
                correct_answer = :correct_answer,
                explanation = :explanation,
                media_url = :media_url,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':id' => $data['id'],
            ':question' => $data['question'],
            ':type' => $data['type'],
            ':difficulty' => $data['difficulty'],
            ':points' => $data['points'] ?? 1,
            ':category' => $data['category'] ?? null,
            ':options' => isset($data['options']) ? json_encode($data['options']) : null,
            ':correct_answer' => $data['correct_answer'] ?? null,
            ':explanation' => $data['explanation'] ?? null,
            ':media_url' => $data['media_url'] ?? null
        ]);
        
        $message = 'Question mise à jour avec succès';
        
    } else {
        // Nouvelle question
        $stmt = $pdo->prepare("
            INSERT INTO quiz_questions (
                exam_id, question, type, difficulty, points, 
                category, options, correct_answer, explanation, 
                media_url, created_by, created_at
            ) VALUES (
                :exam_id, :question, :type, :difficulty, :points,
                :category, :options, :correct_answer, :explanation,
                :media_url, :created_by, NOW()
            )
        ");
        
        $stmt->execute([
            ':exam_id' => $data['exam_id'] ?? null,
            ':question' => $data['question'],
            ':type' => $data['type'],
            ':difficulty' => $data['difficulty'],
            ':points' => $data['points'] ?? 1,
            ':category' => $data['category'] ?? null,
            ':options' => isset($data['options']) ? json_encode($data['options']) : null,
            ':correct_answer' => $data['correct_answer'] ?? null,
            ':explanation' => $data['explanation'] ?? null,
            ':media_url' => $data['media_url'] ?? null,
            ':created_by' => $_SESSION['user_id']
        ]);
        
        $data['id'] = $pdo->lastInsertId();
        $message = 'Question créée avec succès';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'question_id' => $data['id']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
