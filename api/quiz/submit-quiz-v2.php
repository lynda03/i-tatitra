    <?php
session_start();
require_once '../../config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Si c'est une requête AJAX
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Non authentifié']);
        exit();
    } else {
        header('Location: ../../login.php');
        exit();
    }
}

// Gérer la soumission automatique (temps écoulé)
if (isset($_GET['auto_submit'])) {
    $attempt_id = $_GET['attempt_id'] ?? null;
    if ($attempt_id) {
        $_POST['attempt_id'] = $attempt_id;
        $_POST['quiz_id'] = null; // Sera récupéré depuis la tentative
        $_POST['answers'] = []; // Récupérer les réponses sauvegardées
        
        // Récupérer les réponses sauvegardées
        $stmt = $pdo->prepare("SELECT question_id, user_answer FROM quiz_user_answers WHERE attempt_id = ?");
        $stmt->execute([$attempt_id]);
        $saved_answers = $stmt->fetchAll();
        foreach ($saved_answers as $answer) {
            $_POST['answers'][$answer['question_id']] = $answer['user_answer'];
        }
    }
}

$attempt_id = $_POST['attempt_id'] ?? null;
$quiz_id = $_POST['quiz_id'] ?? null;
$answers = $_POST['answers'] ?? [];

if (!$attempt_id) {
    $_SESSION['error'] = "Données manquantes pour soumettre le quiz.";
    header('Location: ../../dashboard.php');
    exit();
}

// Si pas de quiz_id, le récupérer depuis la tentative
if (!$quiz_id) {
    $stmt = $pdo->prepare("SELECT quiz_id FROM quiz_attempts WHERE id = ?");
    $stmt->execute([$attempt_id]);
    $result = $stmt->fetch();
    if ($result) {
        $quiz_id = $result['quiz_id'];
    } else {
        $_SESSION['error'] = "Tentative non trouvée.";
        header('Location: ../../dashboard.php');
        exit();
    }
}

