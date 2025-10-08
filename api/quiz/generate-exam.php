<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier le rôle (instructeur ou admin)
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Récupérer les paramètres
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $courseId = $_POST['course_id'] ?? '';
    $type = $_POST['type'] ?? 'quiz';
    $duration = intval($_POST['duration'] ?? 30);
    $totalQuestions = intval($_POST['total_questions'] ?? 10);
    $passingScore = intval($_POST['passing_score'] ?? 70);
    $difficulty = $_POST['difficulty'] ?? 'mixed';
    $categories = json_decode($_POST['categories'] ?? '[]', true);
    
    if (!$title || !$courseId || $totalQuestions <= 0) {
        echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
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
    
    // Début de la transaction
    $pdo->beginTransaction();
    
    // Générer la configuration intelligente basée sur les paramètres
    $difficultyDistribution = [];
    switch ($difficulty) {
        case 'easy':
            $difficultyDistribution = ['easy' => 70, 'medium' => 30, 'hard' => 0];
            break;
        case 'medium':
            $difficultyDistribution = ['easy' => 20, 'medium' => 60, 'hard' => 20];
            break;
        case 'hard':
            $difficultyDistribution = ['easy' => 0, 'medium' => 30, 'hard' => 70];
            break;
        case 'mixed':
        default:
            $difficultyDistribution = ['easy' => 30, 'medium' => 40, 'hard' => 30];
            break;
    }
    
    // Si aucune catégorie n'est spécifiée, récupérer toutes les catégories du cours
    if (empty($categories)) {
        $getCategoriesQuery = "
            SELECT DISTINCT category, COUNT(*) as count
            FROM quiz_questions 
            WHERE course_id = :course_id
            GROUP BY category
            ORDER BY count DESC
        ";
        $stmt = $pdo->prepare($getCategoriesQuery);
        $stmt->execute([':course_id' => $courseId]);
        $availableCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($availableCategories as $cat) {
            $categories[] = $cat['category'];
        }
    }
    
    if (empty($categories)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Aucune catégorie disponible pour ce cours']);
        exit;
    }
    
    // Calculer la distribution des questions par catégorie
    $questionsPerCategory = ceil($totalQuestions / count($categories));
    $selectedQuestions = [];
    
    foreach ($categories as $category) {
        foreach ($difficultyDistribution as $diff => $percentage) {
            if ($percentage === 0) continue;
            
            $numQuestions = round($questionsPerCategory * ($percentage / 100));
            if ($numQuestions === 0) continue;
            
            // Sélectionner les questions aléatoirement
            $selectQuery = "
                SELECT id, points
                FROM quiz_questions
                WHERE course_id = :course_id
                    AND category = :category
                    AND difficulty = :difficulty
                ORDER BY RAND()
                LIMIT :limit
            ";
            
            $stmt = $pdo->prepare($selectQuery);
            $stmt->bindValue(':course_id', $courseId, PDO::PARAM_INT);
            $stmt->bindValue(':category', $category);
            $stmt->bindValue(':difficulty', $diff);
            $stmt->bindValue(':limit', $numQuestions, PDO::PARAM_INT);
            $stmt->execute();
            
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $selectedQuestions = array_merge($selectedQuestions, $questions);
            
            if (count($selectedQuestions) >= $totalQuestions) {
                break 2;
            }
        }
    }
    
    // Limiter au nombre demandé
    $selectedQuestions = array_slice($selectedQuestions, 0, $totalQuestions);
    
    if (empty($selectedQuestions)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Pas assez de questions disponibles']);
        exit;
    }
    
    // Calculer le total des points
    $totalPoints = array_sum(array_column($selectedQuestions, 'points'));
    
    // Créer l'examen
    $createExamQuery = "
        INSERT INTO exams (
            course_id, title, description, type, duration, 
            total_questions, total_points, passing_score, 
            randomize_questions, show_correct_answers, 
            status, created_by, created_at, updated_at
        ) VALUES (
            :course_id, :title, :description, :type, :duration,
            :total_questions, :total_points, :passing_score,
            1, 1, 'draft', :created_by, NOW(), NOW()
        )
    ";
    
    $stmt = $pdo->prepare($createExamQuery);
    $stmt->execute([
        ':course_id' => $courseId,
        ':title' => $title,
        ':description' => $description,
        ':type' => $type,
        ':duration' => $duration,
        ':total_questions' => count($selectedQuestions),
        ':total_points' => $totalPoints,
        ':passing_score' => $passingScore,
        ':created_by' => $_SESSION['user_id']
    ]);
    
    $examId = $pdo->lastInsertId();
    
    // Ajouter les questions à l'examen
    $insertQuestionQuery = "
        INSERT INTO exam_questions (exam_id, question_id, question_order)
        VALUES (:exam_id, :question_id, :order)
    ";
    $stmt = $pdo->prepare($insertQuestionQuery);
    
    foreach ($selectedQuestions as $index => $question) {
        $stmt->execute([
            ':exam_id' => $examId,
            ':question_id' => $question['id'],
            ':order' => $index + 1
        ]);
    }
    
    // Valider la transaction
    $pdo->commit();
    
    // Générer les statistiques de l'examen créé
    $stats = [
        'total_questions' => count($selectedQuestions),
        'total_points' => $totalPoints,
        'average_points' => round($totalPoints / count($selectedQuestions), 2),
        'categories_used' => count(array_unique(array_column($selectedQuestions, 'category'))),
        'difficulty_distribution' => []
    ];
    
    // Calculer la distribution réelle de difficulté
    $difficultyCount = ['easy' => 0, 'medium' => 0, 'hard' => 0];
    foreach ($selectedQuestions as $q) {
        // On doit récupérer la difficulté depuis la BD car on n'a que l'ID
        $getdiff = $pdo->prepare("SELECT difficulty FROM quiz_questions WHERE id = ?");
        $getdiff->execute([$q['id']]);
        $diff = $getdiff->fetchColumn();
        if (isset($difficultyCount[$diff])) {
            $difficultyCount[$diff]++;
        }
    }
    
    foreach ($difficultyCount as $diff => $count) {
        if ($count > 0) {
            $stats['difficulty_distribution'][$diff] = round(($count / count($selectedQuestions)) * 100, 1);
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Examen généré avec succès',
        'exam_id' => $examId,
        'stats' => $stats,
        'suggestions' => [
            'title' => "L'examen a été créé en mode brouillon",
            'action' => "Vous pouvez maintenant le réviser et l'activer"
        ]
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur dans generate-exam.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la génération de l\'examen'
    ]);
}
?>
