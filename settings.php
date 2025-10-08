<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'models/User.php';
require_once 'models/UserPreferences.php';
require_once 'utils/Security.php';

// Démarrer la session et vérifier l'authentification
SessionManager::start();
SessionManager::requireAuth();

$userModel = new User();
$preferencesModel = new UserPreferences();
$userId = SessionManager::getUserId();
$user = $userModel->findById($userId);

// Récupérer les préférences utilisateur
$userPreferences = $preferencesModel->getAllPreferences($userId);
$userStats = $preferencesModel->getUserStats($userId);

$error = '';
$success = '';

// Gestion des paramètres
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'update_preferences':
                // Mise à jour des préférences
                $preferences = [
                    'notifications_email' => isset($_POST['notifications_email']) ? 1 : 0,
                    'notifications_browser' => isset($_POST['notifications_browser']) ? 1 : 0,
                    'notifications_courses' => isset($_POST['notifications_courses']) ? 1 : 0,
                    'notifications_messages' => isset($_POST['notifications_messages']) ? 1 : 0,
                    'rappels_etude' => isset($_POST['rappels_etude']) ? 1 : 0,
                    'mode_sombre' => isset($_POST['mode_sombre']) ? 1 : 0,
                    'langue' => $_POST['langue'] ?? 'fr',
                    'timezone' => $_POST['timezone'] ?? 'Europe/Paris'
                ];

                if ($preferencesModel->setMultiplePreferences($userId, $preferences)) {
                    $userPreferences = $preferencesModel->getAllPreferences($userId);
                    $success = 'Préférences mises à jour avec succès';
                } else {
                    $error = 'Erreur lors de la sauvegarde des préférences';
                }
                break;

            case 'change_password':
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                    $error = 'Tous les champs sont requis';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'Les nouveaux mots de passe ne correspondent pas';
                } elseif (strlen($newPassword) < 8) {
                    $error = 'Le mot de passe doit contenir au moins 8 caractères';
                } else {
                    // Vérifier le mot de passe actuel
                    if (password_verify($currentPassword, $user['password'])) {
                        // Mettre à jour le mot de passe
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                        try {
                            $db = Database::getInstance();
                            $sql = "UPDATE utilisateurs SET password = ? WHERE id = ?";
                            if ($db->query($sql, [$hashedPassword, $userId])) {
                                $success = 'Mot de passe modifié avec succès';
                            } else {
                                $error = 'Erreur lors de la mise à jour du mot de passe';
                            }
                        } catch (Exception $e) {
                            $error = 'Erreur lors de la mise à jour du mot de passe';
                        }
                    } else {
                        $error = 'Mot de passe actuel incorrect';
                    }
                }
                break;

            case 'export_data':
                // Exporter les données utilisateur
                try {
                    $db = Database::getInstance();

                    // Récupérer toutes les données de l'utilisateur
                    $userData = [
                        'user_info' => $user,
                        'preferences' => $userPreferences,
                        'stats' => $userStats
                    ];

                    // Supprimer les données sensibles
                    unset($userData['user_info']['password']);

                    // Générer le fichier JSON
                    $filename = 'mes_donnees_i_tatitra_' . date('Y-m-d_H-i-s') . '.json';
                    $jsonData = json_encode($userData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

                    header('Content-Type: application/json');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                    header('Content-Length: ' . strlen($jsonData));
                    echo $jsonData;
                    exit;
                } catch (Exception $e) {
                    $error = 'Erreur lors de l\'export des données';
                }
                break;

            case 'reset_progress':
                if (isset($_POST['confirm_reset']) && $_POST['confirm_reset'] === 'RESET') {
                    try {
                        $db = Database::getInstance();
                        $db->beginTransaction();

                        // Supprimer les données de progression (adapter selon votre structure)
                        $tables = ['quiz_attempts', 'course_progress', 'spaced_repetition_cards'];

                        foreach ($tables as $table) {
                            try {
                                $sql = "DELETE FROM $table WHERE user_id = ?";
                                $db->query($sql, [$userId]);
                            } catch (Exception $e) {
                                // Table peut ne pas exister, continuer
                            }
                        }

                        $db->commit();
                        $success = 'Progression réinitialisée avec succès';
                        $userStats = $preferencesModel->getUserStats($userId);
                    } catch (Exception $e) {
                        $db->rollBack();
                        $error = 'Erreur lors de la réinitialisation';
                    }
                } else {
                    $error = 'Confirmation incorrecte pour la réinitialisation';
                }
                break;

            case 'delete_account':
                if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'DELETE') {
                    try {
                        $db = Database::getInstance();
                        $db->beginTransaction();

                        // Supprimer toutes les données associées à l'utilisateur
                        $tables = [
                            'user_preferences', 'user_sessions', 'user_notifications',
                            'quiz_attempts', 'course_progress', 'messages', 'call_history'
                        ];

                        foreach ($tables as $table) {
                            try {
                                $sql = "DELETE FROM $table WHERE user_id = ?";
                                $db->query($sql, [$userId]);
                            } catch (Exception $e) {
                                // Table peut ne pas exister, continuer
                            }
                        }

                        // Supprimer l'utilisateur
                        $sql = "DELETE FROM utilisateurs WHERE id = ?";
                        $db->query($sql, [$userId]);

                        $db->commit();

                        // Détruire la session
                        session_destroy();
                        header('Location: login.php?message=account_deleted');
                        exit;
                    } catch (Exception $e) {
                        $db->rollBack();
                        $error = 'Erreur lors de la suppression du compte';
                    }
                } else {
                    $error = 'Confirmation incorrecte pour la suppression';
                }
                break;
        }
    } else {
        $error = ERROR_MESSAGES['INVALID_TOKEN'];
    }
}

