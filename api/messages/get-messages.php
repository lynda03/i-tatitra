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
$other_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

if (!$other_user_id) {
    echo json_encode(['success' => false, 'message' => 'ID utilisateur manquant']);
    exit();
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Récupérer les informations de l'autre utilisateur
    $stmt = $pdo->prepare("
        SELECT id, nom, prenom, email, avatar, role, is_online
        FROM utilisateurs 
        WHERE id = ?
    ");
    $stmt->execute([$other_user_id]);
    $other_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$other_user) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur non trouvé']);
        exit();
    }
    
    // Récupérer les messages
    $stmt = $pdo->prepare("
        SELECT 
            m.id,
            m.sender_id,
            m.receiver_id,
            m.message,
            m.is_read,
            m.read_at,
            m.created_at,
            m.attachment_url,
            m.attachment_type,
            u.nom as sender_nom,
            u.prenom as sender_prenom,
            u.avatar as sender_avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id, $limit, $offset]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Marquer les messages reçus comme lus
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1, read_at = NOW()
        WHERE sender_id = ? AND receiver_id = ? AND is_read = 0
    ");
    $stmt->execute([$other_user_id, $user_id]);
    
    // Formater les messages
    foreach ($messages as &$msg) {
        $msg['is_mine'] = ($msg['sender_id'] == $user_id);
        $msg['sender_display_name'] = $msg['sender_prenom'] . ' ' . $msg['sender_nom'];
        $msg['sender_avatar'] = $msg['sender_avatar'] ?: '/assets/images/default-avatar.png';
        $msg['time_formatted'] = date('H:i', strtotime($msg['created_at']));
        $msg['date_formatted'] = date('d/m/Y', strtotime($msg['created_at']));
    }
    
    // Formater les infos de l'autre utilisateur
    $other_user['display_name'] = $other_user['prenom'] . ' ' . $other_user['nom'];
    $other_user['avatar'] = $other_user['avatar'] ?: '/assets/images/default-avatar.png';
    
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'other_user' => $other_user,
        'has_more' => count($messages) == $limit
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur lors de la récupération des messages: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération des messages']);
}
?>
