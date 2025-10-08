<?php
header('Content-Type: application/json');
session_start();
require_once '../../config/database.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Récupérer les conversations avec le dernier message et le nombre de messages non lus
    $sql = "
        SELECT 
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id 
                ELSE m.sender_id 
            END as other_user_id,
            u.nom,
            u.prenom,
            u.email,
            u.avatar,
            u.role,
            MAX(m.created_at) as last_message_time,
            (
                SELECT message 
                FROM messages 
                WHERE (sender_id = ? AND receiver_id = other_user_id) 
                   OR (sender_id = other_user_id AND receiver_id = ?)
                ORDER BY created_at DESC 
                LIMIT 1
            ) as last_message,
            (
                SELECT COUNT(*) 
                FROM messages 
                WHERE sender_id = other_user_id 
                  AND receiver_id = ? 
                  AND is_read = 0
            ) as unread_count
        FROM messages m
        JOIN users u ON u.id = CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END
        WHERE m.sender_id = ? OR m.receiver_id = ?
        GROUP BY other_user_id, u.nom, u.prenom, u.email, u.avatar, u.role
        ORDER BY last_message_time DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données
    foreach ($conversations as &$conv) {
        $conv['display_name'] = $conv['prenom'] . ' ' . $conv['nom'];
        $conv['avatar'] = $conv['avatar'] ?: '/assets/images/default-avatar.png';
        $conv['last_message_time_formatted'] = formatMessageTime($conv['last_message_time']);
        $conv['last_message_preview'] = truncateMessage($conv['last_message'], 50);
    }
    
    echo json_encode([
        'success' => true,
        'conversations' => $conversations
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur lors de la récupération des conversations: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération des conversations']);
}

// Fonction pour formater le temps du message
function formatMessageTime($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'À l\'instant';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' min';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . 'h';
    } elseif ($diff < 604800) {
        return date('D', $time);
    } else {
        return date('d/m', $time);
    }
}

// Fonction pour tronquer un message
function truncateMessage($message, $length) {
    if (strlen($message) > $length) {
        return substr($message, 0, $length) . '...';
    }
    return $message;
}
?>
