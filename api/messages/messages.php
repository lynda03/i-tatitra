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

$method = $_SERVER['REQUEST_METHOD'];
$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

try {
    switch ($method) {
        case 'GET':
            // Get messages for a conversation
            $recipientId = isset($_GET['recipient_id']) ? intval($_GET['recipient_id']) : 0;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            
            if (!$recipientId) {
                throw new Exception('Recipient ID required');
            }
            
            // Get messages
            $query = "
                SELECT 
                    m.*,
                    u.prenom as sender_prenom,
                    u.nom as sender_nom
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE ((m.sender_id = :userId1 AND m.recipient_id = :recipientId1)
                   OR (m.sender_id = :recipientId2 AND m.recipient_id = :userId2))
                  AND m.deleted_at IS NULL
                ORDER BY m.created_at DESC
                LIMIT :limit OFFSET :offset
            ";
            
            $stmt = $db->prepare($query);
            $stmt->bindValue(':userId1', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':userId2', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':recipientId1', $recipientId, PDO::PARAM_INT);
            $stmt->bindValue(':recipientId2', $recipientId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mark messages as read
            $updateQuery = "
                UPDATE messages 
                SET is_read = 1 
                WHERE sender_id = :senderId 
                  AND recipient_id = :recipientId 
                  AND is_read = 0
            ";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([
                ':senderId' => $recipientId,
                ':recipientId' => $userId
            ]);
            
            // Get recipient info
            $userQuery = "SELECT id, prenom, nom, email FROM utilisateurs WHERE id = :id";
            $userStmt = $db->prepare($userQuery);
            $userStmt->execute([':id' => $recipientId]);
            $recipient = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'messages' => array_reverse($messages),
                'recipient' => $recipient
            ]);
            break;
            
        case 'POST':
            // Send a new message
            $data = json_decode(file_get_contents('php://input'), true);
            
            $recipientId = $data['recipient_id'] ?? 0;
            $content = $data['content'] ?? '';
            $messageType = $data['message_type'] ?? 'text';
            $filePath = $data['file_path'] ?? null;
            
            if (!$recipientId || !$content) {
                throw new Exception('Recipient ID and content required');
            }
            
            $query = "
                INSERT INTO messages (sender_id, recipient_id, content, message_type, file_path)
                VALUES (:senderId, :recipientId, :content, :messageType, :filePath)
            ";
            
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':senderId' => $userId,
                ':recipientId' => $recipientId,
                ':content' => $content,
                ':messageType' => $messageType,
                ':filePath' => $filePath
            ]);
            
            $messageId = $db->lastInsertId();
            
            // Get the created message
            $getMessage = "
                SELECT m.*, u.prenom as sender_prenom, u.nom as sender_nom
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE m.id = :id
            ";
            $getStmt = $db->prepare($getMessage);
            $getStmt->execute([':id' => $messageId]);
            $message = $getStmt->fetch(PDO::FETCH_ASSOC);
            
            // Create notification for recipient
            $notifQuery = "
                INSERT INTO notifications (user_id, type, titre, message, data)
                VALUES (:userId, 'message', :titre, :message, :data)
            ";
            $notifStmt = $db->prepare($notifQuery);
            $notifStmt->execute([
                ':userId' => $recipientId,
                ':titre' => 'Nouveau message de ' . $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'],
                ':message' => substr($content, 0, 100),
                ':data' => json_encode(['message_id' => $messageId, 'sender_id' => $userId])
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => $message
            ]);
            break;
            
        case 'DELETE':
            // Soft delete a message
            $messageId = $_GET['id'] ?? 0;
            
            if (!$messageId) {
                throw new Exception('Message ID required');
            }
            
            // Check if user owns the message
            $checkQuery = "SELECT sender_id FROM messages WHERE id = :id";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->execute([':id' => $messageId]);
            $message = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$message || $message['sender_id'] != $userId) {
                throw new Exception('Unauthorized');
            }
            
            $query = "UPDATE messages SET deleted_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute([':id' => $messageId]);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
