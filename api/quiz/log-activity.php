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
if (empty($data['exam_id']) || empty($data['activity'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$user_id = $_SESSION['user_id'];
$exam_id = intval($data['exam_id']);
$activity = $data['activity'];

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
        // Si pas de tentative active, log quand même l'activité sans attempt_id
        $insertStmt = $pdo->prepare("
            INSERT INTO quiz_activities (
                user_id, exam_id, activity_type, 
                activity_details, timestamp
            ) VALUES (
                :user_id, :exam_id, :activity_type,
                :activity_details, NOW()
            )
        ");
        
        $insertStmt->execute([
            ':user_id' => $user_id,
            ':exam_id' => $exam_id,
            ':activity_type' => $activity['type'] ?? 'unknown',
            ':activity_details' => json_encode($activity['details'] ?? [])
        ]);
    } else {
        $attempt_id = $attempt['id'];
        
        // Enregistrer l'activité avec l'attempt_id
        $insertStmt = $pdo->prepare("
            INSERT INTO quiz_activities (
                attempt_id, user_id, exam_id, activity_type, 
                activity_details, timestamp
            ) VALUES (
                :attempt_id, :user_id, :exam_id, :activity_type,
                :activity_details, NOW()
            )
        ");
        
        $insertStmt->execute([
            ':attempt_id' => $attempt_id,
            ':user_id' => $user_id,
            ':exam_id' => $exam_id,
            ':activity_type' => $activity['type'] ?? 'unknown',
            ':activity_details' => json_encode($activity['details'] ?? [])
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Activité enregistrée'
    ]);
    
} catch (Exception $e) {
    // Ne pas retourner d'erreur pour ne pas perturber l'examen
    // Juste logger silencieusement
    error_log('Failed to log activity: ' . $e->getMessage());
    
    echo json_encode([
        'success' => true,
        'message' => 'OK'
    ]);
}
?>
