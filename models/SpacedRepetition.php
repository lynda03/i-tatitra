<?php
/**
 * Modèle pour le système de révision espacée (Spaced Repetition)
 * Implémente l'algorithme SuperMemo 2 (SM-2) pour optimiser l'apprentissage
 */

require_once __DIR__ . '/../config/database.php';

class SpacedRepetition {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Obtenir les cartes à réviser pour un utilisateur
     */
    public function getDueCards($userId, $limit = 20) {
        $sql = "SELECT rc.*, l.titre as lesson_title, c.titre as chapter_title, f.nom as formation_title
                FROM revision_cards rc
                JOIN lecons l ON rc.lesson_id = l.id
                JOIN chapitres c ON l.chapitre_id = c.id
                JOIN formations f ON c.formation_id = f.id
                WHERE rc.user_id = :user_id 
                AND rc.next_review_date <= CURRENT_DATE
                ORDER BY rc.next_review_date ASC, rc.difficulty_level DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Obtenir les nouvelles cartes à apprendre
     */
    public function getNewCards($userId, $limit = 10) {
        $sql = "SELECT rc.*, l.titre as lesson_title
                FROM revision_cards rc
                JOIN lecons l ON rc.lesson_id = l.id
                WHERE rc.user_id = :user_id 
                AND rc.repetitions = 0
                AND rc.last_reviewed_at IS NULL
                ORDER BY rc.created_at ASC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Mettre à jour une carte après révision (algorithme SM-2)
     */
    public function updateCard($cardId, $userId, $quality, $timeSpent = 0) {
        // Qualité: 0-5 (0=complètement oublié, 5=parfait)
        if ($quality < 0) $quality = 0;
        if ($quality > 5) $quality = 5;
        
        // Récupérer les données actuelles de la carte
        $sql = "SELECT * FROM revision_cards WHERE id = :card_id AND user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':card_id', $cardId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $card = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$card) {
            return false;
        }
        
        // Calculer les nouveaux paramètres avec l'algorithme SM-2
        $newParams = $this->calculateSM2(
            $quality,
            $card['repetitions'],
            $card['interval_days'],
            $card['ease_factor']
        );
        
        // Calculer la prochaine date de révision
        $nextReviewDate = date('Y-m-d', strtotime("+{$newParams['interval']} days"));
        
        // Mettre à jour la carte
        $sql = "UPDATE revision_cards SET 
                repetitions = :repetitions,
                interval_days = :interval,
                ease_factor = :ease_factor,
                next_review_date = :next_review_date,
                last_reviewed_at = NOW(),
                difficulty_level = :difficulty
                WHERE id = :card_id";
        
        $difficulty = $this->calculateDifficulty($quality);
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':repetitions', $newParams['repetitions'], PDO::PARAM_INT);
        $stmt->bindParam(':interval', $newParams['interval'], PDO::PARAM_INT);
        $stmt->bindParam(':ease_factor', $newParams['ease_factor']);
        $stmt->bindParam(':next_review_date', $nextReviewDate);
        $stmt->bindParam(':difficulty', $difficulty, PDO::PARAM_INT);
        $stmt->bindParam(':card_id', $cardId, PDO::PARAM_INT);
        $stmt->execute();
        
        // Enregistrer dans l'historique
        $this->addToHistory($userId, $cardId, $quality, $timeSpent);
        
        // Attribuer des points de gamification
        $points = $this->calculatePoints($quality, $card['repetitions']);
        if ($points > 0) {
            $this->updateUserPoints($userId, $points);
        }
        
        return $newParams;
    }
    
    /**
     * Algorithme SuperMemo 2 (SM-2)
     */
    private function calculateSM2($quality, $repetitions, $interval, $easeFactor) {
        $newRepetitions = $repetitions;
        $newInterval = $interval;
        $newEaseFactor = $easeFactor;
        
        if ($quality < 3) {
            // Si la réponse est incorrecte, réinitialiser
            $newRepetitions = 0;
            $newInterval = 1;
        } else {
            // Calculer le nouveau facteur de facilité
            $newEaseFactor = $easeFactor + (0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02));
            
            // Limiter le facteur de facilité
            if ($newEaseFactor < 1.3) {
                $newEaseFactor = 1.3;
            }
            
            // Calculer le nouvel intervalle
            $newRepetitions = $repetitions + 1;
            
            if ($newRepetitions == 1) {
                $newInterval = 1;
            } elseif ($newRepetitions == 2) {
                $newInterval = 6;
            } else {
                $newInterval = round($interval * $newEaseFactor);
            }
        }
        
