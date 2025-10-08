<?php
/**
 * Interface de Tests End-to-End pour I-Tatitra
 * Dashboard centralisé pour exécuter et visualiser les tests
 */
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';

// Vérifier les permissions admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = "Tests End-to-End - I-Tatitra";
$showNavigation = true;
$current_page = "tests";

// Récupérer l'historique des tests
try {
    $db = Database::getInstance();
    
    $sql = "SELECT * FROM test_runs ORDER BY created_at DESC LIMIT 20";
    $stmt = $db->query($sql);
    $testHistory = $stmt->fetchAll();
    
} catch (Exception $e) {
    $testHistory = [];
}

include '../views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Tests End-to-End</h1>
                    <p class="text-gray-600 mt-1">Interface de test automatisé pour I-Tatitra</p>
                </div>
                <div class="flex space-x-4">
                    <button id="run-all-tests" class="px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">
                        <i class="fas fa-play mr-2"></i>Exécuter tous les tests
                    </button>
                    <button id="clear-history" class="px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                        <i class="fas fa-trash mr-2"></i>Vider l'historique
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-full">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Tests réussis</p>
                        <p class="text-2xl font-bold text-green-600" id="success-count">0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-full">
                        <i class="fas fa-times-circle text-red-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Tests échoués</p>
                        <p class="text-2xl font-bold text-red-600" id="failure-count">0</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-full">
                        <i class="fas fa-clock text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Temps moyen</p>
                        <p class="text-2xl font-bold text-blue-600" id="avg-time">0s</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-full">
                        <i class="fas fa-percentage text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-600">Taux de réussite</p>
                        <p class="text-2xl font-bold text-purple-600" id="success-rate">0%</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Suites de tests -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Tests fonctionnels -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Tests Fonctionnels</h2>
                    <p class="text-gray-600 mt-1">Tests des fonctionnalités principales</p>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="test-suite" data-suite="authentication">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-user-shield text-indigo-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Authentification</h3>
                                        <p class="text-sm text-gray-600">Login, logout, registration, password reset</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="test-suite" data-suite="courses">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-book text-green-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Cours et Leçons</h3>
                                        <p class="text-sm text-gray-600">Navigation, progression, contenu</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="test-suite" data-suite="quizzes">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-question-circle text-blue-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Quiz et Examens</h3>
                                        <p class="text-sm text-gray-600">Questions, réponses, notation, sécurité</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="test-suite" data-suite="gamification">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-trophy text-yellow-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Gamification</h3>
                                        <p class="text-sm text-gray-600">Points XP, badges, niveaux, classements</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tests techniques -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-semibold text-gray-900">Tests Techniques</h2>
                    <p class="text-gray-600 mt-1">Tests de performance et sécurité</p>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="test-suite" data-suite="security">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-shield-alt text-red-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Sécurité</h3>
                                        <p class="text-sm text-gray-600">CSRF, XSS, injection SQL, authentification</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="test-suite" data-suite="performance">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-tachometer-alt text-purple-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Performance</h3>
                                        <p class="text-sm text-gray-600">Temps de réponse, cache, optimisations</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="test-suite" data-suite="api">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-code text-orange-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">API REST</h3>
                                        <p class="text-sm text-gray-600">Endpoints, réponses, codes d'erreur</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="test-suite" data-suite="payments">
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer">
                                <div class="flex items-center">
                                    <i class="fas fa-credit-card text-green-600 mr-3"></i>
                                    <div>
                                        <h3 class="font-medium text-gray-900">Paiements</h3>
                                        <p class="text-sm text-gray-600">PayPal, coupons, abonnements</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="test-status px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">En attente</span>
                                    <button class="run-test-btn p-2 text-indigo-600 hover:bg-indigo-50 rounded">
                                        <i class="fas fa-play"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Console de sortie -->
        <div class="mt-8 bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-gray-900">Console de Tests</h2>
                    <button id="clear-console" class="px-4 py-2 text-gray-600 hover:text-gray-800 transition">
                        <i class="fas fa-broom mr-2"></i>Effacer
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div id="test-console" class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm h-96 overflow-y-auto">
                    <div class="text-gray-500">Console de tests prête. Cliquez sur "Exécuter tous les tests" pour commencer.</div>
                </div>
            </div>
        </div>

        <!-- Historique des tests -->
        <?php if (!empty($testHistory)): ?>
        <div class="mt-8 bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold text-gray-900">Historique des Tests</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Suite</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Durée</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Résultats</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($testHistory as $test): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo date('d/m/Y H:i', strtotime($test['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($test['suite_name']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($test['status'] === 'passed'): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Réussi</span>
                                <?php elseif ($test['status'] === 'failed'): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Échoué</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">En cours</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo $test['duration'] ? $test['duration'] . 's' : '-'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo $test['tests_passed']; ?>/<?php echo $test['tests_total']; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <button onclick="viewTestDetails(<?php echo $test['id']; ?>)" 
                                        class="text-indigo-600 hover:text-indigo-800">
                                    Détails
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de détails -->
<div id="test-details-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-4xl w-full max-h-screen overflow-y-auto">
            <div class="p-6 border-b">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Détails du Test</h3>
                    <button onclick="closeTestDetails()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div id="test-details-content" class="p-6">
                <!-- Contenu chargé dynamiquement -->
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/test-runner.js"></script>

<?php include '../views/layouts/footer.php'; ?>
