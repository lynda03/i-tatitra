<?php
/**
 * Web Conférence - I-Tatitra
 * Page de gestion des réunions en ligne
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

// Récupérer les informations utilisateur
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? $_SESSION['user_role'] ?? 'apprenant';
$userName = $_SESSION['prenom'] . ' ' . $_SESSION['nom'];

$pageTitle = 'Web Conférence - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-900">Web Conférence</h1>
            <p class="text-slate-600 mt-2">Rejoignez ou créez des réunions en ligne</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Rejoindre une réunion -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <h2 class="text-xl font-semibold text-slate-900 mb-4">
                        <i class="fas fa-video mr-2 text-indigo-600"></i>
                        Rejoindre une réunion
                    </h2>

                    <form id="joinMeetingForm" class="space-y-4">
                        <div>
                            <label for="meetingId" class="block text-sm font-medium text-slate-700 mb-2">
                                ID de la réunion
                            </label>
                            <input type="text"
                                   id="meetingId"
                                   name="meetingId"
                                   placeholder="Ex: cours-code-route-123"
                                   class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label for="displayName" class="block text-sm font-medium text-slate-700 mb-2">
                                Votre nom d'affichage
                            </label>
                            <input type="text"
                                   id="displayName"
                                   name="displayName"
                                   value="<?php echo Security::escapeOutput($userName); ?>"
                                   class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <button type="submit"
                                class="w-full bg-indigo-600 text-white px-4 py-3 rounded-lg font-medium hover:bg-indigo-700 transition-colors">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Rejoindre la réunion
                        </button>
                    </form>
                </div>
            </div>

            <!-- Créer une réunion ou Message pour apprenants -->
            <?php if ($userRole === 'instructeur' || $userRole === 'instructor' || $userRole === 'admin'): ?>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6">
                    <h2 class="text-xl font-semibold text-slate-900 mb-4">
                        <i class="fas fa-plus-circle mr-2 text-green-600"></i>
                        Créer une réunion
                    </h2>

                    <form id="createMeetingForm" class="space-y-4">
                        <div>
                            <label for="meetingTitle" class="block text-sm font-medium text-slate-700 mb-2">
                                Titre de la réunion
                            </label>
                            <input type="text"
                                   id="meetingTitle"
                                   name="meetingTitle"
                                   placeholder="Ex: Cours sur les panneaux de signalisation"
                                   class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label for="meetingDescription" class="block text-sm font-medium text-slate-700 mb-2">
                                Description (optionnel)
                            </label>
                            <textarea id="meetingDescription"
                                      name="meetingDescription"
                                      rows="3"
                                      placeholder="Décrivez le contenu de la séance..."
                                      class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                        </div>

                        <button type="submit"
                                class="w-full bg-green-600 text-white px-4 py-3 rounded-lg font-medium hover:bg-green-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>
                            Créer et démarrer la réunion
                        </button>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <!-- Message pour les apprenants -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 text-center">
                    <div class="text-slate-400 mb-4">
                        <i class="fas fa-user-graduate text-4xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-slate-700 mb-2">Apprenant</h3>
                    <p class="text-slate-600 mb-4">
                        En tant qu'apprenant, vous pouvez rejoindre les réunions créées par vos instructeurs.
                    </p>
                    <p class="text-sm text-slate-500">
                        Utilisez le formulaire de gauche pour rejoindre une réunion avec l'ID fourni par votre instructeur.
                    </p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Réunions récentes -->
        <div class="mt-8 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-semibold text-slate-900 mb-4">
                    <i class="fas fa-history mr-2 text-slate-600"></i>
                    Réunions récentes
                </h2>

                <div class="text-center py-12 text-slate-500">
                    <i class="fas fa-calendar-alt text-4xl mb-4"></i>
                    <p>Aucune réunion récente</p>
                    <p class="text-sm mt-2">Les réunions auxquelles vous avez participé apparaîtront ici</p>
                </div>
            </div>
        </div>

    </div>
</main>

<!-- Modal pour la réunion -->
<div id="meetingModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Préparer la réunion</h3>
        <p class="text-slate-600 mb-4">Vous allez rejoindre la réunion. Assurez-vous que votre microphone et caméra sont prêts.</p>
        <div class="flex justify-end space-x-3">
            <button id="cancelMeeting" class="px-4 py-2 text-slate-600 hover:text-slate-800">Annuler</button>
            <button id="confirmMeeting" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">Continuer</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const joinForm = document.getElementById('joinMeetingForm');
    const createForm = document.getElementById('createMeetingForm');
    const modal = document.getElementById('meetingModal');
    const cancelBtn = document.getElementById('cancelMeeting');
    const confirmBtn = document.getElementById('confirmMeeting');

    let currentMeetingData = null;

    // Rejoindre une réunion
    if (joinForm) {
        joinForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const meetingId = document.getElementById('meetingId').value.trim();
            const displayName = document.getElementById('displayName').value.trim();

            if (!meetingId || !displayName) {
                alert('Veuillez remplir tous les champs');
                return;
            }

            currentMeetingData = {
                type: 'join',
                meetingId: meetingId,
                displayName: displayName
            };

            modal.classList.remove('hidden');
        });
    }

    // Créer une réunion
    if (createForm) {
        createForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const title = document.getElementById('meetingTitle').value.trim();

            if (!title) {
                alert('Veuillez saisir un titre pour la réunion');
                return;
            }

            const meetingId = 'reunion-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
            currentMeetingData = {
                type: 'create',
                meetingId: meetingId,
                title: title,
                displayName: document.getElementById('displayName')?.value || 'Instructeur'
            };

            modal.classList.remove('hidden');
        });
    }

    // Annuler
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            modal.classList.add('hidden');
            currentMeetingData = null;
        });
    }

    // Confirmer et démarrer la réunion
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            if (!currentMeetingData) return;

            const jitsiUrl = `https://meet.jit.si/${currentMeetingData.meetingId}`;
            window.open(jitsiUrl, '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
            modal.classList.add('hidden');

            if (currentMeetingData.type === 'create') {
                setTimeout(() => {
                    alert(`Réunion créée !\n\nID: ${currentMeetingData.meetingId}\n\nPartagez cet ID avec vos participants.`);
                }, 1000);
            }

            currentMeetingData = null;
        });
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>