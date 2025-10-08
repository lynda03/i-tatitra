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
$input = json_decode(file_get_contents('php://input'), true);

if (!$question_id || !$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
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

// Préparer les données
$question_text = $input['question'] ?? '';
$points = $input['points'] ?? 1;
$explanation = $input['explanation'] ?? null;

// Gérer les options et la réponse correcte selon le type
$options = null;
$correct_answer = $input['correct_answer'] ?? '';

if ($question['type'] === 'multiple_choice' || $question['type'] === 'multiple_answers') {
    if (!empty($input['options'])) {
        $options = json_encode($input['options']);
    }
    
    if ($question['type'] === 'multiple_answers' && is_array($correct_answer)) {
        $correct_answer = json_encode($correct_answer);
    }
}

try {
    // Mettre à jour la question
    $stmt = $pdo->prepare("
        UPDATE quiz_questions 
        SET question = ?,
            options = ?,
            correct_answer = ?,
            points = ?,
            explanation = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([
        $question_text,
        $options,
        $correct_answer,
        $points,
        $explanation,
        $question_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Question mise à jour avec succès'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la mise à jour'
    ]);
}
?>
