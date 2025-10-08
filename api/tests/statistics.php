<?php
/**
 * API Tests - Statistiques des tests (Mock version)
 */
header('Content-Type: application/json');

// Version mock pour tester
echo json_encode([
    'success' => true,
    'total_passed' => 42,
    'total_failed' => 3,
    'avg_duration' => 1.5,
    'success_rate' => 93.3
]);
exit();

// Code original commenté
/*
require_once '../../config/constants.php';
require_once '../../config/database.php';

// Vérifier l'authentification admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

try {
    $db = Database::getInstance();
    
    // Statistiques globales des 30 derniers jours
    $sql = "SELECT 
        COUNT(*) as total_runs,
        SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) as passed_runs,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_runs,
        SUM(tests_passed) as total_passed,
        SUM(tests_failed) as total_failed,
        AVG(duration) as avg_duration,
        ROUND(
            (SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) * 100.0 / COUNT(*)), 
            1
        ) as success_rate
    FROM test_runs 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    
    $stmt = $db->query($sql);
    $globalStats = $stmt->fetch();
    
    // Statistiques par suite
    $sql = "SELECT 
        suite_name,
        COUNT(*) as runs,
        SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) as passed,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
        AVG(duration) as avg_duration,
        ROUND(
            (SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) * 100.0 / COUNT(*)), 
            1
        ) as success_rate
    FROM test_runs 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY suite_name
    ORDER BY success_rate DESC";
    
    $stmt = $db->query($sql);
    $suiteStats = $stmt->fetchAll();
    
    // Tests les plus lents
    $sql = "SELECT 
        tr.suite_name,
        tres.test_name,
        AVG(tres.duration) as avg_duration,
        COUNT(*) as run_count
    FROM test_results tres
    JOIN test_runs tr ON tres.test_run_id = tr.id
    WHERE tr.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    AND tres.duration IS NOT NULL
    GROUP BY tr.suite_name, tres.test_name
    HAVING avg_duration > 2
    ORDER BY avg_duration DESC
    LIMIT 10";
    
    $stmt = $db->query($sql);
    $slowestTests = $stmt->fetchAll();
    
    // Évolution des tests sur 7 jours
    $sql = "SELECT 
        DATE(created_at) as test_date,
        COUNT(*) as total_runs,
        SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) as passed_runs,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_runs
    FROM test_runs 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY test_date ASC";
    
    $stmt = $db->query($sql);
    $dailyStats = $stmt->fetchAll();
    
    // Préparer la réponse
    $response = [
        'success' => true,
        'global_stats' => [
            'total_runs' => intval($globalStats['total_runs'] ?? 0),
            'passed_runs' => intval($globalStats['passed_runs'] ?? 0),
            'failed_runs' => intval($globalStats['failed_runs'] ?? 0),
            'total_passed' => intval($globalStats['total_passed'] ?? 0),
            'total_failed' => intval($globalStats['total_failed'] ?? 0),
            'avg_duration' => round(floatval($globalStats['avg_duration'] ?? 0), 2),
            'success_rate' => round(floatval($globalStats['success_rate'] ?? 0), 1)
        ],
        'suite_stats' => array_map(function($suite) {
            return [
                'suite_name' => $suite['suite_name'],
                'runs' => intval($suite['runs']),
                'passed' => intval($suite['passed']),
                'failed' => intval($suite['failed']),
                'avg_duration' => round(floatval($suite['avg_duration'] ?? 0), 2),
                'success_rate' => round(floatval($suite['success_rate'] ?? 0), 1)
            ];
        }, $suiteStats),
        'slowest_tests' => array_map(function($test) {
            return [
                'suite_name' => $test['suite_name'],
                'test_name' => $test['test_name'],
                'avg_duration' => round(floatval($test['avg_duration']), 2),
                'run_count' => intval($test['run_count'])
            ];
        }, $slowestTests),
        'daily_stats' => array_map(function($day) {
            return [
                'date' => $day['test_date'],
                'total_runs' => intval($day['total_runs']),
                'passed_runs' => intval($day['passed_runs']),
                'failed_runs' => intval($day['failed_runs'])
            ];
        }, $dailyStats),
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Erreur statistiques tests: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des statistiques: ' . $e->getMessage()
    ]);
}
?>
