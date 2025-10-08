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
    
    // Récupérer les données
    $data = json_decode(file_get_contents('php://input'), true);
    $examId = $data['exam_id'] ?? 0;
    
    if (!$examId) {
        echo json_encode(['success' => false, 'message' => 'ID d\'examen manquant']);
        exit;
    }
    
    // Vérifier les permissions
    if ($_SESSION['role'] === 'instructor') {
        $checkExam = $pdo->prepare("
            SELECT e.id, e.title
            FROM quiz_exams e
            JOIN cours c ON e.course_id = c.id
            WHERE e.id = :exam_id AND c.instructor_id = :instructor_id
        ");
        $checkExam->execute([
            ':exam_id' => $examId,
            ':instructor_id' => $_SESSION['user_id']
        ]);
        
        $exam = $checkExam->fetch(PDO::FETCH_ASSOC);
        
        if (!$exam) {
            echo json_encode(['success' => false, 'message' => 'Accès refusé à cet examen']);
            exit;
        }
    } else {
        $checkExam = $pdo->prepare("SELECT id, title FROM quiz_exams WHERE id = :exam_id");
        $checkExam->execute([':exam_id' => $examId]);
        $exam = $checkExam->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!$exam) {
        echo json_encode(['success' => false, 'message' => 'Examen non trouvé']);
        exit;
    }
    
    // Vérifier s'il y a des tentatives
    $checkAttempts = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE exam_id = :exam_id");
    $checkAttempts->execute([':exam_id' => $examId]);
    $attemptCount = $checkAttempts->fetchColumn();
    
    if ($attemptCount > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Impossible de supprimer cet examen car il a déjà été passé par des étudiants'
        ]);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Supprimer les questions associées
    $deleteQuestions = $pdo->prepare("DELETE FROM quiz_exam_questions WHERE exam_id = :exam_id");
    $deleteQuestions->execute([':exam_id' => $examId]);
    
    // Supprimer l'examen
    $deleteExam = $pdo->prepare("DELETE FROM quiz_exams WHERE id = :exam_id");
    $deleteExam->execute([':exam_id' => $examId]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Examen supprimé avec succès'
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur dans delete-exam.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression de l\'examen'
    ]);
}
?>
