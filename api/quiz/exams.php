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
    
    // Récupérer les paramètres de filtrage
    $type = $_GET['type'] ?? '';
    $status = $_GET['status'] ?? '';
    $course_id = $_GET['course_id'] ?? '';
    $search = $_GET['search'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    // Construction de la requête
    $whereConditions = [];
    $params = [];
    
    // Filtrer par instructeur si nécessaire
    if ($_SESSION['role'] === 'instructor') {
        $whereConditions[] = "c.instructor_id = :instructor_id";
        $params[':instructor_id'] = $_SESSION['user_id'];
    }
    
    if ($type) {
        $whereConditions[] = "e.type = :type";
        $params[':type'] = $type;
    }
    
    if ($status) {
        $whereConditions[] = "e.status = :status";
        $params[':status'] = $status;
    }
    
    if ($course_id) {
        $whereConditions[] = "e.course_id = :course_id";
        $params[':course_id'] = $course_id;
    }
    
    if ($search) {
        $whereConditions[] = "(e.title LIKE :search OR e.description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    $whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Compter le total d'enregistrements
    $countQuery = "
        SELECT COUNT(DISTINCT e.id) as total
        FROM quiz_exams e
        LEFT JOIN cours c ON e.course_id = c.id
        $whereClause
    ";
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);
    
    // Récupérer les examens
    $query = "
        SELECT 
            e.*,
            c.titre as course_name,
            COUNT(DISTINCT eq.question_id) as question_count,
            COUNT(DISTINCT qa.user_id) as participant_count,
            AVG(qa.score) as avg_score
        FROM quiz_exams e
        LEFT JOIN cours c ON e.course_id = c.id
        LEFT JOIN quiz_exam_questions eq ON e.id = eq.exam_id
        LEFT JOIN quiz_attempts qa ON e.id = qa.exam_id
        $whereClause
        GROUP BY e.id
        ORDER BY e.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer les statistiques
    $statsQuery = "
        SELECT 
            COUNT(DISTINCT e.id) as total,
            COUNT(DISTINCT CASE WHEN e.status = 'active' THEN e.id END) as active,
            COUNT(DISTINCT qa.user_id) as participants,
            AVG(qa.score) as avg_score
        FROM quiz_exams e
        LEFT JOIN cours c ON e.course_id = c.id
        LEFT JOIN quiz_attempts qa ON e.id = qa.exam_id
        $whereClause
    ";
    
    $statsStmt = $pdo->prepare($statsQuery);
    $statsStmt->execute($params);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    $response = [
        'success' => true,
        'exams' => $exams,
        'pagination' => [
            'page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'start_record' => $offset + 1,
            'end_record' => min($offset + $limit, $totalRecords)
        ],
        'stats' => [
            'total' => $stats['total'] ?? 0,
            'active' => $stats['active'] ?? 0,
            'participants' => $stats['participants'] ?? 0,
            'avg_score' => round($stats['avg_score'] ?? 0, 1)
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Erreur dans exams.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des examens'
    ]);
}
?>
