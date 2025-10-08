<?php
// Inclure les classes nécessaires si elles ne sont pas déjà incluses
if (!class_exists('SessionManager')) {
    require_once dirname(__FILE__) . '/../../config/session.php';
}
if (!class_exists('Security')) {
    require_once dirname(__FILE__) . '/../../utils/Security.php';
}
if (!defined('BASE_URL')) {
    require_once dirname(__FILE__) . '/../../config/constants.php';
}
?>
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'I-Tatitra - Apprentissage du code de la route'; ?></title>
    <meta name="description" content="<?php echo $pageDescription ?? 'Plateforme d\'apprentissage du code de la route en ligne. Cours interactifs, examens blancs et suivi personnalisé.'; ?>">
    
    <!-- Tailwind CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/style.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/custom.css" rel="stylesheet">
    
    <!-- Tailwind CSS CDN supprimé car il cause des erreurs -->
    
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php if (isset($_SESSION['user_id']) && !isset($disableNotifications)): ?>
    <!-- Meta tag pour identifier l'utilisateur connecté -->
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">

    <!-- Script de notifications en temps réel -->
    <script src="<?php echo ASSETS_URL; ?>/js/realtime-notifications.js" defer></script>
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/images/favicon.ico">
    
    <!-- Meta tags pour SEO -->
    <meta property="og:title" content="<?php echo $pageTitle ?? 'I-Tatitra'; ?>">
    <meta property="og:description" content="<?php echo $pageDescription ?? 'Apprentissage du code de la route en ligne'; ?>">
    <meta property="og:type" content="website">
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="<?php echo ASSETS_URL; ?>/js/dark-mode.js" defer></script>
</head>
<body class="flex flex-col min-h-screen bg-slate-50 text-slate-900 antialiased">
    
    <?php if (isset($showNavigation) && $showNavigation !== false): ?>
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-slate-200 sticky top-0 z-50" x-data="{ mobileMenuOpen: false }">
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center min-h-[4rem] py-2">
                <!-- Logo et navigation principale -->
                <div class="flex items-center">
                    <a href="<?php echo BASE_URL; ?>" class="flex items-center space-x-3 flex-shrink-0">
                        <img src="<?php echo ASSETS_URL; ?>/images/logo.jpg" alt="I-Tatitra Logo" class="h-10 w-10 sm:h-12 sm:w-12 rounded-lg shadow-sm object-contain">
                        <div class="hidden sm:flex flex-col">
                            <span class="text-lg sm:text-xl font-bold bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent whitespace-nowrap">I-Tatitra</span>
                            <span class="text-xs text-gray-500 leading-tight whitespace-nowrap">Code de la route</span>
                        </div>
                    </a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Navigation desktop -->
                    <div class="hidden md:flex ml-8 space-x-2">
                        <!-- Menu commun -->
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'px-4 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-4 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-home mr-2"></i>
                            Accueil
                        </a>
                        
                        <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'apprenant' || $_SESSION['role'] === 'student')): ?>
                        <!-- Menu Étudiant simplifié et compact -->
                        <div class="hidden lg:flex items-center space-x-2">
                            <!-- Liens directs essentiels -->
                            <a href="<?php echo BASE_URL; ?>/cours.php"
                               class="<?php echo (basename($_SERVER['PHP_SELF']) == 'cours.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                                <i class="fas fa-book mr-1"></i>
                                Cours
                            </a>

                            <a href="<?php echo BASE_URL; ?>/examens.php"
                               class="<?php echo (basename($_SERVER['PHP_SELF']) == 'examens.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                                <i class="fas fa-file-alt mr-1"></i>
                                Examens
                            </a>

                            <!-- Dropdown compact pour Plus d'outils -->
                            <div class="relative" x-data="{ openMore: false }">
                                <button @click="openMore = !openMore" @click.away="openMore = false"
                                        class="px-3 py-2 rounded-md text-sm font-medium <?php echo (in_array(basename($_SERVER['PHP_SELF']), ['revision-cards.php', 'quiz-history.php', 'revision-calendar.php', 'student-assignments.php'])) ? 'text-white bg-indigo-600' : 'text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?> flex items-center">
                                    <i class="fas fa-graduation-cap mr-1"></i>
                                    Révision
                                    <svg class="ml-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                                <div x-show="openMore" x-transition
                                     class="absolute z-50 mt-2 w-52 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5">
                                    <div class="py-1">
                                        <a href="<?php echo BASE_URL; ?>/revision-cards.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-brain mr-2 text-xs"></i>
                                            Cartes Révision
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/quiz-history.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-history mr-2 text-xs"></i>
                                            Historique Quiz
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/revision-calendar.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-calendar mr-2 text-xs"></i>
                                            Calendrier
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/student-assignments.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-tasks mr-2 text-xs"></i>
                                            Devoirs
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Progression dropdown compact -->
                            <div class="relative" x-data="{ openProgress: false }">
                                <button @click="openProgress = !openProgress" @click.away="openProgress = false"
                                        class="px-3 py-2 rounded-md text-sm font-medium <?php echo (in_array(basename($_SERVER['PHP_SELF']), ['leaderboard.php', 'certificates.php', 'badges.php'])) ? 'text-white bg-indigo-600' : 'text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?> flex items-center">
                                    <i class="fas fa-chart-line mr-1"></i>
                                    Stats
                                    <svg class="ml-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                                <div x-show="openProgress" x-transition
                                     class="absolute z-50 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5">
                                    <div class="py-1">
                                        <a href="<?php echo BASE_URL; ?>/leaderboard.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-trophy mr-2 text-xs"></i>
                                            Classement
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/certificates.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-certificate mr-2 text-xs"></i>
                                            Certificats
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/badges.php"
                                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-medal mr-2 text-xs"></i>
                                            Badges
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Web Conférence -->
                            <a href="<?php echo BASE_URL; ?>/conference.php"
                               class="<?php echo (basename($_SERVER['PHP_SELF']) == 'conference.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                                <i class="fas fa-video mr-1"></i>
                                Conférence
                            </a>

                            <!-- Messagerie -->
                            <a href="<?php echo BASE_URL; ?>/messages.php"
                               class="<?php echo (basename($_SERVER['PHP_SELF']) == 'messages.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                                <i class="fas fa-envelope mr-1"></i>
                                Messages
                            </a>

                        <a href="<?php echo BASE_URL; ?>/pricing.php"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'pricing.php') ? 'px-4 py-2 rounded-md text-sm font-medium text-white bg-gradient-to-r from-indigo-600 to-purple-600' : 'px-4 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-gem mr-2"></i>
                            Premium
                            <?php 
                            // Vérifier si l'utilisateur n'a pas d'abonnement premium
                            if (isset($_SESSION['user_subscription']) && $_SESSION['user_subscription'] == 'free'): 
                            ?>
                            <span class="ml-2 px-2 py-0.5 text-xs bg-gradient-to-r from-yellow-400 to-orange-400 text-white rounded-full font-medium">Upgrade</span>
                            <?php endif; ?>
                        </a>
                        </div>
                    <?php elseif (isset($_SESSION['role']) && ($_SESSION['role'] === 'instructeur' || $_SESSION['role'] === 'instructor')): ?>
                    <!-- Navigation instructeur -->
                        <a href="<?php echo BASE_URL; ?>/mes-cours.php"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'mes-cours.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-chalkboard-teacher mr-1 text-xs"></i>
                            Mes Cours
                        </a>
                        <a href="<?php echo BASE_URL; ?>/instructor/exam-security-report.php"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'exam-security-report.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-shield-alt mr-1 text-xs"></i>
                            Sécurité
                        </a>
                        <a href="<?php echo BASE_URL; ?>/instructor-analytics.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'instructor-analytics.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-chart-line mr-1 text-xs"></i>
                            Statistiques
                        </a>
                        <a href="<?php echo BASE_URL; ?>/conference.php"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'conference.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-video mr-1 text-xs"></i>
                            Conférence
                        </a>
                        <a href="<?php echo BASE_URL; ?>/messages.php"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'messages.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-envelope mr-1 text-xs"></i>
                            Messages
                        </a>
                    <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <!-- Navigation administrateur -->
                        <a href="<?php echo BASE_URL; ?>/admin.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && !isset($_GET['action'])) ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-cog mr-1 text-xs"></i>
                            Administration
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?action=users" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['action']) && $_GET['action'] == 'users') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-users mr-1 text-xs"></i>
                            Utilisateurs
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?action=courses" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['action']) && $_GET['action'] == 'courses') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-book mr-1 text-xs"></i>
                            Cours
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?action=analytics" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['action']) && $_GET['action'] == 'analytics') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-chart-bar mr-1 text-xs"></i>
                            Analytiques
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?action=certificates"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['action']) && $_GET['action'] == 'certificates') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-certificate mr-1 text-xs"></i>
                            Certificats
                        </a>
                        <a href="<?php echo BASE_URL; ?>/messages.php"
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'messages.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-envelope mr-1 text-xs"></i>
                            Messages
                        </a>
                    <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <!-- Navigation pour utilisateurs non connectés -->
                    <div class="hidden md:flex ml-10 space-x-1">
                        <a href="<?php echo BASE_URL; ?>/" class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100">Accueil</a>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100">Se connecter</a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">S'inscrire</a>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Menu utilisateur -->
                <div class="flex items-center space-x-4">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Notifications -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="relative p-2 text-slate-400 hover:text-slate-600 transition-colors duration-200">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                                </svg>
                                <span id="notification-count" class="absolute top-0 right-0 transform translate-x-1/2 -translate-y-1/2 bg-red-500 text-white text-xs font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1 hidden">0</span>
                            </button>
                            
                            <div x-show="open" @click.outside="open = false" x-transition
                                 class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-slate-200 py-2 z-50">
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <h3 class="font-semibold text-slate-900">Notifications</h3>
                                </div>
                                <div class="max-h-64 overflow-y-auto">
                                    <a href="#" class="block px-4 py-3 hover:bg-slate-50 transition-colors">
                                        <div class="flex items-start space-x-3">
                                            <div class="bg-green-100 p-2 rounded-lg">
                                                <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm text-slate-900 font-medium">Nouveau badge obtenu !</p>
                                                <p class="text-sm text-slate-500">Badge "Premier pas" débloqué</p>
                                                <p class="text-xs text-slate-400 mt-1">Il y a 2 heures</p>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                                <div class="px-4 py-2 border-t border-slate-100">
                                    <a href="#" class="text-sm text-indigo-600 hover:text-indigo-700">Voir toutes les notifications</a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Menu utilisateur -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center space-x-2 p-2 rounded-lg hover:bg-slate-100 transition-colors duration-200">
                                <div class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium">
                                        <?php
                                            $userName = SessionManager::get('user_name') ?? SessionManager::get('prenom') ?? 'U';
                                            echo strtoupper(substr($userName, 0, 1));
                                        ?>
                                    </span>
                                </div>
                                <span class="hidden sm:block text-sm font-medium text-slate-700">
                                    <?php
                                        $displayName = SessionManager::get('user_name') ?? (SessionManager::get('prenom') . ' ' . SessionManager::get('nom')) ?? 'Utilisateur';
                                        echo Security::escapeOutput($displayName);
                                    ?>
                                </span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            
                            <div x-show="open" @click.outside="open = false" x-transition
                                 class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200 py-2 z-50">
                                <a href="<?php echo BASE_URL; ?>/profile.php" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Mon profil</a>
                                <a href="<?php echo BASE_URL; ?>/my-subscription.php" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    Mon abonnement
                                    <?php 
                                    // Afficher le badge du plan actuel
                                    if (isset($_SESSION['user_subscription_plan'])): 
                                        $planColors = [
                                            'free' => 'bg-gray-100 text-gray-600',
                                            'basic' => 'bg-blue-100 text-blue-600',
                                            'premium' => 'bg-indigo-100 text-indigo-600',
                                            'enterprise' => 'bg-purple-100 text-purple-600'
                                        ];
                                        $planColor = $planColors[$_SESSION['user_subscription_plan']] ?? 'bg-gray-100 text-gray-600';
                                    ?>
                                    <span class="ml-2 px-2 py-0.5 text-xs <?php echo $planColor; ?> rounded-full font-medium">
                                        <?php echo ucfirst($_SESSION['user_subscription_plan']); ?>
                                    </span>
                                    <?php endif; ?>
                                </a>
                                <a href="<?php echo BASE_URL; ?>/settings.php" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Paramètres</a>
                                <?php if (SessionManager::getUserRole() === USER_ROLES['ADMIN']): ?>
                                <a href="<?php echo BASE_URL; ?>/admin.php" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Administration</a>
                                <?php endif; ?>
                                <div class="border-t border-slate-100 mt-2 pt-2">
                                    <a href="<?php echo BASE_URL; ?>/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Se déconnecter</a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Menu mobile -->
                    <div class="md:hidden">
                        <button @click="mobileMenuOpen = !mobileMenuOpen" class="p-2 text-slate-400 hover:text-slate-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                <path x-show="mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Menu mobile -->
            <?php if (SessionManager::isLoggedIn()): ?>
            <div x-show="mobileMenuOpen" x-transition class="md:hidden border-t border-slate-200 py-4">
                <div class="space-y-1">
                    <a href="<?php echo BASE_URL; ?>/dashboard.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Tableau de bord</a>
                    <a href="<?php echo BASE_URL; ?>/cours.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Cours</a>
                    <a href="<?php echo BASE_URL; ?>/examens.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Examens</a>
                    <a href="<?php echo BASE_URL; ?>/revision-cards.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Révision</a>
                    <a href="<?php echo BASE_URL; ?>/certificates.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Certificats</a>
                    <a href="<?php echo BASE_URL; ?>/messages.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Messages</a>
                    <a href="<?php echo BASE_URL; ?>/pricing.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Tarifs</a>
                    <a href="<?php echo BASE_URL; ?>/my-subscription.php" class="block px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg">Mon abonnement</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </nav>
    <?php endif; ?>
    
    <!-- Messages flash -->
    <?php if (isset($_SESSION['flash_message'])): ?>
    <div class="fixed top-20 right-4 z-50 animate-slide-up" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
        <div class="<?php echo $_SESSION['flash_type'] === 'error' ? 'bg-red-500' : 'bg-secondary-500'; ?> text-white px-6 py-3 rounded-xl shadow-lg flex items-center space-x-3">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <?php if ($_SESSION['flash_type'] === 'error'): ?>
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                <?php else: ?>
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                <?php endif; ?>
            </svg>
            <span><?php echo Security::escapeOutput($_SESSION['flash_message']); ?></span>
            <button @click="show = false" class="ml-2 hover:bg-black hover:bg-opacity-20 rounded p-1">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
    </div>
    <?php
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    endif;
    ?>
