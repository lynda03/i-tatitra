<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'models/Cours.php';
require_once 'models/Examen.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireRole(USER_ROLES['ADMIN']);

// Obtenir l'instance de la base de données
$db = Database::getInstance();

$userModel = new User();
$coursModel = new Cours();
$examenModel = new Examen();

// Récupération des statistiques globales
// Ces méthodes doivent être implémentées ou commentées temporairement
try {
    // $totalUsers = $userModel->getTotalUsers();
    // $totalCours = $coursModel->getTotalCours();
    // $totalExamens = $examenModel->getTotalExamens();
    // $recentActivity = $userModel->getRecentActivity(null, 10);
    
    // Valeurs temporaires pour éviter les erreurs
    $totalUsers = 0;
    $totalCours = 0;
    $totalExamens = 0;
    $recentActivity = [];
} catch (Exception $e) {
    $totalUsers = 0;
    $totalCours = 0;
    $totalExamens = 0;
    $recentActivity = [];
}

// Gestion des actions
$action = $_GET['action'] ?? 'dashboard';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create_user' && Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        try {
            $result = $userModel->createUser($_POST);
            if ($result['success']) {
                // Rediriger après succès pour éviter la soumission multiple
                $_SESSION['success_message'] = $result['message'];
                header('Location: admin.php?action=users&success=1');
                exit();
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la création de l\'utilisateur: ' . $e->getMessage();
            error_log("Admin create user error: " . $e->getMessage());
        }
    } elseif ($action === 'create_course' && Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        try {
            $result = $coursModel->createCourse($_POST, $_SESSION['user_id']);
            if ($result['success']) {
                $_SESSION['success_message'] = $result['message'];
                header('Location: admin.php?action=courses&success=1');
                exit();
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la création du cours: ' . $e->getMessage();
            error_log("Admin create course error: " . $e->getMessage());
        }
    } elseif ($action === 'edit_user' && Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        try {
            $userId = intval($_POST['user_id']);
            $result = $userModel->updateProfile($userId, $_POST);
            if ($result) {
                $_SESSION['success_message'] = 'Utilisateur modifié avec succès';
                header('Location: admin.php?action=users&success=1');
                exit();
            } else {
                $error = 'Erreur lors de la modification de l\'utilisateur';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la modification: ' . $e->getMessage();
            error_log("Admin edit user error: " . $e->getMessage());
        }
    } elseif ($action === 'toggle_user_status' && Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        try {
            $userId = intval($_POST['user_id']);
            $newStatus = $_POST['new_status'] === 'actif' ? 'actif' : 'suspendu';

            $sql = "UPDATE utilisateurs SET statut = ?, updated_at = NOW() WHERE id = ?";
            $db->query($sql, [$newStatus, $userId]);

            $_SESSION['success_message'] = 'Statut utilisateur modifié avec succès';
            header('Location: admin.php?action=users&success=1');
            exit();
        } catch (Exception $e) {
            $error = 'Erreur lors de la modification du statut: ' . $e->getMessage();
            error_log("Admin toggle user status error: " . $e->getMessage());
        }
    } elseif ($_POST && !isset($_POST[CSRF_TOKEN_NAME])) {
        $error = 'Token CSRF manquant. Veuillez rafraîchir la page et réessayer.';
    } elseif ($_POST && !Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Token CSRF invalide. Veuillez rafraîchir la page et réessayer.';
    }
}

// Gestion des messages de succès après redirection
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
} elseif (isset($_GET['success'])) {
    $message = 'Opération réalisée avec succès';
}

$pageTitle = 'Administration - I-Tatitra';
$showNavigation = true; // Activer la navigation

// Debug: Afficher les informations de session (à supprimer en production)
if (isset($_GET['debug'])) {
    echo '<pre>';
    echo 'Session data: ';
    print_r($_SESSION);
    echo '</pre>';
}
?>

<?php include 'views/layouts/header.php'; ?>

