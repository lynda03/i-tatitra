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
    
    $analytics = [
        'monthly' => [],
        'by_course' => [],
        'by_type' => [],
        'top_users' => []
    ];
    
    // Émissions mensuelles (6 derniers mois)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(issued_at, '%Y-%m') as month,
            COUNT(*) as count
        FROM certificates
        WHERE issued_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(issued_at, '%Y-%m')
        ORDER BY month DESC
        LIMIT 6
    ");
    $monthly = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les mois en français
    $months_fr = [
        '01' => 'Janvier', '02' => 'Février', '03' => 'Mars',
        '04' => 'Avril', '05' => 'Mai', '06' => 'Juin',
        '07' => 'Juillet', '08' => 'Août', '09' => 'Septembre',
        '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
    ];
    
    foreach ($monthly as &$item) {
        $parts = explode('-', $item['month']);
        $item['month'] = $months_fr[$parts[1]] . ' ' . $parts[0];
    }
    $analytics['monthly'] = array_reverse($monthly);
    
    // Répartition par cours (top 5)
    $stmt = $pdo->query("
        SELECT 
            c.title as course_title,
            COUNT(cert.id) as count
        FROM certificates cert
        JOIN courses c ON cert.course_id = c.id
        GROUP BY cert.course_id
        ORDER BY count DESC
        LIMIT 5
    ");
    $analytics['by_course'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Répartition par type (si utilisant templates)
    $stmt = $pdo->query("
        SELECT 
            COALESCE(ct.type, 'standard') as type,
            COUNT(c.id) as count
        FROM certificates c
        LEFT JOIN certificate_templates ct ON c.template_id = ct.id
        GROUP BY ct.type
    ");
    $by_type = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Traduire les types
    $type_labels = [
        'completion' => 'Achèvement',
        'excellence' => 'Excellence',
        'participation' => 'Participation',
        'standard' => 'Standard'
    ];
    
    foreach ($by_type as &$item) {
        $item['type'] = $type_labels[$item['type']] ?? $item['type'];
    }
    $analytics['by_type'] = $by_type;
    
    // Top utilisateurs avec le plus de certificats
    $stmt = $pdo->query("
        SELECT 
            u.username,
            u.email,
            COUNT(c.id) as certificate_count
        FROM certificates c
        JOIN users u ON c.user_id = u.id
        WHERE c.status = 'valid'
        GROUP BY c.user_id
        ORDER BY certificate_count DESC
        LIMIT 10
    ");
    $analytics['top_users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques supplémentaires
    $stmt = $pdo->query("
        SELECT 
            AVG(DATEDIFF(NOW(), issued_at)) as avg_age_days,
            COUNT(DISTINCT user_id) as unique_users,
            COUNT(DISTINCT course_id) as unique_courses
        FROM certificates
        WHERE status = 'valid'
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $analytics['stats'] = [
        'avg_age_days' => round($stats['avg_age_days'] ?? 0),
        'unique_users' => $stats['unique_users'] ?? 0,
        'unique_courses' => $stats['unique_courses'] ?? 0
    ];
    
    echo json_encode($analytics);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
