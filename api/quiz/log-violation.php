<?php
session_start();
header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

// Validation des données
if (empty($data['exam_id']) || empty($data['violation'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$user_id = $_SESSION['user_id'];
$exam_id = intval($data['exam_id']);
$violation = $data['violation'];

try {
    // Vérifier que l'utilisateur a une tentative active sur cet examen
    $attemptStmt = $pdo->prepare("
        SELECT id FROM quiz_attempts 
        WHERE exam_id = :exam_id 
        AND user_id = :user_id 
        AND completed_at IS NULL
        ORDER BY started_at DESC 
        LIMIT 1
    ");
    $attemptStmt->execute([
        ':exam_id' => $exam_id,
        ':user_id' => $user_id
    ]);
    
    $attempt = $attemptStmt->fetch();
    
    if (!$attempt) {
        throw new Exception('Aucune tentative active trouvée');
    }
    
    $attempt_id = $attempt['id'];
    
    // Enregistrer la violation
    $insertStmt = $pdo->prepare("
        INSERT INTO quiz_violations (
            attempt_id, user_id, exam_id, violation_type, 
            violation_details, timestamp
        ) VALUES (
            :attempt_id, :user_id, :exam_id, :violation_type,
            :violation_details, NOW()
        )
    ");
    
    $insertStmt->execute([
        ':attempt_id' => $attempt_id,
        ':user_id' => $user_id,
        ':exam_id' => $exam_id,
        ':violation_type' => $violation['type'] ?? 'unknown',
        ':violation_details' => json_encode($violation['details'] ?? [])
    ]);
    
    // Compter le nombre total de violations
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) as violation_count 
        FROM quiz_violations 
        WHERE attempt_id = :attempt_id
    ");
    $countStmt->execute([':attempt_id' => $attempt_id]);
    $violation_count = $countStmt->fetch()['violation_count'];
    
    // Vérifier les paramètres de sécurité de l'examen
    $settingsStmt = $pdo->prepare("
        SELECT max_violations, auto_submit_on_violation 
        FROM quiz_settings 
        WHERE exam_id = :exam_id
    ");
    $settingsStmt->execute([':exam_id' => $exam_id]);
    $settings = $settingsStmt->fetch();
    
    $force_submit = false;
    $message = 'Violation enregistrée';
    
    if ($settings) {
        $max_violations = $settings['max_violations'] ?? 10;
        $auto_submit = $settings['auto_submit_on_violation'] ?? false;
        
        if ($violation_count >= $max_violations && $auto_submit) {
            $force_submit = true;
            $message = 'Limite de violations atteinte. Soumission automatique requise.';
            
            // Marquer la tentative comme terminée
            $updateAttemptStmt = $pdo->prepare("
                UPDATE quiz_attempts 
                SET completed_at = NOW(), 
                    status = 'forced_submission',
                    notes = 'Soumission forcée : trop de violations'
                WHERE id = :attempt_id
            ");
            $updateAttemptStmt->execute([':attempt_id' => $attempt_id]);
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'violation_count' => $violation_count,
        'force_submit' => $force_submit
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