// Vérifier que la tentative appartient à l'utilisateur et est en cours
$stmt = $pdo->prepare("
    SELECT * FROM quiz_attempts 
    WHERE id = ? AND user_id = ? AND status = 'in_progress'
");
$stmt->execute([$attempt_id, $_SESSION['user_id']]);
$attempt = $stmt->fetch();

if (!$attempt) {
    $_SESSION['error'] = "Cette tentative n'est pas valide ou est déjà terminée.";
    header('Location: ../../dashboard.php');
    exit();
}

// Récupérer les questions du quiz
$stmt = $pdo->prepare("
    SELECT * FROM quiz_questions 
    WHERE quiz_id = ? 
    ORDER BY ordre ASC
");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

// Commencer une transaction
$pdo->beginTransaction();

try {
    // Sauvegarder toutes les réponses d'abord
    $stmt = $pdo->prepare("DELETE FROM quiz_user_answers WHERE attempt_id = ?");
    $stmt->execute([$attempt_id]);
    
    $stmt = $pdo->prepare("
        INSERT INTO quiz_user_answers (attempt_id, question_id, user_answer, created_at)
        VALUES (?, ?, ?, NOW())
    ");
    
    foreach ($answers as $question_id => $answer) {
        if (is_array($answer)) {
            $answer = json_encode(array_values($answer));
        }
        if ($answer !== '' && $answer !== null) {
            $stmt->execute([$attempt_id, $question_id, $answer]);
        }
    }
    
    // Calculer le score
    $total_points = 0;
    $earned_points = 0;
    $correct_answers = 0;
    $incorrect_answers = 0;
    $unanswered = 0;
    $total_questions = count($questions);
    $question_results = [];
    
    foreach ($questions as $question) {
        $total_points += $question['points'];
        $user_answer = $answers[$question['id']] ?? null;
        
        $result = [
            'question_id' => $question['id'],
            'correct' => false,
            'points_earned' => 0
        ];
        
        if ($user_answer === null || $user_answer === '') {
            $unanswered++;
        } else {
            $is_correct = false;
            
            switch ($question['type']) {
                case 'multiple_choice':
                case 'true_false':
                    $is_correct = ($user_answer == $question['correct_answer']);
                    break;
                    
                case 'multiple_answers':
                    $correct = json_decode($question['correct_answer'], true) ?? [];
                    $user = is_array($user_answer) ? $user_answer : json_decode($user_answer, true) ?? [];
                    sort($correct);
                    sort($user);
                    $is_correct = ($correct == $user);
                    break;
                    
                case 'short_answer':
                    $is_correct = (strtolower(trim($user_answer)) == strtolower(trim($question['correct_answer'])));
                    break;
            }
            
            if ($is_correct) {
                $earned_points += $question['points'];
                $correct_answers++;
                $result['correct'] = true;
                $result['points_earned'] = $question['points'];
            } else {
                $incorrect_answers++;
            }
        }
        
        $question_results[] = $result;
    }
    
    $score = $total_points > 0 ? ($earned_points / $total_points) * 100 : 0;
    
    // Calculer le temps passé
    $started_at = new DateTime($attempt['started_at']);
    $completed_at = new DateTime();
    $time_taken = $started_at->diff($completed_at);
    $time_taken_seconds = $time_taken->h * 3600 + $time_taken->i * 60 + $time_taken->s;
    
    // Mettre à jour la tentative
    $stmt = $pdo->prepare("
        UPDATE quiz_attempts 
        SET status = 'completed',
            score = ?,
            completed_at = NOW(),
            updated_at = NOW(),
            time_taken_seconds = ?,
            correct_answers = ?,
            incorrect_answers = ?,
            unanswered = ?,
            total_points = ?,
            earned_points = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $score, 
        $time_taken_seconds,
        $correct_answers,
        $incorrect_answers,
        $unanswered,
        $total_points,
        $earned_points,
        $attempt_id
    ]);
    
    // Vérifier si l'utilisateur a réussi
    $stmt = $pdo->prepare("
        SELECT q.passing_score, q.lesson_id, l.course_id 
        FROM quizzes q
        JOIN lessons l ON q.lesson_id = l.id
        WHERE q.id = ?
    ");
    $stmt->execute([$quiz_id]);
    $quiz = $stmt->fetch();
    $passed = $score >= $quiz['passing_score'];
    
    // Mettre à jour la progression du cours si réussi
    if ($passed) {
        // Marquer la leçon comme complétée
        $stmt = $pdo->prepare("
            INSERT INTO lesson_progress (user_id, lesson_id, completed_at, created_at)
            VALUES (?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE completed_at = NOW(), updated_at = NOW()
        ");
        $stmt->execute([$_SESSION['user_id'], $quiz['lesson_id']]);
        
        // Mettre à jour le progrès du cours
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT l.id) as total_lessons,
                COUNT(DISTINCT lp.lesson_id) as completed_lessons
            FROM lessons l
            LEFT JOIN lesson_progress lp ON l.id = lp.lesson_id AND lp.user_id = ?
            WHERE l.course_id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $quiz['course_id']]);
        $progress = $stmt->fetch();
        
        $progress_percentage = $progress['total_lessons'] > 0 ? 
            ($progress['completed_lessons'] / $progress['total_lessons']) * 100 : 0;
        
        $stmt = $pdo->prepare("
            INSERT INTO enrollments (user_id, course_id, progress, enrolled_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE progress = ?, updated_at = NOW()
        ");
        $stmt->execute([
            $_SESSION['user_id'], 
            $quiz['course_id'], 
            $progress_percentage,
            $progress_percentage
        ]);
        
        // Vérifier et attribuer des badges
        // Badge "Premier Quiz Réussi"
        if ($passed) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count FROM quiz_attempts 
                WHERE user_id = ? AND score >= (
                    SELECT passing_score FROM quizzes WHERE id = quiz_attempts.quiz_id
                )
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $result = $stmt->fetch();
            
            if ($result['count'] == 1) {
                $stmt = $pdo->prepare("
                    INSERT IGNORE INTO user_badges (user_id, badge_type, badge_data, earned_at)
                    VALUES (?, 'first_quiz_passed', ?, NOW())
                ");
                $stmt->execute([$_SESSION['user_id'], json_encode(['quiz_id' => $quiz_id])]);
            }
            
            // Badge "Score Parfait" si 100%
            if ($score == 100) {
                $stmt = $pdo->prepare("
                    INSERT IGNORE INTO user_badges (user_id, badge_type, badge_data, earned_at)
                    VALUES (?, 'perfect_score', ?, NOW())
                ");
                $stmt->execute([$_SESSION['user_id'], json_encode(['quiz_id' => $quiz_id])]);
            }
        }
    }
    
    // Valider la transaction
    $pdo->commit();
    
    // Stocker le résultat en session pour affichage
    $_SESSION['quiz_result'] = [
        'score' => round($score, 2),
        'passed' => $passed,
        'correct_answers' => $correct_answers,
        'incorrect_answers' => $incorrect_answers,
        'unanswered' => $unanswered,
        'total_questions' => $total_questions,
        'total_points' => $total_points,
        'earned_points' => $earned_points,
        'time_taken' => [
            'hours' => $time_taken->h,
            'minutes' => $time_taken->i,
            'seconds' => $time_taken->s
        ]
    ];
    
    // Envoyer des notifications
    if ($passed) {
        $_SESSION['success'] = "Félicitations ! Vous avez réussi le quiz avec un score de " . round($score, 1) . "% !";
    } else {
        $_SESSION['info'] = "Quiz terminé. Votre score : " . round($score, 1) . "%. Score de passage : " . $quiz['passing_score'] . "%";
    }
    
    // Rediriger vers la page de résultats
    header('Location: ../../quiz-review.php?attempt_id=' . $attempt_id);
    exit();
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollBack();
    error_log("Erreur lors de la soumission du quiz : " . $e->getMessage());
    $_SESSION['error'] = "Erreur lors de la soumission du quiz. Veuillez réessayer.";
    header('Location: ../../take-quiz.php?quiz_id=' . $quiz_id);
    exit();
}
?>
