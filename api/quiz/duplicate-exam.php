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
    
    // Vérifier les permissions et récupérer l'examen
    $query = "
        SELECT e.*
        FROM quiz_exams e
        JOIN cours c ON e.course_id = c.id
        WHERE e.id = :exam_id
    ";
    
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
    
    $pdo->beginTransaction();
    
    // Créer une copie de l'examen
    $insertQuery = "
        INSERT INTO quiz_exams (
            title, course_id, type, status, description, duration,
            passing_score, max_attempts, start_date, end_date,
            shuffle_questions, shuffle_answers, show_results, show_correct_answers,
            created_by, created_at
        ) VALUES (
            :title, :course_id, :type, :status, :description, :duration,
            :passing_score, :max_attempts, :start_date, :end_date,
            :shuffle_questions, :shuffle_answers, :show_results, :show_correct_answers,
            :created_by, NOW()
        )
    ";
    
    $insertStmt = $pdo->prepare($insertQuery);
    $insertStmt->execute([
        ':title' => $exam['title'] . ' (Copie)',
        ':course_id' => $exam['course_id'],
        ':type' => $exam['type'],
        ':status' => 'draft', // Toujours créer comme brouillon
        ':description' => $exam['description'],
        ':duration' => $exam['duration'],
        ':passing_score' => $exam['passing_score'],
        ':max_attempts' => $exam['max_attempts'],
        ':start_date' => $exam['start_date'],
        ':end_date' => $exam['end_date'],
        ':shuffle_questions' => $exam['shuffle_questions'],
        ':shuffle_answers' => $exam['shuffle_answers'],
        ':show_results' => $exam['show_results'],
        ':show_correct_answers' => $exam['show_correct_answers'],
        ':created_by' => $_SESSION['user_id']
    ]);
    
    $newExamId = $pdo->lastInsertId();
    
    // Copier les questions
    $questionsQuery = "
        SELECT question_id, question_order
        FROM quiz_exam_questions
        WHERE exam_id = :exam_id
        ORDER BY question_order
    ";
    
    $questionsStmt = $pdo->prepare($questionsQuery);
    $questionsStmt->execute([':exam_id' => $examId]);
    $questions = $questionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($questions)) {
        $insertQuestion = $pdo->prepare("
            INSERT INTO quiz_exam_questions (exam_id, question_id, question_order)
            VALUES (:exam_id, :question_id, :question_order)
        ");
        
        foreach ($questions as $question) {
            $insertQuestion->execute([
                ':exam_id' => $newExamId,
                ':question_id' => $question['question_id'],
                ':question_order' => $question['question_order']
            ]);
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Examen dupliqué avec succès',
        'exam_id' => $newExamId
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur dans duplicate-exam.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la duplication de l\'examen'
    ]);
}
?>
