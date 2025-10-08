<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification et les permissions
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

// Récupérer les données POST
$data = json_decode(file_get_contents('php://input'), true);

$quiz_id = $data['quiz_id'] ?? null;
$type = $data['type'] ?? null;
$question = $data['question'] ?? null;
$options = $data['options'] ?? null;
$correct_answer = $data['correct_answer'] ?? null;
$points = $data['points'] ?? 1;
$explanation = $data['explanation'] ?? null;

if (!$quiz_id || !$type || !$question) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

try {
    // Obtenir le prochain ordre
    $stmt = $pdo->prepare("SELECT MAX(ordre) as max_ordre FROM quiz_questions WHERE quiz_id = ?");
    $stmt->execute([$quiz_id]);
    $result = $stmt->fetch();
    $ordre = ($result['max_ordre'] ?? 0) + 1;
    
    // Préparer les options et réponses selon le type
    if ($type === 'multiple_choice' || $type === 'multiple_answers') {
        $options = json_encode($options, JSON_UNESCAPED_UNICODE);
        if ($type === 'multiple_answers' && is_array($correct_answer)) {
            $correct_answer = json_encode($correct_answer);
        }
    } else {
        $options = null;
    }
    
    // Insérer la question
    $stmt = $pdo->prepare("
        INSERT INTO quiz_questions (quiz_id, type, question, options, correct_answer, points, ordre, explanation, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $quiz_id,
        $type,
        $question,
        $options,
        $correct_answer,
        $points,
        $ordre,
        $explanation
    ]);
    
    $question_id = $pdo->lastInsertId();
    
    // Récupérer le nombre total de questions
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM quiz_questions WHERE quiz_id = ?");
    $stmt->execute([$quiz_id]);
    $total = $stmt->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Question ajoutée avec succès',
        'question_id' => $question_id,
        'total_questions' => $total
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
