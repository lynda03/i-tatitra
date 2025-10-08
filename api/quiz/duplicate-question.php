<?php
session_start();
header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

// Validation des données
if (empty($data['question_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de la question requis']);
    exit;
}

$instructor_id = $_SESSION['user_id'];
$question_id = intval($data['question_id']);

try {
    $pdo->beginTransaction();
    
    // Vérifier que la question appartient à l'instructeur
    $checkStmt = $pdo->prepare("
        SELECT * FROM quiz_questions 
        WHERE id = :question_id AND created_by = :instructor_id
    ");
    $checkStmt->execute([
        ':question_id' => $question_id,
        ':instructor_id' => $instructor_id
    ]);
    
    $original = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$original) {
        throw new Exception('Question non trouvée ou accès refusé');
    }
    
    // Créer une copie de la question
    $insertStmt = $pdo->prepare("
        INSERT INTO quiz_questions (
            exam_id, question, type, options, correct_answer, 
            points, explanation, display_order, created_by, 
            category, difficulty, tags, media_url
        ) VALUES (
            :exam_id, :question, :type, :options, :correct_answer,
            :points, :explanation, :display_order, :created_by,
            :category, :difficulty, :tags, :media_url
        )
    ");
    
    // Ajouter " (Copie)" au titre
    $new_question_text = $original['question'] . ' (Copie)';
    
    $insertStmt->execute([
        ':exam_id' => $original['exam_id'],
        ':question' => $new_question_text,
        ':type' => $original['type'],
        ':options' => $original['options'],
        ':correct_answer' => $original['correct_answer'],
        ':points' => $original['points'],
        ':explanation' => $original['explanation'],
        ':display_order' => $original['display_order'],
        ':created_by' => $instructor_id,
        ':category' => $original['category'],
        ':difficulty' => $original['difficulty'],
        ':tags' => $original['tags'],
        ':media_url' => $original['media_url']
    ]);
    
    $new_question_id = $pdo->lastInsertId();
    
    // Si la question appartient à un examen, mettre à jour l'ordre d'affichage
    if ($original['exam_id']) {
        // Décaler les questions suivantes
        $updateOrderStmt = $pdo->prepare("
            UPDATE quiz_questions 
            SET display_order = display_order + 1 
            WHERE exam_id = :exam_id 
            AND display_order > :display_order
        ");
        $updateOrderStmt->execute([
            ':exam_id' => $original['exam_id'],
            ':display_order' => $original['display_order']
        ]);
        
        // Placer la nouvelle question juste après l'originale
        $updateNewStmt = $pdo->prepare("
            UPDATE quiz_questions 
            SET display_order = :display_order 
            WHERE id = :id
        ");
        $updateNewStmt->execute([
            ':display_order' => $original['display_order'] + 1,
            ':id' => $new_question_id
        ]);
    }
    
    $pdo->commit();
    
    // Récupérer la nouvelle question créée
    $getStmt = $pdo->prepare("
        SELECT * FROM quiz_questions 
        WHERE id = :id
    ");
    $getStmt->execute([':id' => $new_question_id]);
    $new_question = $getStmt->fetch(PDO::FETCH_ASSOC);
    
    // Décoder les options JSON si nécessaire
    if ($new_question['options']) {
        $new_question['options'] = json_decode($new_question['options'], true);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Question dupliquée avec succès',
        'question' => $new_question
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
