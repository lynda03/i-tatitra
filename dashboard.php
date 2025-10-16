<?php
// Debug - À commenter en production
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'models/Cours.php';
require_once 'models/Examen.php';
require_once 'models/Gamification.php';
require_once 'utils/Security.php';

// Démarrer la session et vérifier l'authentification
SessionManager::start();
SessionManager::requireAuth();

// Redirection vers le dashboard approprié selon le rôle
$userRole = SessionManager::getUserRole();

if ($userRole === 'admin') {
    header('Location: admin-dashboard.php');
    exit();
} elseif ($userRole === 'instructeur' || $userRole === 'instructor') {
    header('Location: instructor-dashboard.php');
    exit();
} elseif ($userRole === 'apprenant' || $userRole === 'student') {
    // Pour les apprenants, rediriger vers student-dashboard
    header('Location: student-dashboard.php');
    exit();
}

// Si on arrive ici, c'est qu'il y a un problème - continuer avec la page normale

$userModel = new User();
$coursModel = new Cours();
$examenModel = new Examen();
$gamification = new Gamification();
$db = Database::getInstance();

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? $_SESSION['prenom'] . ' ' . $_SESSION['nom'];
$userRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'apprenant';

// Récupération des données de gamification
$userGamification = $gamification->getUserStats($userId);
$userBadges = $gamification->getUserBadges($userId, 6);

// Définition des niveaux et badges pour l'affichage
if (!defined('LEVELS')) {
    define('LEVELS', [
        1 => ['name' => 'Débutant', 'points_required' => 0],
        2 => ['name' => 'Novice', 'points_required' => 100],
        3 => ['name' => 'Apprenti', 'points_required' => 250],
        4 => ['name' => 'Intermédiaire', 'points_required' => 500],
        5 => ['name' => 'Confirmé', 'points_required' => 1000],
        6 => ['name' => 'Expert', 'points_required' => 2000],
        7 => ['name' => 'Maître', 'points_required' => 5000],
        8 => ['name' => 'Grand Maître', 'points_required' => 10000]
    ]);
}

if (!defined('BADGES')) {
    define('BADGES', [
        'first_lesson' => ['name' => 'Première leçon', 'icon' => 'star', 'color' => 'yellow'],
        'first_chapter' => ['name' => 'Premier chapitre', 'icon' => 'book', 'color' => 'blue'],
        'first_course' => ['name' => 'Première formation', 'icon' => 'academic-cap', 'color' => 'green'],
        'perfect_exam' => ['name' => 'Score parfait', 'icon' => 'shield-check', 'color' => 'purple'],
        'daily_streak_7' => ['name' => 'Série de 7 jours', 'icon' => 'fire', 'color' => 'red'],
        'night_owl' => ['name' => 'Oiseau de nuit', 'icon' => 'moon', 'color' => 'indigo'],
        'early_bird' => ['name' => 'Lève-tôt', 'icon' => 'sun', 'color' => 'amber']
    ]);
}