$pageTitle = 'Paramètres - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="bg-slate-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Paramètres</h1>
                    <p class="text-slate-600 mt-2">Personnalisez votre expérience I-Tatitra</p>
                </div>
                
                <a href="dashboard.php" class="border-2 border-indigo-500 text-indigo-500 hover:bg-indigo-500 hover:text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Retour au tableau de bord
                </a>
            </div>
        </div>
        
        <!-- Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo Security::escapeOutput($error); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo Security::escapeOutput($success); ?></span>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Navigation des paramètres -->
            <div class="lg:col-span-1">
                <nav class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 sticky top-8">
                    <h3 class="font-semibold text-slate-900 mb-4">Paramètres</h3>
                    <ul class="space-y-2">
                        <li>
                            <a href="#preferences" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                Préférences
                            </a>
                        </li>
                        <li>
                            <a href="#notifications" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5-5V6a4 4 0 00-8 0v6l-5 5h5m10 0v1a3 3 0 01-6 0v-1m6 0H9"/>
                                </svg>
                                Notifications
                            </a>
                        </li>
                        <li>
                            <a href="#securite" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                Sécurité
                            </a>
                        </li>
                        <li>
                            <a href="#donnees" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                                </svg>
                                Mes données
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            
            <!-- Contenu des paramètres -->
            <div class="lg:col-span-3 space-y-8">
                <!-- Préférences générales -->
                <div id="preferences" class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Préférences générales</h2>
                    
                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="update_preferences">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                        
                        <!-- Interface -->
                        <div>
                            <h3 class="font-semibold text-slate-900 mb-4">Interface</h3>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-slate-900">Mode sombre</h4>
                                        <p class="text-sm text-slate-600">Utiliser le thème sombre pour l'interface</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="mode_sombre" class="sr-only peer" <?php echo ($userPreferences['mode_sombre'] ?? 0) ? 'checked' : ''; ?> data-toggle="dark-mode">
                                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600 dark:bg-slate-600 dark:peer-checked:bg-indigo-500"></div>
                                    </label>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">Langue</label>
                                    <select name="langue" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="fr" <?php echo ($userPreferences['langue'] ?? 'fr') === 'fr' ? 'selected' : ''; ?>>Français</option>
                                        <option value="en" <?php echo ($userPreferences['langue'] ?? 'fr') === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="ar" <?php echo ($userPreferences['langue'] ?? 'fr') === 'ar' ? 'selected' : ''; ?>>العربية</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">Fuseau horaire</label>
                                    <select name="timezone" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="Europe/Paris" <?php echo ($userPreferences['timezone'] ?? 'Europe/Paris') === 'Europe/Paris' ? 'selected' : ''; ?>>Europe/Paris (UTC+1)</option>
                                        <option value="Africa/Casablanca" <?php echo ($userPreferences['timezone'] ?? 'Europe/Paris') === 'Africa/Casablanca' ? 'selected' : ''; ?>>Africa/Casablanca (UTC+1)</option>
                                        <option value="UTC" <?php echo ($userPreferences['timezone'] ?? 'Europe/Paris') === 'UTC' ? 'selected' : ''; ?>>UTC (UTC+0)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notifications -->
                        <div>
                            <h3 class="font-semibold text-slate-900 mb-4">Notifications</h3>
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-slate-900">Notifications par email</h4>
                                        <p class="text-sm text-slate-600">Recevoir des notifications sur vos progrès</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="notifications_email" class="sr-only peer" <?php echo ($userPreferences['notifications_email'] ?? 1) ? 'checked' : ''; ?>>
                                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-slate-900">Notifications navigateur</h4>
                                        <p class="text-sm text-slate-600">Notifications push dans le navigateur</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="notifications_browser" class="sr-only peer" <?php echo ($userPreferences['notifications_browser'] ?? 0) ? 'checked' : ''; ?>>
                                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-slate-900">Notifications cours</h4>
                                        <p class="text-sm text-slate-600">Nouveaux cours et mises à jour</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="notifications_courses" class="sr-only peer" <?php echo ($userPreferences['notifications_courses'] ?? 1) ? 'checked' : ''; ?>>
                                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-slate-900">Messages privés</h4>
                                        <p class="text-sm text-slate-600">Notifications pour nouveaux messages</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="notifications_messages" class="sr-only peer" <?php echo ($userPreferences['notifications_messages'] ?? 1) ? 'checked' : ''; ?>>
                                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-slate-900">Rappels d'étude</h4>
                                        <p class="text-sm text-slate-600">Recevoir des rappels pour étudier régulièrement</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" name="rappels_etude" class="sr-only peer" <?php echo ($userPreferences['rappels_etude'] ?? 1) ? 'checked' : ''; ?>>
                                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="pt-6 border-t border-slate-200">
                            <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg">
                                Sauvegarder les préférences
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Statistiques d'utilisation -->
                <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Statistiques d'utilisation</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-indigo-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="text-2xl font-bold text-slate-900"><?php echo $userStats['total_study_time']; ?>h</div>
                            <div class="text-sm text-slate-600">Temps d'étude total</div>
                        </div>

                        <div class="text-center">
                            <div class="w-16 h-16 bg-emerald-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="text-2xl font-bold text-slate-900"><?php echo $userStats['active_days']; ?></div>
                            <div class="text-sm text-slate-600">Jours d'activité</div>
                        </div>

                        <div class="text-center">
                            <div class="w-16 h-16 bg-amber-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </div>
                            <div class="text-2xl font-bold text-slate-900"><?php echo $userStats['success_rate']; ?>%</div>
                            <div class="text-sm text-slate-600">Taux de réussite</div>
                        </div>
                    </div>
                </div>
                
                <!-- Section Notifications -->
                <div id="notifications" class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Centre de notifications</h2>

                    <div class="space-y-4">
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex items-start space-x-3">
                                <div class="p-2 bg-blue-100 rounded-full">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <h4 class="font-medium text-blue-900">Notifications du navigateur</h4>
                                    <p class="text-sm text-blue-700 mt-1">Activez les notifications push pour recevoir des alertes en temps réel.</p>
                                    <button onclick="enableBrowserNotifications()" class="mt-2 text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 transition">
                                        Activer
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="border rounded-lg p-4">
                            <h4 class="font-medium text-slate-900 mb-3">Historique des notifications</h4>
                            <div class="space-y-2 max-h-60 overflow-y-auto">
                                <div class="flex items-center space-x-3 p-2 hover:bg-slate-50 rounded">
                                    <div class="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <div class="flex-1">
                                        <p class="text-sm text-slate-900">Bienvenue sur I-Tatitra !</p>
                                        <p class="text-xs text-slate-500">Il y a 2 heures</p>
                                    </div>
                                </div>
                                <!-- Autres notifications... -->
                                <div class="text-center py-4 text-slate-500 text-sm">
                                    Aucune autre notification
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Sécurité -->
                <div id="securite" class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Sécurité et confidentialité</h2>

                    <!-- Changement de mot de passe -->
                    <div class="mb-8">
                        <h3 class="font-semibold text-slate-900 mb-4">Changer le mot de passe</h3>
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Mot de passe actuel</label>
                                <input type="password" name="current_password" required class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">Nouveau mot de passe</label>
                                    <input type="password" name="new_password" required minlength="8" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-2">Confirmer le mot de passe</label>
                                    <input type="password" name="confirm_password" required minlength="8" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                            </div>

                            <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg">
                                Changer le mot de passe
                            </button>
                        </form>
                    </div>

                    <!-- Sessions actives -->
                    <div class="border-t border-slate-200 pt-6">
                        <h3 class="font-semibold text-slate-900 mb-4">Sessions actives</h3>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
                                <div class="flex items-center space-x-3">
                                    <div class="p-2 bg-green-100 rounded-full">
                                        <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium text-slate-900">Session actuelle</p>
                                        <p class="text-sm text-slate-600">Navigateur • <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
                                    </div>
                                </div>
                                <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">Actuelle</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Mes données -->
                <div id="donnees" class="bg-white rounded-xl shadow-lg p-6 border border-slate-200">
                    <h2 class="text-xl font-bold text-slate-900 mb-6">Mes données</h2>

                    <div class="space-y-4">
                        <!-- Export des données -->
                        <div class="flex items-center justify-between p-4 bg-slate-50 rounded-lg">
                            <div>
                                <h3 class="font-medium text-slate-900">Exporter mes données</h3>
                                <p class="text-sm text-slate-600">Télécharger toutes vos données personnelles au format JSON</p>
                            </div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="export_data">
                                <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                                <button type="submit" class="border-2 border-indigo-500 text-indigo-500 hover:bg-indigo-500 hover:text-white font-semibold py-2 px-4 rounded-lg transition-all duration-200">
                                    <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                                    </svg>
                                    Exporter
                                </button>
                            </form>
                        </div>

                        <!-- Réinitialisation -->
                        <div class="flex items-center justify-between p-4 bg-amber-50 border border-amber-200 rounded-lg">
                            <div>
                                <h3 class="font-medium text-slate-900">Réinitialiser la progression</h3>
                                <p class="text-sm text-slate-600">Remettre à zéro votre progression (irréversible)</p>
                            </div>
                            <button onclick="showResetModal()" class="border-2 border-amber-500 text-amber-600 hover:bg-amber-500 hover:text-white font-semibold py-2 px-4 rounded-lg transition-all duration-200">
                                Réinitialiser
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Zone de danger -->
                <div class="bg-red-50 border border-red-200 rounded-xl p-6">
                    <h2 class="text-xl font-bold text-red-900 mb-4">Zone de danger</h2>
                    <p class="text-red-700 text-sm mb-6">
                        Ces actions sont irréversibles. Assurez-vous de bien comprendre les conséquences.
                    </p>

                    <button onclick="showDeleteModal()" class="border-2 border-red-500 text-red-700 hover:bg-red-500 hover:text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200">
                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Supprimer mon compte
                    </button>
                </div>
            </div>
        </div>

        <!-- Modals -->
        <!-- Modal de confirmation de réinitialisation -->
        <div id="resetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
            <div class="bg-white rounded-xl p-6 max-w-md mx-4">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Confirmer la réinitialisation</h3>
                <p class="text-slate-600 mb-6">
                    Cette action supprimera définitivement toute votre progression. Pour confirmer, tapez <strong>RESET</strong> ci-dessous :
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="reset_progress">
                    <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="text" name="confirm_reset" placeholder="Tapez RESET" required class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 mb-4">
                    <div class="flex space-x-3">
                        <button type="button" onclick="hideResetModal()" class="flex-1 border border-slate-300 text-slate-700 py-2 px-4 rounded-lg hover:bg-slate-50">
                            Annuler
                        </button>
                        <button type="submit" class="flex-1 bg-amber-500 text-white py-2 px-4 rounded-lg hover:bg-amber-600">
                            Confirmer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de confirmation de suppression de compte -->
        <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
            <div class="bg-white rounded-xl p-6 max-w-md mx-4">
                <h3 class="text-lg font-bold text-red-900 mb-4">⚠️ Supprimer le compte</h3>
                <p class="text-slate-600 mb-6">
                    Cette action supprimera définitivement votre compte et toutes vos données. Pour confirmer, tapez <strong>DELETE</strong> ci-dessous :
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="delete_account">
                    <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                    <input type="text" name="confirm_delete" placeholder="Tapez DELETE" required class="w-full px-4 py-3 border border-red-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 mb-4">
                    <div class="flex space-x-3">
                        <button type="button" onclick="hideDeleteModal()" class="flex-1 border border-slate-300 text-slate-700 py-2 px-4 rounded-lg hover:bg-slate-50">
                            Annuler
                        </button>
                        <button type="submit" class="flex-1 bg-red-500 text-white py-2 px-4 rounded-lg hover:bg-red-600">
                            Supprimer définitivement
                        </button>
                    </div>
                </form>
            </div>
        </div>
            </div>
        </div>
    </div>
