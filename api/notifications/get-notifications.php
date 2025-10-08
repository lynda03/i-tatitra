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
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$unread_only = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Construire la requête
    $sql = "
        SELECT 
            id,
            type,
            title,
            message,
            link,
            is_read,
            created_at
        FROM notifications 
        WHERE user_id = ?
    ";
    
    if ($unread_only) {
        $sql .= " AND is_read = 0";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $limit]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compter les notifications non lues
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$user_id]);
    $unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['unread_count'];
    
    // Formater les dates
    foreach ($notifications as &$notification) {
        $notification['created_at_formatted'] = date('d/m/Y H:i', strtotime($notification['created_at']));
        $notification['time_ago'] = getTimeAgo($notification['created_at']);
        $notification['icon'] = getNotificationIcon($notification['type']);
        $notification['color'] = getNotificationColor($notification['type']);
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $unread_count
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur lors de la récupération des notifications: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération des notifications']);
}

// Fonction pour obtenir le temps écoulé
function getTimeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'À l\'instant';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return 'Il y a ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return 'Il y a ' . $hours . ' heure' . ($hours > 1 ? 's' : '');
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return 'Il y a ' . $days . ' jour' . ($days > 1 ? 's' : '');
    } else {
        return date('d/m/Y', $time);
    }
}

// Fonction pour obtenir l'icône selon le type
function getNotificationIcon($type) {
    $icons = [
        'grade' => 'fas fa-graduation-cap',
        'assignment' => 'fas fa-tasks',
        'deadline' => 'fas fa-clock',
        'quiz' => 'fas fa-question-circle',
        'course' => 'fas fa-book',
        'badge' => 'fas fa-trophy',
        'message' => 'fas fa-envelope',
        'system' => 'fas fa-info-circle',
        'forum' => 'fas fa-comments',
        'certificate' => 'fas fa-certificate'
    ];
    
    return $icons[$type] ?? 'fas fa-bell';
}

// Fonction pour obtenir la couleur selon le type
function getNotificationColor($type) {
    $colors = [
        'grade' => 'text-green-600',
        'assignment' => 'text-blue-600',
        'deadline' => 'text-red-600',
        'quiz' => 'text-purple-600',
        'course' => 'text-indigo-600',
        'badge' => 'text-yellow-600',
        'message' => 'text-gray-600',
        'system' => 'text-gray-500',
        'forum' => 'text-teal-600',
        'certificate' => 'text-gold-600'
    ];
    
    return $colors[$type] ?? 'text-gray-600';
}
?>
