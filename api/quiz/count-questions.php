<?php
session_start();
require_once '../../config/database.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Vérifier le rôle
if ($_SESSION['role'] !== 'instructor' && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit;
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Récupérer les filtres
    $examId = $_GET['exam'] ?? '';
    $category = $_GET['category'] ?? '';
    $type = $_GET['type'] ?? '';
    $difficulty = $_GET['difficulty'] ?? '';
    
    // Construction de la requête
    $query = "SELECT COUNT(*) as count 
              FROM quiz_questions q
              LEFT JOIN exams e ON q.exam_id = e.id
              WHERE 1=1";
    $params = [];
    
    // Filtres pour instructeur
    if ($_SESSION['role'] === 'instructor') {
        $query .= " AND (q.created_by = :user_id OR e.instructor_id = :user_id2)";
        $params[':user_id'] = $_SESSION['user_id'];
        $params[':user_id2'] = $_SESSION['user_id'];
    }
    
    // Appliquer les filtres
    if (!empty($examId)) {
        $query .= " AND q.exam_id = :exam_id";
        $params[':exam_id'] = $examId;
    }
    
    if (!empty($category)) {
        $query .= " AND q.category = :category";
        $params[':category'] = $category;
    }
    
    if (!empty($type)) {
        $query .= " AND q.type = :type";
        $params[':type'] = $type;
    }
    
    if (!empty($difficulty)) {
        $query .= " AND q.difficulty = :difficulty";
        $params[':difficulty'] = $difficulty;
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'count' => $result['count']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
