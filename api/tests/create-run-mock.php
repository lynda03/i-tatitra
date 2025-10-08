<?php
/**
 * API des tests - Créer un run de test (mock)
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $suiteName = $input['suite_name'] ?? 'unknown';

    // Pour les tests, on génère un ID factice
    $testRunId = rand(1000, 9999);

    echo json_encode([
        'success' => true,
        'test_run_id' => $testRunId
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur lors de la création du run de test',
        'message' => $e->getMessage()
    ]);
}
?>