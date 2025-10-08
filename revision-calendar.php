<?php
session_start();
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$db = Database::getInstance();

$pageTitle = 'Calendrier de révision - I-Tatitra';
$showNavigation = true;

// Récupérer le mois et l'année actuels ou depuis les paramètres
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Calculer le mois précédent et suivant
$prevMonth = $month == 1 ? 12 : $month - 1;
$prevYear = $month == 1 ? $year - 1 : $year;
$nextMonth = $month == 12 ? 1 : $month + 1;
$nextYear = $month == 12 ? $year + 1 : $year;

// Récupérer les statistiques du mois
$firstDay = "$year-$month-01";
$lastDay = date('Y-m-t', strtotime($firstDay));

// Données simulées pour le moment
$sessions = [];
$cardsDue = [];
$stats = ['cards_due' => 12];
$settings = ['daily_goal' => 20];

// Fonction pour obtenir la couleur selon la performance
function getPerformanceColor($quality) {
    if ($quality >= 4) return 'bg-green-100 text-green-800';
    if ($quality >= 3) return 'bg-yellow-100 text-yellow-800';
    return 'bg-red-100 text-red-800';
}

// Fonction pour obtenir l'intensité de la couleur selon le nombre de cartes
function getIntensityClass($cards, $goal) {
    $percentage = ($cards / $goal) * 100;
    if ($percentage >= 100) return 'bg-green-500';
    if ($percentage >= 75) return 'bg-green-400';
    if ($percentage >= 50) return 'bg-yellow-400';
    if ($percentage >= 25) return 'bg-orange-400';
    return 'bg-gray-200';
}

include 'views/layouts/header.php';
?>

