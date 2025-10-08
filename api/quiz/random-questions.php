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
    $courseId = $_POST['course_id'] ?? '';
    $categories = json_decode($_POST['categories'] ?? '[]', true);
    $excludeIds = json_decode($_POST['exclude_ids'] ?? '[]', true);
    
    if (!$courseId || empty($categories)) {
        echo json_encode(['success' => false, 'message' => 'Cours et catégories requis']);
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
    
    $selectedQuestions = [];
    $totalRequested = 0;
    
    // Pour chaque catégorie et configuration de difficulté
    foreach ($categories as $config) {
        $category = $config['category'] ?? '';
        $difficulties = $config['difficulties'] ?? [];
        
        if (!$category || empty($difficulties)) {
            continue;
        }
        
        // Pour chaque niveau de difficulté
        foreach ($difficulties as $difficulty => $count) {
            $count = intval($count);
            if ($count <= 0) {
                continue;
            }
            
            $totalRequested += $count;
            
            // Construire la requête pour sélectionner aléatoirement les questions
            $query = "
                SELECT 
                    q.id,
                    q.question_text,
                    q.type,
                    q.difficulty,
                    q.points,
                    q.category,
                    q.options,
                    q.correct_answer,
                    q.explanation
                FROM quiz_questions q
                WHERE q.course_id = :course_id
                    AND q.category = :category
                    AND q.difficulty = :difficulty
            ";
            
            // Exclure les questions déjà sélectionnées
            if (!empty($excludeIds)) {
                $placeholders = str_repeat('?,', count($excludeIds) - 1) . '?';
                $query .= " AND q.id NOT IN ($placeholders)";
            }
            
            // Ajouter également les questions déjà sélectionnées dans cette session
            $currentIds = array_column($selectedQuestions, 'id');
            if (!empty($currentIds)) {
                $currentPlaceholders = str_repeat('?,', count($currentIds) - 1) . '?';
                $query .= " AND q.id NOT IN ($currentPlaceholders)";
            }
            
            $query .= " ORDER BY RAND() LIMIT :limit";
            
            $stmt = $pdo->prepare($query);
            $stmt->bindValue(':course_id', $courseId, PDO::PARAM_INT);
            $stmt->bindValue(':category', $category);
            $stmt->bindValue(':difficulty', $difficulty);
            $stmt->bindValue(':limit', $count, PDO::PARAM_INT);
            
            // Bind les IDs à exclure
            $paramIndex = 1;
            if (!empty($excludeIds)) {
                foreach ($excludeIds as $excludeId) {
                    $stmt->bindValue($paramIndex++, $excludeId, PDO::PARAM_INT);
                }
            }
            if (!empty($currentIds)) {
                foreach ($currentIds as $currentId) {
                    $stmt->bindValue($paramIndex++, $currentId, PDO::PARAM_INT);
                }
            }
            
            $stmt->execute();
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Traiter les questions récupérées
            foreach ($questions as &$question) {
                // Décoder les options JSON
                if (!empty($question['options'])) {
                    $question['options'] = json_decode($question['options'], true);
                }
                
                // Décoder la réponse correcte pour les questions multiples
                if ($question['type'] === 'multiple' && !empty($question['correct_answer'])) {
                    $decoded = json_decode($question['correct_answer'], true);
                    if ($decoded !== null) {
                        $question['correct_answer'] = $decoded;
                    }
                }
                
                // S'assurer que les points sont un nombre
                $question['points'] = (float)$question['points'];
            }
            
            $selectedQuestions = array_merge($selectedQuestions, $questions);
        }
    }
    
    // Vérifier si on a trouvé assez de questions
    $foundCount = count($selectedQuestions);
    
    if ($foundCount === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Aucune question trouvée avec les critères spécifiés'
        ]);
        exit;
    }
    
    // Mélanger les questions sélectionnées
    shuffle($selectedQuestions);
    
    echo json_encode([
        'success' => true,
        'questions' => $selectedQuestions,
        'stats' => [
            'requested' => $totalRequested,
            'found' => $foundCount,
            'message' => $foundCount < $totalRequested 
                ? "Seulement $foundCount questions trouvées sur $totalRequested demandées"
                : "Toutes les questions demandées ont été trouvées"
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Erreur dans random-questions.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la sélection aléatoire des questions'
    ]);
}
?>
