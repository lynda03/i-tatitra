<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../utils/Security.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $db = Database::getInstance();

    switch ($method) {
        case 'GET':
            handleGetRequest($db, $userId);
            break;

        case 'POST':
            handlePostRequest($db, $userId);
            break;

        case 'PUT':
            handlePutRequest($db, $userId);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Méthode non autorisée']);
    }

} catch (Exception $e) {
    error_log("Erreur API messages: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}

function handleGetRequest($db, $userId) {
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'conversations':
            getConversations($db, $userId);
            break;

        case 'messages':
            $otherUserId = intval($_GET['user_id'] ?? 0);
            if ($otherUserId) {
                getMessages($db, $userId, $otherUserId);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'ID utilisateur requis']);
            }
            break;

        case 'unread_count':
            getUnreadCount($db, $userId);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action non reconnue']);
    }
}

function handlePostRequest($db, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Données invalides']);
        return;
    }

    $action = $input['action'] ?? '';

    switch ($action) {
        case 'send':
            sendMessage($db, $userId, $input);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action non reconnue']);
    }
}

function handlePutRequest($db, $userId) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Données invalides']);
        return;
    }

    $action = $input['action'] ?? '';

    switch ($action) {
        case 'mark_read':
            markMessagesAsRead($db, $userId, $input['other_user_id'] ?? 0);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action non reconnue']);
    }
}

function getConversations($db, $userId) {
    $sql = "SELECT
            c.*,
            u.prenom,
            u.nom,
            u.email,
            u.role,
            u.derniere_connexion,
            (SELECT content FROM messages
             WHERE (sender_id = c.user1_id AND recipient_id = c.user2_id)
                OR (sender_id = c.user2_id AND recipient_id = c.user1_id)
             ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM messages
             WHERE (sender_id = c.user1_id AND recipient_id = c.user2_id)
                OR (sender_id = c.user2_id AND recipient_id = c.user1_id)
             ORDER BY created_at DESC LIMIT 1) as last_message_time,
            (SELECT COUNT(*) FROM messages
             WHERE sender_id = CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END
               AND recipient_id = ?
               AND is_read = 0) as unread_count
        FROM (
            SELECT DISTINCT
                LEAST(sender_id, recipient_id) as user1_id,
                GREATEST(sender_id, recipient_id) as user2_id
            FROM messages
            WHERE sender_id = ? OR recipient_id = ?
        ) c
        JOIN utilisateurs u ON u.id = CASE
            WHEN c.user1_id = ? THEN c.user2_id
            ELSE c.user1_id
        END
        ORDER BY last_message_time DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['conversations' => $conversations]);
}

function getMessages($db, $userId, $otherUserId) {
    $sql = "SELECT m.*,
                   u.prenom as sender_prenom,
                   u.nom as sender_nom
            FROM messages m
            JOIN utilisateurs u ON m.sender_id = u.id
            WHERE (m.sender_id = ? AND m.recipient_id = ?)
               OR (m.sender_id = ? AND m.recipient_id = ?)
            ORDER BY m.created_at ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute([$userId, $otherUserId, $otherUserId, $userId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Marquer les messages comme lus
    markMessagesAsRead($db, $userId, $otherUserId);

    echo json_encode(['messages' => $messages]);
}

function sendMessage($db, $userId, $data) {
    $recipientId = intval($data['recipient_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    $messageType = $data['message_type'] ?? 'text';
    $filePath = null;

    if (!$recipientId) {
        http_response_code(400);
        echo json_encode(['error' => 'Destinataire requis']);
        return;
    }

    // Vérifier que le destinataire existe
    $sql = "SELECT id FROM utilisateurs WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$recipientId]);

    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Destinataire introuvable']);
        return;
    }

    // Gérer l'upload de fichiers
    if (!empty($_FILES)) {
        $filePath = handleFileUpload($_FILES, $messageType);
        if (!$filePath && $messageType !== 'text') {
            http_response_code(400);
            echo json_encode(['error' => 'Erreur lors de l\'upload du fichier']);
            return;
        }
    }

    // Si pas de contenu et pas de fichier
    if (!$content && !$filePath) {
        http_response_code(400);
        echo json_encode(['error' => 'Contenu ou fichier requis']);
        return;
    }

    // Insérer le message
    $sql = "INSERT INTO messages (sender_id, recipient_id, content, message_type, file_path, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userId, $recipientId, $content, $messageType, $filePath]);

    $messageId = $db->lastInsertId();

    // Récupérer le message créé
    $sql = "SELECT m.*,
                   u.prenom as sender_prenom,
                   u.nom as sender_nom
            FROM messages m
            JOIN utilisateurs u ON m.sender_id = u.id
            WHERE m.id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$messageId]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'message' => $message]);
}

function handleFileUpload($files, $messageType) {
    // Créer le dossier d'upload s'il n'existe pas
    $uploadDir = dirname(__FILE__) . '/../uploads/messages/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Gérer différents types de fichiers
    foreach ($files as $key => $file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            continue;
        }

        $originalName = $file['name'];
        $fileSize = $file['size'];
        $tmpName = $file['tmp_name'];
        $fileType = $file['type'];

        // Vérifications de sécurité
        $maxSize = 10 * 1024 * 1024; // 10MB
        if ($fileSize > $maxSize) {
            continue;
        }

        // Extensions autorisées
        $allowedTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'audio/mpeg', 'audio/wav', 'audio/ogg',
            'video/mp4', 'video/webm', 'video/ogg',
            'application/pdf', 'text/plain',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        if (!in_array($fileType, $allowedTypes)) {
            continue;
        }

        // Générer un nom de fichier unique
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . $fileName;

        if (move_uploaded_file($tmpName, $filePath)) {
            return 'uploads/messages/' . $fileName;
        }
    }

    return null;
}

function markMessagesAsRead($db, $userId, $otherUserId) {
    $sql = "UPDATE messages
            SET is_read = 1
            WHERE sender_id = ? AND recipient_id = ? AND is_read = 0";
    $stmt = $db->prepare($sql);
    $stmt->execute([$otherUserId, $userId]);

    return $stmt->rowCount();
}

function getUnreadCount($db, $userId) {
    $sql = "SELECT COUNT(*) as count FROM messages WHERE recipient_id = ? AND is_read = 0";
    $stmt = $db->prepare($sql);
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['unread_count' => intval($result['count'])]);
}
?>