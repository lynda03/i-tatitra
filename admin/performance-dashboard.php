<?php
/**
 * Dashboard de performance et monitoring pour I-Tatitra
 */
require_once '../config/constants.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../utils/PerformanceOptimizer.php';
require_once '../utils/CacheManager.php';

SessionManager::start();

// Vérifier les permissions admin
if (!SessionManager::isLoggedIn() || SessionManager::getUserRole() !== 'admin') {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$pageTitle = 'Dashboard Performance - I-Tatitra';
$optimizer = new PerformanceOptimizer();
$cache = new CacheManager();

// Actions de gestion
if ($_POST['action'] ?? false) {
    switch ($_POST['action']) {
        case 'clear_cache':
            $cleared = $cache->clear();
            $message = "Cache vidé : $cleared fichiers supprimés";
            break;
            
        case 'cleanup_cache':
            $cleaned = $cache->cleanup();
            $message = "Nettoyage terminé : $cleaned fichiers expirés supprimés";
            break;
            
        case 'optimize_images':
            $optimized = $optimizer->batchOptimizeImages(ROOT_PATH . '/assets/images');
            $message = "Images optimisées : $optimized fichiers traités";
            break;
    }
}

// Récupérer les statistiques
$performanceReport = $optimizer->getPerformanceReport();
$cacheStats = $cache->getStats();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .metric-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .metric-card.success {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .metric-card.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .metric-card.info {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex flex-col min-h-screen">
        <!-- Header -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <div class="flex items-center space-x-4">
                        <a href="<?php echo BASE_URL; ?>/admin.php" class="text-primary-600 hover:text-primary-700">
                            ← Retour Admin
                        </a>
                        <h1 class="text-xl font-semibold text-gray-900">Dashboard Performance</h1>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                        <span class="text-sm text-gray-600">Monitoring actif</span>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            
            <?php if (isset($message)): ?>
            <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="text-green-600 mr-3">✓</div>
                    <p class="text-green-800"><?php echo htmlspecialchars($message); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Actions rapides -->
            <div class="mb-8 bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Actions de Performance</h2>
                <div class="flex flex-wrap gap-4">
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="clear_cache">
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            🗑️ Vider le Cache
                        </button>
                    </form>
                    
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="cleanup_cache">
                        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            🧹 Nettoyer Cache Expiré
                        </button>
                    </form>
                    
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="optimize_images">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            🖼️ Optimiser Images
                        </button>
                    </form>
                </div>
            </div>

            <!-- Métriques principales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Utilisation mémoire -->
                <div class="metric-card text-white rounded-xl p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-white/80 text-sm">Mémoire PHP</p>
                            <p class="text-2xl font-bold">
                                <?php echo round($performanceReport['php_memory_usage'] / 1024 / 1024, 1); ?>MB
                            </p>
                            <p class="text-white/60 text-xs">
                                Pic: <?php echo round($performanceReport['php_memory_peak'] / 1024 / 1024, 1); ?>MB
                            </p>
                        </div>
                        <div class="text-3xl">🧠</div>
                    </div>
                </div>

                <!-- Cache -->
                <div class="metric-card success text-white rounded-xl p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-white/80 text-sm">Fichiers Cache</p>
                            <p class="text-2xl font-bold"><?php echo $cacheStats['total_files']; ?></p>
                            <p class="text-white/60 text-xs"><?php echo $cacheStats['total_size_formatted']; ?></p>
                        </div>
                        <div class="text-3xl">💾</div>
                    </div>
                </div>

                <!-- OPcache -->
                <div class="metric-card <?php echo $performanceReport['opcache_enabled'] ? 'info' : 'warning'; ?> text-white rounded-xl p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-white/80 text-sm">OPcache</p>
                            <p class="text-2xl font-bold">
                                <?php if ($performanceReport['opcache_enabled']): ?>
                                    <?php echo round($performanceReport['opcache_stats']['hit_rate'] ?? 0, 1); ?>%
                                <?php else: ?>
                                    OFF
                                <?php endif; ?>
                            </p>
                            <p class="text-white/60 text-xs">Taux de hit</p>
                        </div>
                        <div class="text-3xl">⚡</div>
                    </div>
                </div>

                <!-- Compression -->
                <div class="metric-card <?php echo $performanceReport['gzip_enabled'] ? 'info' : 'warning'; ?> text-white rounded-xl p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-white/80 text-sm">Compression</p>
                            <p class="text-2xl font-bold">
                                <?php echo $performanceReport['gzip_enabled'] ? 'ON' : 'OFF'; ?>
                            </p>
                            <p class="text-white/60 text-xs">GZIP</p>
                        </div>
                        <div class="text-3xl">📦</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Statistiques détaillées du cache -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Statistiques du Cache</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Fichiers totaux</span>
                            <span class="font-semibold"><?php echo $cacheStats['total_files']; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Taille totale</span>
                            <span class="font-semibold"><?php echo $cacheStats['total_size_formatted']; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Fichiers expirés</span>
                            <span class="font-semibold text-amber-600"><?php echo $cacheStats['expired_files']; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Fichiers compressés</span>
                            <span class="font-semibold text-green-600"><?php echo $cacheStats['compressed_files']; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Compression activée</span>
                            <span class="font-semibold <?php echo $cacheStats['compression_enabled'] ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo $cacheStats['compression_enabled'] ? 'Oui' : 'Non'; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Configuration PHP -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Configuration PHP</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Version PHP</span>
                            <span class="font-semibold"><?php echo PHP_VERSION; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Limite mémoire</span>
                            <span class="font-semibold"><?php echo $performanceReport['php_memory_limit']; ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Temps d'exécution max</span>
                            <span class="font-semibold"><?php echo ini_get('max_execution_time'); ?>s</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Taille upload max</span>
                            <span class="font-semibold"><?php echo ini_get('upload_max_filesize'); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">OPcache</span>
                            <span class="font-semibold <?php echo $performanceReport['opcache_enabled'] ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo $performanceReport['opcache_enabled'] ? 'Activé' : 'Désactivé'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphique d'utilisation mémoire -->
            <div class="mt-8 bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Utilisation Mémoire</h3>
                <div class="h-64">
                    <canvas id="memoryChart"></canvas>
                </div>
            </div>

            <!-- Recommandations -->
            <div class="mt-8 bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Recommandations d'Optimisation</h3>
                <div class="space-y-4">
                    <?php if (!$performanceReport['opcache_enabled']): ?>
                    <div class="flex items-start space-x-3 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                        <div class="text-amber-600 mt-0.5">⚠️</div>
                        <div>
                            <h4 class="font-medium text-amber-800">Activer OPcache</h4>
                            <p class="text-amber-700 text-sm">OPcache peut améliorer les performances jusqu'à 50%. Activez-le dans php.ini.</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($cacheStats['expired_files'] > 10): ?>
                    <div class="flex items-start space-x-3 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="text-blue-600 mt-0.5">💡</div>
                        <div>
                            <h4 class="font-medium text-blue-800">Nettoyer le cache</h4>
                            <p class="text-blue-700 text-sm"><?php echo $cacheStats['expired_files']; ?> fichiers expirés peuvent être supprimés.</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($performanceReport['php_memory_usage'] > 128 * 1024 * 1024): ?>
                    <div class="flex items-start space-x-3 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="text-red-600 mt-0.5">🚨</div>
                        <div>
                            <h4 class="font-medium text-red-800">Utilisation mémoire élevée</h4>
                            <p class="text-red-700 text-sm">L'utilisation mémoire est élevée. Considérez optimiser les requêtes et utiliser plus de cache.</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="flex items-start space-x-3 p-4 bg-green-50 border border-green-200 rounded-lg">
                        <div class="text-green-600 mt-0.5">✅</div>
                        <div>
                            <h4 class="font-medium text-green-800">Système optimisé</h4>
                            <p class="text-green-700 text-sm">Le système de cache et d'optimisation fonctionne correctement.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Graphique d'utilisation mémoire
        const ctx = document.getElementById('memoryChart').getContext('2d');
        const memoryUsage = <?php echo $performanceReport['php_memory_usage']; ?>;
        const memoryPeak = <?php echo $performanceReport['php_memory_peak']; ?>;
        const memoryLimit = <?php echo (int)str_replace(['M', 'G'], ['000000', '000000000'], $performanceReport['php_memory_limit']); ?>;

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Utilisée', 'Pic', 'Disponible'],
                datasets: [{
                    data: [
                        memoryUsage,
                        memoryPeak - memoryUsage,
                        memoryLimit - memoryPeak
                    ],
                    backgroundColor: [
                        '#ef4444',
                        '#f59e0b',
                        '#10b981'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Auto-refresh toutes les 30 secondes
        setTimeout(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
