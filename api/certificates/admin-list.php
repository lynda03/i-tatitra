<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Paramètres de pagination et filtres
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $course_id = $_GET['course_id'] ?? '';
    
    // Construction de la requête
    $where = [];
    $params = [];
    
    if ($search) {
        $where[] = "(u.username LIKE :search OR c.certificate_code LIKE :search2)";
        $params[':search'] = "%$search%";
        $params[':search2'] = "%$search%";
    }
    
    if ($status) {
        if ($status === 'expired') {
            $where[] = "c.status = 'valid' AND c.expires_at IS NOT NULL AND c.expires_at <= NOW()";
        } else {
            $where[] = "c.status = :status";
            $params[':status'] = $status;
        }
    }
    
    if ($course_id) {
        $where[] = "c.course_id = :course_id";
        $params[':course_id'] = $course_id;
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Récupérer le total
    $countQuery = "SELECT COUNT(*) as total 
                   FROM certificates c 
                   JOIN users u ON c.user_id = u.id 
                   JOIN courses co ON c.course_id = co.id 
                   $whereClause";
    
    $stmt = $pdo->prepare($countQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Récupérer les certificats
    $query = "SELECT c.*, u.username as user_name, co.title as course_title,
              CASE 
                WHEN c.status = 'revoked' THEN 'revoked'
                WHEN c.expires_at IS NOT NULL AND c.expires_at <= NOW() THEN 'expired'
                ELSE 'valid'
              END as display_status
              FROM certificates c 
              JOIN users u ON c.user_id = u.id 
              JOIN courses co ON c.course_id = co.id 
              $whereClause
              ORDER BY c.issued_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ajuster le statut pour l'affichage
    foreach ($certificates as &$cert) {
        $cert['status'] = $cert['display_status'];
        unset($cert['display_status']);
    }
    
    // Pagination info
    $totalPages = ceil($total / $limit);
    $start = $offset + 1;
    $end = min($offset + $limit, $total);
    
    echo json_encode([
        'certificates' => $certificates,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total' => $total,
            'start' => $start,
            'end' => $end
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
