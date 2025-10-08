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
    
    // Paramètres de pagination et filtres
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = isset($_GET['per_page']) ? min(100, max(10, (int)$_GET['per_page'])) : 20;
    $offset = ($page - 1) * $perPage;
    
    $search = $_GET['search'] ?? '';
    $courseId = $_GET['course_id'] ?? '';
    $category = $_GET['category'] ?? '';
    $type = $_GET['type'] ?? '';
    $difficulty = $_GET['difficulty'] ?? '';
    $excludeIds = $_GET['exclude_ids'] ?? ''; // IDs à exclure (questions déjà sélectionnées)
    
    // Construction de la requête
    $whereConditions = [];
    $params = [];
    
    // Filtre par cours
    if ($courseId) {
        $whereConditions[] = "q.course_id = :course_id";
        $params[':course_id'] = $courseId;
        
        // Vérifier les permissions sur le cours pour les instructeurs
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
    } else if ($_SESSION['role'] === 'instructor') {
        // Pour les instructeurs, ne montrer que les questions de leurs cours
        $whereConditions[] = "q.course_id IN (SELECT id FROM cours WHERE instructor_id = :instructor_id)";
        $params[':instructor_id'] = $_SESSION['user_id'];
    }
    
    // Filtre par catégorie
    if ($category) {
        $whereConditions[] = "q.category = :category";
        $params[':category'] = $category;
    }
    
    // Filtre par type
    if ($type) {
        $whereConditions[] = "q.type = :type";
        $params[':type'] = $type;
    }
    
    // Filtre par difficulté
    if ($difficulty) {
        $whereConditions[] = "q.difficulty = :difficulty";
        $params[':difficulty'] = $difficulty;
    }
    
    // Filtre par recherche
    if ($search) {
        $whereConditions[] = "(q.question_text LIKE :search OR q.category LIKE :search2)";
        $params[':search'] = "%$search%";
        $params[':search2'] = "%$search%";
    }
    
    // Exclure des IDs spécifiques
    if ($excludeIds) {
        $excludeArray = array_filter(explode(',', $excludeIds), 'is_numeric');
        if (!empty($excludeArray)) {
            $placeholders = str_repeat('?,', count($excludeArray) - 1) . '?';
            $whereConditions[] = "q.id NOT IN ($placeholders)";
        }
    }
    
    $whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Compter le total
    $countQuery = "SELECT COUNT(*) FROM quiz_questions q $whereClause";
    $countStmt = $pdo->prepare($countQuery);
    
    // Exécuter avec les paramètres nommés seulement
    $namedParams = array_filter($params, function($key) {
        return is_string($key) && strpos($key, ':') === 0;
    }, ARRAY_FILTER_USE_KEY);
    
    $countStmt->execute($namedParams);
    $total = $countStmt->fetchColumn();
    $totalPages = ceil($total / $perPage);
    
    // Requête principale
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
            q.explanation,
            q.course_id,
            c.titre as course_name,
            q.created_at
        FROM quiz_questions q
        LEFT JOIN cours c ON q.course_id = c.id
        $whereClause
        ORDER BY q.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($query);
    
    // Bind les paramètres
    foreach ($namedParams as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    // Bind les IDs à exclure si nécessaire
    if ($excludeIds && !empty($excludeArray)) {
        $index = 1;
        foreach ($excludeArray as $excludeId) {
            $stmt->bindValue($index++, $excludeId, PDO::PARAM_INT);
        }
    }
    
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Traiter les questions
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
    
    // Réponse JSON
    echo json_encode([
        'success' => true,
        'questions' => $questions,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'start_record' => $offset + 1,
            'end_record' => min($offset + $perPage, $total)
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Erreur dans questions.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des questions'
    ]);
}
