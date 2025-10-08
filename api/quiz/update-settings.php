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
$quiz_id = $_GET['quiz_id'] ?? null;

if (!$quiz_id || !$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

// Vérifier que l'utilisateur a accès à ce quiz
$stmt = $pdo->prepare("
    SELECT q.*, l.id as lesson_id, c.instructor_id 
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
    // Mettre à jour les paramètres du quiz
    $stmt = $pdo->prepare("
        UPDATE quizzes 
        SET title = ?,
            passing_score = ?,
            time_limit = ?,
            max_attempts = ?,
            randomize_questions = ?,
            show_answers_after = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([
        $input['title'],
        $input['passing_score'],
        $input['time_limit'],
        $input['max_attempts'],
        $input['randomize_questions'] ?? 0,
        $input['show_answers_after'] ?? 1,
        $quiz_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Paramètres mis à jour avec succès'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la mise à jour'
    ]);
}
?>