</main>

<script>
// Modals pour changement de mot de passe et suppression de compte
function showPasswordModal() {
    document.getElementById('passwordModal').style.display = 'flex';
}

function hidePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
    document.getElementById('passwordForm').reset();
}

function showDeleteModal() {
    document.getElementById('deleteModal').style.display = 'flex';
}

function hideDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
    document.querySelector('form input[name="confirm_delete"]').value = '';
}

// Gestion des notifications du navigateur
function toggleBrowserNotifications() {
    const toggle = document.querySelector('input[name="browser_notifications"]');

    if (toggle.checked) {
        // Demander la permission
        if ('Notification' in window) {
            Notification.requestPermission().then(function (permission) {
                if (permission === 'granted') {
                    showNotification('Notifications activées !', 'Vous recevrez maintenant des notifications du navigateur.');
                    savePreference('browser_notifications', true);
                } else {
                    toggle.checked = false;
                    alert('Permission refusée. Vous pouvez l\'activer dans les paramètres de votre navigateur.');
                }
            });
        } else {
            toggle.checked = false;
            alert('Votre navigateur ne supporte pas les notifications.');
        }
    } else {
        savePreference('browser_notifications', false);
    }
}

function showNotification(title, body) {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification(title, {
            body: body,
            icon: 'assets/images/logo.png'
        });
    }
}

