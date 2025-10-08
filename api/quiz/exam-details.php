<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérification du rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    $examId = $_GET['id'] ?? 0;
    
    if (!$examId) {
        echo json_encode(['success' => false, 'message' => 'ID d\'examen manquant']);
        exit;
    }
    
    // Récupérer les détails de l'examen
    $query = "
        SELECT e.*, c.titre as course_name, c.instructor_id
        FROM quiz_exams e
        LEFT JOIN cours c ON e.course_id = c.id
        WHERE e.id = :exam_id
    ";
    
    // Vérifier les permissions
    if ($_SESSION['role'] === 'instructor') {
        $query .= " AND c.instructor_id = :instructor_id";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':exam_id', $examId, PDO::PARAM_INT);
    if ($_SESSION['role'] === 'instructor') {
        $stmt->bindValue(':instructor_id', $_SESSION['user_id'], PDO::PARAM_INT);
    }
    $stmt->execute();
    
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        echo json_encode(['success' => false, 'message' => 'Examen non trouvé ou accès refusé']);
        exit;
    }
    
    // Récupérer les questions de l'examen
    $questionsQuery = "
        SELECT 
            q.id,
            q.question_text,
            q.type,
            q.difficulty,
            q.points,
            q.category,
            q.options,
            q.correct_answer,
            q.explanation,
            eq.question_order
        FROM quiz_exam_questions eq
        JOIN quiz_questions q ON eq.question_id = q.id
        WHERE eq.exam_id = :exam_id
        ORDER BY eq.question_order
    ";
    
    $questionsStmt = $pdo->prepare($questionsQuery);
    $questionsStmt->bindValue(':exam_id', $examId, PDO::PARAM_INT);
    $questionsStmt->execute();
    
    $questions = $questionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Décoder les options JSON
    foreach ($questions as &$question) {
        if ($question['options']) {
            $question['options'] = json_decode($question['options'], true);
        }
    }
    
    $exam['questions'] = $questions;
    
    echo json_encode([
        'success' => true,
        'exam' => $exam
    ]);
    
} catch (Exception $e) {
    error_log("Erreur dans exam-details.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des détails de l\'examen'
    ]);
}
?>
