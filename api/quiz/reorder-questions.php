<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['quiz_id']) || !isset($input['question_ids'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$quiz_id = $input['quiz_id'];
$question_ids = $input['question_ids'];

// Vérifier que l'utilisateur a accès à ce quiz
$stmt = $pdo->prepare("
    SELECT q.*, l.course_id, c.instructor_id
    FROM quizzes q
    JOIN lessons l ON q.lesson_id = l.id
    JOIN courses c ON l.course_id = c.id
    WHERE q.id = ?
");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Quiz non trouvé']);
    exit();
}

// Vérifier les permissions
if ($_SESSION['role'] !== 'admin' && $quiz['instructor_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit();
}

try {
    // Commencer une transaction
    $pdo->beginTransaction();
    
    // Mettre à jour l'ordre de chaque question
    foreach ($question_ids as $index => $question_id) {
        $stmt = $pdo->prepare("
            UPDATE quiz_questions 
            SET ordre = ? 
            WHERE id = ? AND quiz_id = ?
        ");
        $stmt->execute([$index + 1, $question_id, $quiz_id]);
    }
    
    // Valider la transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Ordre des questions mis à jour'
    ]);
    
} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la réorganisation'
    ]);
}
?>
