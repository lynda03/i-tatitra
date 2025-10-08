<?php

class Gamification {
    private $db;
    
    public function __construct() {
        $this->db = getDBConnection();
    }
    
    /**
     * Récupère les statistiques de gamification d'un utilisateur
     */
    public function getUserStats($userId) {
        try {
            // Récupérer les données de la table user_gamification
            $stmt = $this->db->prepare("
                SELECT 
                    points,
                    level,
                    badges_earned
                FROM user_gamification
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Si pas de données, créer un enregistrement par défaut
            if (!$stats) {
                $stmt = $this->db->prepare("
                    INSERT INTO user_gamification (user_id, points, level, badges_earned)
                    VALUES (?, 0, 1, 0)
                ");
                $stmt->execute([$userId]);
                
                $stats = [
                    'points' => 0,
                    'level' => 1,
                    'badges_earned' => 0
                ];
            }
            
            // Calculer les statistiques complémentaires depuis progression_cours
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(DISTINCT CASE WHEN progression = 100 THEN lecon_id END) as lessons_completed,
                    COUNT(DISTINCT CASE WHEN progression = 100 THEN formation_id END) as courses_completed,
                    COALESCE(SUM(temps_passe), 0) as total_study_time
                FROM progression_cours
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $progressStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Combiner les statistiques
            return array_merge($stats, [
                'experience' => $stats['points'], // Utiliser les points comme expérience
                'daily_streak' => 0, // TODO: Implémenter le calcul du streak
                'lessons_completed' => $progressStats['lessons_completed'] ?? 0,
                'courses_completed' => $progressStats['courses_completed'] ?? 0,
                'perfect_exams' => 0, // TODO: Implémenter avec les examens
                'total_study_time' => $progressStats['total_study_time'] ?? 0
            ]);
        } catch (Exception $e) {
            error_log("Erreur getUserStats: " . $e->getMessage());
            return [
                'points' => 0,
                'level' => 1,
                'experience' => 0,
                'daily_streak' => 0,
                'lessons_completed' => 0,
                'courses_completed' => 0,
                'perfect_exams' => 0,
                'badges_earned' => 0
            ];
        }
    }
    
    /**
     * Récupère les badges d'un utilisateur
     */
    public function getUserBadges($userId, $limit = 10) {
        try {
            // Vérifier si la table badges existe avec la bonne structure
            $stmt = $this->db->prepare("
                SELECT * FROM badges
                WHERE points_required <= (
                    SELECT points FROM user_gamification WHERE user_id = ?
                )
                ORDER BY points_required DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            $badges = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Si des badges existent dans la base
            if (count($badges) > 0) {
                // Ajouter earned_at simulé
                foreach ($badges as &$badge) {
                    $badge['earned_at'] = date('Y-m-d H:i:s');
                }
                return $badges;
            }
            
            // Sinon, retourner des badges simulés basés sur les stats
            $stats = $this->getUserStats($userId);
            $simulatedBadges = [];
            
            // Badge pour première leçon
            if ($stats['lessons_completed'] >= 1) {
                $simulatedBadges[] = [
                    'name' => 'Première Leçon',
                    'description' => 'Compléter votre première leçon',
                    'icon' => 'book-open',
                    'badge_type' => 'lesson',
                    'badge_level' => 1,
                    'earned_at' => date('Y-m-d H:i:s', strtotime('-5 days'))
                ];
            }
            
            // Badge pour niveau
            if ($stats['level'] >= 2) {
                $simulatedBadges[] = [
                    'name' => 'Niveau ' . $stats['level'],
                    'description' => 'Atteindre le niveau ' . $stats['level'],
                    'icon' => 'star',
                    'badge_type' => 'level',
                    'badge_level' => $stats['level'],
                    'earned_at' => date('Y-m-d H:i:s', strtotime('-2 days'))
                ];
            }
            
            // Badge pour points
            if ($stats['points'] >= 100) {
                $simulatedBadges[] = [
                    'name' => 'Centurion',
                    'description' => 'Accumuler 100 points',
                    'icon' => 'trophy',
                    'badge_type' => 'points',
                    'badge_level' => 1,
                    'earned_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
                ];
            }
            
            // Limiter et trier par date
            usort($simulatedBadges, function($a, $b) {
                return strtotime($b['earned_at']) - strtotime($a['earned_at']);
            });
            
            return array_slice($simulatedBadges, 0, $limit);
        } catch (Exception $e) {
            error_log("Erreur getUserBadges: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Ajoute des points à un utilisateur
     */
    public function addPoints($userId, $points, $reason = '') {
        try {
            // Mettre à jour les points
            $stmt = $this->db->prepare("
                UPDATE user_gamification 
                SET points = points + ?
                WHERE user_id = ?
            ");
            $stmt->execute([$points, $userId]);
            
            // Si l'utilisateur n'existe pas, le créer
            if ($stmt->rowCount() === 0) {
                $stmt = $this->db->prepare("
                    INSERT INTO user_gamification (user_id, points, level, badges_earned)
                    VALUES (?, ?, 1, 0)
                ");
                $stmt->execute([$userId, $points]);
            }
            
            // Vérifier le niveau
            $this->checkAndUpdateLevel($userId);
            
            return true;
        } catch (Exception $e) {
            error_log("Erreur addPoints: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifie et met à jour le niveau de l'utilisateur
     */
    private function checkAndUpdateLevel($userId) {
        try {
            $stats = $this->getUserStats($userId);
            $currentLevel = $stats['level'];
            $currentPoints = $stats['points'];
            
            // Définir les niveaux et points requis
            $levels = [
                1 => 0,
                2 => 100,
                3 => 250,
                4 => 500,
                5 => 1000,
                6 => 2000,
                7 => 5000,
                8 => 10000
            ];
            
            $newLevel = 1;
            foreach ($levels as $level => $pointsRequired) {
                if ($currentPoints >= $pointsRequired) {
                    $newLevel = $level;
                }
            }
            
            if ($newLevel > $currentLevel) {
                $stmt = $this->db->prepare("
                    UPDATE user_gamification 
                    SET level = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$newLevel, $userId]);
                
                // Ajouter un badge de niveau
                $this->addBadge($userId, 'level_' . $newLevel, $newLevel);
            }
        } catch (Exception $e) {
            error_log("Erreur checkAndUpdateLevel: " . $e->getMessage());
        }
    }
    
    /**
     * Ajoute un badge à un utilisateur
     */
    public function addBadge($userId, $badgeType, $badgeLevel = 1) {
        try {
            // Incrémenter le compteur de badges dans user_gamification
            $stmt = $this->db->prepare("
                UPDATE user_gamification 
                SET badges_earned = badges_earned + 1
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            
            // Ajouter des points bonus pour le badge
            $this->addPoints($userId, 50, 'Badge earned: ' . $badgeType);
            
            return true;
        } catch (Exception $e) {
            error_log("Erreur addBadge: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Met à jour les statistiques de l'utilisateur
     */
    public function updateStats($userId, $field, $increment = 1) {
        try {
            // Puisque la table user_gamification n'a que points, level et badges_earned,
            // on ne peut mettre à jour que ces champs
            $allowedFields = ['points', 'level', 'badges_earned'];
            
            if (!in_array($field, $allowedFields)) {
                // Pour les autres stats, elles sont calculées depuis progression_cours
                return true; // Retourner true pour ne pas bloquer le processus
            }
            
            $stmt = $this->db->prepare("
                UPDATE user_gamification 
                SET {$field} = {$field} + ?
                WHERE user_id = ?
            ");
            $stmt->execute([$increment, $userId]);
            
            return true;
        } catch (Exception $e) {
            error_log("Erreur updateStats: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère le classement des utilisateurs
     */
    public function getLeaderboard($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    u.id,
                    u.nom,
                    u.prenom,
                    u.email,
                    ug.points,
                    ug.level,
                    ug.badges_earned,
                    COUNT(DISTINCT CASE WHEN p.progression = 100 THEN p.lecon_id END) as lessons_completed
                FROM user_gamification ug
                JOIN users u ON ug.user_id = u.id
                LEFT JOIN progression_cours p ON u.id = p.user_id
                GROUP BY u.id, u.nom, u.prenom, u.email, ug.points, ug.level, ug.badges_earned
                ORDER BY ug.points DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erreur getLeaderboard: " . $e->getMessage());
            return [];
        }
    }
}
?>
