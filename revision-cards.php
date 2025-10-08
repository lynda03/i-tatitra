<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();
$db = Database::getInstance();

// Récupérer les cartes de révision (questions à réviser)
try {
    $sql = "SELECT es.*, e.title, e.description
            FROM exam_sessions es
            LEFT JOIN examens e ON es.exam_id = e.id
            WHERE es.user_id = ? AND es.status = 'in_progress'
            ORDER BY es.started_at DESC
            LIMIT 10";
    $stmt = $db->query($sql, [$userId]);
    $cards = $stmt->fetchAll();
} catch (Exception $e) {
    $cards = [];
    error_log("Erreur récupération cartes révision: " . $e->getMessage());
}

$pageTitle = 'Cartes de révision - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Cartes de révision</h1>
                    <p class="text-slate-600 mt-2">Révisez efficacement avec la méthode de répétition espacée</p>
                </div>

                <div class="flex space-x-3">
                    <a href="revision-calendar.php" class="inline-flex items-center px-4 py-2 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Calendrier
                    </a>
                    <button onclick="startRevision()" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Nouvelle révision
                    </button>
                </div>
            </div>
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
                        <p class="text-sm text-slate-600">Cartes à réviser</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo count($cards); ?></p>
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
                        <p class="text-sm text-slate-600">Révisées aujourd'hui</p>
                        <p class="text-2xl font-bold text-slate-900">15</p>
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
                        <p class="text-sm text-slate-600">Séquence</p>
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
                        <p class="text-sm text-slate-600">Taux de rétention</p>
                        <p class="text-2xl font-bold text-slate-900">87%</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Zone de révision principale -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <?php if (!empty($cards)): ?>
                <!-- Interface de révision avec cartes -->
                <div id="revisionInterface">
                    <div class="text-center mb-8">
                        <h2 class="text-2xl font-bold text-slate-900 mb-4">Session de révision</h2>
                        <p class="text-slate-600">Vous avez <strong><?php echo count($cards); ?> cartes</strong> à réviser aujourd'hui</p>
                    </div>

                    <!-- Carte de révision -->
                    <div id="revisionCard" class="max-w-2xl mx-auto">
                        <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl p-8 text-white text-center shadow-xl">
                            <div class="mb-6">
                                <span class="text-sm opacity-80">Question 1 / <?php echo count($cards); ?></span>
                            </div>
                            <div class="text-xl font-medium mb-8" id="questionText">
                                Cliquez sur "Commencer" pour débuter votre session de révision
                            </div>
                            <div class="flex justify-center space-x-4">
                                <button onclick="startRevision()" class="px-6 py-3 bg-white text-indigo-600 font-semibold rounded-lg hover:bg-gray-100 transition-colors duration-200">
                                    Commencer la révision
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Boutons de réponse (cachés au début) -->
                    <div id="answerButtons" class="hidden max-w-2xl mx-auto mt-6">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <button class="px-4 py-3 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors duration-200">
                                <div class="font-semibold">Difficile</div>
                                <div class="text-xs">+1 jour</div>
                            </button>
                            <button class="px-4 py-3 bg-orange-100 text-orange-700 rounded-lg hover:bg-orange-200 transition-colors duration-200">
                                <div class="font-semibold">Moyen</div>
                                <div class="text-xs">+3 jours</div>
                            </button>
                            <button class="px-4 py-3 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors duration-200">
                                <div class="font-semibold">Facile</div>
                                <div class="text-xs">+5 jours</div>
                            </button>
                            <button class="px-4 py-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors duration-200">
                                <div class="font-semibold">Parfait</div>
                                <div class="text-xs">+7 jours</div>
                            </button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- État vide -->
                <div class="text-center py-12">
                    <div class="w-24 h-24 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-full mx-auto mb-6 flex items-center justify-center">
                        <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                    </div>

                    <h2 class="text-2xl font-bold text-slate-900 mb-4">Excellent travail !</h2>
                    <p class="text-slate-600 mb-8 max-w-2xl mx-auto">
                        Vous avez terminé toutes vos révisions pour aujourd'hui.
                        Revenez demain pour continuer votre apprentissage !
                    </p>

                    <div class="flex justify-center space-x-4">
                        <a href="cours.php" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            Continuer mes cours
                        </a>
                        <a href="examens.php" class="inline-flex items-center px-6 py-3 border border-slate-300 text-slate-700 rounded-xl hover:bg-slate-50 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Faire un examen
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Conseils et informations -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">Comment ça marche ?</h3>
                <div class="space-y-3 text-sm text-slate-600">
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-indigo-600 font-bold text-xs">1</span>
                        </div>
                        <span>Les questions que vous avez manquées reviennent plus souvent</span>
                    </div>
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-indigo-600 font-bold text-xs">2</span>
                        </div>
                        <span>Plus vous réussissez, plus l'intervalle de révision s'allonge</span>
                    </div>
                    <div class="flex items-start space-x-3">
                        <div class="w-6 h-6 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                            <span class="text-indigo-600 font-bold text-xs">3</span>
                        </div>
                        <span>L'algorithme optimise automatiquement votre apprentissage</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">Conseils de révision</h3>
                <div class="space-y-3 text-sm text-slate-600">
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-green-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Révisez quotidiennement, même 10 minutes suffisent</span>
                    </div>
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-green-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Le meilleur moment est le matin, quand votre esprit est frais</span>
                    </div>
                    <div class="flex items-start space-x-3">
                        <svg class="w-5 h-5 text-green-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>Ne vous découragez pas, la répétition est la clé du succès</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function startRevision() {
    // Fonction simple pour démarrer la révision
    alert('Fonction de révision à implémenter - redirection vers une session de quiz optimisée');
    // Ici on pourrait implémenter une vraie session de révision
    // window.location.href = 'revision-session.php';
}

// Animation simple pour les cartes
document.addEventListener('DOMContentLoaded', function() {
    const revisionCard = document.getElementById('revisionCard');
    if (revisionCard) {
        revisionCard.style.transform = 'translateY(20px)';
        revisionCard.style.opacity = '0';

        setTimeout(() => {
            revisionCard.style.transition = 'all 0.6s ease-out';
            revisionCard.style.transform = 'translateY(0)';
            revisionCard.style.opacity = '1';
        }, 200);
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>