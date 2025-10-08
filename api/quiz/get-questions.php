<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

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

// Vérifier que c'est une requête GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

// Récupérer l'ID de la leçon
$lessonId = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;

if (!$lessonId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de leçon manquant']);
    exit;
}

try {
    // Connexion à la base de données
    $pdo = getConnection();
    
    // Vérifier que la leçon existe et est de type exercice (pour quiz)
    $stmt = $pdo->prepare("
        SELECT id, titre, type, duree_estimee 
        FROM lecons 
        WHERE id = ? AND type = 'exercice'
    ");
    $stmt->execute([$lessonId]);
    $lesson = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$lesson) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Quiz non trouvé']);
        exit;
    }
    
    // Récupérer les questions du quiz
    $stmt = $pdo->prepare("
        SELECT 
            q.id,
            q.question,
            q.type,
            q.options,
            q.correct_answer,
            q.points,
            q.explication,
            q.ordre
        FROM quiz_questions q
        WHERE q.lesson_id = ?
        ORDER BY q.ordre ASC, q.id ASC
    ");
    $stmt->execute([$lessonId]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Décoder les options JSON et préparer les questions pour l'envoi
    $formattedQuestions = [];
    foreach ($questions as $question) {
        $formattedQuestion = [
            'id' => $question['id'],
            'question' => $question['question'],
            'type' => $question['type'],
            'points' => intval($question['points']),
            'ordre' => intval($question['ordre'])
        ];
        
        // Décoder les options si c'est du JSON
        if ($question['options']) {
            $options = json_decode($question['options'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $formattedQuestion['options'] = $options;
            } else {
                $formattedQuestion['options'] = [];
            }
        } else {
            $formattedQuestion['options'] = [];
        }
        
        // Pour le mode étude, on peut inclure l'explication
        // (mais pas la réponse correcte pour éviter la triche)
        if (isset($_GET['study_mode']) && $_GET['study_mode'] === 'true') {
            $formattedQuestion['explication'] = $question['explication'];
        }
        
        $formattedQuestions[] = $formattedQuestion;
    }
    
    // Vérifier si l'utilisateur a déjà une tentative en cours
    $stmt = $pdo->prepare("
        SELECT 
            id,
            attempt_number,
            started_at,
            completed_at,
            score,
            is_passed
        FROM quiz_attempts
        WHERE user_id = ? AND lesson_id = ? AND completed_at IS NULL
        ORDER BY started_at DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id'], $lessonId]);
    $currentAttempt = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les statistiques du quiz pour cet utilisateur
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_attempts,
            MAX(score) as best_score,
            AVG(score) as average_score,
            MAX(completed_at) as last_attempt
        FROM quiz_attempts
        WHERE user_id = ? AND lesson_id = ? AND completed_at IS NOT NULL
    ");
    $stmt->execute([$_SESSION['user_id'], $lessonId]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les paramètres du quiz
    $stmt = $pdo->prepare("
        SELECT 
            passing_score,
            max_attempts,
            time_limit,
            shuffle_questions,
            show_results
        FROM quiz_settings
        WHERE lesson_id = ?
    ");
    $stmt->execute([$lessonId]);
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Si pas de paramètres, utiliser les valeurs par défaut
    if (!$settings) {
        $settings = [
            'passing_score' => 70,
            'max_attempts' => 3,
            'time_limit' => intval($lesson['duree_estimee']) * 60 ?: 1800,
            'shuffle_questions' => true,
            'show_results' => true
        ];
    }
    
    // Mélanger les questions si l'option est activée
    if ($settings['shuffle_questions'] && !isset($_GET['preview'])) {
        shuffle($formattedQuestions);
    }
    
    // Préparer la réponse
    $response = [
        'success' => true,
        'quiz' => [
            'id' => $lesson['id'],
            'titre' => $lesson['titre'],
            'duree_minutes' => intval($lesson['duree_estimee']),
            'questions_count' => count($formattedQuestions),
            'total_points' => array_sum(array_column($formattedQuestions, 'points'))
        ],
        'questions' => $formattedQuestions,
        'settings' => [
            'score_min_reussite' => intval($settings['passing_score']),
            'tentatives_max' => intval($settings['max_attempts']),
            'temps_limite_minutes' => intval($settings['time_limit'] / 60),
            'melanger_questions' => (bool)$settings['shuffle_questions'],
            'afficher_resultats' => (bool)$settings['show_results']
        ],
        'stats' => [
            'total_attempts' => intval($stats['total_attempts']),
            'best_score' => floatval($stats['best_score']),
            'average_score' => floatval($stats['average_score']),
            'last_attempt' => $stats['last_attempt']
        ],
        'current_attempt' => $currentAttempt
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Erreur dans get-questions.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur',
        'error' => $e->getMessage()
    ]);
}
