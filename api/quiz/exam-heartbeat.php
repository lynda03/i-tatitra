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
if (empty($data['exam_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de l\'examen requis']);
    exit;
}

$user_id = $_SESSION['user_id'];
$exam_id = intval($data['exam_id']);
$violations = intval($data['violations'] ?? 0);
$tab_changes = intval($data['tab_changes'] ?? 0);
$duration = intval($data['duration'] ?? 0);

try {
    // Vérifier la tentative active
    $attemptStmt = $pdo->prepare("
        SELECT 
            a.id,
            a.started_at,
            a.completed_at,
            s.time_limit,
            s.max_violations,
            s.auto_submit_on_violation,
            s.strict_mode
        FROM quiz_attempts a
        LEFT JOIN quiz_settings s ON s.exam_id = a.exam_id
        WHERE a.exam_id = :exam_id 
        AND a.user_id = :user_id 
        AND a.completed_at IS NULL
        ORDER BY a.started_at DESC 
        LIMIT 1
    ");
    $attemptStmt->execute([
        ':exam_id' => $exam_id,
        ':user_id' => $user_id
    ]);
    
    $attempt = $attemptStmt->fetch();
    
    if (!$attempt) {
        echo json_encode([
            'success' => false,
            'message' => 'Aucune tentative active',
            'force_submit' => true
        ]);
        exit;
    }
    
    $attempt_id = $attempt['id'];
    $force_submit = false;
    $reasons = [];
    
    // Vérifier le temps écoulé
    if ($attempt['time_limit'] > 0) {
        $started = new DateTime($attempt['started_at']);
        $now = new DateTime();
        $elapsed_minutes = ($now->getTimestamp() - $started->getTimestamp()) / 60;
        
        if ($elapsed_minutes >= $attempt['time_limit']) {
            $force_submit = true;
            $reasons[] = 'Temps écoulé';
        }
    }
    
    // Vérifier les violations
    if ($attempt['max_violations'] > 0 && $violations >= $attempt['max_violations']) {
        if ($attempt['auto_submit_on_violation']) {
            $force_submit = true;
            $reasons[] = 'Trop de violations';
        }
    }
    
    // Mettre à jour le statut du heartbeat
    $updateStmt = $pdo->prepare("
        UPDATE quiz_attempts 
        SET 
            last_heartbeat = NOW(),
            violation_count = :violations,
            tab_change_count = :tab_changes,
            duration_seconds = :duration
        WHERE id = :attempt_id
    ");
    $updateStmt->execute([
        ':violations' => $violations,
        ':tab_changes' => $tab_changes,
        ':duration' => $duration,
        ':attempt_id' => $attempt_id
    ]);
    
    // Enregistrer l'activité heartbeat
    $activityStmt = $pdo->prepare("
        INSERT INTO quiz_activities (
            attempt_id, user_id, exam_id, activity_type, 
            activity_details, timestamp
        ) VALUES (
            :attempt_id, :user_id, :exam_id, 'heartbeat',
            :activity_details, NOW()
        )
    ");
    $activityStmt->execute([
        ':attempt_id' => $attempt_id,
        ':user_id' => $user_id,
        ':exam_id' => $exam_id,
        ':activity_details' => json_encode([
            'violations' => $violations,
            'tab_changes' => $tab_changes,
            'duration' => $duration
        ])
    ]);
    
    // Si force submit, marquer la tentative comme terminée
    if ($force_submit) {
        $completeStmt = $pdo->prepare("
            UPDATE quiz_attempts 
            SET 
                completed_at = NOW(),
                status = 'forced_submission',
                notes = :notes
            WHERE id = :attempt_id
        ");
        $completeStmt->execute([
            ':notes' => 'Soumission forcée : ' . implode(', ', $reasons),
            ':attempt_id' => $attempt_id
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'force_submit' => $force_submit,
        'reasons' => $reasons,
        'time_remaining' => $attempt['time_limit'] > 0 ? 
            max(0, $attempt['time_limit'] - ($duration / 60)) : null
    ]);
    
} catch (Exception $e) {
    error_log('Heartbeat error: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur'
    ]);
}
?>
