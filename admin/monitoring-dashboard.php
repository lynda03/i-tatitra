<?php
/**
 * Dashboard de Monitoring pour I-Tatitra
 * Interface de surveillance des performances et métriques système
 */
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../utils/SystemMonitor.php';

// Vérifier les permissions admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = "Monitoring & Performance - I-Tatitra";
$showNavigation = true;
$current_page = "monitoring";

try {
    $db = Database::getInstance();
    $monitor = new SystemMonitor();
    
    // Récupérer les statistiques du tableau de bord
    $sql = "SELECT * FROM system_dashboard";
    $stmt = $db->query($sql);
    $dashboardMetrics = [];
    while ($row = $stmt->fetch()) {
        $dashboardMetrics[$row['metric']] = $row;
    }
    
    // Récupérer les alertes actives avec calcul de l'âge
    $sql = "SELECT *, TIMESTAMPDIFF(MINUTE, created_at, NOW()) as age_minutes
            FROM active_alerts
            WHERE acknowledged = FALSE
            ORDER BY severity DESC, created_at DESC
            LIMIT 10";
    $stmt = $db->query($sql);
    $activeAlerts = $stmt->fetchAll();
    
    // Récupérer les métriques de performance récentes
    $performanceStats = $monitor->getPerformanceStats(24);
    
    // Statistiques des pages les plus lentes
    $sql = "SELECT 
        page_url,
        COUNT(*) as views,
        AVG(load_time) as avg_load_time,
        MAX(load_time) as max_load_time,
        AVG(largest_contentful_paint) as avg_lcp
    FROM page_metrics 
    WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY page_url
    ORDER BY avg_load_time DESC
    LIMIT 10";
    
    $stmt = $db->query($sql);
    $slowestPages = $stmt->fetchAll();
    
    // Erreurs JavaScript récentes
    $sql = "SELECT 
        error_message,
        file_name,
        COUNT(*) as occurrence_count,
        MAX(occurred_at) as last_occurred
    FROM javascript_errors 
    WHERE occurred_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY error_message, file_name
    ORDER BY occurrence_count DESC
    LIMIT 10";
    
    $stmt = $db->query($sql);
    $jsErrors = $stmt->fetchAll();
    
} catch (Exception $e) {
    $dashboardMetrics = [];
    $activeAlerts = [];
    $performanceStats = [];
    $slowestPages = [];
    $jsErrors = [];
}

