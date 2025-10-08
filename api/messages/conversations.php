<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

require_once '../../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    $userId = $_SESSION['user_id'];
    
    // Get conversations with last message and unread count
    $query = "
        SELECT 
            u.id as user_id,
            u.prenom,
            u.nom,
            u.email,
            COALESCE(last_msg.content, '') as last_message,
            COALESCE(last_msg.created_at, NOW()) as last_message_time,
            COALESCE(last_msg.sender_id, 0) as last_sender_id,
            COALESCE(unread.count, 0) as unread_count
        FROM utilisateurs u
        LEFT JOIN LATERAL (
            SELECT content, created_at, sender_id
            FROM messages
            WHERE (sender_id = :userId1 AND recipient_id = u.id)
               OR (sender_id = u.id AND recipient_id = :userId2)
            AND deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT 1
        ) last_msg ON true
        LEFT JOIN (
            SELECT sender_id, COUNT(*) as count
            FROM messages
            WHERE recipient_id = :userId3
              AND is_read = 0
              AND deleted_at IS NULL
            GROUP BY sender_id
        ) unread ON unread.sender_id = u.id
        WHERE u.id != :userId4
          AND (last_msg.content IS NOT NULL OR u.role IN ('admin', 'instructeur'))
        ORDER BY last_msg.created_at DESC
    ";
    
    // MySQL doesn't support LATERAL, so we need to use a different approach
    $query = "
        SELECT 
            u.id as user_id,
            u.prenom,
            u.nom,
            u.email,
            m.content as last_message,
            m.created_at as last_message_time,
            m.sender_id as last_sender_id,
            COALESCE(unread.count, 0) as unread_count
        FROM utilisateurs u
        LEFT JOIN (
            SELECT 
                CASE 
                    WHEN sender_id = :userId1 THEN recipient_id
                    ELSE sender_id
                END as other_user_id,
                content,
                created_at,
                sender_id,
                id
            FROM messages
            WHERE (sender_id = :userId2 OR recipient_id = :userId3)
              AND deleted_at IS NULL
        ) m ON m.other_user_id = u.id
        LEFT JOIN (
            SELECT 
                CASE 
                    WHEN sender_id = :userId4 THEN recipient_id
                    ELSE sender_id
                END as other_user_id,
                MAX(id) as max_id
            FROM messages
            WHERE (sender_id = :userId5 OR recipient_id = :userId6)
              AND deleted_at IS NULL
            GROUP BY other_user_id
        ) latest ON latest.other_user_id = u.id AND m.id = latest.max_id
        LEFT JOIN (
            SELECT sender_id, COUNT(*) as count
            FROM messages
            WHERE recipient_id = :userId7
              AND is_read = 0
              AND deleted_at IS NULL
            GROUP BY sender_id
        ) unread ON unread.sender_id = u.id
        WHERE u.id != :userId8
          AND (latest.max_id IS NOT NULL OR u.role IN ('admin', 'instructeur'))
        ORDER BY m.created_at DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':userId1' => $userId,
        ':userId2' => $userId,
        ':userId3' => $userId,
        ':userId4' => $userId,
        ':userId5' => $userId,
        ':userId6' => $userId,
        ':userId7' => $userId,
        ':userId8' => $userId
    ]);
    
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format response
    foreach ($conversations as &$conv) {
        $conv['unread_count'] = intval($conv['unread_count']);
        $conv['is_online'] = false; // Could be implemented with session tracking
        $conv['avatar'] = null; // Could add avatar support later
    }
    
    echo json_encode([
        'success' => true,
        'conversations' => $conversations
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur',
        'message' => $e->getMessage()
    ]);
}