// Sauvegarder une préférence via AJAX
function savePreference(key, value) {
    fetch('settings.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=save_preference&key=${encodeURIComponent(key)}&value=${encodeURIComponent(value)}&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCSRFToken(); ?>`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Préférence sauvegardée:', key, value);
        } else {
            console.error('Erreur lors de la sauvegarde:', data.message);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
    });
}

// Export des données
function exportData(format) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'settings.php';

    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'export_data';

    const formatInput = document.createElement('input');
    formatInput.type = 'hidden';
    formatInput.name = 'format';
    formatInput.value = format;

    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '<?php echo CSRF_TOKEN_NAME; ?>';
    csrfInput.value = '<?php echo Security::generateCSRFToken(); ?>';

    form.appendChild(actionInput);
    form.appendChild(formatInput);
    form.appendChild(csrfInput);

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

// Reset du progrès
function resetProgress() {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser tout votre progrès ? Cette action est irréversible.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'settings.php';

        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'reset_progress';

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '<?php echo CSRF_TOKEN_NAME; ?>';
        csrfInput.value = '<?php echo Security::generateCSRFToken(); ?>';

        form.appendChild(actionInput);
        form.appendChild(csrfInput);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }
}

// Gestion des toggles de notifications
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier l'état des notifications du navigateur
    const browserNotifToggle = document.querySelector('input[name="browser_notifications"]');
    if (browserNotifToggle) {
        browserNotifToggle.addEventListener('change', toggleBrowserNotifications);

        // Vérifier l'état actuel des permissions
        if ('Notification' in window && Notification.permission === 'denied') {
            browserNotifToggle.disabled = true;
            browserNotifToggle.parentElement.parentElement.classList.add('opacity-50');
        }
    }

    // Gestionnaires pour les autres toggles
    const toggles = document.querySelectorAll('input[type="checkbox"][data-preference]');
    toggles.forEach(toggle => {
        if (toggle.name !== 'browser_notifications') {
            toggle.addEventListener('change', function() {
                savePreference(this.dataset.preference, this.checked);
            });
        }
    });
});