include '../views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Monitoring & Performance</h1>
                    <p class="text-gray-600 mt-1">Surveillance en temps réel du système I-Tatitra</p>
                </div>
                <div class="flex space-x-4">
                    <button id="refresh-data" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-sync-alt mr-2"></i>Actualiser
                    </button>
                    <button id="export-report" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        <i class="fas fa-download mr-2"></i>Exporter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Métriques principales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Score de santé -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full <?php 
                        $healthScore = floatval($dashboardMetrics['health_score']['value'] ?? 0);
                        echo $healthScore >= 80 ? 'bg-green-100' : ($healthScore >= 60 ? 'bg-yellow-100' : 'bg-red-100');
                    ?>">
                        <i class="fas fa-heartbeat <?php 
                            echo $healthScore >= 80 ? 'text-green-600' : ($healthScore >= 60 ? 'text-yellow-600' : 'text-red-600');
                        ?> text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Score de santé</p>
                        <p class="text-2xl font-bold <?php 
                            echo $healthScore >= 80 ? 'text-green-600' : ($healthScore >= 60 ? 'text-yellow-600' : 'text-red-600');
                        ?>" id="health-score">
                            <?php echo number_format($healthScore, 1); ?>%
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Sessions actives -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Sessions actives</p>
                        <p class="text-2xl font-bold text-blue-600" id="active-sessions">
                            <?php echo intval($dashboardMetrics['active_sessions']['value'] ?? 0); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Alertes critiques -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-full">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Alertes critiques</p>
                        <p class="text-2xl font-bold text-red-600" id="critical-alerts">
                            <?php echo intval($dashboardMetrics['critical_alerts']['value'] ?? 0); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Temps de réponse moyen -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-tachometer-alt text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Temps de réponse</p>
                        <p class="text-2xl font-bold text-purple-600" id="avg-response-time">
                            <?php echo number_format(floatval($dashboardMetrics['avg_response_time']['value'] ?? 0), 0); ?>ms
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques et alertes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Graphique des performances -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Performance en temps réel</h2>
                </div>
                <div class="p-6">
                    <canvas id="performance-chart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <!-- Alertes actives -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-semibold text-gray-900">Alertes Actives</h2>
                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-sm">
                            <?php echo count($activeAlerts); ?>
                        </span>
                    </div>
                </div>
                <div class="max-h-96 overflow-y-auto">
                    <?php if (empty($activeAlerts)): ?>
                    <div class="p-6 text-center text-gray-500">
                        <i class="fas fa-check-circle text-green-500 text-3xl mb-2"></i>
                        <p>Aucune alerte active</p>
                    </div>
                    <?php else: ?>
                    <div class="divide-y divide-gray-200">
                        <?php foreach ($activeAlerts as $alert): ?>
                        <div class="p-4 hover:bg-gray-50">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center mb-1">
                                        <span class="px-2 py-1 text-xs rounded-full <?php 
                                            echo $alert['severity'] === 'critical' ? 'bg-red-100 text-red-800' : 
                                                ($alert['severity'] === 'warning' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800');
                                        ?>">
                                            <?php echo ucfirst($alert['severity']); ?>
                                        </span>
                                        <span class="ml-2 text-sm text-gray-500">
                                            il y a <?php echo $alert['age_minutes']; ?> min
                                        </span>
                                    </div>
                                    <p class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($alert['message']); ?>
                                    </p>
                                    <p class="text-xs text-gray-600 mt-1">
                                        Type: <?php echo htmlspecialchars($alert['type']); ?>
                                    </p>
                                </div>
                                <button onclick="acknowledgeAlert(<?php echo $alert['id']; ?>)" 
                                        class="ml-4 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-check"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tableaux détaillés -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Pages les plus lentes -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Pages les plus lentes</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Page</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vues</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Temps moyen</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">LCP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach (array_slice($slowestPages, 0, 10) as $page): ?>
                            <tr>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?php echo htmlspecialchars(basename($page['page_url'])); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo $page['views']; ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="<?php echo $page['avg_load_time'] > 3000 ? 'text-red-600' : ($page['avg_load_time'] > 1000 ? 'text-yellow-600' : 'text-green-600'); ?>">
                                        <?php echo number_format($page['avg_load_time'], 0); ?>ms
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo number_format($page['avg_lcp'] ?: 0, 0); ?>ms
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Erreurs JavaScript -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Erreurs JavaScript</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Erreur</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fichier</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Occurrences</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dernière</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach (array_slice($jsErrors, 0, 10) as $error): ?>
                            <tr>
                                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate">
                                    <?php echo htmlspecialchars($error['error_message']); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo htmlspecialchars(basename($error['file_name'] ?: 'Unknown')); ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs">
                                        <?php echo $error['occurrence_count']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo date('H:i', strtotime($error['last_occurred'])); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Métriques de performance détaillées -->
        <div class="mt-8 bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold text-gray-900">Métriques de Performance (24h)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Métrique</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nombre</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Moyenne</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Min</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Max</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Écart-type</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($performanceStats as $stat): ?>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($stat['type']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php echo htmlspecialchars($stat['name']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo $stat['count']; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo number_format($stat['avg_value'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo number_format($stat['min_value'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo number_format($stat['max_value'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo number_format($stat['stddev_value'] ?: 0, 2); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../assets/js/monitoring-dashboard.js"></script>

<?php include '../views/layouts/footer.php'; ?>
