<?php
/**
 * API Monitoring - Données de performance
 * Endpoint pour récupérer les métriques de performance pour les graphiques
 */
require_once '../../config/constants.php';
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

$hours = isset($_GET['hours']) ? intval($_GET['hours']) : 1;
$hours = max(1, min(168, $hours)); // Limiter entre 1h et 7 jours

try {
    $db = Database::getInstance();
    
    // Récupérer les métriques de performance par intervalles de temps
    $interval = $hours <= 6 ? 5 : ($hours <= 24 ? 15 : 60); // minutes
    
    $sql = "SELECT 
        DATE_FORMAT(recorded_at, '%Y-%m-%d %H:%i:00') as timestamp,
        AVG(CASE WHEN type = 'request' AND name = 'total_execution_time' THEN value END) as response_time,
        AVG(CASE WHEN type = 'memory_usage' THEN JSON_EXTRACT(metadata, '$.usage_percent') END) as memory_usage_percent,
        AVG(CASE WHEN type = 'database_query' THEN value END) as db_query_time,
        COUNT(CASE WHEN type = 'php_error' THEN 1 END) as error_count
    FROM performance_metrics 
    WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
    GROUP BY UNIX_TIMESTAMP(recorded_at) DIV (? * 60)
    ORDER BY timestamp ASC";
    
    $stmt = $db->query($sql, [$hours, $interval]);
    $metrics = $stmt->fetchAll();
    
    // Formater les données pour le graphique
    $formattedMetrics = array_map(function($metric) {
        return [
            'timestamp' => $metric['timestamp'],
            'response_time' => round(floatval($metric['response_time'] ?? 0), 2),
            'memory_usage_percent' => round(floatval($metric['memory_usage_percent'] ?? 0), 1),
            'db_query_time' => round(floatval($metric['db_query_time'] ?? 0), 2),
            'error_count' => intval($metric['error_count'] ?? 0)
        ];
    }, $metrics);
    
    echo json_encode([
        'success' => true,
        'metrics' => $formattedMetrics,
        'period_hours' => $hours,
        'interval_minutes' => $interval,
        'data_points' => count($formattedMetrics)
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API performance data: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des données: ' . $e->getMessage()
    ]);
}
?>