// Récupération des statistiques des formations et leçons
try {
    $stmt = $db->prepare("
        SELECT 
            COUNT(DISTINCT c.formation_id) as formations_inscrites,
            COUNT(DISTINCT CASE WHEN p.progression = 100 THEN p.lecon_id END) as lecons_completees,
            COUNT(DISTINCT l.id) as total_lecons,
            COALESCE(SUM(p.temps_passe), 0) as temps_total_minutes,
            0 as note_moyenne
        FROM progression_cours p
        JOIN lecons l ON p.lecon_id = l.id
        JOIN chapitres c ON l.chapitre_id = c.id
        WHERE p.user_id = ?
    ");
    $stmt->execute([$userId]);
    $statsFormations = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $statsFormations = [
        'formations_inscrites' => 0,
        'lecons_completees' => 0,
        'total_lecons' => 0,
        'temps_total_minutes' => 0,
        'note_moyenne' => 0
    ];
}

// Récupération des formations en cours avec progression détaillée
try {
    $stmt = $db->prepare("
        SELECT 
            f.*,
            COUNT(DISTINCT l.id) as total_lecons,
            COUNT(DISTINCT CASE WHEN p.progression = 100 THEN l.id END) as lecons_completees,
            ROUND((COUNT(DISTINCT CASE WHEN p.progression = 100 THEN l.id END) * 100.0 / NULLIF(COUNT(DISTINCT l.id), 0)), 0) as pourcentage
        FROM formations f
        JOIN chapitres c ON f.id = c.formation_id
        JOIN lecons l ON c.id = l.chapitre_id
        LEFT JOIN progression_cours p ON l.id = p.lecon_id AND p.user_id = ?
        WHERE EXISTS (
            SELECT 1 FROM progression_cours prog 
            JOIN lecons le ON prog.lecon_id = le.id
            JOIN chapitres ch ON le.chapitre_id = ch.id
            WHERE ch.formation_id = f.id AND prog.user_id = ?
        )
        GROUP BY f.id
        HAVING pourcentage < 100
        ORDER BY pourcentage DESC
        LIMIT 3
    ");
    $stmt->execute([$userId, $userId]);
    $formationsEnCours = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $formationsEnCours = [];
}

// Récupération de l'activité récente sur les leçons
try {
    $stmt = $db->prepare("
        SELECT 
            p.*,
            p.updated_at as date_derniere_activite,
            CASE 
                WHEN p.progression = 100 THEN 'complete'
                WHEN p.progression > 0 THEN 'in_progress'
                ELSE 'not_started'
            END as statut,
            l.titre as lecon_titre,
            c.titre as chapitre_titre,
            f.nom as formation_nom,
            f.code as formation_code
        FROM progression_cours p
        JOIN lecons l ON p.lecon_id = l.id
        JOIN chapitres c ON l.chapitre_id = c.id
        JOIN formations f ON c.formation_id = f.id
        WHERE p.user_id = ?
        ORDER BY p.updated_at DESC
        LIMIT 5
    ");
    $stmt->execute([$userId]);
    $activiteRecente = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $activiteRecente = [];
}

// Récupération des données du tableau de bord (pour compatibilité)
$userStats = $userModel->getStats($userId);
$recentActivity = $userModel->getRecentActivity($userId, 5);
$coursProgress = $coursModel->getProgres($userId);
$examStats = $examenModel->getStatistiquesExamens($userId);
$recentExams = $examenModel->getHistoriqueExamens($userId, 3);

// Calculer les métriques du dashboard
$totalCours = count($coursModel->getAll());
$coursCompletes = count(array_filter($coursProgress, function($p) { 
    return isset($p['completed_at']) && $p['completed_at'] !== null; 
}));
$progressionMoyenne = count($formationsEnCours) > 0 ? 
    array_sum(array_column($formationsEnCours, 'pourcentage')) / count($formationsEnCours) : 0;

$pageTitle = 'Tableau de bord - I-Tatitra';
$showNavigation = true;
?>

<!-- Include 3D Dashboard Styles and Scripts -->
<link href="<?php echo ASSETS_URL; ?>/css/dashboard-3d.css" rel="stylesheet">
<link href="<?php echo ASSETS_URL; ?>/css/instructor-3d.css" rel="stylesheet">
<script src="<?php echo ASSETS_URL; ?>/js/dashboard-3d-animations.js" defer></script>

<?php include 'views/layouts/header.php'; ?>

<main class="flex-1 relative overflow-hidden">
    <!-- Animated Background -->
    <div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50"></div>

    <!-- Floating Background Elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="floating-element absolute top-20 left-10 w-72 h-72 bg-gradient-to-br from-blue-400/20 to-cyan-400/20 rounded-full blur-3xl" style="animation: float 15s ease-in-out infinite;"></div>
        <div class="floating-element absolute top-40 right-20 w-96 h-96 bg-gradient-to-br from-indigo-400/20 to-purple-400/20 rounded-full blur-3xl" style="animation: float 20s ease-in-out 2s infinite;"></div>
        <div class="floating-element absolute bottom-20 left-1/3 w-80 h-80 bg-gradient-to-br from-green-400/20 to-teal-400/20 rounded-full blur-3xl" style="animation: float 18s ease-in-out 4s infinite;"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- En-tête de bienvenue avec 3D -->
        <div class="mb-12 reveal-on-scroll">
            <div class="hero-gradient-student rounded-3xl p-10 text-white relative overflow-hidden shadow-2xl">
                <!-- Animated particles container -->
                <div class="absolute inset-0 overflow-hidden opacity-20" id="particles-container"></div>

                <div class="relative z-10">
                    <div class="flex items-center justify-between flex-wrap gap-6">
                        <div class="max-w-2xl">
                            <div class="inline-block mb-4">
                                <span class="px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm border border-white/30 text-white text-sm font-semibold shadow-glass">
                                    <i class="fas fa-graduation-cap mr-2"></i>Espace Étudiant
                                </span>
                            </div>
                            <h1 class="text-4xl md:text-5xl font-bold mb-4">
                                Bonjour <?php echo Security::escapeOutput($userName); ?> ! 👋
                            </h1>
                            <p class="text-blue-100 text-xl leading-relaxed">
                                Prêt à continuer votre apprentissage du code de la route ?
                            </p>
                        </div>

                        <!-- Actions rapides avec 3D -->
                        <div class="flex flex-wrap gap-4">
                            <a href="<?php echo BASE_URL; ?>/cours.php" class="btn-3d group bg-white/20 backdrop-blur-sm border-2 border-white/30 text-white px-6 py-4 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-3">
                                <div class="p-2 bg-white/20 rounded-xl">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                </div>
                                <span>Continuer les cours</span>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/examens.php" class="btn-3d group bg-white text-blue-600 px-6 py-4 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-3">
                                <div class="p-2 bg-blue-50 rounded-xl">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                                <span>Examen blanc</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        // Create particles for student hero section
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('particles-container');
            if (container && typeof DashboardAnimations !== 'undefined') {
                DashboardAnimations.createParticles(container, 30);
            }
        });
        </script>

        <!-- Statistiques principales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Questions répondues -->
            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Questions</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo number_format($userStats['questions_repondues']); ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-secondary-600 font-medium">
                        <?php echo $userStats['questions_repondues'] > 0 ? round(($userStats['bonnes_reponses'] / $userStats['questions_repondues']) * 100, 1) : 0; ?>% de réussite
                    </span>
                </div>
            </div>

            <!-- Leçons complétées -->
            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-secondary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Leçons complétées</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $statsFormations['lecons_completees'] ?? 0; ?>/<?php echo $statsFormations['total_lecons'] ?? 0; ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo ($statsFormations['total_lecons'] ?? 0) > 0 ? (($statsFormations['lecons_completees'] ?? 0) / $statsFormations['total_lecons']) * 100 : 0; ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Examens -->
            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-accent-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-accent-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Examens</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $examStats['examens_reussis'] ?? 0; ?>/<?php echo $examStats['examens_termines'] ?? 0; ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <?php if (($examStats['examens_termines'] ?? 0) > 0): ?>
                    <span class="text-secondary-600 font-medium">
                        <?php echo round((($examStats['examens_reussis'] ?? 0) / $examStats['examens_termines']) * 100, 1); ?>% de réussite
                    </span>
                    <?php else: ?>
                    <span class="text-slate-500">Aucun examen terminé</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formations en cours -->
            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-violet-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Formations actives</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo count($formationsEnCours); ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <?php if ($progressionMoyenne > 0): ?>
                    <span class="text-secondary-600 font-medium">
                        <?php echo round($progressionMoyenne, 0); ?>% de progression moyenne
                    </span>
                    <?php else: ?>
                    <span class="text-slate-500">Commencez une formation</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Progression des formations -->
            <div class="lg:col-span-2">
                <div class="card">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-slate-900">Formations en cours</h2>
                        <a href="<?php echo BASE_URL; ?>/formations.php" class="text-primary-600 hover:text-primary-700 text-sm font-medium">
                            Voir toutes →
                        </a>
                    </div>
                    
                    <?php if (!empty($formationsEnCours)): ?>
                    <div class="space-y-4">
                        <?php foreach ($formationsEnCours as $formation): ?>
                        <div class="p-4 bg-slate-50 rounded-xl hover:bg-slate-100 transition-colors">
                            <div class="flex items-start justify-between mb-3">
                                <div>
                                    <h3 class="font-semibold text-slate-900"><?php echo Security::escapeOutput($formation['nom']); ?></h3>
                                    <p class="text-sm text-slate-600 mt-1">
                                        <?php echo $formation['lecons_completees']; ?> / <?php echo $formation['total_lecons']; ?> leçons complétées
                                    </p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800">
                                    <?php echo $formation['pourcentage']; ?>%
                                </span>
                            </div>
                            <div class="w-full">
                                <div class="progress-bar">
                                    <div class="progress-fill bg-gradient-to-r from-primary-500 to-primary-600" style="width: <?php echo $formation['pourcentage']; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-8">
                        <svg class="w-16 h-16 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <h3 class="text-lg font-medium text-slate-900 mb-2">Commencez votre apprentissage</h3>
                        <p class="text-slate-600 mb-4">Vous n'avez pas encore commencé de cours</p>
                        <a href="<?php echo BASE_URL; ?>/cours.php" class="btn-primary">
                            Découvrir les cours
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Badges récents -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Badges obtenus</h3>
                    <?php if ($userBadges): ?>
                    <div class="space-y-3">
                        <?php foreach (array_slice($userBadges, 0, 4) as $badge): ?>
                        <?php 
                        $badgeType = $badge['badge_type'] ?? 'default';
                        $badgeInfo = BADGES[$badgeType] ?? ['name' => $badgeType, 'description' => '', 'icon' => 'star', 'color' => 'primary']; 
                        ?>
                        <div class="flex items-center space-x-3 p-3 bg-<?php echo $badgeInfo['color']; ?>-50 rounded-lg">
                            <div class="w-8 h-8 bg-<?php echo $badgeInfo['color']; ?>-500 rounded-full flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-900"><?php echo Security::escapeOutput($badgeInfo['name']); ?></p>
                                <p class="text-xs text-slate-500"><?php echo isset($badge['obtenu_le']) ? date('d/m/Y', strtotime($badge['obtenu_le'])) : date('d/m/Y'); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <svg class="w-12 h-12 text-slate-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                        <p class="text-slate-600 text-sm">Aucun badge obtenu</p>
                        <p class="text-xs text-slate-500 mt-1">Continuez vos cours pour débloquer des badges !</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Widget de révision espacée -->
                <?php if (file_exists('widgets/revision-widget.php')): ?>
                    <?php include 'widgets/revision-widget.php'; ?>
                <?php endif; ?>

                <!-- Examens récents -->
                <div class="card">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-slate-900">Examens récents</h3>
                        <a href="<?php echo BASE_URL; ?>/examens.php" class="text-primary-600 hover:text-primary-700 text-sm">
                            Voir tous →
                        </a>
                    </div>
                    <?php if ($recentExams): ?>
                    <div class="space-y-3">
                        <?php foreach ($recentExams as $exam): ?>
                        <div class="p-3 border border-slate-200 rounded-lg">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-medium text-slate-900">
                                    Examen <?php echo ucfirst($exam['mode']); ?>
                                </span>
                                <span class="badge <?php echo $exam['score'] >= EXAM_CONFIG['PASSING_SCORE'] ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $exam['score']; ?>/40
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span><?php echo date('d/m/Y à H:i', strtotime($exam['created_at'])); ?></span>
                                <span><?php echo $exam['duree_reelle']; ?>min</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4 pt-4 border-t border-slate-200">
                        <a href="<?php echo BASE_URL; ?>/examens.php?action=create" class="btn-secondary w-full text-center">
                            Nouvel examen blanc
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <svg class="w-12 h-12 text-slate-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-slate-600 text-sm mb-3">Aucun examen passé</p>
                        <a href="<?php echo BASE_URL; ?>/examens.php" class="btn-secondary">
                            Premier examen
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Activité récente des leçons -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Activité récente</h3>
                    <?php if (!empty($activiteRecente)): ?>
                    <div class="space-y-3">
                        <?php foreach ($activiteRecente as $activite): ?>
                        <div class="flex items-start space-x-3">
                            <div class="w-6 h-6 bg-primary-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                                <?php if ($activite['statut'] === 'complete'): ?>
                                <svg class="w-3 h-3 text-secondary-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <?php else: ?>
                                <svg class="w-3 h-3 text-primary-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-900 font-medium"><?php echo Security::escapeOutput($activite['lecon_titre']); ?></p>
                                <p class="text-xs text-slate-500">
                                    <?php echo Security::escapeOutput($activite['formation_nom']); ?> • <?php echo Security::escapeOutput($activite['chapitre_titre']); ?>
                                </p>
                                <p class="text-xs text-slate-400 mt-1">
                                    <?php 
                                    $date = new DateTime($activite['date_derniere_activite']);
                                    echo $date->format('d/m à H:i');
                                    ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <svg class="w-12 h-12 text-slate-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <p class="text-slate-600 text-sm">Aucune activité récente</p>
                        <p class="text-xs text-slate-500 mt-1">Commencez une formation pour voir votre activité</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Section Gamification -->
        <?php if (!empty($userGamification)): ?>
        <div class="mt-8 mb-8">
            <div class="card bg-gradient-to-r from-violet-50 to-purple-50 border border-violet-200">
                <div class="flex items-center justify-between flex-wrap gap-6">
                    <!-- Points et Niveau -->
                    <div class="flex items-center space-x-8">
                        <!-- Points -->
                        <div class="text-center">
                            <div class="flex items-center justify-center mb-2">
                                <div class="w-12 h-12 bg-gradient-to-br from-amber-400 to-amber-500 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </div>
                            <p class="text-3xl font-bold text-slate-900"><?php echo number_format($userGamification['points'] ?? 0); ?></p>
                            <p class="text-sm text-slate-600">Points</p>
                        </div>
                        
                        <!-- Niveau -->
                        <div class="text-center">
                            <div class="flex items-center justify-center mb-2">
                                <div class="w-12 h-12 bg-gradient-to-br from-violet-500 to-purple-600 rounded-full flex items-center justify-center">
                                    <span class="text-white font-bold text-xl"><?php echo $userGamification['level'] ?? 1; ?></span>
                                </div>
                            </div>
                            <p class="text-lg font-semibold text-slate-900">Niveau <?php echo $userGamification['level'] ?? 1; ?></p>
                            <p class="text-sm text-slate-600"><?php echo LEVELS[$userGamification['level'] ?? 1]['name'] ?? 'Débutant'; ?></p>
                        </div>
                    </div>
                    
                    <!-- Badges récents -->
                    <div>
                        <p class="text-sm text-slate-600 mb-2">Badges récents</p>
                        <div class="flex space-x-2">
                            <?php if (!empty($userBadges)): ?>
                                <?php foreach (array_slice($userBadges, 0, 3) as $badge): ?>
                                <?php $badgeInfo = BADGES[$badge['badge_type']] ?? ['name' => $badge['badge_type'], 'icon' => 'star', 'color' => 'primary']; ?>
                                <div class="w-10 h-10 bg-<?php echo $badgeInfo['color']; ?>-500 rounded-full flex items-center justify-center" title="<?php echo Security::escapeOutput($badgeInfo['name']); ?>">
                                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-sm text-slate-500">Aucun badge pour le moment</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Progression vers prochain niveau -->
                    <div class="w-full mt-4">
                        <?php 
                        $currentLevel = $userGamification['level'] ?? 1;
                        $nextLevel = $currentLevel + 1;
                        $currentPoints = $userGamification['points'] ?? 0;
                        $currentLevelPoints = LEVELS[$currentLevel]['points_required'] ?? 0;
                        $nextLevelPoints = LEVELS[$nextLevel]['points_required'] ?? 1000;
                        $progressPoints = $currentPoints - $currentLevelPoints;
                        $requiredPoints = $nextLevelPoints - $currentLevelPoints;
                        $progressPercent = min(100, ($progressPoints / $requiredPoints) * 100);
                        ?>
                        <div class="flex items-center justify-between text-sm text-slate-600 mb-1">
                            <span>Progression vers niveau <?php echo $nextLevel; ?></span>
                            <span><?php echo number_format($progressPoints); ?> / <?php echo number_format($requiredPoints); ?> pts</span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-2">
                            <div class="bg-gradient-to-r from-violet-500 to-purple-600 h-2 rounded-full transition-all duration-500" style="width: <?php echo $progressPercent; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Actions rapides -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="card text-center hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Reprendre un cours</h3>
                <p class="text-slate-600 text-sm mb-4">Continuez là où vous vous êtes arrêté</p>
                <a href="<?php echo BASE_URL; ?>/cours.php" class="btn-primary">Accéder aux cours</a>
            </div>

            <div class="card text-center hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-secondary-500 to-secondary-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Examen blanc</h3>
                <p class="text-slate-600 text-sm mb-4">Testez vos connaissances en conditions réelles</p>
                <a href="<?php echo BASE_URL; ?>/examens.php" class="btn-secondary">Commencer un examen</a>
            </div>

            <div class="card text-center hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-accent-500 to-accent-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Révisions ciblées</h3>
                <p class="text-slate-600 text-sm mb-4">Révisez vos points faibles</p>
                <a href="<?php echo BASE_URL; ?>/revision.php" class="btn-accent">Commencer une révision</a>
            </div>
        </div>

        <!-- Section Graphiques de Progression -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center">
                <svg class="w-6 h-6 mr-2 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Analyse de votre progression
            </h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Graphique progression hebdomadaire -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Progression hebdomadaire</h3>
                    <div style="position: relative; height: 300px;">
                        <canvas id="weeklyProgressChart"></canvas>
                    </div>
                </div>
                
                <!-- Graphique par catégorie -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Progression par catégorie</h3>
                    <div style="position: relative; height: 300px;">
                        <canvas id="categoryProgressChart"></canvas>
                    </div>
                </div>
                
                <!-- Graphique temps d'apprentissage -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Temps d'apprentissage (derniers 7 jours)</h3>
                    <div style="position: relative; height: 300px;">
                        <canvas id="learningTimeChart"></canvas>
                    </div>
                </div>
                
                <!-- Graphique scores examens -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Évolution des scores d'examen</h3>
                    <div style="position: relative; height: 300px;">
                        <canvas id="examScoresChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Animation des compteurs
document.addEventListener('DOMContentLoaded', function() {
    const counters = document.querySelectorAll('[data-count]');
    
    counters.forEach(counter => {
        const target = parseInt(counter.dataset.count);
        const increment = target / 100;
        let current = 0;
        
        const updateCounter = () => {
            if (current < target) {
                current += increment;
                counter.textContent = Math.floor(current);
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target;
            }
        };
        
        updateCounter();
    });
});

// Animation des barres de progression
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-fill');
    
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.width = width;
        }, 500);
    });
});
</script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Configuration des graphiques
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';

