<?php
/**
 * Stream de notifications en temps réel via Server-Sent Events (SSE)
 * I-Tatitra - Système de notifications temps réel
 */
require_once '../../config/constants.php';
require_once '../../config/session.php';
require_once '../../config/database.php';

SessionManager::start();

// Vérifier l'authentification
if (!SessionManager::isLoggedIn()) {
    http_response_code(401);
    exit('Non authentifié');
}

// Configuration SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');

// Désactiver la mise en mémoire tampon
if (ob_get_level()) {
    ob_end_clean();
}

$userId = SessionManager::getUserId();
$db = Database::getInstance();

// Fonction pour envoyer un événement SSE
function sendSSEEvent($event, $data, $id = null) {
    if ($id !== null) {
        echo "id: $id\n";
    }
    echo "event: $event\n";
    echo "data: " . json_encode($data) . "\n\n";
    
    if (ob_get_level()) {
        ob_flush();
    }
    flush();
}

// Fonction pour obtenir les nouvelles notifications
function getNewNotifications($userId, $lastId = 0) {
    global $db;
    
    $sql = "SELECT n.*, u.prenom, u.nom 
            FROM notifications n
            LEFT JOIN users u ON n.from_user_id = u.id
            WHERE n.user_id = ? AND n.id > ? 
            ORDER BY n.created_at DESC 
            LIMIT 10";
    
    $stmt = $db->query($sql, [$userId, $lastId]);
    return $stmt->fetchAll();
}

// Fonction pour obtenir les messages non lus
function getUnreadMessages($userId, $lastCheck) {
    global $db;
    
    $sql = "SELECT m.*, c.*, u.prenom, u.nom
            FROM messages m
            JOIN conversations c ON m.conversation_id = c.id
            JOIN users u ON m.sender_id = u.id
            WHERE (c.user1_id = ? OR c.user2_id = ?) 
            AND m.sender_id != ?
            AND m.created_at > ?
            AND m.id NOT IN (
                SELECT message_id FROM message_read_status 
                WHERE user_id = ? AND is_read = 1
            )
            ORDER BY m.created_at DESC
            LIMIT 5";
    
    $stmt = $db->query($sql, [$userId, $userId, $userId, $lastCheck, $userId]);
    return $stmt->fetchAll();
}

// Fonction pour obtenir les alertes de sécurité
function getSecurityAlerts($userId) {
    global $db;
    
    $sql = "SELECT * FROM security_alerts 
            WHERE status = 'active' 
            AND (JSON_CONTAINS(affected_users, ?) OR affected_users IS NULL)
            ORDER BY created_at DESC 
            LIMIT 3";
    
    $stmt = $db->query($sql, [json_encode($userId)]);
    return $stmt->fetchAll();
}

// Fonction pour obtenir les événements de gamification
function getGamificationEvents($userId, $lastCheck) {
    global $db;
    
    $sql = "SELECT 'badge' as type, ub.*, b.name, b.description, b.icon, b.color
            FROM user_badges ub
            JOIN badges b ON ub.badge_id = b.id
            WHERE ub.user_id = ? AND ub.unlocked_at > ?
            
            UNION ALL
            
            SELECT 'level_up' as type, ug.*, NULL as name, NULL as description, NULL as icon, NULL as color
            FROM user_gamification ug
            WHERE ug.user_id = ? AND ug.updated_at > ?
            AND ug.level > (
                SELECT COALESCE(MAX(level), 0) FROM user_gamification_history 
                WHERE user_id = ? AND updated_at <= ?
            )
            
            ORDER BY unlocked_at DESC, updated_at DESC
            LIMIT 5";
    
    $stmt = $db->query($sql, [$userId, $lastCheck, $userId, $lastCheck, $userId, $lastCheck]);
    return $stmt->fetchAll();
}

// Variables de suivi
$lastNotificationId = (int)($_GET['lastNotificationId'] ?? 0);
$lastMessageCheck = $_GET['lastMessageCheck'] ?? date('Y-m-d H:i:s', strtotime('-1 minute'));
$lastGamificationCheck = $_GET['lastGamificationCheck'] ?? date('Y-m-d H:i:s', strtotime('-1 minute'));

