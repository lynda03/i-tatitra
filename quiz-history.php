<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$db = Database::getInstance();
$userId = SessionManager::getUserId();

// Récupérer l'historique des quiz depuis la base de données
try {
    $sql = "SELECT es.*, e.title as quiz_title, e.description
            FROM exam_sessions es
            LEFT JOIN examens e ON es.exam_id = e.id
            WHERE es.user_id = ?
            ORDER BY es.started_at DESC
            LIMIT 20";
    $stmt = $db->query($sql, [$userId]);
    $quizHistory = $stmt->fetchAll();
} catch (Exception $e) {
    $quizHistory = [];
    error_log("Erreur récupération historique quiz: " . $e->getMessage());
}

$pageTitle = 'Historique des quiz - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Historique des quiz</h1>
                    <p class="text-slate-600 mt-2">Consultez vos performances passées</p>
                </div>

                <a href="examens.php" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nouveau quiz
                </a>
            </div>

            <!-- Statistiques rapides -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Quiz terminés</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo count($quizHistory); ?></p>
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
                            <p class="text-sm text-slate-600">Score moyen</p>
                            <p class="text-2xl font-bold text-slate-900">
                                <?php
                                $scores = array_filter(array_column($quizHistory, 'score'));
                                echo count($scores) > 0 ? round(array_sum($scores) / count($scores)) : 0;
                                ?>/40
                            </p>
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
                            <p class="text-sm text-slate-600">Taux de réussite</p>
                            <p class="text-2xl font-bold text-slate-900">
                                <?php
                                $passed = count(array_filter($quizHistory, fn($q) => ($q['score'] ?? 0) >= 32));
                                echo count($quizHistory) > 0 ? round(($passed / count($quizHistory)) * 100) : 0;
                                ?>%
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Temps moyen</p>
                            <p class="text-2xl font-bold text-slate-900">24min</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des quiz -->
        <div class="space-y-6">
            <?php if (!empty($quizHistory)): ?>
                <?php foreach ($quizHistory as $quiz): ?>
                <?php
                $score = $quiz['score'] ?? 0;
                $isPassed = $score >= 32;
                $statusColor = $isPassed ? 'success' : 'error';
                ?>
                <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 hover:shadow-xl transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="w-16 h-16 bg-gradient-to-br <?php echo $isPassed ? 'from-green-500 to-green-600' : 'from-red-500 to-red-600'; ?> rounded-xl flex items-center justify-center text-white">
                                <?php if ($isPassed): ?>
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <?php else: ?>
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-slate-900 mb-1">
                                    <?php echo Security::escapeOutput($quiz['quiz_title'] ?? 'Quiz #' . $quiz['id']); ?>
                                </h3>
                                <p class="text-slate-600 text-sm mb-2">
                                    <?php echo Security::escapeOutput($quiz['description'] ?? 'Quiz d\'entraînement'); ?>
                                </p>
                                <div class="flex items-center space-x-4 text-xs text-slate-500">
                                    <span class="flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <?php echo date('d/m/Y à H:i', strtotime($quiz['started_at'])); ?>
                                    </span>
                                    <?php if (isset($quiz['completed_at'])): ?>
                                    <span class="flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <?php
                                        $start = new DateTime($quiz['started_at']);
                                        $end = new DateTime($quiz['completed_at']);
                                        $duration = $start->diff($end);
                                        echo $duration->format('%i min %s sec');
                                        ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-4">
                            <div class="text-center">
                                <div class="text-2xl font-bold <?php echo $isPassed ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo $score; ?>/40
                                </div>
                                <div class="text-xs text-slate-500">
                                    <?php echo round(($score / 40) * 100); ?>%
                                </div>
                            </div>

                            <div class="flex flex-col space-y-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $isPassed ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo $isPassed ? 'Réussi' : 'Échoué'; ?>
                                </span>

                                <a href="#" class="inline-flex items-center px-3 py-1 text-xs border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors duration-200">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    Détails
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card text-center py-12">
                    <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun quiz terminé</h3>
                    <p class="text-slate-500 mb-6">Vous n'avez pas encore terminé de quiz. Commencez dès maintenant !</p>
                    <div class="mt-6">
                        <a href="examens.php" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Commencer un quiz
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>
