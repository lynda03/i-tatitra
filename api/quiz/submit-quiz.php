x`<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

// Configuration de la base de données
require_once __DIR__ . '/../../config/database.php';

// Fonction pour obtenir la connexion PDO
function getConnection() {
    return Database::getInstance()->getConnection();
}

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupérer les données POST
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['lesson_id']) || !isset($data['answers'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$lessonId = intval($data['lesson_id']);
$answers = $data['answers'];
$attemptId = isset($data['attempt_id']) ? intval($data['attempt_id']) : null;
$timeTaken = isset($data['time_taken']) ? intval($data['time_taken']) : 0;

try {
    // Connexion à la base de données
    $pdo = getConnection();
    
    // Commencer une transaction
    $pdo->beginTransaction();
    
    // Vérifier que la leçon existe et est de type exercice (pour quiz)
    $stmt = $pdo->prepare("
        SELECT id, titre, type 
        FROM lecons 
        WHERE id = ? AND type = 'exercice'
    ");
    $stmt->execute([$lessonId]);
    $lesson = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$lesson) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz non trouvé']);
        exit;
    }
    
    // Récupérer toutes les questions du quiz avec les réponses correctes
    $stmt = $pdo->prepare("
        SELECT 
            id,
            question,
            type,
            options,
            correct_answer,
            points,
            explanation
        FROM quiz_questions
        WHERE lesson_id = ?
    ");
    $stmt->execute([$lessonId]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un index des questions par ID
    $questionsById = [];
    $totalPoints = 0;
    foreach ($questions as $question) {
        $questionsById[$question['id']] = $question;
        $totalPoints += intval($question['points']);
    }
    
    // Calculer le score
    $score = 0;
    $correctAnswers = 0;
    $results = [];
    
    foreach ($answers as $questionId => $userAnswer) {
        if (!isset($questionsById[$questionId])) {
            continue; // Question non trouvée, ignorer
        }
        
        $question = $questionsById[$questionId];
        $isCorrect = false;
        
        // Vérifier la réponse selon le type de question
        switch ($question['type']) {
            case 'multiple_choice':
            case 'true_false':
                // Comparaison simple pour choix unique
                $correctAnswer = $question['correct_answer'];
                $isCorrect = ($userAnswer === $correctAnswer);
                break;
                
            case 'multiple_answers':
                // Pour les questions à réponses multiples
                $correctAnswerData = json_decode($question['correct_answer'], true);
                $userAnswerData = is_array($userAnswer) ? $userAnswer : json_decode($userAnswer, true);
                
                if (is_array($correctAnswerData) && is_array($userAnswerData)) {
                    sort($correctAnswerData);
                    sort($userAnswerData);
                    $isCorrect = ($correctAnswerData === $userAnswerData);
                }
                break;
                
            case 'short_answer':
                // Pour les réponses courtes, comparaison insensible à la casse
                $correctAnswer = strtolower(trim($question['correct_answer']));
                $userAnswerClean = strtolower(trim($userAnswer));
                $isCorrect = ($userAnswerClean === $correctAnswer);
                break;
        }
        
        if ($isCorrect) {
            $score += intval($question['points']);
            $correctAnswers++;
        }
        
        // Stocker le résultat pour cette question
        $results[] = [
            'question_id' => $questionId,
            'user_answer' => $userAnswer,
            'is_correct' => $isCorrect,
            'points_earned' => $isCorrect ? intval($question['points']) : 0,
            'correct_answer' => $question['correct_answer'],
            'explanation' => $question['explanation']
        ];
    }
    
    // Calculer le pourcentage
    $percentage = $totalPoints > 0 ? ($score / $totalPoints) * 100 : 0;
    
    // Récupérer les paramètres du quiz
    $stmt = $pdo->prepare("
        SELECT passing_score 
        FROM quiz_settings 
        WHERE lesson_id = ?
    ");
    $stmt->execute([$lessonId]);
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    $scoreMinReussite = $settings ? intval($settings['passing_score']) : 70;
    
    // Vérifier si le quiz est réussi
    $isPassed = $percentage >= $scoreMinReussite;
    
    // Créer ou mettre à jour la tentative
    if ($attemptId) {
        // Mettre à jour une tentative existante
        $stmt = $pdo->prepare("
            UPDATE quiz_attempts SET
                completed_at = NOW(),
                score = ?,
                correct_answers = ?,
                time_taken = ?,
                is_passed = ?,
                total_questions = ?
            WHERE id = ? AND user_id = ? AND lesson_id = ?
        ");
        $stmt->execute([
            $percentage,
            $correctAnswers,
            $timeTaken,
            $isPassed ? 1 : 0,
            count($questions),
            $attemptId,
            $_SESSION['user_id'],
            $lessonId
        ]);
    } else {
        // Vérifier le nombre de tentatives précédentes
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as attempt_count 
            FROM quiz_attempts 
            WHERE user_id = ? AND lesson_id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $lessonId]);
        $attemptCount = $stmt->fetch(PDO::FETCH_ASSOC)['attempt_count'];
        
        // Créer une nouvelle tentative
        $stmt = $pdo->prepare("
            INSERT INTO quiz_attempts (
                user_id,
                lesson_id,
                attempt_number,
                started_at,
                completed_at,
                score,
                correct_answers,
                total_questions,
                time_taken,
                is_passed
            ) VALUES (?, ?, ?, NOW(), NOW(), ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $lessonId,
            $attemptCount + 1,
            $percentage,
            $correctAnswers,
            count($questions),
            $timeTaken,
            $isPassed ? 1 : 0
        ]);
        $attemptId = $pdo->lastInsertId();
    }
    
    // Sauvegarder les réponses détaillées
    foreach ($results as $result) {
        $stmt = $pdo->prepare("
            INSERT INTO quiz_responses (
                attempt_id,
                question_id,
                user_answer,
                is_correct,
                points_earned
            ) VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $attemptId,
            $result['question_id'],
            is_array($result['user_answer']) ? json_encode($result['user_answer']) : $result['user_answer'],
            $result['is_correct'] ? 1 : 0,
            $result['points_earned']
        ]);
    }
    
    // Si le quiz est réussi, mettre à jour la progression de la leçon
    if ($isPassed) {
        // Marquer la leçon comme complétée
        $stmt = $pdo->prepare("
            INSERT INTO progression_cours (user_id, lecon_id, progression, temps_passe, statut, updated_at)
            VALUES (?, ?, 100, ?, 'complete', NOW())
            ON DUPLICATE KEY UPDATE 
                progression = 100,
                temps_passe = temps_passe + VALUES(temps_passe),
                statut = 'complete',
                updated_at = NOW()
        ");
        $stmt->execute([$_SESSION['user_id'], $lessonId, $timeTaken]);
        
        // Attribuer des points de gamification
        $pointsEarned = 10; // Points de base pour avoir complété le quiz
        if ($percentage >= 90) {
            $pointsEarned += 5; // Bonus pour excellence
        }
        
        // Mettre à jour les points de gamification
        $stmt = $pdo->prepare("
            INSERT INTO user_gamification (user_id, points, level, badges_earned)
            VALUES (?, ?, 1, 0)
            ON DUPLICATE KEY UPDATE 
                points = points + VALUES(points),
                level = FLOOR((points + VALUES(points)) / 100) + 1
        ");
        $stmt->execute([$_SESSION['user_id'], $pointsEarned]);
        
        // Enregistrer l'historique des points
        $stmt = $pdo->prepare("
            INSERT INTO user_points (user_id, points, action, description, created_at)
            VALUES (?, ?, 'quiz_complete', ?, NOW())
        ");
        $description = "Quiz complété : {$lesson['titre']} (Score: " . round($percentage, 1) . "%)";
        $stmt->execute([$_SESSION['user_id'], $pointsEarned, $description]);
    }
    
    // Valider la transaction
    $pdo->commit();
    
    // Préparer la réponse
    $response = [
        'success' => true,
        'attempt_id' => $attemptId,
        'score' => round($percentage, 2),
        'correct_answers' => $correctAnswers,
        'total_questions' => count($questions),
        'points_earned' => $score,
        'total_points' => $totalPoints,
        'is_passed' => $isPassed,
        'passing_score' => $scoreMinReussite,
        'time_taken' => $timeTaken,
        'results' => $results,
        'gamification' => [
            'points_earned' => $isPassed ? $pointsEarned : 0,
            'achievement' => $percentage >= 90 ? 'Excellence' : ($isPassed ? 'Réussi' : 'À réviser')
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Erreur dans submit-quiz.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur',
        'error' => $e->getMessage()
    ]);
}
?>