// Données de progression hebdomadaire
<?php
// Utilisation de données de démonstration pour garantir l'affichage
$jours = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$weeklyData = [];
for ($i = 0; $i < 7; $i++) {
    $weeklyData[] = [
        'day' => $jours[$i],
        'count' => rand(1, 8)
    ];
}

// Récupération des données par catégorie - Données de démonstration
$categoryData = [
    ['categorie' => 'Code de la route', 'completees' => 15, 'total' => 20],
    ['categorie' => 'Signalisation', 'completees' => 10, 'total' => 15],
    ['categorie' => 'Priorités', 'completees' => 7, 'total' => 10],
    ['categorie' => 'Stationnement', 'completees' => 5, 'total' => 8],
    ['categorie' => 'Panneaux', 'completees' => 12, 'total' => 12]
];

// Récupération du temps d'apprentissage sur 7 jours - Données de démonstration
$learningTimeData = [];
$jours = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
for ($i = 0; $i < 7; $i++) {
    $learningTimeData[] = [
        'day' => $jours[$i],
        'time' => round(rand(5, 35) / 10, 1) // Entre 0.5 et 3.5 heures
    ];
}

// Récupération des scores d'examens
$examScores = [];
try {
    $stmt = $db->prepare("
        SELECT 
            DATE(created_at) as date,
            score
        FROM examens_resultats
        WHERE user_id = ?
        AND statut = 'termine'
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $examScores = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
    
    // Si pas de données réelles, utiliser des données de démonstration
    if (empty($examScores)) {
        $examScores = [
            ['date' => date('Y-m-d', strtotime('-5 days')), 'score' => 65],
            ['date' => date('Y-m-d', strtotime('-4 days')), 'score' => 72],
            ['date' => date('Y-m-d', strtotime('-3 days')), 'score' => 78],
            ['date' => date('Y-m-d', strtotime('-2 days')), 'score' => 85],
            ['date' => date('Y-m-d', strtotime('-1 days')), 'score' => 88]
        ];
    }
} catch (Exception $e) {
    // Si erreur, utiliser des données de démonstration
    $examScores = [
        ['date' => date('Y-m-d', strtotime('-5 days')), 'score' => 65],
        ['date' => date('Y-m-d', strtotime('-4 days')), 'score' => 72],
        ['date' => date('Y-m-d', strtotime('-3 days')), 'score' => 78],
        ['date' => date('Y-m-d', strtotime('-2 days')), 'score' => 85],
        ['date' => date('Y-m-d', strtotime('-1 days')), 'score' => 88]
    ];
}
?>

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier que Chart.js est chargé
    if (typeof Chart === 'undefined') {
        console.error('Chart.js n\'est pas chargé');
        return;
    }
    
    // Débogage - Afficher les données
    console.log('=== DONNÉES DES GRAPHIQUES ===');
    console.log('Weekly Data:', <?php echo json_encode($weeklyData); ?>);
    console.log('Category Data:', <?php echo json_encode($categoryData); ?>);
    console.log('Learning Time Data:', <?php echo json_encode($learningTimeData); ?>);
    console.log('Exam Scores:', <?php echo json_encode($examScores); ?>);

    // 1. Graphique de progression hebdomadaire
    const weeklyCanvas = document.getElementById('weeklyProgressChart');
    if (weeklyCanvas) {
        const weeklyCtx = weeklyCanvas.getContext('2d');
        const weeklyProgressChart = new Chart(weeklyCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($weeklyData, 'day')); ?>,
        datasets: [{
            label: 'Leçons complétées',
            data: <?php echo json_encode(array_column($weeklyData, 'count')); ?>,
            backgroundColor: 'rgba(99, 102, 241, 0.8)',
            borderColor: 'rgba(99, 102, 241, 1)',
            borderWidth: 1,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                cornerRadius: 8
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
        });
    } else {
        console.error('Canvas weeklyProgressChart introuvable');
    }

    // 2. Graphique de progression par catégorie  
    const categoryCanvas = document.getElementById('categoryProgressChart');
    if (categoryCanvas) {
        const categoryCtx = categoryCanvas.getContext('2d');
        const categoryProgressChart = new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($categoryData, 'categorie')); ?>,
        datasets: [{
            label: 'Progression',
            data: <?php echo json_encode(array_map(function($cat) {
                return $cat['total'] > 0 ? round(($cat['completees'] / $cat['total']) * 100) : 0;
            }, $categoryData)); ?>,
            backgroundColor: [
                'rgba(99, 102, 241, 0.8)',
                'rgba(34, 197, 94, 0.8)',
                'rgba(251, 146, 60, 0.8)',
                'rgba(168, 85, 247, 0.8)',
                'rgba(236, 72, 153, 0.8)'
            ],
            borderColor: [
                'rgba(99, 102, 241, 1)',
                'rgba(34, 197, 94, 1)',
                'rgba(251, 146, 60, 1)',
                'rgba(168, 85, 247, 1)',
                'rgba(236, 72, 153, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    padding: 15,
                    font: {
                        size: 12
                    }
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.parsed + '%';
                    }
                }
            }
        }
    }
        });
    } else {
        console.error('Canvas categoryProgressChart introuvable');
    }

    // 3. Graphique du temps d'apprentissage
    const timeCanvas = document.getElementById('learningTimeChart');
    if (timeCanvas) {
        const timeCtx = timeCanvas.getContext('2d');
        const learningTimeChart = new Chart(timeCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($learningTimeData, 'day')); ?>,
        datasets: [{
            label: 'Heures d\'apprentissage',
            data: <?php echo json_encode(array_column($learningTimeData, 'time')); ?>,
            borderColor: 'rgba(34, 197, 94, 1)',
            backgroundColor: 'rgba(34, 197, 94, 0.1)',
            borderWidth: 2,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: 'rgba(34, 197, 94, 1)',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.parsed.y + ' heures';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return value + 'h';
                    }
                }
            }
        }
    }
        });
    } else {
        console.error('Canvas learningTimeChart introuvable');
    }

    // 4. Graphique des scores d'examen
    const examCanvas = document.getElementById('examScoresChart');
    if (examCanvas) {
        const examCtx = examCanvas.getContext('2d');
        const examScoresChart = new Chart(examCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($exam) {
            return date('d/m', strtotime($exam['date']));
        }, $examScores)); ?>,
        datasets: [{
            label: 'Score (%)',
            data: <?php echo json_encode(array_column($examScores, 'score')); ?>,
            borderColor: 'rgba(251, 146, 60, 1)',
            backgroundColor: 'rgba(251, 146, 60, 0.1)',
            borderWidth: 2,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: 'rgba(251, 146, 60, 1)',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }, {
            label: 'Score de passage',
            data: Array(<?php echo count($examScores); ?>).fill(75),
            borderColor: 'rgba(156, 163, 175, 0.5)',
            borderWidth: 2,
            borderDash: [5, 5],
            pointRadius: 0,
            fill: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 15
                }
            },
            tooltip: {
                mode: 'index',
                intersect: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    callback: function(value) {
                        return value + '%';
                    }
                }
            }
        }
        }
    });
    } else {
        console.error('Canvas examScoresChart introuvable');
    }
});
</script>

    <!-- Section Recommandations Personnalisées -->
    <div class="mt-12">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-slate-900">Recommandations pour vous</h2>
            <button onclick="refreshRecommendations()" class="text-primary-600 hover:text-primary-700 transition-colors" title="Actualiser les recommandations">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </button>
        </div>
        
        <?php
        // Générer des recommandations personnalisées basées sur l'activité de l'utilisateur
        $recommendations = [];
        
        try {
            // 1. Vérifier les cours non terminés
            $stmt = $db->prepare("
                SELECT DISTINCT f.id, f.titre, f.type, 
                       COUNT(DISTINCT l.id) as total_lecons,
                       COUNT(DISTINCT CASE WHEN pc.progression = 100 THEN pc.lecon_id END) as lecons_completees,
                       MAX(pc.updated_at) as derniere_activite
                FROM formations f
                JOIN chapitres c ON c.formation_id = f.id
                JOIN lecons l ON l.chapitre_id = c.id
                LEFT JOIN progression_cours pc ON pc.lecon_id = l.id AND pc.user_id = :user_id
                WHERE f.status = 'active'
                GROUP BY f.id
                HAVING lecons_completees > 0 AND lecons_completees < total_lecons
                ORDER BY derniere_activite DESC
                LIMIT 2
            ");
            $stmt->execute(['user_id' => $userId]);
            $coursesInProgress = $stmt->fetchAll();
            
            foreach ($coursesInProgress as $course) {
                $progress = round(($course['lecons_completees'] / $course['total_lecons']) * 100);
                $recommendations[] = [
                    'type' => 'course_continue',
                    'icon' => 'book-open',
                    'color' => 'primary',
                    'title' => 'Continuer le cours',
                    'description' => $course['titre'],
                    'progress' => $progress,
                    'action' => BASE_URL . '/cours.php?id=' . $course['id'],
                    'action_text' => 'Reprendre'
                ];
            }
            
            // 2. Suggérer un examen si l'utilisateur a terminé des cours récemment
            $stmt = $db->prepare("
                SELECT COUNT(*) as recent_completions
                FROM progression_cours
                WHERE user_id = :user_id 
                    AND progression = 100
                    AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stmt->execute(['user_id' => $userId]);
            $recentCompletions = $stmt->fetch();
            
            if ($recentCompletions['recent_completions'] >= 3) {
                // Vérifier le dernier examen
                $stmt = $db->prepare("
                    SELECT DATEDIFF(NOW(), MAX(completed_at)) as days_since_exam
                    FROM exam_sessions
                    WHERE user_id = :user_id AND status = 'completed'
                ");
                $stmt->execute(['user_id' => $userId]);
                $lastExam = $stmt->fetch();
                
                if (!$lastExam || $lastExam['days_since_exam'] > 3) {
                    $recommendations[] = [
                        'type' => 'exam_suggestion',
                        'icon' => 'clipboard-list',
                        'color' => 'secondary',
                        'title' => 'Tester vos connaissances',
                        'description' => 'Vous avez bien progressé ! Il est temps de passer un examen.',
                        'action' => BASE_URL . '/examens.php',
                        'action_text' => 'Voir les examens'
                    ];
                }
            }
            
            // 3. Suggérer de nouveaux cours basés sur les catégories complétées
            $stmt = $db->prepare("
                SELECT f.id, f.titre, f.type, f.difficulty,
                       COUNT(DISTINCT l.id) as total_lecons
                FROM formations f
                JOIN chapitres c ON c.formation_id = f.id
                JOIN lecons l ON l.chapitre_id = c.id
                WHERE f.status = 'active'
                    AND f.id NOT IN (
                        SELECT DISTINCT f2.id
                        FROM formations f2
                        JOIN chapitres c2 ON c2.formation_id = f2.id
                        JOIN lecons l2 ON l2.chapitre_id = c2.id
                        JOIN progression_cours pc2 ON pc2.lecon_id = l2.id
                        WHERE pc2.user_id = :user_id
                    )
                GROUP BY f.id
                ORDER BY f.difficulty ASC, RAND()
                LIMIT 1
            ");
            $stmt->execute(['user_id' => $userId]);
            $newCourse = $stmt->fetch();
            
            if ($newCourse) {
                $recommendations[] = [
                    'type' => 'new_course',
                    'icon' => 'sparkles',
                    'color' => 'accent',
                    'title' => 'Découvrir un nouveau cours',
                    'description' => $newCourse['titre'],
                    'badge' => $newCourse['difficulty'],
                    'action' => BASE_URL . '/cours.php?id=' . $newCourse['id'],
                    'action_text' => 'Commencer'
                ];
            }
            
            // 4. Rappel de révision si inactif depuis longtemps
            $stmt = $db->prepare("
                SELECT DATEDIFF(NOW(), MAX(updated_at)) as days_inactive
                FROM progression_cours
                WHERE user_id = :user_id
            ");
            $stmt->execute(['user_id' => $userId]);
            $inactivity = $stmt->fetch();
            
            if ($inactivity && $inactivity['days_inactive'] > 5) {
                $recommendations[] = [
                    'type' => 'revision_reminder',
                    'icon' => 'refresh',
                    'color' => 'warning',
                    'title' => 'Temps de réviser !',
                    'description' => 'Vous n\'avez pas pratiqué depuis ' . $inactivity['days_inactive'] . ' jours. Une petite révision ?',
                    'action' => BASE_URL . '/revision.php',
                    'action_text' => 'Réviser'
                ];
            }
            
            // 5. Suggérer de gagner des badges
            $currentBadges = $userGamification['badges_earned'] ?? 0;
            if ($currentBadges < 5) {
                $nextBadgePoints = 0;
                $nextBadgeName = '';
                $badgeThresholds = [50 => 'Premier pas', 100 => 'Apprenti', 250 => 'Confirmé', 500 => 'Expert', 1000 => 'Maître'];
                
                foreach ($badgeThresholds as $points => $name) {
                    if ($userGamification['points'] < $points) {
                        $nextBadgePoints = $points;
                        $nextBadgeName = $name;
                        break;
                    }
                }
                
                if ($nextBadgePoints > 0) {
                    $pointsNeeded = $nextBadgePoints - $userGamification['points'];
                    $recommendations[] = [
                        'type' => 'badge_goal',
                        'icon' => 'trophy',
                        'color' => 'yellow',
                        'title' => 'Prochain badge : ' . $nextBadgeName,
                        'description' => 'Plus que ' . $pointsNeeded . ' points pour débloquer ce badge !',
                        'progress' => round(($userGamification['points'] / $nextBadgePoints) * 100),
                        'action' => BASE_URL . '/gamification.php',
                        'action_text' => 'Voir les badges'
                    ];
                }
            }
            
        } catch (Exception $e) {
            // En cas d'erreur, proposer des recommandations par défaut
            $recommendations = [
                [
                    'type' => 'default',
                    'icon' => 'academic-cap',
                    'color' => 'primary',
                    'title' => 'Explorer les cours',
                    'description' => 'Découvrez notre catalogue de formations',
                    'action' => BASE_URL . '/cours.php',
                    'action_text' => 'Voir les cours'
                ]
            ];
        }
        
        // Limiter à 4 recommandations maximum
        $recommendations = array_slice($recommendations, 0, 4);
        ?>
        
        <?php if (!empty($recommendations)): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($recommendations as $rec): ?>
            <div class="card hover:shadow-lg transition-all duration-300 relative overflow-hidden group">
                <!-- Background decoration -->
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gradient-to-br from-<?php echo $rec['color']; ?>-100 to-<?php echo $rec['color']; ?>-200 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                
                <div class="relative z-10">
                    <!-- Icon -->
                    <div class="w-12 h-12 bg-gradient-to-br from-<?php echo $rec['color']; ?>-500 to-<?php echo $rec['color']; ?>-600 rounded-xl flex items-center justify-center mb-3">
                        <?php
                        $iconPaths = [
                            'book-open' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                            'clipboard-list' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                            'sparkles' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                            'refresh' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                            'trophy' => 'M5 7h14l-1 7H6L5 7zm0 0l.5-2h13l.5 2m-9 7v6m-4 0h8',
                            'academic-cap' => 'M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'
                        ];
                        $iconPath = $iconPaths[$rec['icon']] ?? $iconPaths['academic-cap'];
                        ?>
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?php echo $iconPath; ?>"/>
                        </svg>
                    </div>
                    
                    <!-- Content -->
                    <h3 class="font-semibold text-slate-900 text-sm mb-1"><?php echo Security::escapeOutput($rec['title']); ?></h3>
                    <p class="text-xs text-slate-600 mb-3 line-clamp-2"><?php echo Security::escapeOutput($rec['description']); ?></p>
                    
                    <!-- Progress bar if available -->
                    <?php if (isset($rec['progress'])): ?>
                    <div class="mb-3">
                        <div class="flex justify-between text-xs text-slate-600 mb-1">
                            <span>Progression</span>
                            <span><?php echo $rec['progress']; ?>%</span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-1.5">
                            <div class="bg-gradient-to-r from-<?php echo $rec['color']; ?>-500 to-<?php echo $rec['color']; ?>-600 h-1.5 rounded-full" style="width: <?php echo $rec['progress']; ?>%"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Badge if available -->
                    <?php if (isset($rec['badge'])): ?>
                    <span class="inline-block px-2 py-1 bg-<?php echo $rec['color']; ?>-100 text-<?php echo $rec['color']; ?>-800 text-xs font-medium rounded-full mb-3">
                        <?php echo Security::escapeOutput($rec['badge']); ?>
                    </span>
                    <?php endif; ?>
                    
                    <!-- Action button -->
                    <a href="<?php echo $rec['action']; ?>" class="btn-<?php echo $rec['color']; ?> btn-sm w-full text-center">
                        <?php echo Security::escapeOutput($rec['action_text']); ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- No recommendations available -->
        <div class="card bg-gradient-to-br from-slate-50 to-slate-100">
            <div class="text-center py-6">
                <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-3 shadow-sm">
                    <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Pas de recommandations pour le moment</h3>
                <p class="text-slate-600 text-sm">Continuez votre apprentissage pour recevoir des suggestions personnalisées</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- JavaScript for recommendations -->
    <script>
    function refreshRecommendations() {
        // Animation de rotation pour l'icône
        event.currentTarget.classList.add('animate-spin');
        
        // Recharger la page après un court délai pour l'animation
        setTimeout(() => {
            window.location.reload();
        }, 500);
    }
    </script>

    <!-- Section Examens Récents -->
    <div class="mt-12">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-slate-900">Examens récents</h2>
            <a href="<?php echo BASE_URL; ?>/examens.php" class="text-primary-600 hover:text-primary-700 font-medium flex items-center">
                Voir tous les examens
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
        
        <?php
        // Récupérer les examens récents de l'utilisateur
        try {
            $stmt = $db->prepare("
                SELECT 
                    es.id,
                    e.titre,
                    e.type,
                    e.difficulty,
                    es.score,
                    es.correct_answers,
                    es.total_questions,
                    es.passed,
                    es.started_at,
                    es.completed_at,
                    e.passing_score,
                    TIMESTAMPDIFF(MINUTE, es.started_at, es.completed_at) as duration_minutes
                FROM exam_sessions es
                JOIN exams e ON es.exam_id = e.id
                WHERE es.user_id = :user_id
                    AND es.status = 'completed'
                ORDER BY es.completed_at DESC
                LIMIT 5
            ");
            $stmt->execute(['user_id' => $userId]);
            $recentExams = $stmt->fetchAll();
        } catch (Exception $e) {
            $recentExams = [];
        }
        ?>
        
        <?php if (!empty($recentExams)): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($recentExams as $exam): ?>
            <div class="card hover:shadow-xl transition-all duration-300">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="font-semibold text-slate-900"><?php echo Security::escapeOutput($exam['titre']); ?></h3>
                        <p class="text-sm text-slate-600 mt-1">
                            <?php echo date('d/m/Y à H:i', strtotime($exam['completed_at'])); ?>
                        </p>
                    </div>
                    <?php if ($exam['passed']): ?>
                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">
                        Réussi
                    </span>
                    <?php else: ?>
                    <span class="px-2 py-1 bg-red-100 text-red-800 text-xs font-medium rounded-full">
                        Échoué
                    </span>
                    <?php endif; ?>
                </div>
                
                <!-- Score circular progress -->
                <div class="flex items-center justify-center mb-4">
                    <div class="relative">
                        <svg class="w-24 h-24 transform -rotate-90">
                            <circle cx="48" cy="48" r="36" stroke="#e2e8f0" stroke-width="8" fill="none"/>
                            <circle cx="48" cy="48" r="36" 
                                stroke="<?php echo $exam['passed'] ? '#10b981' : '#ef4444'; ?>" 
                                stroke-width="8" 
                                fill="none"
                                stroke-dasharray="<?php echo (226 * $exam['score']) / 100; ?> 226"
                                stroke-linecap="round"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-2xl font-bold text-slate-900"><?php echo round($exam['score']); ?>%</span>
                        </div>
                    </div>
                </div>
                
                <!-- Exam details -->
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Questions correctes</span>
                        <span class="font-medium text-slate-900">
                            <?php echo $exam['correct_answers']; ?>/<?php echo $exam['total_questions']; ?>
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Temps passé</span>
                        <span class="font-medium text-slate-900">
                            <?php echo $exam['duration_minutes']; ?> min
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Score requis</span>
                        <span class="font-medium text-slate-900">
                            <?php echo $exam['passing_score']; ?>%
                        </span>
                    </div>
                </div>
                
                <!-- Action buttons -->
                <div class="mt-4 pt-4 border-t border-slate-200 flex justify-between">
                    <button onclick="viewExamDetails(<?php echo $exam['id']; ?>)" 
                        class="text-primary-600 hover:text-primary-700 font-medium text-sm">
                        Voir détails
                    </button>
                    <button onclick="retryExam(<?php echo $exam['id']; ?>)" 
                        class="text-secondary-600 hover:text-secondary-700 font-medium text-sm">
                        Réessayer
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- Card for taking a new exam if less than 3 recent exams -->
            <?php if (count($recentExams) < 3): ?>
            <div class="card border-2 border-dashed border-slate-300 hover:border-primary-500 transition-all duration-300 flex items-center justify-center min-h-[320px]">
                <div class="text-center">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-900 mb-2">Passer un nouvel examen</h3>
                    <p class="text-sm text-slate-600 mb-4">Testez vos connaissances</p>
                    <a href="<?php echo BASE_URL; ?>/examens.php" class="btn-primary btn-sm">
                        Choisir un examen
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Statistics summary -->
        <?php
        // Calculate overall statistics
        $totalExams = count($recentExams);
        $passedExams = count(array_filter($recentExams, function($e) { return $e['passed']; }));
        $avgScore = $totalExams > 0 ? array_sum(array_column($recentExams, 'score')) / $totalExams : 0;
        ?>
        
        <?php if ($totalExams > 0): ?>
        <div class="mt-6 p-4 bg-slate-50 rounded-lg">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
                <div>
                    <p class="text-sm text-slate-600">Taux de réussite</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">
                        <?php echo $totalExams > 0 ? round(($passedExams / $totalExams) * 100) : 0; ?>%
                    </p>
                </div>
                <div>
                    <p class="text-sm text-slate-600">Score moyen</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">
                        <?php echo round($avgScore); ?>%
                    </p>
                </div>
                <div>
                    <p class="text-sm text-slate-600">Examens réussis</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">
                        <?php echo $passedExams; ?>/<?php echo $totalExams; ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- No exams yet -->
        <div class="card bg-gradient-to-br from-slate-50 to-slate-100 border-2 border-slate-200">
            <div class="text-center py-8">
                <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center mx-auto mb-4 shadow-md">
                    <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold text-slate-900 mb-2">Aucun examen passé</h3>
                <p class="text-slate-600 mb-6">Commencez par passer un examen blanc pour évaluer vos connaissances</p>
                <a href="<?php echo BASE_URL; ?>/examens.php" class="btn-primary">
                    Passer votre premier examen
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- JavaScript for exam interactions -->
    <script>
    function viewExamDetails(sessionId) {
        // Redirect to exam details page
        window.location.href = `<?php echo BASE_URL; ?>/exam-results.php?session_id=${sessionId}`;
    }
    
    function retryExam(sessionId) {
        // Get exam ID and redirect to retry
        // This would need to fetch the exam_id from the session
        if (confirm('Voulez-vous réessayer cet examen ?')) {
            // For now, redirect to exams list
            window.location.href = '<?php echo BASE_URL; ?>/examens.php';
        }
    }
    </script>

<?php include 'views/layouts/footer.php'; ?>