<main class="flex-1 bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête Admin -->
        <div class="mb-8">
            <div class="bg-gradient-to-r from-violet-500 via-purple-600 to-indigo-600 rounded-2xl p-8 text-white relative overflow-hidden">
                <div class="absolute inset-0 opacity-10">
                    <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                        <defs>
                            <pattern id="admin-grid" width="10" height="10" patternUnits="userSpaceOnUse">
                                <path d="M 10 0 L 0 0 0 10" fill="none" stroke="currentColor" stroke-width="0.5"/>
                            </pattern>
                        </defs>
                        <rect width="100" height="100" fill="url(#admin-grid)"/>
                    </svg>
                </div>
                
                <div class="relative">
                    <div class="flex items-center justify-between flex-wrap gap-4">
                        <div>
                            <h1 class="text-3xl font-bold mb-2">
                                🛡️ Administration I-Tatitra
                            </h1>
                            <p class="text-purple-100 text-lg">
                                Gérez votre plateforme d'apprentissage
                            </p>
                        </div>
                        
                        <div class="flex flex-wrap gap-3">
                            <button onclick="openModal('createUserModal')" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-200 backdrop-blur-sm">
                                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                                Nouvel utilisateur
                            </button>
                            <a href="api/admin.php?action=export&type=users&format=csv" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-xl font-semibold transition-all duration-200 backdrop-blur-sm">
                                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Exporter données
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo Security::escapeOutput($message); ?></span>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3 mb-6">
            <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo Security::escapeOutput($error); ?></span>
        </div>
        <?php endif; ?>

        <!-- Navigation par onglets -->
        <div class="bg-white rounded-lg shadow mb-6">
            <nav class="flex space-x-8 px-6">
                <a href="admin-dashboard.php" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-tachometer-alt mr-2"></i>Tableau de bord
                </a>
                <a href="admin.php?action=users" class="border-b-2 <?php echo $action === 'users' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> py-4 px-1 text-sm font-medium">
                    <i class="fas fa-users mr-2"></i>Utilisateurs
                </a>
                <a href="admin.php?action=courses" class="border-b-2 <?php echo $action === 'courses' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> py-4 px-1 text-sm font-medium">
                    <i class="fas fa-book mr-2"></i>Cours
                </a>
                <a href="admin.php?action=analytics" class="border-b-2 <?php echo $action === 'analytics' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> py-4 px-1 text-sm font-medium">
                    <i class="fas fa-chart-bar mr-2"></i>Analytics
                </a>
                <a href="admin.php?action=certificates" class="border-b-2 <?php echo $action === 'certificates' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> py-4 px-1 text-sm font-medium">
                    <i class="fas fa-certificate mr-2"></i>Certificats
                </a>
                <a href="admin/monitoring-dashboard.php" class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium">
                    <i class="fas fa-chart-line mr-2"></i>Monitoring
                </a>
            </nav>
        </div>

        <?php if ($action === 'dashboard'): ?>
        <!-- Statistiques globales -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Utilisateurs</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo number_format($totalUsers['total']); ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-emerald-600 font-medium">
                        +<?php echo $totalUsers['nouveaux_ce_mois']; ?> ce mois
                    </span>
                </div>
            </div>

            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Cours</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $totalCours['total']; ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-slate-600">
                        <?php echo $totalCours['actifs']; ?> actifs
                    </span>
                </div>
            </div>

            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Examens</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo number_format($totalExamens['total']); ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-emerald-600 font-medium">
                        <?php echo $totalExamens['taux_reussite']; ?>% réussite
                    </span>
                </div>
            </div>

            <div class="card hover:shadow-xl transition-shadow duration-300">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-violet-100 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div class="ml-4 flex-1">
                        <p class="text-sm text-slate-600">Activité</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $totalUsers['actifs_aujourd_hui']; ?></p>
                    </div>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-slate-600">
                        utilisateurs actifs aujourd'hui
                    </span>
                </div>
            </div>
        </div>

        <!-- Navigation Admin -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <a href="?action=users" class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 text-center">
                <div class="w-16 h-16 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Utilisateurs</h3>
                <p class="text-slate-600 text-sm">Gérer les comptes utilisateurs</p>
            </a>

            <a href="?action=courses" class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 text-center">
                <div class="w-16 h-16 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Cours</h3>
                <p class="text-slate-600 text-sm">Gérer le contenu pédagogique</p>
            </a>

            <a href="?action=questions" class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 text-center">
                <div class="w-16 h-16 bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Questions</h3>
                <p class="text-slate-600 text-sm">Banque de questions d'examen</p>
            </a>

            <a href="?action=stats" class="card hover:shadow-xl transition-all duration-300 hover:-translate-y-1 text-center">
                <div class="w-16 h-16 bg-gradient-to-br from-violet-500 to-violet-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Statistiques</h3>
                <p class="text-slate-600 text-sm">Analyses et rapports détaillés</p>
            </a>
        </div>

        <!-- Activité récente -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Activité récente</h2>
                <a href="?action=activity" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium">
                    Voir tout →
                </a>
            </div>
            
            <?php if ($recentActivity): ?>
            <div class="space-y-4">
                <?php foreach ($recentActivity as $activity): ?>
                <div class="flex items-start space-x-4 p-4 bg-slate-50 rounded-xl">
                    <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-indigo-600" fill="currentColor" viewBox="0 0 20 20">
                            <?php if ($activity['type'] === 'user_registered'): ?>
                            <path d="M8 9a3 3 0 100-6 3 3 0 000 6zM8 11a6 6 0 016 6H2a6 6 0 016-6zM16 7a1 1 0 10-2 0v1h-1a1 1 0 100 2h1v1a1 1 0 102 0v-1h1a1 1 0 100-2h-1V7z"/>
                            <?php elseif ($activity['type'] === 'exam_completed'): ?>
                            <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                            <?php else: ?>
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            <?php endif; ?>
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-slate-900 font-medium"><?php echo Security::escapeOutput($activity['titre']); ?></p>
                        <p class="text-sm text-slate-600"><?php echo Security::escapeOutput($activity['description']); ?></p>
                        <p class="text-xs text-slate-400 mt-1"><?php echo date('d/m/Y à H:i', strtotime($activity['created_at'])); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <h3 class="text-lg font-medium text-slate-900 mb-2">Aucune activité récente</h3>
                <p class="text-slate-600">L'activité des utilisateurs apparaîtra ici</p>
            </div>
            <?php endif; ?>
        </div>

        <?php elseif ($action === 'users'): 
            // Récupérer tous les utilisateurs
            $roleFilter = $_GET['role'] ?? 'all';
            $searchTerm = $_GET['search'] ?? '';
            
            try {
                // Construire la requête SQL avec filtres
                $sql = "SELECT * FROM utilisateurs WHERE 1=1";
                $params = [];
                
                // Filtre par rôle
                if ($roleFilter !== 'all' && $roleFilter !== '') {
                    $sql .= " AND role = ?";
                    $params[] = $roleFilter;
                }
                
                // Recherche par nom, prénom ou email
                if (!empty($searchTerm)) {
                    $sql .= " AND (prenom LIKE ? OR nom LIKE ? OR email LIKE ?)";
                    $searchPattern = '%' . $searchTerm . '%';
                    $params[] = $searchPattern;
                    $params[] = $searchPattern;
                    $params[] = $searchPattern;
                }
                
                $sql .= " ORDER BY created_at DESC LIMIT 50";
                
                $stmt = $db->query($sql, $params);
                $users = $stmt->fetchAll();
            } catch (Exception $e) {
                $users = [];
                error_log("Erreur récupération utilisateurs: " . $e->getMessage());
            }
        ?>
        <!-- Gestion des utilisateurs -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Gestion des utilisateurs</h2>
                <button onclick="openModal('createUserModal')" class="btn-primary">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Nouvel utilisateur
                </button>
            </div>
            
            <!-- Filtres -->
            <form method="GET" action="" class="flex flex-wrap gap-4 mb-6">
                <input type="hidden" name="action" value="users">
                <select name="role" onchange="this.form.submit()" class="input-field w-auto">
                    <option value="all" <?php echo $roleFilter === 'all' ? 'selected' : ''; ?>>Tous les rôles</option>
                    <option value="apprenant" <?php echo $roleFilter === 'apprenant' ? 'selected' : ''; ?>>Apprenants</option>
                    <option value="instructeur" <?php echo $roleFilter === 'instructeur' ? 'selected' : ''; ?>>Instructeurs</option>
                    <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Administrateurs</option>
                </select>
                <input type="search" name="search" value="<?php echo Security::escapeOutput($searchTerm); ?>" placeholder="Rechercher par nom ou email..." class="input-field w-64">
                <button type="submit" class="btn-outline">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>
            </form>
            
            <?php if (!empty($users)): ?>
            <!-- Liste des utilisateurs -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Utilisateur</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Email</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Rôle</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Téléphone</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Inscription</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="py-3 px-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 <?php 
                                        echo $user['role'] === 'admin' ? 'bg-red-500' : 
                                            ($user['role'] === 'instructeur' ? 'bg-indigo-500' : 'bg-emerald-500'); 
                                    ?> rounded-full flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">
                                            <?php echo strtoupper(substr($user['prenom'] ?? 'U', 0, 1) . substr($user['nom'] ?? 'U', 0, 1)); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <div class="font-medium text-slate-900">
                                            <?php echo Security::escapeOutput(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')); ?>
                                        </div>
                                        <div class="text-sm text-slate-500">
                                            <?php echo Security::escapeOutput($user['type_permis'] ?? 'Non renseigné'); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-900">
                                <?php echo Security::escapeOutput($user['email']); ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="badge <?php 
                                    echo $user['role'] === 'admin' ? 'badge-danger' : 
                                        ($user['role'] === 'instructeur' ? 'badge-primary' : 'badge-success'); 
                                ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-600">
                                <?php echo Security::escapeOutput($user['telephone'] ?? 'Non renseigné'); ?>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-600">
                                <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex space-x-2">
                                    <button onclick="editUser(<?php echo $user['id']; ?>)" class="text-indigo-600 hover:text-indigo-700 text-sm">
                                        Modifier
                                    </button>
                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                    <button onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['statut'] ?? 'actif'; ?>')" class="text-amber-600 hover:text-amber-700 text-sm">
                                        <?php echo ($user['statut'] ?? 'actif') === 'actif' ? 'Suspendre' : 'Activer'; ?>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <h3 class="text-lg font-medium text-slate-900 mb-2">Aucun utilisateur trouvé</h3>
                <p class="text-slate-600">Essayez de modifier vos critères de recherche</p>
            </div>
            <?php endif; ?>
        </div>
        
        <script>
        function editUser(userId) {
            // Ouvrir un modal pour éditer l'utilisateur
            openEditUserModal(userId);
        }

        function toggleUserStatus(userId, currentStatus) {
            const newStatus = currentStatus === 'actif' ? 'suspendu' : 'actif';
            const action = newStatus === 'actif' ? 'activer' : 'suspendre';

            if (confirm(`Êtes-vous sûr de vouloir ${action} cet utilisateur ?`)) {
                // Créer un formulaire et le soumettre
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="toggle_user_status">
                    <input type="hidden" name="user_id" value="${userId}">
                    <input type="hidden" name="new_status" value="${newStatus}">
                    <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function openEditUserModal(userId) {
            // Récupérer les données utilisateur via AJAX
            fetch(`api/user/get.php?id=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateEditUserModal(data.user);
                        openModal('editUserModal');
                    } else {
                        alert('Erreur lors du chargement des données utilisateur');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur de connexion');
                });
        }

        function populateEditUserModal(user) {
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editUserPrenom').value = user.prenom || '';
            document.getElementById('editUserNom').value = user.nom || '';
            document.getElementById('editUserEmail').value = user.email || '';
            document.getElementById('editUserTelephone').value = user.telephone || '';
            document.getElementById('editUserRole').value = user.role || 'apprenant';
            document.getElementById('editUserTypePermis').value = user.type_permis || 'B';
        }
        </script>
        
        <?php elseif ($action === 'courses'): ?>
        <!-- Gestion des cours -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Gestion des Cours</h2>
                <a href="<?php echo BASE_URL; ?>/instructor/create-course.php" class="btn-primary">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Nouveau cours
                </a>
            </div>
            
            <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 p-4 rounded-lg mb-6">
                <p>📚 Pour gérer les cours, utilisez l'interface instructeur ou créez un nouveau cours.</p>
            </div>
            
            <!-- Liste des cours -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="border border-slate-200 rounded-xl p-4 hover:shadow-lg transition-shadow">
                    <h3 class="font-semibold text-slate-900 mb-2">Code de la route</h3>
                    <p class="text-sm text-slate-600 mb-4">Formation complète au code de la route</p>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">12 chapitres</span>
                        <span class="text-emerald-600 font-medium">Actif</span>
                    </div>
                </div>
                <div class="border border-slate-200 rounded-xl p-4 hover:shadow-lg transition-shadow">
                    <h3 class="font-semibold text-slate-900 mb-2">Signalisation</h3>
                    <p class="text-sm text-slate-600 mb-4">Apprentissage des panneaux de signalisation</p>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">8 chapitres</span>
                        <span class="text-emerald-600 font-medium">Actif</span>
                    </div>
                </div>
                <div class="border border-slate-200 rounded-xl p-4 hover:shadow-lg transition-shadow">
                    <h3 class="font-semibold text-slate-900 mb-2">Conduite pratique</h3>
                    <p class="text-sm text-slate-600 mb-4">Préparation à l'examen pratique</p>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">15 chapitres</span>
                        <span class="text-amber-600 font-medium">Brouillon</span>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($action === 'payments'): 
            // Récupérer les paiements
            try {
                $sql = "SELECT p.*, u.prenom, u.nom, u.email 
                        FROM payments p 
                        LEFT JOIN utilisateurs u ON p.user_id = u.id 
                        ORDER BY p.created_at DESC 
                        LIMIT 50";
                $stmt = $db->query($sql);
                $payments = $stmt->fetchAll();
            } catch (Exception $e) {
                $payments = [];
                // La table payments n'existe peut-être pas
            }
        ?>
        <!-- Gestion des paiements -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Gestion des Paiements</h2>
                <div class="flex gap-4">
                    <div class="text-right">
                        <p class="text-sm text-slate-600">Revenus du mois</p>
                        <p class="text-2xl font-bold text-emerald-600">
                            <?php 
                            $monthlyRevenue = 0;
                            if (!empty($payments)) {
                                foreach ($payments as $payment) {
                                    if (date('Y-m', strtotime($payment['created_at'])) === date('Y-m')) {
                                        $monthlyRevenue += $payment['amount'] ?? 0;
                                    }
                                }
                            }
                            echo number_format($monthlyRevenue, 2) . ' €';
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($payments)): ?>
            <!-- Liste des paiements -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-medium text-slate-900">ID Transaction</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Utilisateur</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Montant</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Statut</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Méthode</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Date</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="py-3 px-4 text-sm font-mono text-slate-900">
                                <?php echo Security::escapeOutput(substr($payment['id'] ?? 'N/A', 0, 8)); ?>...
                            </td>
                            <td class="py-3 px-4">
                                <div>
                                    <div class="font-medium text-slate-900">
                                        <?php echo Security::escapeOutput(($payment['prenom'] ?? '') . ' ' . ($payment['nom'] ?? '')); ?>
                                    </div>
                                    <div class="text-sm text-slate-500">
                                        <?php echo Security::escapeOutput($payment['email'] ?? ''); ?>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-900">
                                <?php echo number_format($payment['amount'] ?? 0, 2); ?> €
                            </td>
                            <td class="py-3 px-4">
                                <span class="badge <?php 
                                    $status = $payment['status'] ?? 'pending';
                                    echo $status === 'completed' ? 'badge-success' : 
                                        ($status === 'pending' ? 'badge-warning' : 'badge-danger'); 
                                ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-600">
                                <?php echo ucfirst($payment['payment_method'] ?? 'N/A'); ?>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-600">
                                <?php echo date('d/m/Y H:i', strtotime($payment['created_at'])); ?>
                            </td>
                            <td class="py-3 px-4">
                                <button onclick="viewPaymentDetails('<?php echo $payment['id']; ?>')" class="text-indigo-600 hover:text-indigo-700 text-sm">
                                    Détails
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
                <h3 class="text-lg font-medium text-slate-900 mb-2">Aucun paiement enregistré</h3>
                <p class="text-slate-600">Les paiements apparaîtront ici une fois effectués</p>
            </div>
            <?php endif; ?>
        </div>
        
        <script>
        function viewPaymentDetails(paymentId) {
            alert('Détails du paiement #' + paymentId);
        }
        </script>
        
        <?php elseif ($action === 'analytics'): ?>
        <!-- Analytiques -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Tableau de bord analytique</h2>
                <div class="flex gap-2">
                    <button class="px-4 py-2 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">7 jours</button>
                    <button class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">30 jours</button>
                    <button class="px-4 py-2 text-sm bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200">3 mois</button>
                </div>
            </div>
            
            <!-- Graphiques statistiques -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <div class="bg-white border border-slate-200 rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Évolution des inscriptions</h3>
                    <div class="h-64 bg-slate-50 rounded-lg flex items-center justify-center">
                        <p class="text-slate-500">Graphique des inscriptions</p>
                    </div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Taux de réussite</h3>
                    <div class="h-64 bg-slate-50 rounded-lg flex items-center justify-center">
                        <p class="text-slate-500">Graphique de réussite</p>
                    </div>
                </div>
            </div>
            
            <!-- Métriques clés -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-6">
                    <h4 class="text-blue-900 font-semibold mb-2">Temps moyen par leçon</h4>
                    <p class="text-3xl font-bold text-blue-900">12 min</p>
                    <p class="text-sm text-blue-700 mt-2">↑ 2 min vs mois dernier</p>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-6">
                    <h4 class="text-green-900 font-semibold mb-2">Taux de complétion</h4>
                    <p class="text-3xl font-bold text-green-900">78%</p>
                    <p class="text-sm text-green-700 mt-2">↑ 5% vs mois dernier</p>
                </div>
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-6">
                    <h4 class="text-purple-900 font-semibold mb-2">Score moyen</h4>
                    <p class="text-3xl font-bold text-purple-900">82/100</p>
                    <p class="text-sm text-purple-700 mt-2">↑ 3 points vs mois dernier</p>
                </div>
            </div>
        </div>
        
        <?php elseif ($action === 'certificates'): ?>
        <!-- Gestion des certificats -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Gestion des Certificats</h2>
                <button class="btn-primary">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Nouveau modèle
                </button>
            </div>
            
            <!-- Statistiques certificats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-600">Total délivrés</span>
                        <svg class="w-5 h-5 text-indigo-600" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                            <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 1 1 0 000 2H6a2 2 0 100 4h2a2 2 0 100-4h-.5a1 1 0 000-2H8a2 2 0 012-2h2a2 2 0 012 2v9a2 2 0 01-2 2H6a2 2 0 01-2-2V5z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <p class="text-2xl font-bold text-slate-900">245</p>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-600">Ce mois</span>
                        <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <p class="text-2xl font-bold text-slate-900">18</p>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-600">En attente</span>
                        <svg class="w-5 h-5 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <p class="text-2xl font-bold text-slate-900">7</p>
                </div>
            </div>
            
            <!-- Liste des certificats récents -->
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                    <h3 class="font-semibold text-slate-900">Certificats récents</h3>
                </div>
                <div class="divide-y divide-slate-200">
                    <div class="px-6 py-4 flex items-center justify-between hover:bg-slate-50">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-slate-900">Jean Martin</p>
                                <p class="text-sm text-slate-500">Permis B - Code de la route</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-slate-900">Délivré le 15/08/2024</p>
                            <a href="#" class="text-sm text-indigo-600 hover:text-indigo-700">Voir le certificat →</a>
                        </div>
                    </div>
                    <div class="px-6 py-4 flex items-center justify-between hover:bg-slate-50">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-slate-900">Sophie Dubois</p>
                                <p class="text-sm text-slate-500">Permis A - Moto</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-slate-900">Délivré le 14/08/2024</p>
                            <a href="#" class="text-sm text-indigo-600 hover:text-indigo-700">Voir le certificat →</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($action === 'questions'): ?>
        <!-- Gestion des questions -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Banque de Questions</h2>
                <button class="btn-primary">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Nouvelle question
                </button>
            </div>

            <!-- Filtres -->
            <div class="flex flex-wrap gap-4 mb-6">
                <select class="input-field w-auto">
                    <option value="">Toutes les difficultés</option>
                    <option value="facile">Facile</option>
                    <option value="moyen">Moyen</option>
                    <option value="difficile">Difficile</option>
                </select>
                <select class="input-field w-auto">
                    <option value="">Tous les permis</option>
                    <option value="B">Permis B</option>
                    <option value="A1">Permis A1</option>
                    <option value="A2">Permis A2</option>
                </select>
            </div>

            <!-- Liste des questions -->
            <?php
            try {
                $sql = "SELECT q.*, l.titre as lecon_titre
                       FROM questions q
                       LEFT JOIN lecons l ON q.lecon_id = l.id
                       ORDER BY q.created_at DESC LIMIT 10";
                $stmt = $db->query($sql);
                $questions = $stmt->fetchAll();
            } catch (Exception $e) {
                $questions = [];
                error_log("Error fetching questions: " . $e->getMessage());
            }
            ?>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Question</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Leçon</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Difficulté</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($questions)): ?>
                        <?php foreach ($questions as $question): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900">
                                    <?php echo Security::escapeOutput(substr($question['question_text'], 0, 80) . '...'); ?>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-slate-600">
                                <?php echo Security::escapeOutput($question['lecon_titre'] ?? 'Non assigné'); ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php
                                    echo $question['difficulte'] === 'facile' ? 'bg-green-100 text-green-800' :
                                        ($question['difficulte'] === 'moyen' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');
                                ?>">
                                    <?php echo ucfirst($question['difficulte'] ?? 'moyen'); ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex space-x-2">
                                    <button class="text-indigo-600 hover:text-indigo-700 text-sm">Modifier</button>
                                    <button class="text-red-600 hover:text-red-700 text-sm">Supprimer</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-8">
                                <div class="text-slate-400">
                                    <svg class="w-12 h-12 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <h3 class="text-lg font-medium text-slate-900 mb-2">Aucune question trouvée</h3>
                                    <p class="text-slate-600">Ajoutez des questions à la banque pour commencer</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($action === 'stats'): ?>
        <!-- Statistiques avancées -->
        <div class="space-y-6">
            <!-- Métriques principales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php
                // Calculer les statistiques avancées
                try {
                    $sqlStats = [
                        'total_sessions' => "SELECT COUNT(*) as count FROM quiz_attempts WHERE completed_at IS NOT NULL",
                        'avg_score' => "SELECT AVG(score) as avg_score FROM quiz_attempts WHERE completed_at IS NOT NULL",
                        'total_time_spent' => "SELECT SUM(TIMESTAMPDIFF(MINUTE, started_at, completed_at)) as total_time FROM quiz_attempts WHERE completed_at IS NOT NULL",
                        'active_this_month' => "SELECT COUNT(DISTINCT user_id) as count FROM quiz_attempts WHERE MONTH(started_at) = MONTH(NOW())"
                    ];

                    $advancedStats = [];
                    foreach ($sqlStats as $key => $sql) {
                        try {
                            $stmt = $db->query($sql);
                            $result = $stmt->fetch();
                            $advancedStats[$key] = $result ? $result[array_key_first($result)] : 0;
                        } catch (Exception $e) {
                            $advancedStats[$key] = 0;
                        }
                    }
                } catch (Exception $e) {
                    $advancedStats = [
                        'total_sessions' => 0,
                        'avg_score' => 0,
                        'total_time_spent' => 0,
                        'active_this_month' => 0
                    ];
                }
                ?>

                <div class="card">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-full">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Sessions totales</p>
                            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($advancedStats['total_sessions']); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-full">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Score moyen</p>
                            <p class="text-2xl font-bold text-green-600"><?php echo number_format($advancedStats['avg_score'], 1); ?>%</p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-full">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Temps total (min)</p>
                            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($advancedStats['total_time_spent']); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="flex items-center">
                        <div class="p-3 bg-orange-100 rounded-full">
                            <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Actifs ce mois</p>
                            <p class="text-2xl font-bold text-orange-600"><?php echo number_format($advancedStats['active_this_month']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphiques des tendances -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Activité des 7 derniers jours</h3>
                    <div class="h-64 bg-slate-50 rounded-lg flex items-center justify-center">
                        <p class="text-slate-500">Graphique des tendances à implémenter</p>
                    </div>
                </div>

                <div class="card">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">Répartition par difficulté</h3>
                    <div class="h-64 bg-slate-50 rounded-lg flex items-center justify-center">
                        <p class="text-slate-500">Graphique de répartition à implémenter</p>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</main>

<!-- Modal Création Utilisateur -->
<div id="createUserModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Nouvel utilisateur</h3>
            <button onclick="closeModal('createUserModal')" class="text-slate-400 hover:text-slate-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        
        <form method="POST" action="?action=create_user">
            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
            
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Prénom</label>
                        <input type="text" name="prenom" required class="input-field">
                    </div>
                    <div>
                        <label class="label">Nom</label>
                        <input type="text" name="nom" required class="input-field">
                    </div>
                </div>
                
                <div>
                    <label class="label">Email</label>
                    <input type="email" name="email" required class="input-field">
                </div>
                
                <div>
                    <label class="label">Rôle</label>
                    <select name="role" class="input-field">
                        <option value="apprenant">Apprenant</option>
                        <option value="instructeur">Instructeur</option>
                        <option value="admin">Administrateur</option>
                    </select>
                </div>
                
                <div>
                    <label class="label">Type de permis</label>
                    <select name="type_permis" class="input-field">
                        <?php foreach (PERMIS_TYPES as $type => $description): ?>
                        <option value="<?php echo $type; ?>"><?php echo Security::escapeOutput($description); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="flex space-x-4 mt-6">
                <button type="button" onclick="closeModal('createUserModal')" class="btn-outline flex-1">Annuler</button>
                <button type="submit" class="btn-primary flex-1">Créer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Édition Utilisateur -->
<div id="editUserModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-900">Modifier utilisateur</h3>
            <button onclick="closeModal('editUserModal')" class="text-slate-400 hover:text-slate-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="?action=edit_user">
            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
            <input type="hidden" name="user_id" id="editUserId">

            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Prénom</label>
                        <input type="text" name="prenom" id="editUserPrenom" required class="input-field">
                    </div>
                    <div>
                        <label class="label">Nom</label>
                        <input type="text" name="nom" id="editUserNom" required class="input-field">
                    </div>
                </div>

                <div>
                    <label class="label">Email</label>
                    <input type="email" name="email" id="editUserEmail" required class="input-field">
                </div>

                <div>
                    <label class="label">Téléphone</label>
                    <input type="tel" name="telephone" id="editUserTelephone" class="input-field">
                </div>

                <div>
                    <label class="label">Rôle</label>
                    <select name="role" id="editUserRole" class="input-field">
                        <option value="apprenant">Apprenant</option>
                        <option value="instructeur">Instructeur</option>
                        <option value="admin">Administrateur</option>
                    </select>
                </div>

                <div>
                    <label class="label">Type de permis</label>
                    <select name="type_permis" id="editUserTypePermis" class="input-field">
                        <?php foreach (PERMIS_TYPES as $type => $description): ?>
                        <option value="<?php echo $type; ?>"><?php echo Security::escapeOutput($description); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="flex space-x-4 mt-6">
                <button type="button" onclick="closeModal('editUserModal')" class="btn-outline flex-1">Annuler</button>
                <button type="submit" class="btn-primary flex-1">Sauvegarder</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
    document.body.style.overflow = '';
}

// Fermer les modales avec Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('[id$="Modal"]');
        modals.forEach(modal => {
            modal.classList.add('hidden');
        });
        document.body.style.overflow = '';
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>