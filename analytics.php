<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Vérifier si l'utilisateur est connecté
requireLogin();

$pageTitle = "Analytics et Rapports - I-Tatitra";
$currentPage = "analytics";

// Récupérer l'ID utilisateur
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'etudiant';

include 'views/layouts/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-emerald-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-chart-line text-indigo-600 mr-3"></i>
                        Analytics et Rapports
                    </h1>
                    <p class="text-gray-600 mt-2">Visualisez vos performances et statistiques d'apprentissage</p>
                </div>
                <div class="flex space-x-3">
                    <button onclick="exportData('pdf')" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-file-pdf mr-2"></i>Export PDF
                    </button>
                    <button onclick="exportData('excel')" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                        <i class="fas fa-file-excel mr-2"></i>Export Excel
                    </button>
                </div>
            </div>
        </div>

        <!-- Filtres de période -->
        <div class="bg-white rounded-xl shadow-md p-4 mb-6">
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex items-center space-x-2">
                    <label class="text-sm font-medium text-gray-700">Période :</label>
                    <select id="periodFilter" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500">
                        <option value="7">7 derniers jours</option>
                        <option value="30" selected>30 derniers jours</option>
                        <option value="90">3 derniers mois</option>
                        <option value="365">Année complète</option>
                        <option value="custom">Personnalisé</option>
                    </select>
                </div>
                <div id="customDateRange" class="hidden flex items-center space-x-2">
                    <input type="date" id="startDate" class="px-3 py-2 border border-gray-300 rounded-lg">
                    <span class="text-gray-500">à</span>
                    <input type="date" id="endDate" class="px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <button onclick="refreshAnalytics()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                    <i class="fas fa-sync-alt mr-2"></i>Actualiser
                </button>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <!-- Temps total d'apprentissage -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm">Temps total</p>
                        <p class="text-3xl font-bold mt-1" id="totalTime">0h</p>
                        <p class="text-blue-100 text-xs mt-2">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span id="timeGrowth">+0%</span> ce mois
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <i class="fas fa-clock text-2xl"></i>
                    </div>
                </div>
            </div>

            <!-- Cours complétés -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm">Cours complétés</p>
                        <p class="text-3xl font-bold mt-1" id="completedCourses">0</p>
                        <p class="text-green-100 text-xs mt-2">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span id="coursesProgress">0%</span> de progression
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <i class="fas fa-graduation-cap text-2xl"></i>
                    </div>
                </div>
            </div>

            <!-- Score moyen -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm">Score moyen</p>
                        <p class="text-3xl font-bold mt-1" id="averageScore">0%</p>
                        <p class="text-purple-100 text-xs mt-2">
                            <i class="fas fa-trophy mr-1"></i>
                            Top <span id="percentile">0%</span>
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <i class="fas fa-star text-2xl"></i>
                    </div>
                </div>
            </div>

            <!-- Séquence actuelle -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm">Séquence</p>
                        <p class="text-3xl font-bold mt-1" id="currentStreak">0</p>
                        <p class="text-orange-100 text-xs mt-2">
                            <i class="fas fa-fire mr-1"></i>
                            Record: <span id="maxStreak">0</span> jours
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <i class="fas fa-fire-alt text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques principaux -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Progression temporelle -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-chart-area text-indigo-600 mr-2"></i>
                    Progression d'apprentissage
                </h2>
                <canvas id="progressionChart" height="200"></canvas>
            </div>

            <!-- Distribution des activités -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-chart-pie text-purple-600 mr-2"></i>
                    Distribution des activités
                </h2>
                <canvas id="activityChart" height="200"></canvas>
            </div>
        </div>

        <!-- Heatmap d'activité -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-calendar-alt text-green-600 mr-2"></i>
                Calendrier d'activité
            </h2>
            <div id="activityHeatmap" class="overflow-x-auto"></div>
        </div>

        <!-- Tableau de performances par module -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-table text-blue-600 mr-2"></i>
                Performances par module
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Module</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progression</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Score moyen</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Temps passé</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dernière activité</th>
                        </tr>
                    </thead>
                    <tbody id="modulePerformanceTable" class="bg-white divide-y divide-gray-200">
                        <!-- Données chargées dynamiquement -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recommendations personnalisées -->
        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
            <h2 class="text-xl font-bold mb-4">
                <i class="fas fa-lightbulb mr-2"></i>
                Recommandations personnalisées
            </h2>
            <div id="recommendations" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Recommandations chargées dynamiquement -->
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- CalHeatmap pour le calendrier -->
<script src="https://cdn.jsdelivr.net/npm/cal-heatmap@4.2.3/cal-heatmap.min.js"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cal-heatmap@4.2.3/cal-heatmap.css">

<script src="assets/js/analytics.js"></script>

<?php include 'views/layouts/footer.php'; ?>
