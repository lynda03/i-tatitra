<?php
/**
 * API Dashboard Analytics
 * Fournit les données statistiques pour le tableau de bord
 */

session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'student';

try {
    $pdo = getDBConnection();
    
    // Récupérer la période
    $period = isset($_GET['period']) ? intval($_GET['period']) : 30;
    
    // Calculer les dates
    $endDate = date('Y-m-d H:i:s');
    $startDate = date('Y-m-d H:i:s', strtotime("-{$period} days"));
    $prevStartDate = date('Y-m-d H:i:s', strtotime("-" . ($period * 2) . " days"));
    
    $data = [];
    
    // ========== SECTION KPIs PRINCIPAUX ==========
    
    // 1. Temps total d'apprentissage
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, started_at, completed_at)), 0) as total_minutes
        FROM user_progress 
        WHERE user_id = ? AND started_at >= ? AND completed_at IS NOT NULL
    ");
    $stmt->execute([$userId, $startDate]);
    $data['totalMinutes'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['total_minutes']);
    
    // Calcul de la croissance
    $stmt->execute([$userId, $prevStartDate]);
    $prevMinutes = intval($stmt->fetch(PDO::FETCH_ASSOC)['total_minutes']);
    
    if ($prevMinutes > 0) {
        $data['timeGrowth'] = round((($data['totalMinutes'] - $prevMinutes) / $prevMinutes) * 100, 1);
    } else {
        $data['timeGrowth'] = $data['totalMinutes'] > 0 ? 100 : 0;
    }
    
    // 2. Cours complétés
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT course_id) as completed
        FROM user_progress 
        WHERE user_id = ? AND progress_percentage = 100 AND completed_at >= ?
    ");
    $stmt->execute([$userId, $startDate]);
    $data['completedCourses'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['completed']);
    
    // 3. Progression globale
    $stmt = $pdo->prepare("
        SELECT AVG(progress_percentage) as avg_progress
        FROM user_progress WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $data['overallProgress'] = round($stmt->fetch(PDO::FETCH_ASSOC)['avg_progress'] ?? 0, 1);
    
    // 4. Score moyen sur les quiz
    $stmt = $pdo->prepare("
        SELECT AVG(score) as avg_score
        FROM quiz_attempts WHERE user_id = ? AND attempted_at >= ?
    ");
    $stmt->execute([$userId, $startDate]);
    $data['averageScore'] = round($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'] ?? 0, 1);
    
    // 5. Calcul du percentile
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as total
        FROM quiz_attempts WHERE attempted_at >= ?
    ");
    $stmt->execute([$startDate]);
    $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as better
        FROM quiz_attempts 
        WHERE attempted_at >= ? 
        GROUP BY user_id 
        HAVING AVG(score) > ?
    ");
    $stmt->execute([$startDate, $data['averageScore']]);
    $betterUsers = $stmt->rowCount();
    
    if ($totalUsers > 0) {
        $data['percentile'] = round((1 - ($betterUsers / $totalUsers)) * 100, 0);
    } else {
        $data['percentile'] = 100;
    }
    
    // 6. Calcul du streak (séquence d'apprentissage)
    $stmt = $pdo->prepare("
        SELECT DATE(started_at) as activity_date
        FROM user_progress
        WHERE user_id = ? 
        AND started_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(started_at)
        ORDER BY activity_date DESC
    ");
    $stmt->execute([$userId]);
    $activityDates = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $currentStreak = 0;
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    if (!empty($activityDates)) {
        $lastActivity = $activityDates[0];
        if ($lastActivity == $today || $lastActivity == $yesterday) {
            $currentStreak = 1;
            $checkDate = $lastActivity;
            
            for ($i = 1; $i < count($activityDates); $i++) {
                $prevDate = date('Y-m-d', strtotime($checkDate . ' -1 day'));
                if ($activityDates[$i] == $prevDate) {
                    $currentStreak++;
                    $checkDate = $activityDates[$i];
                } else {
                    break;
                }
            }
        }
    }
    
    $data['currentStreak'] = $currentStreak;
    $data['maxStreak'] = $currentStreak; // Simplification pour le moment
    
    // ========== SECTION GRAPHIQUES ==========
    
    // 1. Graphique de progression
    $stmt = $pdo->prepare("
        SELECT 
            DATE(started_at) as date,
            COUNT(DISTINCT lesson_id) as lessons_completed,
            COUNT(DISTINCT course_id) as courses_started,
            SUM(TIMESTAMPDIFF(MINUTE, started_at, completed_at)) / 60 as hours_spent
        FROM user_progress
        WHERE user_id = ? AND started_at >= ?
        GROUP BY DATE(started_at)
        ORDER BY date ASC
    ");
    $stmt->execute([$userId, $startDate]);
    $progressionRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $progressionData = [
        'labels' => [],
        'completed' => [],
        'started' => [],
        'values' => [],
        'target' => []
    ];
    
    // Remplir les données jour par jour
    $currentDate = new DateTime($startDate);
    $endDateTime = new DateTime($endDate);
    
    while ($currentDate <= $endDateTime) {
        $dateStr = $currentDate->format('Y-m-d');
        $dateLabel = $currentDate->format('d/m');
        
        // Chercher les données pour ce jour
        $dayData = null;
        foreach ($progressionRaw as $day) {
            if ($day['date'] == $dateStr) {
                $dayData = $day;
                break;
            }
        }
        
        $progressionData['labels'][] = $dateLabel;
        
        if ($dayData) {
            $progressionData['completed'][] = intval($dayData['lessons_completed']);
            $progressionData['started'][] = intval($dayData['courses_started']);
            $progressionData['values'][] = round($dayData['hours_spent'] ?? 0, 1);
        } else {
            $progressionData['completed'][] = 0;
            $progressionData['started'][] = 0;
            $progressionData['values'][] = 0;
        }
        
        $progressionData['target'][] = 2; // Objectif quotidien
        
        $currentDate->add(new DateInterval('P1D'));
    }
    
    $data['progressionData'] = $progressionData;
    
    // 2. Distribution des activités
    $stmt = $pdo->prepare("
        SELECT 
            'Cours' as type, COUNT(*) as count
        FROM user_progress
        WHERE user_id = ? AND started_at >= ?
        UNION ALL
        SELECT 
            'Quiz' as type, COUNT(*) as count
        FROM quiz_attempts
        WHERE user_id = ? AND attempted_at >= ?
        UNION ALL
        SELECT 
            'Forum' as type, COUNT(*) as count
        FROM forum_posts
        WHERE user_id = ? AND created_at >= ?
        UNION ALL
        SELECT 
            'Messages' as type, COUNT(*) as count
        FROM messages
        WHERE sender_id = ? AND created_at >= ?
        UNION ALL
        SELECT 
            'Révision' as type, COUNT(*) as count
        FROM review_sessions
        WHERE user_id = ? AND created_at >= ?
    ");
    $stmt->execute([
        $userId, $startDate,
        $userId, $startDate,
        $userId, $startDate,
        $userId, $startDate,
        $userId, $startDate
    ]);
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $activityDistribution = [];
    foreach ($activities as $activity) {
        $activityDistribution[] = intval($activity['count']);
    }
    
    $data['activityDistribution'] = $activityDistribution;
    
    // ========== SECTION MODULES ET RECOMMANDATIONS ==========
    
    // 3. Performance par module
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.title as name,
            COUNT(DISTINCT l.id) as total_lessons,
            COUNT(DISTINCT up.lesson_id) as completed_lessons,
            COALESCE(AVG(qa.score), 0) as average_score,
            COALESCE(SUM(TIMESTAMPDIFF(MINUTE, up.started_at, up.completed_at)), 0) as time_spent,
            MAX(up.completed_at) as last_activity
        FROM courses c
        LEFT JOIN lessons l ON c.id = l.course_id
        LEFT JOIN user_progress up ON l.id = up.lesson_id AND up.user_id = ?
        LEFT JOIN quiz_attempts qa ON c.id = qa.course_id AND qa.user_id = ?
        WHERE c.status = 'published'
        GROUP BY c.id, c.title
        ORDER BY MAX(up.completed_at) DESC
        LIMIT 10
    ");
    $stmt->execute([$userId, $userId]);
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $data['modules'] = [];
    foreach ($modules as $module) {
        $progress = 0;
        if ($module['total_lessons'] > 0) {
            $progress = round(($module['completed_lessons'] / $module['total_lessons']) * 100, 0);
        }
        
        $data['modules'][] = [
            'name' => $module['name'],
            'lessons' => intval($module['total_lessons']),
            'progress' => $progress,
            'score' => round($module['average_score'], 0),
            'timeSpent' => intval($module['time_spent']),
            'lastActivity' => $module['last_activity'] ?? 'Jamais'
        ];
    }
    
    // 4. Données pour la heatmap (activité sur l'année)
    $stmt = $pdo->prepare("
        SELECT 
            DATE(started_at) as date,
            COUNT(*) as activity_count
        FROM user_progress
        WHERE user_id = ?
        AND started_at >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)
        GROUP BY DATE(started_at)
    ");
    $stmt->execute([$userId]);
    $heatmapRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer un tableau indexé par date
    $heatmapIndex = [];
    foreach ($heatmapRaw as $day) {
        $heatmapIndex[$day['date']] = intval($day['activity_count']);
    }
    
    // Générer la heatmap pour 52 semaines
    $heatmapData = [];
    $currentDate = new DateTime();
    $currentDate->sub(new DateInterval('P364D')); // 52 semaines * 7 jours
    
    for ($week = 0; $week < 52; $week++) {
        $weekData = [];
        for ($day = 0; $day < 7; $day++) {
            $dateStr = $currentDate->format('Y-m-d');
            $weekData[] = [
                'date' => $dateStr,
                'count' => $heatmapIndex[$dateStr] ?? 0
            ];
            $currentDate->add(new DateInterval('P1D'));
        }
        $heatmapData[] = $weekData;
    }
    
    $data['heatmapData'] = $heatmapData;
    
    // 5. Recommandations personnalisées
    $recommendations = [];
    
    // Recommandation basée sur la progression
    if (!empty($data['modules'])) {
        $inProgressModules = array_filter($data['modules'], function($m) {
            return $m['progress'] > 0 && $m['progress'] < 100;
        });
        
        if (!empty($inProgressModules)) {
            $module = reset($inProgressModules);
            $recommendations[] = [
                'icon' => 'fa-book',
                'title' => 'Continuer votre progression',
                'description' => "Vous êtes à {$module['progress']}% du module \"{$module['name']}\". Continuez pour obtenir votre certificat!",
                'action' => 'Continuer',
                'link' => '/course-detail.php?id=' . $module['name']
            ];
        }
    }
    
    // Recommandation basée sur le score
    if ($data['averageScore'] < 70) {
        $recommendations[] = [
            'icon' => 'fa-brain',
            'title' => 'Améliorer vos scores',
            'description' => "Votre score moyen est de {$data['averageScore']}%. Réviser les concepts clés peut vous aider à améliorer vos résultats.",
            'action' => 'Réviser',
            'link' => '/revision.php'
        ];
    }
    
    // Recommandation basée sur le streak
    if ($data['currentStreak'] > 0) {
        $recommendations[] = [
            'icon' => 'fa-fire',
            'title' => 'Maintenir votre séquence',
            'description' => "Vous avez une séquence de {$data['currentStreak']} jours! Continuez pour battre votre record.",
            'action' => 'Voir',
            'link' => '/dashboard.php'
        ];
    } else {
        $recommendations[] = [
            'icon' => 'fa-calendar',
            'title' => 'Reprendre l\'apprentissage',
            'description' => "Reprenez votre apprentissage quotidien pour construire une nouvelle séquence.",
            'action' => 'Commencer',
            'link' => '/courses.php'
        ];
    }
    
    // Recommandation de défi
    $recommendations[] = [
        'icon' => 'fa-trophy',
        'title' => 'Défi de la semaine',
        'description' => "Complétez 5 leçons cette semaine pour débloquer le badge \"Apprenant assidu\".",
        'action' => 'Relever le défi',
        'link' => '/challenges.php'
    ];
    
    $data['recommendations'] = $recommendations;
    
    // ========== SECTION DONNÉES SPÉCIFIQUES PAR RÔLE ==========
    
} elseif ($userRole === 'instructor') {
    
    // Données spécifiques pour instructeurs
    
    // 1. Total des étudiants
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT up.user_id) as total_students
        FROM user_progress up
        JOIN courses c ON up.course_id = c.id
        WHERE c.instructor_id = ? AND up.started_at >= ?
    ");
    $stmt->execute([$userId, $startDate]);
    $data['totalStudents'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['total_students']);
    
    // 2. Temps d'apprentissage total
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, up.started_at, up.completed_at)), 0) as total_minutes
        FROM user_progress up
        JOIN courses c ON up.course_id = c.id
        WHERE c.instructor_id = ? AND up.started_at >= ? AND up.completed_at IS NOT NULL
    ");
    $stmt->execute([$userId, $startDate]);
    $data['totalMinutes'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['total_minutes']);
    
    // 3. Nombre de cours complétés
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as completed
        FROM user_progress up
        JOIN courses c ON up.course_id = c.id
        WHERE c.instructor_id = ? AND up.progress_percentage = 100 AND up.completed_at >= ?
    ");
    $stmt->execute([$userId, $startDate]);
    $data['completedCourses'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['completed']);
    
    // 4. Score moyen
    $stmt = $pdo->prepare("
        SELECT AVG(qa.score) as avg_score
        FROM quiz_attempts qa
        JOIN courses c ON qa.course_id = c.id
        WHERE c.instructor_id = ? AND qa.attempted_at >= ?
    ");
    $stmt->execute([$userId, $startDate]);
    $data['averageScore'] = round($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'] ?? 0, 1);
    
    // 5. Revenus
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.amount), 0) as total_revenue
        FROM payments p
        JOIN courses c ON p.course_id = c.id
        WHERE c.instructor_id = ? AND p.payment_date >= ? AND p.status = 'completed'
    ");
    $stmt->execute([$userId, $startDate]);
    $data['totalRevenue'] = floatval($stmt->fetch(PDO::FETCH_ASSOC)['total_revenue']);
    
    // 6. Taux de rétention
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT CASE WHEN up.progress_percentage >= 50 THEN up.user_id END) as active,
            COUNT(DISTINCT up.user_id) as total
        FROM user_progress up
        JOIN courses c ON up.course_id = c.id
        WHERE c.instructor_id = ? AND up.started_at >= ?
    ");
    $stmt->execute([$userId, $startDate]);
    $retention = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($retention['total'] > 0) {
        $data['retentionRate'] = round(($retention['active'] / $retention['total']) * 100, 1);
    } else {
        $data['retentionRate'] = 0;
    }
    
    // Graphiques et données supplémentaires similaires
    $data['progressionData'] = ['labels' => [], 'values' => []];
    $data['activityDistribution'] = [];
    $data['modules'] = [];
    $data['heatmapData'] = [];
    $data['recommendations'] = [];
    
} elseif ($userRole === 'admin') {
    
    // Données spécifiques pour administrateurs
    
    // 1. Total des utilisateurs actifs
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT user_id) as active_users
        FROM user_progress
        WHERE started_at >= ?
    ");
    $stmt->execute([$startDate]);
    $data['activeUsers'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['active_users']);
    
    // 2. Revenus totaux
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) as total_revenue
        FROM payments
        WHERE payment_date >= ? AND status = 'completed'
    ");
    $stmt->execute([$startDate]);
    $data['totalRevenue'] = floatval($stmt->fetch(PDO::FETCH_ASSOC)['total_revenue']);
    
    // 3. Nouvelles inscriptions
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as new_users
        FROM utilisateurs
        WHERE created_at >= ?
    ");
    $stmt->execute([$startDate]);
    $data['newUsers'] = intval($stmt->fetch(PDO::FETCH_ASSOC)['new_users']);
    
    // 4. Cours populaires
    $stmt = $pdo->prepare("
        SELECT 
            c.title,
            COUNT(DISTINCT up.user_id) as enrollments,
            AVG(up.progress_percentage) as avg_progress
        FROM courses c
        JOIN user_progress up ON c.id = up.course_id
        WHERE up.started_at >= ?
        GROUP BY c.id, c.title
        ORDER BY enrollments DESC
        LIMIT 10
    ");
    $stmt->execute([$startDate]);
    $data['popularCourses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 5. Taux de conversion
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT CASE WHEN role != 'student' THEN id END) as paying,
            COUNT(*) as total
        FROM utilisateurs
        WHERE created_at >= ?
    ");
    $stmt->execute([$startDate]);
    $conversion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($conversion['total'] > 0) {
        $data['conversionRate'] = round(($conversion['paying'] / $conversion['total']) * 100, 1);
    } else {
        $data['conversionRate'] = 0;
    }
    
    // 6. Statistiques système
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM courses WHERE status = 'published') as total_courses,
            (SELECT COUNT(*) FROM lessons) as total_lessons,
            (SELECT COUNT(*) FROM quiz_attempts) as total_quizzes,
            (SELECT COUNT(*) FROM forum_posts) as total_posts
    ");
    $stmt->execute();
    $data['systemStats'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Graphiques et données supplémentaires
    $data['progressionData'] = ['labels' => [], 'values' => []];
    $data['activityDistribution'] = [];
    $data['modules'] = [];
    $data['heatmapData'] = [];
    $data['recommendations'] = [];
    
} else {
    
    // Données par défaut vides
    $data = [
        'error' => 'Rôle utilisateur non reconnu',
        'totalMinutes' => 0,
        'completedCourses' => 0,
        'overallProgress' => 0,
        'averageScore' => 0,
        'percentile' => 0,
        'currentStreak' => 0,
        'maxStreak' => 0,
        'progressionData' => ['labels' => [], 'values' => []],
        'activityDistribution' => [],
        'modules' => [],
        'heatmapData' => [],
        'recommendations' => []
    ];
}

// ========== RÉPONSE JSON ==========

// Définir les headers
header('Content-Type: application/json');

// Encoder et retourner les données
echo json_encode($data);

// Fermer la connexion
$pdo = null;

} catch (Exception $e) {
    // Gestion des erreurs
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Erreur serveur',
        'message' => $e->getMessage()
    ]);
}

?>