// Fermer les modals en cliquant à l'extérieur
window.onclick = function(event) {
    const passwordModal = document.getElementById('passwordModal');
    const deleteModal = document.getElementById('deleteModal');

    if (event.target === passwordModal) {
        hidePasswordModal();
    }
    if (event.target === deleteModal) {
        hideDeleteModal();
    }
}

// Navigation smooth scroll avec gestion des états actifs
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            // Mettre à jour l'état actif
            updateActiveNavItem(this);

            // Scroll fluide vers la section
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });

            // Mettre à jour l'URL sans recharger la page
            if (history.pushState) {
                history.pushState(null, null, this.getAttribute('href'));
            }
        }
    });
});

// Fonction pour mettre à jour l'élément actif de la navigation
function updateActiveNavItem(activeLink) {
    // Retirer la classe active de tous les liens
    document.querySelectorAll('nav a[href^="#"]').forEach(link => {
        link.classList.remove('text-indigo-600', 'bg-indigo-50', 'font-medium');
        link.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
    });

    // Ajouter la classe active au lien cliqué
    activeLink.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
    activeLink.classList.add('text-indigo-600', 'bg-indigo-50', 'font-medium');
}

// Détection du scroll pour mettre à jour la navigation automatiquement
function updateNavigationOnScroll() {
    const sections = document.querySelectorAll('[id]');
    const navLinks = document.querySelectorAll('nav a[href^="#"]');

    let currentSection = '';
    const scrollPosition = window.pageYOffset + 100; // Offset pour la détection

    sections.forEach(section => {
        const sectionTop = section.offsetTop;
        const sectionHeight = section.offsetHeight;

        if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
            currentSection = section.getAttribute('id');
        }
    });

    // Mettre à jour la navigation si une section est détectée
    if (currentSection) {
        const activeLink = document.querySelector(`nav a[href="#${currentSection}"]`);
        if (activeLink) {
            updateActiveNavItem(activeLink);
        }
    }
}

// Écouter le scroll pour mettre à jour la navigation
let scrollTimer = null;
window.addEventListener('scroll', function() {
    if (scrollTimer !== null) {
        clearTimeout(scrollTimer);
    }
    scrollTimer = setTimeout(updateNavigationOnScroll, 50);
});

// Initialiser la navigation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier s'il y a un hash dans l'URL
    if (window.location.hash) {
        const targetLink = document.querySelector(`nav a[href="${window.location.hash}"]`);
        if (targetLink) {
            updateActiveNavItem(targetLink);

            // Scroll vers la section après un court délai pour laisser le temps à la page de se charger
            setTimeout(() => {
                const target = document.querySelector(window.location.hash);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }, 300);
        }
    } else {
        // Par défaut, activer le premier élément
        const firstLink = document.querySelector('nav a[href^="#"]');
        if (firstLink) {
            updateActiveNavItem(firstLink);
        }
    }

    // Initialiser la détection de scroll
    updateNavigationOnScroll();
});
</script>

<?php include 'views/layouts/footer.php'; ?>