<?php
/**
 * API des quiz - Démarrer un quiz
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    // Pour les tests, on utilise l'ID de leçon au lieu de quiz
    $lessonId = $_GET['id'] ?? 1;

    if (!$lessonId || !is_numeric($lessonId)) {
        throw new Exception('ID de leçon requis et valide');
    }

    $db = Database::getInstance();

    // Récupérer les questions pour une leçon donnée
    $sql = "SELECT
                id,
                question,
                type,
                options,
                points,
                temps_limite_secondes
            FROM cours_quiz_questions
            WHERE lecon_id = ?
            ORDER BY ordre ASC
            LIMIT 10";

    $stmt = $db->prepare($sql);
    $stmt->execute([$lessonId]);
    $questions = $stmt->fetchAll();

    // Si pas de questions pour cette leçon, créer des questions factices pour les tests
    if (empty($questions)) {
        $questions = [
            [
                'id' => 1,
                'question' => 'Question de test pour la leçon ' . $lessonId,
                'type' => 'choix_unique',
                'options' => json_encode(['A) Option 1', 'B) Option 2', 'C) Option 3', 'D) Option 4']),
                'points' => 1,
                'temps_limite_secondes' => 30
            ]
        ];
    }

    // Formater les questions
    $questionsWithOptions = [];
    foreach ($questions as $question) {
        $options = [];
        if (!empty($question['options'])) {
            $optionsData = json_decode($question['options'], true);
            if (is_array($optionsData)) {
                foreach ($optionsData as $index => $option) {
                    $options[] = [
                        'id' => $index + 1,
                        'reponse_text' => $option
                    ];
                }
            }
        }

        $questionsWithOptions[] = [
            'id' => (int)$question['id'],
            'question' => $question['question'],
            'type' => $question['type'],
            'points' => (int)($question['points'] ?? 1),
            'options' => $options
        ];
    }

    // Créer une session de quiz factice pour les tests
    $sessionId = rand(1000, 9999);

    echo json_encode([
        'success' => true,
        'quiz' => [
            'id' => (int)$lessonId,
            'titre' => 'Quiz de la leçon ' . $lessonId,
            'description' => 'Questions pour la leçon ' . $lessonId,
            'duree_max' => 1800, // 30 minutes
            'nb_questions' => count($questionsWithOptions)
        ],
        'session_id' => $sessionId,
        'questions' => $questionsWithOptions
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>