<?php
require_once 'config/database.php';

class Notification {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($userId, $type, $titre, $message = null, $data = null) {
        $sql = "INSERT INTO notifications (user_id, type, titre, message, data, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $userId,
            $type,
            $titre,
            $message,
            $data ? json_encode($data) : null
        ];
        
        $stmt = $this->db->query($sql, $params);
        return $this->db->lastInsertId();
    }
    
    public function getUserNotifications($userId, $limit = 20, $offset = 0) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        
        $stmt = $this->db->query($sql, [$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }
    
    public function getUnreadCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = ? AND lue = 0";
        
        $stmt = $this->db->query($sql, [$userId]);
        $result = $stmt->fetch();
        return $result['count'];
    }
    
    public function markAsRead($notificationId, $userId) {
        $sql = "UPDATE notifications 
                SET lue = 1 
                WHERE id = ? AND user_id = ?";
        
        return $this->db->query($sql, [$notificationId, $userId]);
    }
    
    public function markAllAsRead($userId) {
        $sql = "UPDATE notifications 
                SET lue = 1 
                WHERE user_id = ? AND lue = 0";
        
        return $this->db->query($sql, [$userId]);
    }
    
    public function delete($notificationId, $userId) {
        $sql = "DELETE FROM notifications 
                WHERE id = ? AND user_id = ?";
        
        return $this->db->query($sql, [$notificationId, $userId]);
    }
    
    public function createBadgeNotification($userId, $badgeType) {
        $badgeInfo = BADGES[$badgeType] ?? ['name' => $badgeType, 'description' => ''];
        
        return $this->create(
            $userId,
            'badge',
            'Nouveau badge obtenu !',
            'Félicitations ! Vous avez obtenu le badge "' . $badgeInfo['name'] . '"',
            ['badge_type' => $badgeType, 'action_url' => 'profile.php#badges']
        );
    }
    
    public function createExamNotification($userId, $examId, $score, $passed) {
        $message = $passed 
            ? "Félicitations ! Vous avez réussi votre examen avec un score de {$score}/40"
            : "Votre examen s'est terminé avec un score de {$score}/40. Continuez vos révisions !";
        
        return $this->create(
            $userId,
            'exam',
            'Examen terminé',
            $message,
            ['exam_id' => $examId, 'score' => $score, 'passed' => $passed, 'action_url' => "examens.php?action=resultat&id={$examId}"]
        );
    }
    
    public function createCourseNotification($userId, $chapitreId, $coursTitle) {
        return $this->create(
            $userId,
            'course',
            'Chapitre terminé !',
            "Vous avez terminé un chapitre du cours \"{$coursTitle}\"",
            ['chapitre_id' => $chapitreId, 'action_url' => 'cours.php']
        );
    }
    
    public function createReminderNotification($userId, $type = 'study') {
        $messages = [
            'study' => 'Il est temps de réviser ! Continuez votre apprentissage du code de la route.',
            'exam' => 'Que diriez-vous de passer un examen blanc pour tester vos connaissances ?'
        ];
        
        $actions = [
            'study' => 'cours.php',
            'exam' => 'examens.php'
        ];
        
        return $this->create(
            $userId,
            'reminder',
            'Rappel d\'étude',
            $messages[$type] ?? $messages['study'],
            ['reminder_type' => $type, 'action_url' => $actions[$type] ?? $actions['study']]
        );
    }
    
    public function getRecentNotifications($userId, $limit = 5) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?";
        
        $stmt = $this->db->query($sql, [$userId, $limit]);
        return $stmt->fetchAll();
    }
    
    public function cleanup($daysOld = 30) {
        // Supprimer les notifications lues de plus de X jours
        $sql = "DELETE FROM notifications 
                WHERE lue = 1 AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        
        return $this->db->query($sql, [$daysOld]);
    }
}
?>