// Envoyer un événement de connexion
sendSSEEvent('connected', [
    'message' => 'Connexion établie',
    'userId' => $userId,
    'timestamp' => time()
]);

// Boucle principale
$startTime = time();
$maxExecutionTime = 300; // 5 minutes maximum

while (time() - $startTime < $maxExecutionTime) {
    try {
        // Vérifier si la connexion est toujours active
        if (connection_aborted()) {
            break;
        }
        
        // 1. Vérifier les nouvelles notifications
        $newNotifications = getNewNotifications($userId, $lastNotificationId);
        if (!empty($newNotifications)) {
            foreach ($newNotifications as $notification) {
                sendSSEEvent('notification', [
                    'id' => $notification['id'],
                    'type' => $notification['type'],
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'data' => json_decode($notification['data'], true),
                    'from_user' => $notification['prenom'] ? $notification['prenom'] . ' ' . $notification['nom'] : null,
                    'created_at' => $notification['created_at'],
                    'is_read' => $notification['is_read']
                ], $notification['id']);
                
                $lastNotificationId = max($lastNotificationId, $notification['id']);
            }
        }
        
        // 2. Vérifier les nouveaux messages
        $newMessages = getUnreadMessages($userId, $lastMessageCheck);
        if (!empty($newMessages)) {
            sendSSEEvent('new_messages', [
                'count' => count($newMessages),
                'messages' => array_map(function($msg) {
                    return [
                        'id' => $msg['id'],
                        'conversation_id' => $msg['conversation_id'],
                        'sender' => $msg['prenom'] . ' ' . $msg['nom'],
                        'content' => substr($msg['content'], 0, 100) . (strlen($msg['content']) > 100 ? '...' : ''),
                        'created_at' => $msg['created_at']
                    ];
                }, $newMessages)
            ]);
            
            $lastMessageCheck = date('Y-m-d H:i:s');
        }
        
        // 3. Vérifier les événements de gamification
        $gamificationEvents = getGamificationEvents($userId, $lastGamificationCheck);
        if (!empty($gamificationEvents)) {
            foreach ($gamificationEvents as $event) {
                if ($event['type'] === 'badge') {
                    sendSSEEvent('badge_unlocked', [
                        'badge_id' => $event['badge_id'],
                        'name' => $event['name'],
                        'description' => $event['description'],
                        'icon' => $event['icon'],
                        'color' => $event['color'],
                        'unlocked_at' => $event['unlocked_at']
                    ]);
                } elseif ($event['type'] === 'level_up') {
                    sendSSEEvent('level_up', [
                        'new_level' => $event['level'],
                        'points' => $event['points'],
                        'updated_at' => $event['updated_at']
                    ]);
                }
            }
            
            $lastGamificationCheck = date('Y-m-d H:i:s');
        }
        
        // 4. Vérifier les alertes de sécurité
        $securityAlerts = getSecurityAlerts($userId);
        if (!empty($securityAlerts)) {
            sendSSEEvent('security_alerts', [
                'alerts' => array_map(function($alert) {
                    return [
                        'id' => $alert['id'],
                        'type' => $alert['alert_type'],
                        'severity' => $alert['severity'],
                        'title' => $alert['title'],
                        'message' => $alert['message'],
                        'created_at' => $alert['created_at']
                    ];
                }, $securityAlerts)
            ]);
        }
        
        // 5. Envoyer un heartbeat toutes les 30 secondes
        if (time() % 30 === 0) {
            sendSSEEvent('heartbeat', [
                'timestamp' => time(),
                'server_time' => date('Y-m-d H:i:s')
            ]);
        }
        
        // Attendre 2 secondes avant la prochaine vérification
        sleep(2);
        
    } catch (Exception $e) {
        sendSSEEvent('error', [
            'message' => 'Erreur serveur: ' . $e->getMessage(),
            'timestamp' => time()
        ]);
        
        error_log('SSE Error: ' . $e->getMessage());
        sleep(5); // Attendre plus longtemps en cas d'erreur
    }
}

// Envoyer un événement de déconnexion
sendSSEEvent('disconnected', [
    'message' => 'Connexion fermée',
    'timestamp' => time()
]);
?>
