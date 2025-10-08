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
    
    $courseId = $_GET['course_id'] ?? null;
    
    // Récupérer les catégories distinctes des questions
    $query = "
        SELECT DISTINCT 
            q.category,
            COUNT(*) as question_count
        FROM quiz_questions q
        WHERE q.category IS NOT NULL AND q.category != ''
    ";
    
    $params = [];
    
    // Si un cours est spécifié, filtrer par cours
    if ($courseId) {
        $query .= " AND q.course_id = :course_id";
        $params[':course_id'] = $courseId;
        
        // Vérifier les permissions sur le cours
        if ($_SESSION['role'] === 'instructor') {
            $checkCourse = $pdo->prepare("
                SELECT id FROM cours 
                WHERE id = :course_id AND instructor_id = :instructor_id
            ");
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
        // Pour les instructeurs, ne montrer que les catégories de leurs cours
        $query .= " AND q.course_id IN (SELECT id FROM cours WHERE instructor_id = :instructor_id)";
        $params[':instructor_id'] = $_SESSION['user_id'];
    }
    
    $query .= " GROUP BY q.category ORDER BY q.category";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ajouter les statistiques par difficulté pour chaque catégorie
    $categoriesWithStats = [];
    foreach ($categories as $category) {
        $statsQuery = "
            SELECT 
                difficulty,
                COUNT(*) as count
            FROM quiz_questions
            WHERE category = :category
        ";
        
        $statsParams = [':category' => $category['category']];
        
        if ($courseId) {
            $statsQuery .= " AND course_id = :course_id";
            $statsParams[':course_id'] = $courseId;
        } else if ($_SESSION['role'] === 'instructor') {
            $statsQuery .= " AND course_id IN (SELECT id FROM cours WHERE instructor_id = :instructor_id)";
            $statsParams[':instructor_id'] = $_SESSION['user_id'];
        }
        
        $statsQuery .= " GROUP BY difficulty";
        
        $statsStmt = $pdo->prepare($statsQuery);
        $statsStmt->execute($statsParams);
        
        $difficultyStats = [];
        while ($row = $statsStmt->fetch(PDO::FETCH_ASSOC)) {
            $difficultyStats[$row['difficulty']] = $row['count'];
        }
        
        $categoriesWithStats[] = [
            'name' => $category['category'],
            'total_questions' => $category['question_count'],
            'difficulty_stats' => [
                'easy' => $difficultyStats['easy'] ?? 0,
                'medium' => $difficultyStats['medium'] ?? 0,
                'hard' => $difficultyStats['hard'] ?? 0
            ]
        ];
    }
    
    echo json_encode([
        'success' => true,
        'categories' => $categoriesWithStats
    ]);
    
} catch (Exception $e) {
    error_log("Erreur dans categories.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des catégories'
    ]);
}
?>
