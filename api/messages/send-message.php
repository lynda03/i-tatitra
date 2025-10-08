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

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$receiver_id = isset($data['receiver_id']) ? intval($data['receiver_id']) : 0;
$message = isset($data['message']) ? trim($data['message']) : '';

// Validation
if (!$receiver_id || !$message) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

if (strlen($message) > 1000) {
    echo json_encode(['success' => false, 'message' => 'Message trop long (max 1000 caractères)']);
    exit();
}

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Vérifier que le destinataire existe
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE id = ?");
    $stmt->execute([$receiver_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Destinataire non trouvé']);
        exit();
    }
    
    // Insérer le message
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, message, created_at) 
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$user_id, $receiver_id, $message]);
    $message_id = $pdo->lastInsertId();
    
    // Créer une notification pour le destinataire
    $stmt = $pdo->prepare("
        SELECT prenom, nom FROM utilisateurs WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $sender = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $notification_title = "Nouveau message";
    $notification_message = $sender['prenom'] . ' ' . $sender['nom'] . ' vous a envoyé un message';
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, link, created_at)
        VALUES (?, 'message', ?, ?, '/messages.php?user=' || ?, NOW())
    ");
    $stmt->execute([$receiver_id, $notification_title, $notification_message, $user_id]);
    
    // Récupérer le message créé avec les infos complètes
    $stmt = $pdo->prepare("
        SELECT 
            m.id,
            m.sender_id,
            m.receiver_id,
            m.message,
            m.created_at,
            u.nom as sender_nom,
            u.prenom as sender_prenom,
            u.avatar as sender_avatar
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        WHERE m.id = ?
    ");
    $stmt->execute([$message_id]);
    $new_message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Formater le message
    $new_message['is_mine'] = true;
    $new_message['sender_display_name'] = $new_message['sender_prenom'] . ' ' . $new_message['sender_nom'];
    $new_message['sender_avatar'] = $new_message['sender_avatar'] ?: '/assets/images/default-avatar.png';
    $new_message['time_formatted'] = date('H:i', strtotime($new_message['created_at']));
    $new_message['date_formatted'] = date('d/m/Y', strtotime($new_message['created_at']));
    
    echo json_encode([
        'success' => true,
        'message' => 'Message envoyé',
        'data' => $new_message
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur lors de l\'envoi du message: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi du message']);
}
?>