        return [
            'repetitions' => $newRepetitions,
            'interval' => $newInterval,
            'ease_factor' => $newEaseFactor
        ];
    }
    
    /**
     * Calculer le niveau de difficulté basé sur la qualité
     */
    private function calculateDifficulty($quality) {
        if ($quality >= 4) return 1; // Très facile
        if ($quality == 3) return 2; // Facile
        if ($quality == 2) return 3; // Moyen
        if ($quality == 1) return 4; // Difficile
        return 5; // Très difficile
    }
    
    /**
     * Calculer les points de gamification
     */
    private function calculatePoints($quality, $repetitions) {
        $basePoints = 5;
        
        // Bonus pour qualité parfaite
        if ($quality == 5) {
            $basePoints += 5;
        } elseif ($quality == 4) {
            $basePoints += 3;
        } elseif ($quality == 3) {
            $basePoints += 1;
        } else {
            return 0; // Pas de points si échec
        }
        
        // Bonus pour répétitions consécutives
        if ($repetitions > 5) {
            $basePoints += 5;
        } elseif ($repetitions > 3) {
            $basePoints += 3;
        }
        
        return $basePoints;
    }
    
    /**
     * Ajouter à l'historique des révisions
     */
    private function addToHistory($userId, $cardId, $quality, $timeSpent) {
        $sql = "INSERT INTO revision_history (user_id, card_id, quality, time_spent) 
                VALUES (:user_id, :card_id, :quality, :time_spent)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':card_id', $cardId, PDO::PARAM_INT);
        $stmt->bindParam(':quality', $quality, PDO::PARAM_INT);
        $stmt->bindParam(':time_spent', $timeSpent, PDO::PARAM_INT);
        $stmt->execute();
    }
    
    /**
     * Mettre à jour les points de l'utilisateur
     */
    private function updateUserPoints($userId, $points) {
        $sql = "UPDATE user_gamification 
                SET points = points + :points,
                    last_activity = NOW()
                WHERE user_id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':points', $points, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
    }
    
    /**
     * Créer une session de révision
     */
    public function createSession($userId) {
        $sql = "INSERT INTO revision_sessions (user_id, started_at) 
                VALUES (:user_id, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Terminer une session de révision
     */
    public function completeSession($sessionId, $stats) {
        $sql = "UPDATE revision_sessions SET 
                cards_reviewed = :cards_reviewed,
                cards_correct = :cards_correct,
                total_time = :total_time,
                average_quality = :average_quality,
                points_earned = :points_earned,
                completed_at = NOW()
                WHERE id = :session_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':cards_reviewed', $stats['cards_reviewed'], PDO::PARAM_INT);
        $stmt->bindParam(':cards_correct', $stats['cards_correct'], PDO::PARAM_INT);
        $stmt->bindParam(':total_time', $stats['total_time'], PDO::PARAM_INT);
        $stmt->bindParam(':average_quality', $stats['average_quality']);
        $stmt->bindParam(':points_earned', $stats['points_earned'], PDO::PARAM_INT);
        $stmt->bindParam(':session_id', $sessionId, PDO::PARAM_INT);
        $stmt->execute();
    }
    
    /**
     * Obtenir les statistiques de révision d'un utilisateur
     */
    public function getUserStats($userId) {
        $sql = "SELECT 
                COUNT(DISTINCT rc.id) as total_cards,
                COUNT(DISTINCT CASE WHEN rc.next_review_date <= CURRENT_DATE THEN rc.id END) as cards_due,
                COUNT(DISTINCT CASE WHEN rc.repetitions = 0 THEN rc.id END) as new_cards,
                COUNT(DISTINCT rh.id) as total_reviews,
                AVG(rh.quality) as average_quality,
                SUM(rh.time_spent) as total_time_spent,
                COUNT(DISTINCT DATE(rh.reviewed_at)) as days_studied,
                (
                    SELECT COUNT(*) 
                    FROM revision_sessions 
                    WHERE user_id = :user_id2 
                    AND completed_at IS NOT NULL
                ) as sessions_completed
                FROM revision_cards rc
                LEFT JOIN revision_history rh ON rc.id = rh.card_id
                WHERE rc.user_id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':user_id2', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Générer des cartes de révision à partir des leçons
     */
    public function generateCardsFromLesson($userId, $lessonId) {
        // Appeler la procédure stockée
        $sql = "CALL generate_revision_cards(:user_id, :lesson_id)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':lesson_id', $lessonId, PDO::PARAM_INT);
        $stmt->execute();
        
        // Retourner le nombre de cartes créées
        $sql = "SELECT COUNT(*) as cards_created 
                FROM revision_cards 
                WHERE user_id = :user_id 
                AND lesson_id = :lesson_id
                AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':lesson_id', $lessonId, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['cards_created'];
    }
    
    /**
     * Obtenir les paramètres de révision de l'utilisateur
     */
    public function getUserSettings($userId) {
        $sql = "SELECT * FROM revision_settings WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si pas de paramètres, créer les paramètres par défaut
        if (!$settings) {
            $sql = "INSERT INTO revision_settings (user_id) VALUES (:user_id)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $this->getUserSettings($userId);
        }
        
        return $settings;
    }
    
    /**
     * Mettre à jour les paramètres de révision
     */
    public function updateUserSettings($userId, $settings) {
        $sql = "UPDATE revision_settings SET 
                daily_goal = :daily_goal,
                new_cards_per_day = :new_cards_per_day,
                review_time_limit = :review_time_limit,
                notification_enabled = :notification_enabled,
                notification_time = :notification_time,
                algorithm = :algorithm,
                updated_at = NOW()
                WHERE user_id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':daily_goal', $settings['daily_goal'], PDO::PARAM_INT);
        $stmt->bindParam(':new_cards_per_day', $settings['new_cards_per_day'], PDO::PARAM_INT);
        $stmt->bindParam(':review_time_limit', $settings['review_time_limit'], PDO::PARAM_INT);
        $stmt->bindParam(':notification_enabled', $settings['notification_enabled'], PDO::PARAM_BOOL);
        $stmt->bindParam(':notification_time', $settings['notification_time']);
        $stmt->bindParam(':algorithm', $settings['algorithm']);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Obtenir le calendrier de révisions
     */
    public function getReviewCalendar($userId, $month = null, $year = null) {
        if (!$month) $month = date('m');
        if (!$year) $year = date('Y');
        
        $sql = "SELECT 
                DATE(next_review_date) as review_date,
                COUNT(*) as cards_count
                FROM revision_cards
                WHERE user_id = :user_id
                AND MONTH(next_review_date) = :month
                AND YEAR(next_review_date) = :year
                GROUP BY DATE(next_review_date)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':month', $month, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
