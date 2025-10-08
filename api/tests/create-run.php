<?php
/**
 * API Tests - Créer une exécution de test
 * Endpoint pour initialiser une nouvelle session de test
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

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Lire les données
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['suite_name'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nom de suite requis']);
    exit();
}

$suiteName = trim($input['suite_name']);

if (empty($suiteName)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nom de suite invalide']);
    exit();
}

try {
    $db = Database::getInstance();
    
    // Créer l'enregistrement de test
    $sql = "INSERT INTO test_runs (suite_name, status, created_at)
            VALUES (?, 'running', NOW())";

    $stmt = $db->query($sql, [$suiteName]);
    $testRunId = $db->getConnection()->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'test_run_id' => $testRunId,
        'suite_name' => $suiteName,
        'started_at' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur création test run: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la création du test: ' . $e->getMessage()
    ]);
}
?>
