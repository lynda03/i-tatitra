<?php
/**
 * Dashboard Apprenant Corrigé - I-Tatitra
 * Version optimisée pour la base de données réelle
 */

session_start();
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Vérifier le rôle apprenant
$userRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'apprenant';

$pageTitle = "Tableau de bord - I-Tatitra";
$showNavigation = true;

try {
    $db = Database::getInstance();
    $user_id = $_SESSION['user_id'];
    $userInfo = $_SESSION['prenom'] . ' ' . $_SESSION['nom'];

    // Statistiques de base avec gestion d'erreurs
    $stats = [
        'courses_available' => 0,
        'formations_available' => 0,
        'quizzes_completed' => 0,
        'avg_score' => 0,
        'xp_points' => 0,
        'progression_total' => 0
    ];

    // 1. Cours disponibles
    try {
        $sql = "SELECT COUNT(*) as count FROM cours WHERE actif = 1";
        $stmt = $db->query($sql);
        $stats['courses_available'] = $stmt->fetch()['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Erreur cours: " . $e->getMessage());
    }

    // 2. Formations disponibles
    try {
        $sql = "SELECT COUNT(*) as count FROM formations WHERE status = 'active'";
        $stmt = $db->query($sql);
        $stats['formations_available'] = $stmt->fetch()['count'] ?? 0;
    } catch (Exception $e) {
        // Si la colonne status n'existe pas, essayer avec une autre condition
        try {
            $sql = "SELECT COUNT(*) as count FROM formations";
            $stmt = $db->query($sql);
            $stats['formations_available'] = $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e2) {
            error_log("Erreur formations: " . $e2->getMessage());
        }
    }

    // 3. Quiz/Examens terminés
    try {
        $sql = "SELECT COUNT(*) as count FROM exam_sessions WHERE user_id = ? AND status = 'completed'";
        $stmt = $db->query($sql, [$user_id]);
        $stats['quizzes_completed'] = $stmt->fetch()['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Erreur examens: " . $e->getMessage());
    }

    // 4. Score moyen
    try {
        $sql = "SELECT AVG(score) as avg_score FROM exam_sessions WHERE user_id = ? AND status = 'completed'";
        $stmt = $db->query($sql, [$user_id]);
        $result = $stmt->fetch();
        $stats['avg_score'] = round($result['avg_score'] ?? 0, 1);
    } catch (Exception $e) {
        error_log("Erreur score moyen: " . $e->getMessage());
    }

    // 5. Points XP
    try {
        $sql = "SELECT points FROM user_gamification WHERE user_id = ?";
        $stmt = $db->query($sql, [$user_id]);
        $result = $stmt->fetch();
        $stats['xp_points'] = $result['points'] ?? 0;
    } catch (Exception $e) {
        error_log("Erreur points XP: " . $e->getMessage());
    }

    // 6. Progression générale
    try {
        $sql = "SELECT AVG(progression) as avg_progression FROM progression_cours WHERE user_id = ?";
        $stmt = $db->query($sql, [$user_id]);
        $result = $stmt->fetch();
        $stats['progression_total'] = round($result['avg_progression'] ?? 0, 1);
    } catch (Exception $e) {
        error_log("Erreur progression: " . $e->getMessage());
    }

    // Données pour les sections
    $recent_courses = [];
    $recent_quizzes = [];
    $badges = [];

    // Cours récents
    try {
        $sql = "SELECT c.*, c.updated_at as last_accessed
                FROM cours c
                WHERE c.actif = 1
                ORDER BY c.updated_at DESC LIMIT 5";
        $stmt = $db->query($sql);
        $recent_courses = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Erreur cours récents: " . $e->getMessage());
    }

    // Quiz récents
    try {
        $sql = "SELECT es.*, es.completed_at, es.score
                FROM exam_sessions es
                WHERE es.user_id = ? AND es.status = 'completed'
                ORDER BY es.completed_at DESC LIMIT 5";
        $stmt = $db->query($sql, [$user_id]);
        $recent_quizzes = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Erreur quiz récents: " . $e->getMessage());
    }

    // Badges
    try {
        $sql = "SELECT b.*, ub.unlocked_at
                FROM badges b
                JOIN user_badges ub ON b.id = ub.badge_id
                WHERE ub.user_id = ?
                ORDER BY ub.unlocked_at DESC LIMIT 6";
        $stmt = $db->query($sql, [$user_id]);
        $badges = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Erreur badges: " . $e->getMessage());
    }

} catch (Exception $e) {
    error_log("Erreur générale dashboard: " . $e->getMessage());
}

?>

<?php include 'views/layouts/header.php'; ?>

<main class="bg-slate-50">
    <!-- En-tête du dashboard -->
    <div class="bg-gradient-to-br from-primary-500 via-primary-600 to-violet-600 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold">
                        Bonjour, <?php echo Security::escapeOutput($_SESSION['prenom'] ?? 'Apprenant'); ?> ! 👋
                    </h1>
                    <p class="text-primary-100 mt-2 text-lg">
                        Continuez votre apprentissage du code de la route
                    </p>
                </div>
                <div class="flex space-x-4">
                    <a href="<?php echo BASE_URL; ?>/cours.php" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-200 backdrop-blur-sm">
                        <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        Mes Cours
                    </a>
                    <a href="<?php echo BASE_URL; ?>/examens.php" class="bg-secondary-500 hover:bg-secondary-600 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-200">
                        <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Examens
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Statistiques principales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-6 mb-8">
            <!-- Cours disponibles -->
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Cours</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['courses_available']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Formations -->
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-secondary-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Formations</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['formations_available']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Quiz terminés -->
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-accent-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-accent-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Quiz terminés</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['quizzes_completed']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Score moyen -->
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Score moyen</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['avg_score']; ?>%</p>
                    </div>
                </div>
            </div>

            <!-- Points XP -->
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-violet-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Points XP</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo number_format($stats['xp_points']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Progression -->
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Progression</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['progression_total']; ?>%</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contenu principal -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cours récents -->
            <div class="lg:col-span-2">
                <div class="card">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-semibold text-slate-900">Cours Disponibles</h2>
                        <a href="<?php echo BASE_URL; ?>/cours.php" class="text-primary-600 hover:text-primary-700 font-medium transition-colors">
                            Voir tous
                            <svg class="w-4 h-4 ml-1 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                    <?php if (empty($recent_courses)): ?>
                    <div class="text-center py-12">
                        <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <p class="text-slate-500 text-lg">Aucun cours disponible</p>
                        <p class="text-slate-400 mt-2">Contactez votre administrateur pour ajouter du contenu</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach (array_slice($recent_courses, 0, 5) as $course): ?>
                        <div class="flex items-center p-4 border border-slate-200 rounded-lg hover:border-primary-300 hover:bg-primary-50 transition-all duration-200">
                            <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center mr-4">
                                <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-semibold text-slate-900"><?php echo Security::escapeOutput($course['titre']); ?></h3>
                                <p class="text-sm text-slate-600 mt-1"><?php echo Security::escapeOutput($course['description'] ?? 'Description non disponible'); ?></p>
                                <div class="flex items-center mt-2 space-x-4 text-xs text-slate-500">
                                    <span class="inline-flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <?php echo $course['duree_estimee'] ?? 60; ?> min
                                    </span>
                                    <span class="badge badge-<?php echo $course['niveau'] === 'debutant' ? 'success' : ($course['niveau'] === 'intermediaire' ? 'warning' : 'error'); ?>">
                                        <?php echo ucfirst($course['niveau'] ?? 'Débutant'); ?>
                                    </span>
                                </div>
                            </div>
                            <a href="<?php echo BASE_URL; ?>/cours.php?action=cours&id=<?php echo $course['id']; ?>" class="btn-primary">
                                Commencer
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar droite -->
            <div class="space-y-6">
                <!-- Activité récente -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Activité Récente</h3>

                    <?php if (empty($recent_quizzes)): ?>
                    <div class="text-center py-8">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-slate-500">Aucun examen terminé</p>
                        <a href="<?php echo BASE_URL; ?>/examens.php" class="text-primary-600 hover:text-primary-700 text-sm mt-2 inline-block">
                            Commencer un examen
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach (array_slice($recent_quizzes, 0, 5) as $quiz): ?>
                        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
                            <div>
                                <p class="font-medium text-slate-900">Examen #<?php echo $quiz['id']; ?></p>
                                <p class="text-sm text-slate-600"><?php echo date('d/m/Y H:i', strtotime($quiz['completed_at'])); ?></p>
                            </div>
                            <span class="text-lg font-bold <?php echo $quiz['score'] >= 35 ? 'text-secondary-600' : 'text-red-600'; ?>">
                                <?php echo $quiz['score']; ?>/40
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Badges -->
                <?php if (!empty($badges)): ?>
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Mes Badges</h3>
                    <div class="grid grid-cols-3 gap-3">
                        <?php foreach (array_slice($badges, 0, 6) as $badge): ?>
                        <div class="text-center p-3 bg-gradient-to-br from-amber-50 to-amber-100 rounded-lg">
                            <div class="w-8 h-8 bg-amber-500 rounded-full mx-auto mb-2 flex items-center justify-center">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                </svg>
                            </div>
                            <p class="text-xs font-medium text-slate-700"><?php echo Security::escapeOutput($badge['name']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Actions rapides -->
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Actions Rapides</h3>
                    <div class="space-y-3">
                        <a href="<?php echo BASE_URL; ?>/examens.php" class="flex items-center p-3 border border-primary-200 rounded-lg hover:bg-primary-50 transition-colors group">
                            <div class="w-10 h-10 bg-primary-100 rounded-lg flex items-center justify-center mr-3 group-hover:bg-primary-200">
                                <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-slate-900">Examen blanc</p>
                                <p class="text-sm text-slate-600">Testez vos connaissances</p>
                            </div>
                        </a>

                        <a href="<?php echo BASE_URL; ?>/profile.php" class="flex items-center p-3 border border-slate-200 rounded-lg hover:bg-slate-50 transition-colors group">
                            <div class="w-10 h-10 bg-slate-100 rounded-lg flex items-center justify-center mr-3 group-hover:bg-slate-200">
                                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-slate-900">Mon Profil</p>
                                <p class="text-sm text-slate-600">Gérer mes informations</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>