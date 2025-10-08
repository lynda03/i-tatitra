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
    $examId = $_POST['examId'] ?? null;
    $title = $_POST['title'] ?? '';
    $courseId = $_POST['course_id'] ?? '';
    $type = $_POST['type'] ?? 'quiz';
    $status = $_POST['status'] ?? 'draft';
    $description = $_POST['description'] ?? '';
    $duration = intval($_POST['duration'] ?? 60);
    $passingScore = intval($_POST['passing_score'] ?? 60);
    $maxAttempts = intval($_POST['max_attempts'] ?? 3);
    $startDate = $_POST['start_date'] ?? null;
    $endDate = $_POST['end_date'] ?? null;
    $shuffleQuestions = isset($_POST['shuffle_questions']) ? 1 : 0;
    $shuffleAnswers = isset($_POST['shuffle_answers']) ? 1 : 0;
    $showResults = isset($_POST['show_results']) ? 1 : 0;
    $showCorrectAnswers = isset($_POST['show_correct_answers']) ? 1 : 0;
    $questions = json_decode($_POST['questions'] ?? '[]', true);
    
    // Validation
    if (!$title || !$courseId) {
        echo json_encode(['success' => false, 'message' => 'Titre et cours sont requis']);
        exit;
    }
    
    // Vérifier les permissions sur le cours
    if ($_SESSION['role'] === 'instructor') {
        $checkCourse = $pdo->prepare("SELECT id FROM cours WHERE id = :course_id AND instructor_id = :instructor_id");
        $checkCourse->execute([
            ':course_id' => $courseId,
            ':instructor_id' => $_SESSION['user_id']
        ]);
        
        if (!$checkCourse->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Accès refusé à ce cours']);
            exit;
        }
    }
    
    $pdo->beginTransaction();
    
    if ($examId) {
        // Mise à jour d'un examen existant
        
        // Vérifier les permissions
        if ($_SESSION['role'] === 'instructor') {
            $checkExam = $pdo->prepare("
                SELECT e.id 
                FROM quiz_exams e
                JOIN cours c ON e.course_id = c.id
                WHERE e.id = :exam_id AND c.instructor_id = :instructor_id
            ");
            $checkExam->execute([
                ':exam_id' => $examId,
                ':instructor_id' => $_SESSION['user_id']
            ]);
            
            if (!$checkExam->fetch()) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Accès refusé à cet examen']);
                exit;
            }
        }
        
        $updateQuery = "
            UPDATE quiz_exams SET
                title = :title,
                course_id = :course_id,
                type = :type,
                status = :status,
                description = :description,
                duration = :duration,
                passing_score = :passing_score,
                max_attempts = :max_attempts,
                start_date = :start_date,
                end_date = :end_date,
                shuffle_questions = :shuffle_questions,
                shuffle_answers = :shuffle_answers,
                show_results = :show_results,
                show_correct_answers = :show_correct_answers,
                updated_at = NOW()
            WHERE id = :exam_id
        ";
        
        $updateStmt = $pdo->prepare($updateQuery);
        $updateStmt->execute([
            ':exam_id' => $examId,
            ':title' => $title,
            ':course_id' => $courseId,
            ':type' => $type,
            ':status' => $status,
            ':description' => $description,
            ':duration' => $duration,
            ':passing_score' => $passingScore,
            ':max_attempts' => $maxAttempts,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':shuffle_questions' => $shuffleQuestions,
            ':shuffle_answers' => $shuffleAnswers,
            ':show_results' => $showResults,
            ':show_correct_answers' => $showCorrectAnswers
        ]);
        
        // Supprimer les anciennes questions
        $deleteQuestions = $pdo->prepare("DELETE FROM quiz_exam_questions WHERE exam_id = :exam_id");
        $deleteQuestions->execute([':exam_id' => $examId]);
        
    } else {
        // Créer un nouvel examen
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
            ':title' => $title,
            ':course_id' => $courseId,
            ':type' => $type,
            ':status' => $status,
            ':description' => $description,
            ':duration' => $duration,
            ':passing_score' => $passingScore,
            ':max_attempts' => $maxAttempts,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':shuffle_questions' => $shuffleQuestions,
            ':shuffle_answers' => $shuffleAnswers,
            ':show_results' => $showResults,
            ':show_correct_answers' => $showCorrectAnswers,
            ':created_by' => $_SESSION['user_id']
        ]);
        
        $examId = $pdo->lastInsertId();
    }
    
    // Ajouter les questions
    if (!empty($questions)) {
        $insertQuestion = $pdo->prepare("
            INSERT INTO quiz_exam_questions (exam_id, question_id, question_order)
            VALUES (:exam_id, :question_id, :question_order)
        ");
        
        foreach ($questions as $index => $questionId) {
            $insertQuestion->execute([
                ':exam_id' => $examId,
                ':question_id' => $questionId,
                ':question_order' => $index + 1
            ]);
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => $examId ? 'Examen mis à jour avec succès' : 'Examen créé avec succès',
        'exam_id' => $examId
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Erreur dans save-exam.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la sauvegarde de l\'examen'
    ]);
}
?>
