<?php
session_start();
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "event: error\n";
    echo "data: {\"error\": \"Non authentifié\"}\n\n";
    exit;
}

require_once '../../config/database.php';

$userId = $_SESSION['user_id'];
$lastEventId = isset($_SERVER['HTTP_LAST_EVENT_ID']) ? intval($_SERVER['HTTP_LAST_EVENT_ID']) : 0;

// Function to send SSE message
function sendSSE($event, $data, $id = null) {
    if ($id !== null) {
        echo "id: $id\n";
    }
    echo "event: $event\n";
    echo "data: " . json_encode($data) . "\n\n";
    ob_flush();
    flush();
}

// Send initial connection message
sendSSE('connected', ['message' => 'Connected to notification stream']);

// Main loop
while (true) {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Check for new notifications
        $notifQuery = "
            SELECT id, type, titre, message, data, is_read, created_at
            FROM notifications
            WHERE user_id = :userId 
              AND id > :lastId
              AND is_read = 0
            ORDER BY id ASC
            LIMIT 10
        ";
        
        $stmt = $db->prepare($notifQuery);
        $stmt->execute([
            ':userId' => $userId,
            ':lastId' => $lastEventId
        ]);
        
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($notifications as $notif) {
            sendSSE('notification', $notif, $notif['id']);
            $lastEventId = $notif['id'];
        }
        
        // Check for typing indicators
        $typingQuery = "
            SELECT u.id, u.prenom, u.nom
            FROM typing_indicators ti
            JOIN users u ON ti.user_id = u.id
            WHERE ti.recipient_id = :userId
              AND ti.updated_at > DATE_SUB(NOW(), INTERVAL 3 SECOND)
        ";
        
        $typingStmt = $db->prepare($typingQuery);
        $typingStmt->execute([':userId' => $userId]);
        $typingUsers = $typingStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($typingUsers)) {
            sendSSE('typing', ['users' => $typingUsers]);
        }
        
        // Check for new messages (for real-time message updates)
        $messageQuery = "
            SELECT m.*, u.prenom, u.nom
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.recipient_id = :userId
              AND m.created_at > DATE_SUB(NOW(), INTERVAL 2 SECOND)
              AND m.deleted_at IS NULL
            ORDER BY m.created_at DESC
            LIMIT 5
        ";
        
        $msgStmt = $db->prepare($messageQuery);
        $msgStmt->execute([':userId' => $userId]);
        $newMessages = $msgStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($newMessages)) {
            sendSSE('new_messages', ['messages' => $newMessages]);
        }
        
        // Send heartbeat
        sendSSE('heartbeat', ['time' => time()]);
        
    } catch (Exception $e) {
        sendSSE('error', ['message' => $e->getMessage()]);
    }
    
    // Wait before next check
    sleep(2);
    
    // Check if connection is still alive
    if (connection_aborted()) {
        break;
    }
}
