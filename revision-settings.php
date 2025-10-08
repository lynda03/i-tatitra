<?php
session_start();
require_once 'config/database.php';
require_once 'config/app.php';
require_once 'includes/auth.php';
require_once 'models/SpacedRepetition.php';

// Vérifier l'authentification
requireAuth();

$userId = $_SESSION['user']['id'];
$spacedRep = new SpacedRepetition();
$message = '';
$messageType = '';

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $settings = [
            'daily_goal' => (int)$_POST['daily_goal'],
            'new_cards_per_day' => (int)$_POST['new_cards_per_day'],
            'review_time_limit' => (int)$_POST['review_time_limit'],
            'algorithm' => $_POST['algorithm'],
            'notification_enabled' => isset($_POST['notification_enabled']) ? 1 : 0,
            'notification_time' => $_POST['notification_time']
        ];
        
        if ($spacedRep->updateUserSettings($userId, $settings)) {
            $message = 'Paramètres mis à jour avec succès !';
            $messageType = 'success';
        } else {
            $message = 'Erreur lors de la mise à jour des paramètres.';
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'Erreur : ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Récupérer les paramètres actuels
$settings = $spacedRep->getUserSettings($userId);
$stats = $spacedRep->getUserStats($userId);

// Récupérer l'historique des performances
$stmt = $db->prepare("
    SELECT 
        DATE(created_at) as date,
        AVG(average_quality) as avg_quality,
        SUM(cards_reviewed) as total_cards
    FROM revision_sessions
    WHERE user_id = ?
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date DESC
");
$stmt->execute([$userId]);
$performanceHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container mx-auto px-4 py-8 max-w-4xl">
    <!-- En-tête -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-cog text-purple-600 mr-2"></i>
                Paramètres de Révision
            </h1>
            <div class="flex space-x-2">
                <a href="revision-cards.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition">
                    <i class="fas fa-play mr-2"></i>Réviser
                </a>
                <a href="revision-calendar.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                    <i class="fas fa-calendar mr-2"></i>Calendrier
                </a>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="<?php echo $messageType === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> rounded-lg p-4 mb-6">
            <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Statistiques actuelles -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4">
            <i class="fas fa-chart-line text-blue-600 mr-2"></i>
            Statistiques Actuelles
        </h2>
        
        <div class="grid md:grid-cols-3 gap-4">
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="text-sm text-gray-600">Cartes totales</div>
                <div class="text-2xl font-bold text-purple-600"><?php echo $stats['total_cards']; ?></div>
                <div class="text-xs text-gray-500 mt-1">
                    <?php echo $stats['new_cards']; ?> nouvelles • <?php echo $stats['cards_due']; ?> à réviser
                </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="text-sm text-gray-600">Performance moyenne</div>
                <div class="text-2xl font-bold text-green-600">
                    <?php echo $stats['average_quality'] ? number_format($stats['average_quality'], 1) : '-'; ?>/5
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    Sur <?php echo $stats['total_reviews']; ?> révisions
                </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="text-sm text-gray-600">Temps total d'étude</div>
                <div class="text-2xl font-bold text-orange-600">
                    <?php 
                    $hours = floor(($stats['total_time_spent'] ?? 0) / 3600);
                    $minutes = floor((($stats['total_time_spent'] ?? 0) % 3600) / 60);
                    echo $hours . 'h ' . $minutes . 'min';
                    ?>
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    <?php echo $stats['sessions_completed']; ?> sessions complétées
                </div>
            </div>
        </div>
    </div>

    <!-- Formulaire de paramètres -->
    <form method="POST" class="space-y-6">
        <!-- Objectifs quotidiens -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">
                <i class="fas fa-target text-green-600 mr-2"></i>
                Objectifs Quotidiens
            </h2>
            
            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Objectif de cartes par jour
                        <span class="text-gray-500 text-xs ml-1">(recommandé: 20)</span>
                    </label>
                    <input type="number" 
                           name="daily_goal" 
                           value="<?php echo $settings['daily_goal']; ?>"
                           min="5" 
                           max="100" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">
                        Nombre de cartes à réviser quotidiennement pour maintenir votre progression.
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Nouvelles cartes par jour
                        <span class="text-gray-500 text-xs ml-1">(recommandé: 10)</span>
                    </label>
                    <input type="number" 
                           name="new_cards_per_day" 
                           value="<?php echo $settings['new_cards_per_day']; ?>"
                           min="0" 
                           max="50" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">
                        Nombre de nouvelles cartes à introduire chaque jour.
                    </p>
                </div>
            </div>
        </div>

        <!-- Paramètres de révision -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">
                <i class="fas fa-brain text-purple-600 mr-2"></i>
                Paramètres de Révision
            </h2>
            
            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Temps limite par session (minutes)
                    </label>
                    <input type="number" 
                           name="review_time_limit" 
                           value="<?php echo $settings['review_time_limit']; ?>"
                           min="10" 
                           max="120" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">
                        Durée maximale recommandée pour une session de révision.
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Algorithme de répétition
                    </label>
                    <select name="algorithm" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="SM2" <?php echo $settings['algorithm'] === 'SM2' ? 'selected' : ''; ?>>
                            SM-2 (SuperMemo 2)
                        </option>
                        <option value="Leitner" <?php echo $settings['algorithm'] === 'Leitner' ? 'selected' : ''; ?>>
                            Système Leitner
                        </option>
                        <option value="Simple" <?php echo $settings['algorithm'] === 'Simple' ? 'selected' : ''; ?>>
                            Intervalle simple
                        </option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">
                        L'algorithme SM-2 est recommandé pour une mémorisation optimale.
                    </p>
                </div>
            </div>
        </div>

        <!-- Notifications -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">
                <i class="fas fa-bell text-yellow-600 mr-2"></i>
                Notifications
            </h2>
            
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <label class="text-sm font-medium text-gray-700">
                            Activer les rappels de révision
                        </label>
                        <p class="text-xs text-gray-500">
                            Recevez un rappel quotidien pour vos sessions de révision.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               name="notification_enabled" 
                               <?php echo $settings['notification_enabled'] ? 'checked' : ''; ?>
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-purple-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600"></div>
                    </label>
                </div>
                
                <div id="notificationTimeContainer" class="<?php echo !$settings['notification_enabled'] ? 'opacity-50' : ''; ?>">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Heure de rappel
                    </label>
                    <input type="time" 
                           name="notification_time" 
                           value="<?php echo $settings['notification_time']; ?>"
                           class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <p class="text-xs text-gray-500 mt-1">
                        L'heure à laquelle vous souhaitez recevoir votre rappel quotidien.
                    </p>
                </div>
            </div>
        </div>

        <!-- Historique de performance -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">
                <i class="fas fa-history text-blue-600 mr-2"></i>
                Historique de Performance (30 derniers jours)
            </h2>
            
            <?php if (!empty($performanceHistory)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2 text-sm font-medium text-gray-700">Date</th>
                                <th class="text-center py-2 text-sm font-medium text-gray-700">Cartes révisées</th>
                                <th class="text-center py-2 text-sm font-medium text-gray-700">Qualité moyenne</th>
                                <th class="text-center py-2 text-sm font-medium text-gray-700">Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($performanceHistory, 0, 10) as $day): ?>
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 text-sm text-gray-600">
                                        <?php echo date('d/m/Y', strtotime($day['date'])); ?>
                                    </td>
                                    <td class="py-2 text-sm text-center">
                                        <?php echo $day['total_cards']; ?>
                                    </td>
                                    <td class="py-2 text-sm text-center">
                                        <?php echo number_format($day['avg_quality'], 1); ?>/5
                                    </td>
                                    <td class="py-2 text-center">
                                        <div class="flex justify-center">
                                            <?php 
                                            $quality = $day['avg_quality'];
                                            for ($i = 1; $i <= 5; $i++): 
                                            ?>
                                                <i class="fas fa-star text-<?php echo $i <= round($quality) ? 'yellow-500' : 'gray-300'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-gray-600 text-center py-4">Aucun historique disponible pour le moment.</p>
            <?php endif; ?>
        </div>

        <!-- Boutons d'action -->
        <div class="flex justify-between">
            <button type="button" 
                    onclick="resetSettings()" 
                    class="px-6 py-3 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                <i class="fas fa-undo mr-2"></i>
                Réinitialiser par défaut
            </button>
            
            <button type="submit" 
                    class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition">
                <i class="fas fa-save mr-2"></i>
                Enregistrer les modifications
            </button>
        </div>
    </form>

    <!-- Zone de danger -->
    <div class="bg-red-50 border border-red-200 rounded-lg p-6 mt-8">
        <h2 class="text-lg font-bold text-red-800 mb-4">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Zone de Danger
        </h2>
        
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-700">Réinitialiser toutes les cartes</p>
                    <p class="text-xs text-gray-500">
                        Remet toutes vos cartes à zéro. Cette action est irréversible.
                    </p>
                </div>
                <button onclick="confirmResetCards()" 
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                    Réinitialiser
                </button>
            </div>
            
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-700">Supprimer l'historique</p>
                    <p class="text-xs text-gray-500">
                        Supprime tout votre historique de révision. Cette action est irréversible.
                    </p>
                </div>
                <button onclick="confirmDeleteHistory()" 
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                    Supprimer
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Gérer l'activation/désactivation des notifications
document.querySelector('input[name="notification_enabled"]').addEventListener('change', function() {
    const container = document.getElementById('notificationTimeContainer');
    if (this.checked) {
        container.classList.remove('opacity-50');
        document.querySelector('input[name="notification_time"]').disabled = false;
    } else {
        container.classList.add('opacity-50');
        document.querySelector('input[name="notification_time"]').disabled = true;
    }
});

// Réinitialiser les paramètres par défaut
function resetSettings() {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser tous les paramètres par défaut ?')) {
        document.querySelector('input[name="daily_goal"]').value = 20;
        document.querySelector('input[name="new_cards_per_day"]').value = 10;
        document.querySelector('input[name="review_time_limit"]').value = 30;
        document.querySelector('select[name="algorithm"]').value = 'SM2';
        document.querySelector('input[name="notification_enabled"]').checked = true;
        document.querySelector('input[name="notification_time"]').value = '09:00';
    }
}

// Confirmer la réinitialisation des cartes
function confirmResetCards() {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser toutes vos cartes ? Cette action est irréversible.')) {
        if (confirm('Dernière confirmation : TOUTES vos progressions de révision seront perdues. Continuer ?')) {
            // Envoyer une requête AJAX pour réinitialiser les cartes
            fetch('api/revision/reset-cards.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            }).then(response => response.json())
              .then(data => {
                  if (data.success) {
                      alert('Toutes les cartes ont été réinitialisées.');
                      location.reload();
                  } else {
                      alert('Erreur : ' + data.message);
                  }
              });
        }
    }
}

// Confirmer la suppression de l'historique
function confirmDeleteHistory() {
    if (confirm('Êtes-vous sûr de vouloir supprimer tout votre historique de révision ?')) {
        // Envoyer une requête AJAX pour supprimer l'historique
        fetch('api/revision/delete-history.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            }
        }).then(response => response.json())
          .then(data => {
              if (data.success) {
                  alert('L\'historique a été supprimé.');
                  location.reload();
              } else {
                  alert('Erreur : ' + data.message);
              }
          });
    }
}
</script>

<?php include 'includes/footer.php'; ?>