<main class="bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">
                    <svg class="w-8 h-8 text-indigo-600 inline mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Calendrier de Révision
                </h1>
                <p class="text-slate-600 mt-2">Suivez votre progression quotidienne et planifiez vos révisions</p>
            </div>
            <a href="revision-cards.php" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-colors duration-200">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Commencer une session
            </a>
        </div>

        <!-- Statistiques rapides -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Cartes dues aujourd'hui</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['cards_due']; ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Objectif quotidien</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $settings['daily_goal']; ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Séquence actuelle</p>
                        <p class="text-2xl font-bold text-slate-900">7 jours</p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Sessions ce mois</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo count($sessions); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation du calendrier -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8 border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>"
               class="text-slate-600 hover:text-indigo-600 transition-colors duration-200 flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                <?php echo date('F Y', strtotime("$prevYear-$prevMonth-01")); ?>
            </a>
            
            <h2 class="text-xl font-bold text-slate-900">
                <?php echo date('F Y', strtotime("$year-$month-01")); ?>
            </h2>
            
            <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>"
               class="text-slate-600 hover:text-indigo-600 transition-colors duration-200 flex items-center">
                <?php echo date('F Y', strtotime("$nextYear-$nextMonth-01")); ?>
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <!-- Calendrier -->
        <div class="grid grid-cols-7 gap-2">
            <!-- En-têtes des jours -->
            <?php
            $daysOfWeek = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
            foreach ($daysOfWeek as $day): ?>
                <div class="text-center font-semibold text-slate-600 py-2">
                    <?php echo $day; ?>
                </div>
            <?php endforeach; ?>

            <!-- Jours du mois -->
            <?php
            $firstDayOfMonth = date('w', strtotime($firstDay));
            $daysInMonth = date('t', strtotime($firstDay));
            $today = date('Y-m-d');
            
            // Espaces vides avant le premier jour
            for ($i = 0; $i < $firstDayOfMonth; $i++): ?>
                <div class="bg-slate-50 rounded-lg p-2 min-h-[100px]"></div>
            <?php endfor;
            
            // Jours du mois
            for ($day = 1; $day <= $daysInMonth; $day++):
                $currentDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $isToday = $currentDate == $today;
                $hasSession = isset($sessions[$currentDate]);
                $dueCards = $cardsDue[$currentDate] ?? 0;
                $sessionData = $sessions[$currentDate] ?? null;
            ?>
                <div class="border rounded-lg p-2 min-h-[100px] <?php echo $isToday ? 'border-indigo-500 border-2' : 'border-slate-200'; ?> hover:shadow-md transition-all duration-200">
                    <div class="flex justify-between items-start mb-1">
                        <span class="text-sm font-semibold <?php echo $isToday ? 'text-indigo-600' : 'text-slate-700'; ?>">
                            <?php echo $day; ?>
                        </span>
                        <?php if ($isToday): ?>
                            <span class="text-xs bg-indigo-600 text-white px-2 py-1 rounded">Aujourd'hui</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($hasSession): ?>
                        <div class="space-y-1">
                            <div class="text-xs <?php echo getPerformanceColor($sessionData['avg_quality'] ?? 0); ?> rounded px-1 py-0.5 flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <?php echo $sessionData['total_cards'] ?? 0; ?> cartes
                            </div>
                            <div class="text-xs text-slate-600 flex items-center">
                                <svg class="w-3 h-3 mr-1 text-yellow-500" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                </svg>
                                <?php echo number_format($sessionData['avg_quality'] ?? 0, 1); ?>/5
                            </div>
                            <div class="text-xs text-green-600 flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                                </svg>
                                +<?php echo $sessionData['total_points'] ?? 0; ?> pts
                            </div>
                        </div>
                    <?php elseif ($dueCards > 0): ?>
                        <div class="text-xs text-orange-600 flex items-center">
                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <?php echo $dueCards; ?> à réviser
                        </div>
                    <?php endif; ?>
                    
                    <?php if (strtotime($currentDate) > time()): ?>
                        <?php if ($dueCards > 0): ?>
                            <div class="mt-2">
                                <div class="w-full bg-slate-200 rounded-full h-1">
                                    <div class="<?php echo getIntensityClass($dueCards, $settings['daily_goal']); ?> h-1 rounded-full"
                                         style="width: <?php echo min(100, ($dueCards / $settings['daily_goal']) * 100); ?>%"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endfor;
            
            // Espaces vides après le dernier jour
            $remainingDays = 42 - ($firstDayOfMonth + $daysInMonth);
            for ($i = 0; $i < $remainingDays; $i++): ?>
                <div class="bg-slate-50 rounded-lg p-2 min-h-[100px]"></div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Légende et statistiques du mois -->
    <div class="grid md:grid-cols-2 gap-6">
        <!-- Légende -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
            <h3 class="text-lg font-bold text-slate-900 mb-4">Légende</h3>
            <div class="space-y-2">
                <div class="flex items-center">
                    <div class="w-4 h-4 bg-green-100 rounded mr-3"></div>
                    <span class="text-sm text-slate-600">Session complétée (performance élevée)</span>
                </div>
                <div class="flex items-center">
                    <div class="w-4 h-4 bg-yellow-100 rounded mr-3"></div>
                    <span class="text-sm text-slate-600">Session complétée (performance moyenne)</span>
                </div>
                <div class="flex items-center">
                    <div class="w-4 h-4 bg-orange-400 rounded mr-3"></div>
                    <span class="text-sm text-slate-600">Cartes à réviser</span>
                </div>
                <div class="flex items-center">
                    <div class="w-4 h-4 border-2 border-indigo-500 rounded mr-3"></div>
                    <span class="text-sm text-slate-600">Aujourd'hui</span>
                </div>
            </div>
        </div>

        <!-- Statistiques du mois -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
            <h3 class="text-lg font-bold text-slate-900 mb-4">Statistiques du mois</h3>
            <?php
            $totalCards = array_sum(array_column($sessions, 'total_cards'));
            $totalPoints = array_sum(array_column($sessions, 'total_points'));
            $avgQuality = $sessions ? array_sum(array_column($sessions, 'avg_quality')) / count($sessions) : 0;
            ?>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-slate-600">Sessions complétées</span>
                    <span class="font-semibold"><?php echo count($sessions); ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Cartes révisées</span>
                    <span class="font-semibold">0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Points gagnés</span>
                    <span class="font-semibold text-green-600">+0</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">Qualité moyenne</span>
                    <span class="font-semibold">
                        0.0/5
                        <svg class="w-4 h-4 text-yellow-500 inline ml-1" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                    </span>
                </div>
            </div>
            
            <!-- Graphique de progression -->
            <div class="mt-4 pt-4 border-t border-slate-200">
                <div class="text-sm text-slate-600 mb-2">Progression quotidienne</div>
                <div class="flex items-end justify-between h-20">
                    <?php
                    for ($d = 1; $d <= min(7, $daysInMonth); $d++):
                        $date = sprintf('%04d-%02d-%02d', $year, $month, $d);
                        $cards = 0;
                        $height = $cards > 0 ? min(100, ($cards / 50) * 100) : 5;
                    ?>
                        <div class="flex-1 mx-0.5">
                            <div class="bg-indigo-500 rounded-t" style="height: <?php echo $height; ?>%"></div>
                            <div class="text-xs text-center mt-1 text-slate-600"><?php echo $d; ?></div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
    </div>
</main>

<!-- Modal de détails du jour -->
<div id="dayModal" class="fixed inset-0 bg-slate-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-lg p-6 max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-slate-900">Détails du jour</h3>
            <button onclick="closeDayModal()" class="text-slate-500 hover:text-slate-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div id="dayModalContent"></div>
    </div>
</div>

<script>
// Fonction pour afficher les détails d'un jour
function showDayDetails(date) {
    // Implémenter l'affichage des détails via AJAX
    document.getElementById('dayModal').classList.remove('hidden');
    document.getElementById('dayModal').classList.add('flex');
}

function closeDayModal() {
    document.getElementById('dayModal').classList.add('hidden');
    document.getElementById('dayModal').classList.remove('flex');
}

// Ajouter des tooltips sur les jours
document.querySelectorAll('[data-date]').forEach(day => {
    day.addEventListener('click', function() {
        showDayDetails(this.dataset.date);
    });
});
</script>

<?php include 'views/layouts/footer.php'; ?>
