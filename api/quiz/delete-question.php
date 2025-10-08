<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$question_id = $_GET['question_id'] ?? null;

if (!$question_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de question manquant']);
    exit();
}

// Vérifier que l'utilisateur a accès à cette question
$stmt = $pdo->prepare("
    SELECT qq.*, q.lesson_id, l.course_id, c.instructor_id
    FROM quiz_questions qq
    JOIN quizzes q ON qq.quiz_id = q.id
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    WHERE qq.id = ?
");
$stmt->execute([$question_id]);
$question = $stmt->fetch();

if (!$question) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Question non trouvée']);
    exit();
}

// Vérifier les permissions
if ($_SESSION['role'] !== 'admin' && $question['instructor_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit();
}

try {
    // Récupérer l'ordre de la question à supprimer
    $ordre = $question['ordre'];
    $quiz_id = $question['quiz_id'];
    
    // Supprimer la question
    $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE id = ?");
    $stmt->execute([$question_id]);
    
    // Réorganiser les questions restantes
    $stmt = $pdo->prepare("
        UPDATE quiz_questions 
        SET ordre = ordre - 1 
        WHERE quiz_id = ? AND ordre > ?
    ");
    $stmt->execute([$quiz_id, $ordre]);
    
    // Supprimer aussi les réponses associées à cette question
    $stmt = $pdo->prepare("DELETE FROM quiz_user_answers WHERE question_id = ?");
    $stmt->execute([$question_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Question supprimée avec succès'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression'
    ]);
}
?>
