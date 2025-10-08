<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    $userId = $_SESSION['user_id'];
    $newBadges = [];
    
    // Récupérer les statistiques de l'utilisateur
    $stats = getUserStats($db, $userId);
    
    // Définir les conditions pour chaque badge
    $badgeConditions = [
        'first_lesson' => $stats['lessons_completed'] >= 1,
        'first_exam' => $stats['exams_taken'] >= 1,
        'perfect_exam' => $stats['perfect_exams'] >= 1,
        'course_master' => $stats['courses_completed'] >= 1,
        'weekly_warrior' => $stats['consecutive_days'] >= 7,
        'speed_learner' => $stats['lessons_this_week'] >= 10,
        'exam_ace' => $stats['exam_success_rate'] >= 90 && $stats['exams_taken'] >= 5,
        'dedicated_student' => $stats['total_time_hours'] >= 10,
        'knowledge_seeker' => $stats['lessons_completed'] >= 50,
        'champion' => $stats['leaderboard_position'] <= 10,
        'polyglot' => $stats['different_categories'] >= 3,
        'night_owl' => $stats['night_sessions'] >= 10,
        'early_bird' => $stats['morning_sessions'] >= 10,
        'perfectionist' => $stats['perfect_exams'] >= 5,
        'milestone_100' => $stats['points'] >= 100,
        'milestone_500' => $stats['points'] >= 500,
        'milestone_1000' => $stats['points'] >= 1000,
        'milestone_5000' => $stats['points'] >= 5000,
        'social_butterfly' => $stats['forum_posts'] >= 10,
        'helper' => $stats['helpful_answers'] >= 5
    ];
    
    // Vérifier chaque badge
    foreach ($badgeConditions as $badgeKey => $condition) {
        if ($condition) {
            // Vérifier si l'utilisateur n'a pas déjà ce badge
            $stmt = $db->prepare("
                SELECT COUNT(*) 
                FROM user_badges ub
                JOIN badges b ON ub.badge_id = b.id
                WHERE ub.user_id = ? AND b.key = ?
            ");
            $stmt->execute([$userId, $badgeKey]);
            
            if ($stmt->fetchColumn() == 0) {
                // Récupérer les infos du badge
                $stmt = $db->prepare("SELECT * FROM badges WHERE key = ? AND active = 1");
                $stmt->execute([$badgeKey]);
                $badge = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($badge) {
                    // Attribuer le badge
                    $stmt = $db->prepare("
                        INSERT INTO user_badges (user_id, badge_id, unlocked_at)
                        VALUES (?, ?, NOW())
                    ");
                    $stmt->execute([$userId, $badge['id']]);
                    
                    // Ajouter les points
                    $stmt = $db->prepare("
                        UPDATE user_gamification 
                        SET points = points + ?,
                            badges_earned = badges_earned + 1
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$badge['points'], $userId]);
                    
                    // Ajouter à la liste des nouveaux badges
                    $newBadges[] = $badge;
                    
                    // Créer une notification
                    $stmt = $db->prepare("
                        INSERT INTO notifications (user_id, type, title, message, created_at)
                        VALUES (?, 'badge', ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $userId,
                        "Nouveau badge débloqué: {$badge['name']}",
                        $badge['description']
                    ]);
                }
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'newBadges' => $newBadges
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la vérification des badges'
    ]);
}

/**
 * Récupère les statistiques de l'utilisateur
 */
function getUserStats($db, $userId) {
    $stats = [];
    
    // Leçons terminées
    $stmt = $db->prepare("
        SELECT COUNT(*) 
        FROM progression_cours 
        WHERE user_id = ? AND progression = 100
    ");
    $stmt->execute([$userId]);
    $stats['lessons_completed'] = $stmt->fetchColumn();
    
    // Examens passés
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN score >= passing_score THEN 1 ELSE 0 END) as passed,
            SUM(CASE WHEN score = 100 THEN 1 ELSE 0 END) as perfect
        FROM exam_sessions 
        WHERE user_id = ? AND status = 'completed'
    ");
    $stmt->execute([$userId]);
    $examStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['exams_taken'] = $examStats['total'];
    $stats['perfect_exams'] = $examStats['perfect'] ?? 0;
    $stats['exam_success_rate'] = $examStats['total'] > 0 ? 
        ($examStats['passed'] / $examStats['total']) * 100 : 0;
    
    // Formations complétées
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT f.id)
        FROM formations f
        WHERE NOT EXISTS (
            SELECT 1 
            FROM lecons l
            JOIN chapitres c ON l.chapitre_id = c.id
            WHERE c.formation_id = f.id
            AND NOT EXISTS (
                SELECT 1 
                FROM progression_cours pc 
                WHERE pc.lecon_id = l.id 
                AND pc.user_id = ? 
                AND pc.progression = 100
            )
        )
    ");
    $stmt->execute([$userId]);
    $stats['courses_completed'] = $stmt->fetchColumn();
    
    // Jours consécutifs
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT DATE(updated_at)) as days
        FROM progression_cours
        WHERE user_id = ? 
        AND updated_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$userId]);
    $stats['consecutive_days'] = $stmt->fetchColumn();
    
    // Leçons cette semaine
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM progression_cours
        WHERE user_id = ? 
        AND progression = 100
        AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->execute([$userId]);
    $stats['lessons_this_week'] = $stmt->fetchColumn();
    
    // Temps total d'apprentissage
    $stmt = $db->prepare("
        SELECT SUM(temps_passe) / 3600 as hours
        FROM progression_cours
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $stats['total_time_hours'] = $stmt->fetchColumn() ?? 0;
    
    // Points et position au classement
    $stmt = $db->prepare("
        SELECT 
            points,
            (SELECT COUNT(*) + 1 
             FROM user_gamification 
             WHERE points > ug.points) as position
        FROM user_gamification ug
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['points'] = $result['points'] ?? 0;
    $stats['leaderboard_position'] = $result['position'] ?? 999;
    
    // Catégories différentes
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT f.categorie)
        FROM formations f
        JOIN chapitres c ON c.formation_id = f.id
        JOIN lecons l ON l.chapitre_id = c.id
        JOIN progression_cours pc ON pc.lecon_id = l.id
        WHERE pc.user_id = ? AND pc.progression = 100
    ");
    $stmt->execute([$userId]);
    $stats['different_categories'] = $stmt->fetchColumn();
    
    // Sessions de nuit (après 22h)
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM progression_cours
        WHERE user_id = ? 
        AND HOUR(updated_at) >= 22
    ");
    $stmt->execute([$userId]);
    $stats['night_sessions'] = $stmt->fetchColumn();
    
    // Sessions du matin (avant 8h)
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM progression_cours
        WHERE user_id = ? 
        AND HOUR(updated_at) < 8
    ");
    $stmt->execute([$userId]);
    $stats['morning_sessions'] = $stmt->fetchColumn();
    
    // Statistiques sociales (simulées pour l'instant)
    $stats['forum_posts'] = 0;
    $stats['helpful_answers'] = 0;
    
    return $stats;
}
