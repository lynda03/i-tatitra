<?php
/**
 * Dashboard Administrateur - I-Tatitra
 * Interface principale pour les administrateurs
 */

// Gestion sécurisée des erreurs
require_once 'config/error_handler.php';
$errorHandler = getErrorHandler();

// En production, les erreurs ne seront pas affichées
// En development, elles seront affichées et loggées

require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';

// Démarrer la session et vérifier l'authentification admin
SessionManager::start();
SessionManager::requireRole('admin');

$pageTitle = "Tableau de bord - Administrateur";
$showNavigation = true;

try {
    $db = Database::getInstance();
    
    // Statistiques globales avec gestion des tables manquantes
    $stats = [];
    
    // Utilisateurs totaux
    try {
        $sql = "SELECT COUNT(*) as count FROM utilisateurs";
        $stmt = $db->query($sql);
        $stats['total_users'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['total_users'] = 0;
    }
    
    // Cours totaux
    try {
        $sql = "SELECT COUNT(*) as count FROM cours";
        $stmt = $db->query($sql);
        $stats['total_courses'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['total_courses'] = 0;
    }
    
    // Quiz totaux
    try {
        $sql = "SELECT COUNT(*) as count FROM examens";
        $stmt = $db->query($sql);
        $stats['total_quizzes'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['total_quizzes'] = 0;
    }
    
    // Revenus du mois - Gérer si la table payments n'existe pas
    try {
        $sql = "SELECT SUM(final_amount) as revenue FROM payments WHERE status = 'completed' AND MONTH(created_at) = MONTH(NOW())";
        $stmt = $db->query($sql);
        $stats['monthly_revenue'] = $stmt->fetch()['revenue'] ?? 0;
    } catch (Exception $e) {
        $stats['monthly_revenue'] = 0;
    }
    
    // Nouveaux utilisateurs cette semaine
    try {
        $sql = "SELECT COUNT(*) as count FROM utilisateurs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $stmt = $db->query($sql);
        $stats['new_users_week'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['new_users_week'] = 0;
    }
    
    // Utilisateurs actifs aujourd'hui - Gérer si la table monitoring_sessions n'existe pas
    try {
        $sql = "SELECT COUNT(DISTINCT user_id) as count FROM monitoring_sessions WHERE DATE(last_activity) = CURDATE()";
        $stmt = $db->query($sql);
        $stats['active_users_today'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['active_users_today'] = 0;
    }
    
    // Alertes critiques - Gérer si la table system_alerts n'existe pas
    try {
        $sql = "SELECT COUNT(*) as count FROM system_alerts WHERE severity = 'critical' AND status = 'active'";
        $stmt = $db->query($sql);
        $stats['critical_alerts'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['critical_alerts'] = 0;
    }
    
    // Abonnements actifs - Gérer si la table user_subscriptions n'existe pas
    try {
        $sql = "SELECT COUNT(*) as count FROM user_subscriptions WHERE status = 'active'";
        $stmt = $db->query($sql);
        $stats['active_subscriptions'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        $stats['active_subscriptions'] = 0;
    }
    
    // Utilisateurs récents
    try {
        $sql = "SELECT * FROM utilisateurs ORDER BY created_at DESC LIMIT 10";
        $stmt = $db->query($sql);
        $recent_users = $stmt->fetchAll();
    } catch (Exception $e) {
        $recent_users = [];
    }
    
    // Cours populaires - Gérer si la table cours_inscriptions n'existe pas
    try {
        $sql = "SELECT c.*, COUNT(ci.user_id) as enrollment_count 
                FROM cours c 
                LEFT JOIN cours_inscriptions ci ON c.id = ci.cours_id 
                GROUP BY c.id 
                ORDER BY enrollment_count DESC LIMIT 5";
        $stmt = $db->query($sql);
        $popular_courses = $stmt->fetchAll();
    } catch (Exception $e) {
        // Essayer sans la table cours_inscriptions
        try {
            $sql = "SELECT * FROM cours LIMIT 5";
            $stmt = $db->query($sql);
            $popular_courses = $stmt->fetchAll();
            foreach ($popular_courses as &$course) {
                $course['enrollment_count'] = 0;
            }
        } catch (Exception $e2) {
            $popular_courses = [];
        }
    }
    
    // Revenus par mois - Gérer si la table payments n'existe pas
    try {
        $sql = "SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(final_amount) as revenue,
                    COUNT(*) as transactions
                FROM payments 
                WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month DESC";
        $stmt = $db->query($sql);
        $revenue_data = $stmt->fetchAll();
    } catch (Exception $e) {
        $revenue_data = [];
    }
    
    // Alertes récentes - Gérer si la table system_alerts n'existe pas
    try {
        $sql = "SELECT * FROM system_alerts WHERE status = 'active' ORDER BY created_at DESC LIMIT 5";
        $stmt = $db->query($sql);
        $recent_alerts = $stmt->fetchAll();
    } catch (Exception $e) {
        $recent_alerts = [];
    }
    
    // Performance système - Gérer si la table performance_metrics n'existe pas
    try {
        $sql = "SELECT 
                    AVG(CASE WHEN type = 'request' AND name = 'total_execution_time' THEN value END) as avg_response_time,
                    AVG(CASE WHEN type = 'memory_usage' THEN JSON_EXTRACT(metadata, '$.usage_percent') END) as avg_memory_usage
                FROM performance_metrics 
                WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
        $stmt = $db->query($sql);
        $performance = $stmt->fetch();
    } catch (Exception $e) {
        $performance = ['avg_response_time' => 0, 'avg_memory_usage' => 0];
    }
    
} catch (Exception $e) {
    error_log("Erreur dashboard admin: " . $e->getMessage());
    $stats = array_fill_keys(['total_users', 'total_courses', 'total_quizzes', 'monthly_revenue', 'new_users_week', 'active_users_today', 'critical_alerts', 'active_subscriptions'], 0);
    $recent_users = [];
    $popular_courses = [];
    $revenue_data = [];
    $recent_alerts = [];
    $performance = ['avg_response_time' => 0, 'avg_memory_usage' => 0];
}

include 'views/layouts/header.php';
?>

<!-- Include 3D Dashboard Styles and Scripts -->
<link href="<?php echo ASSETS_URL; ?>/css/dashboard-3d.css" rel="stylesheet">
<link href="<?php echo ASSETS_URL; ?>/css/instructor-3d.css" rel="stylesheet">
<script src="<?php echo ASSETS_URL; ?>/js/dashboard-3d-animations.js" defer></script>

<!-- Contenu principal avec flex-1 pour prendre tout l'espace disponible -->
<div class="flex-1 relative overflow-hidden">
    <!-- Animated Background with Gradient Mesh -->
    <div class="absolute inset-0 bg-gradient-to-br from-slate-50 via-indigo-50 to-purple-50"></div>

    <!-- Floating Background Elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="floating-bg-element floating-bg-element-1"></div>
        <div class="floating-bg-element floating-bg-element-2"></div>
        <div class="floating-bg-element floating-bg-element-3"></div>
    </div>

    <div class="relative">
        <!-- Hero Header -->
        <div class="hero-gradient-admin text-white shadow-2xl">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                    <div class="reveal-on-scroll">
                        <div class="inline-block mb-3">
                            <span class="px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm border border-white/30 text-white text-sm font-semibold shadow-lg">
                                <i class="fas fa-shield-alt mr-2"></i>Administration
                            </span>
                        </div>
                        <h1 class="text-4xl md:text-5xl font-bold mb-3">
                            Tableau de bord Administrateur
                        </h1>
                        <p class="text-indigo-100 text-lg max-w-2xl">
                            Vue d'ensemble complète de la plateforme I-Tatitra
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="admin/monitoring-dashboard.php" class="btn-3d group bg-white/20 backdrop-blur-sm border-2 border-white/30 text-white px-6 py-3 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-2">
                            <i class="fas fa-chart-line"></i>
                            <span>Monitoring</span>
                        </a>
                        <a href="tests/" class="btn-3d group bg-white/20 backdrop-blur-sm border-2 border-white/30 text-white px-6 py-3 rounded-2xl font-medium shadow-lg hover:shadow-xl transition-all flex items-center gap-2">
                            <i class="fas fa-vial"></i>
                            <span>Tests</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    <!-- Navigation admin -->
    <div class="bg-white border-b">
        <div class="max-w-7xl mx-auto px-4">
            <nav class="flex space-x-8">
                <a href="admin-dashboard.php" class="border-b-2 border-indigo-500 text-indigo-600 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-tachometer-alt mr-2"></i>Tableau de bord
                </a>
                <a href="admin.php?action=users" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-users mr-2"></i>Utilisateurs
                </a>
                <a href="admin.php?action=courses" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-book mr-2"></i>Cours
                </a>
                <a href="admin.php?action=analytics" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-chart-bar mr-2"></i>Analytics
                </a>
                <a href="admin.php?action=certificates" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-certificate mr-2"></i>Certificats
                </a>
                <a href="admin/monitoring-dashboard.php" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-chart-line mr-2"></i>Monitoring
                </a>
            </nav>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Statistiques principales avec 3D Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
            <div class="stat-card-3d stat-card-blue">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl shadow-lg">
                                <i class="fas fa-users text-white text-2xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-medium">Utilisateurs</p>
                                <p class="text-3xl font-bold text-gray-900" data-counter="<?php echo $stats['total_users']; ?>">0</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">
                                +<?php echo $stats['new_users_week']; ?>
                            </span>
                            <span class="text-xs text-gray-500">cette semaine</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="stat-card-3d stat-card-green">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-3 bg-gradient-to-br from-green-500 to-green-600 rounded-2xl shadow-lg">
                                <i class="fas fa-book text-white text-2xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-medium">Cours</p>
                                <p class="text-3xl font-bold text-gray-900" data-counter="<?php echo $stats['total_courses']; ?>">0</p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">
                            <span class="font-semibold text-gray-700"><?php echo number_format($stats['total_quizzes']); ?></span> quiz disponibles
                        </p>
                    </div>
                </div>
            </div>

            <div class="stat-card-3d stat-card-yellow">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-3 bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-2xl shadow-lg">
                                <i class="fas fa-euro-sign text-white text-2xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-medium">Revenus</p>
                                <p class="text-3xl font-bold text-gray-900" data-counter="<?php echo $stats['monthly_revenue']; ?>" data-counter-format="currency">0€</p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">
                            <span class="font-semibold text-gray-700"><?php echo $stats['active_subscriptions']; ?></span> abonnements actifs
                        </p>
                    </div>
                </div>
            </div>

            <div class="stat-card-3d <?php echo $stats['critical_alerts'] > 0 ? 'stat-card-red' : 'stat-card-green'; ?>">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-3 bg-gradient-to-br from-<?php echo $stats['critical_alerts'] > 0 ? 'red' : 'green'; ?>-500 to-<?php echo $stats['critical_alerts'] > 0 ? 'red' : 'green'; ?>-600 rounded-2xl shadow-lg stats-system-container">
                                <i class="fas fa-shield-alt text-white text-2xl stats-system-icon"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 font-medium">Système</p>
                                <p class="text-3xl font-bold text-gray-900 stats-system-status">
                                    <?php echo $stats['critical_alerts'] > 0 ? $stats['critical_alerts'] . ' alertes' : 'OK'; ?>
                                </p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 stats-active-today">
                            <span class="font-semibold text-gray-700"><?php echo $stats['active_users_today']; ?></span> actifs aujourd'hui
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance système -->
        <div class="bg-white rounded-lg shadow mb-8 p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Performance Système</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <div class="text-2xl font-bold text-indigo-600">
                        <?php echo round($performance['avg_response_time'] ?? 0, 0); ?>ms
                    </div>
                    <p class="text-sm text-gray-600">Temps de réponse moyen</p>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600">
                        <?php echo round($performance['avg_memory_usage'] ?? 0, 1); ?>%
                    </div>
                    <p class="text-sm text-gray-600">Utilisation mémoire</p>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600">99.9%</div>
                    <p class="text-sm text-gray-600">Disponibilité</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
            <!-- Utilisateurs récents avec style amélioré -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:shadow-xl">
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-gray-800">Nouveaux Utilisateurs</h2>
                        <a href="admin.php?action=users" class="text-indigo-600 hover:text-indigo-800 text-sm">Voir tout</a>
                    </div>
                </div>
                <div class="p-6">
                    <?php if (empty($recent_users)): ?>
                    <p class="text-gray-500 text-center py-4">Aucun nouvel utilisateur</p>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach (array_slice($recent_users, 0, 5) as $user): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-indigo-600"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($user['email']); ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $user['role'] === 'admin' ? 'bg-red-100 text-red-800' : 
                                        ($user['role'] === 'instructeur' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'); 
                                ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                                <p class="text-xs text-gray-500 mt-1">
                                    <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cours populaires avec style amélioré -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:shadow-xl">
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-gray-800">Cours Populaires</h2>
                        <a href="admin.php?action=courses" class="text-indigo-600 hover:text-indigo-800 text-sm">Gérer</a>
                    </div>
                </div>
                <div class="p-6">
                    <?php if (empty($popular_courses)): ?>
                    <p class="text-gray-500 text-center py-4">Aucun cours disponible</p>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($popular_courses as $course): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <h3 class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($course['titre'] ?? 'Sans titre'); ?>
                                </h3>
                                <p class="text-xs text-gray-500">
                                    <?php echo $course['enrollment_count']; ?> inscription(s)
                                </p>
                            </div>
                            <div class="w-16 h-2 bg-gray-200 rounded-full">
                                <div class="h-2 bg-indigo-600 rounded-full" 
                                     style="width: <?php echo min(100, ($course['enrollment_count'] / max(1, $stats['total_users'])) * 100); ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Revenus et Alertes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
            <!-- Graphique des revenus -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:shadow-xl">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-2xl font-bold text-gray-800">Revenus (6 derniers mois)</h2>
                </div>
                <div class="p-6">
                    <?php if (empty($revenue_data)): ?>
                    <p class="text-gray-500 text-center py-4">Aucune donnée de revenus</p>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($revenue_data as $data): ?>
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-900">
                                    <?php echo date('F Y', strtotime($data['month'] . '-01')); ?>
                                </p>
                                <p class="text-xs text-gray-500"><?php echo $data['transactions']; ?> transaction(s)</p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-bold text-green-600">
                                    <?php echo number_format($data['revenue'], 2); ?>€
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Alertes système -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:shadow-xl">
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold text-gray-800">Alertes Système</h2>
                        <a href="admin/monitoring-dashboard.php" class="text-indigo-600 hover:text-indigo-800 text-sm">Monitoring</a>
                    </div>
                </div>
                <div class="p-6">
                    <?php if (empty($recent_alerts)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle text-green-500 text-3xl mb-2"></i>
                        <p class="text-gray-500">Aucune alerte active</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recent_alerts as $alert): ?>
                        <div class="p-3 border-l-4 <?php 
                            echo $alert['severity'] === 'critical' ? 'border-red-500 bg-red-50' : 
                                ($alert['severity'] === 'warning' ? 'border-yellow-500 bg-yellow-50' : 'border-blue-500 bg-blue-50'); 
                        ?>">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($alert['message']); ?></p>
                                    <p class="text-xs text-gray-500">
                                        <?php echo date('d/m/Y H:i', strtotime($alert['created_at'])); ?>
                                    </p>
                                </div>
                                <span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $alert['severity'] === 'critical' ? 'bg-red-100 text-red-800' : 
                                        ($alert['severity'] === 'warning' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'); 
                                ?>">
                                    <?php echo ucfirst($alert['severity']); ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="mt-8 bg-white rounded-xl shadow-lg p-6 transform transition-all duration-300">
            <h2 class="text-xl font-semibold text-gray-900 mb-6">Administration</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                <a href="admin.php?action=users" class="group flex flex-col items-center p-4 border-2 border-transparent rounded-xl hover:border-indigo-100 hover:bg-indigo-50 transition-all duration-300 transform hover:-translate-y-1">
                    <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center mb-3 group-hover:bg-white transition-colors duration-300">
                        <i class="fas fa-users text-indigo-600 text-xl"></i>
                    </div>
                    <span class="text-sm font-medium text-gray-900">Utilisateurs</span>
                </a>
                <a href="admin.php?action=courses" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                    <i class="fas fa-book text-green-600 text-2xl mb-2"></i>
                    <span class="text-sm font-medium text-gray-900">Cours</span>
                </a>
                <a href="admin.php?action=payments" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                    <i class="fas fa-credit-card text-yellow-600 text-2xl mb-2"></i>
                    <span class="text-sm font-medium text-gray-900">Paiements</span>
                </a>
                <a href="admin/monitoring-dashboard.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                    <i class="fas fa-chart-line text-purple-600 text-2xl mb-2"></i>
                    <span class="text-sm font-medium text-gray-900">Monitoring</span>
                </a>
                <a href="tests/" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                    <i class="fas fa-vial text-blue-600 text-2xl mb-2"></i>
                    <span class="text-sm font-medium text-gray-900">Tests</span>
                </a>
                <a href="settings.php" class="flex flex-col items-center p-4 border rounded-lg hover:bg-gray-50 transition">
                    <i class="fas fa-cog text-gray-600 text-2xl mb-2"></i>
                    <span class="text-sm font-medium text-gray-900">Paramètres</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
// Animation des cartes au chargement
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.stats-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = `opacity 0.5s ease-out ${index * 0.1}s, transform 0.5s ease-out ${index * 0.1}s`;
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100);
    });
});

// Auto-refresh des statistiques toutes les 30 secondes
function refreshStats() {
    fetch('api/admin.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                // Adapter les données au format attendu
                const stats = data.data;

                // Mettre à jour les éléments seulement s'ils existent
                const elements = {
                    totalUsers: document.querySelector('.stats-total-users'),
                    newUsersWeek: document.querySelector('.stats-new-users-week'),
                    totalCourses: document.querySelector('.stats-total-courses'),
                    totalQuizzes: document.querySelector('.stats-total-quizzes'),
                    monthlyRevenue: document.querySelector('.stats-monthly-revenue'),
                    activeSubscriptions: document.querySelector('.stats-active-subscriptions'),
                    systemStatus: document.querySelector('.stats-system-status'),
                    systemIcon: document.querySelector('.stats-system-icon'),
                    systemContainer: document.querySelector('.stats-system-container'),
                    activeToday: document.querySelector('.stats-active-today')
                };

                // Utilisateurs totaux
                if (elements.totalUsers && stats.total_users !== undefined) {
                    elements.totalUsers.textContent = new Intl.NumberFormat().format(stats.total_users);
                }
                if (elements.newUsersWeek && stats.new_users_week !== undefined) {
                    elements.newUsersWeek.textContent = '+' + stats.new_users_week + ' cette semaine';
                }

                // Cours disponibles
                if (elements.totalCourses && stats.total_courses !== undefined) {
                    elements.totalCourses.textContent = new Intl.NumberFormat().format(stats.total_courses);
                }
                if (elements.totalQuizzes && stats.total_quizzes !== undefined) {
                    elements.totalQuizzes.textContent = new Intl.NumberFormat().format(stats.total_quizzes) + ' quiz';
                }

                // Revenus
                if (elements.monthlyRevenue && stats.monthly_revenue !== undefined) {
                    elements.monthlyRevenue.textContent = new Intl.NumberFormat('fr-FR', {
                        style: 'currency',
                        currency: 'EUR'
                    }).format(stats.monthly_revenue);
                }
                if (elements.activeSubscriptions && stats.active_subscriptions !== undefined) {
                    elements.activeSubscriptions.textContent = stats.active_subscriptions + ' abonnements';
                }

                // Système
                if (elements.systemStatus && stats.critical_alerts !== undefined) {
                    if (stats.critical_alerts > 0) {
                        elements.systemStatus.textContent = stats.critical_alerts + ' alertes';
                        elements.systemStatus.className = 'text-2xl font-bold text-red-600 stats-system-status';
                        if (elements.systemIcon) {
                            elements.systemIcon.className = 'fas fa-shield-alt text-red-600 text-xl stats-system-icon';
                        }
                        if (elements.systemContainer) {
                            elements.systemContainer.className = 'p-3 bg-red-100 rounded-full stats-system-container';
                        }
                    } else {
                        elements.systemStatus.textContent = 'OK';
                        elements.systemStatus.className = 'text-2xl font-bold text-green-600 stats-system-status';
                        if (elements.systemIcon) {
                            elements.systemIcon.className = 'fas fa-shield-alt text-green-600 text-xl stats-system-icon';
                        }
                        if (elements.systemContainer) {
                            elements.systemContainer.className = 'p-3 bg-green-100 rounded-full stats-system-container';
                        }
                    }
                }

                if (elements.activeToday && stats.active_users_today !== undefined) {
                    elements.activeToday.textContent = stats.active_users_today + ' actifs aujourd\'hui';
                }

                console.log('Statistiques mises à jour');
            }
        })
        .catch(error => {
            console.error('Erreur lors du rafraîchissement des statistiques:', error);
        });
}

// Rafraîchir toutes les 30 secondes
setInterval(refreshStats, 30000);

// Également rafraîchir quand la page devient visible
document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        refreshStats();
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>
