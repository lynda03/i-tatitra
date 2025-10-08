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
    
    <!-- Tailwind CSS CDN Fallback -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php if (isset($_SESSION['user_id'])): ?>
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
</head>
<body class="h-full bg-slate-50 text-slate-900 antialiased">
    
    <?php if (isset($showNavigation) && $showNavigation !== false): ?>
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-slate-200 sticky top-0 z-50" x-data="{ mobileMenuOpen: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <!-- Logo et navigation principale -->
                <div class="flex items-center">
                    <a href="<?php echo BASE_URL; ?>" class="flex items-center space-x-3">
                        <img src="<?php echo ASSETS_URL; ?>/images/logo.jpg" alt="I-Tatitra Logo" class="h-12 w-auto rounded-lg shadow-sm">
                        <span class="text-xl font-bold bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent hidden sm:block">I-Tatitra</span>
                    </a>
                    
                    <?php if (SessionManager::isLoggedIn()): ?>
                    <!-- Navigation desktop -->
                    <div class="hidden md:flex ml-10 space-x-1">
                        <!-- Menu commun -->
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-tachometer-alt mr-1 text-xs"></i>
                            Tableau de bord
                        </a>
                        
                        <?php if ($_SESSION['role'] === 'student'): ?>
                        <!-- Menu Étudiant -->
                        <a href="<?php echo BASE_URL; ?>/cours.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'cours.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            Cours
                        </a>
                        <a href="<?php echo BASE_URL; ?>/examens.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'examens.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Examens
                        </a>
                        <a href="<?php echo BASE_URL; ?>/quiz-history.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'quiz-history.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-history mr-1 text-xs"></i>
                            Historique Quiz
                        </a>
                        <a href="<?php echo BASE_URL; ?>/student-assignments.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'student-assignments.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-tasks mr-1 text-xs"></i>
                            Devoirs
                        </a>
                        <a href="<?php echo BASE_URL; ?>/revision-cards.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'revision-cards.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-brain mr-1 text-xs"></i>
                            Cartes Révision
                        </a>
                        <a href="<?php echo BASE_URL; ?>/revision-calendar.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'revision-calendar.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-calendar mr-1 text-xs"></i>
                            Calendrier
                        </a>
                        <a href="<?php echo BASE_URL; ?>/leaderboard.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'leaderboard.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-trophy mr-1 text-xs"></i>
                            Classement
                        </a>
                        <a href="<?php echo BASE_URL; ?>/certificates.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'certificates.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                            </svg>
                            Certificats
                        </a>
                        <a href="<?php echo BASE_URL; ?>/pricing.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'pricing.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-gradient-to-r from-indigo-600 to-purple-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Tarifs
                            <?php 
                            // Vérifier si l'utilisateur n'a pas d'abonnement premium
                            if (isset($_SESSION['user_subscription']) && $_SESSION['user_subscription'] == 'free'): 
                            ?>
                            <span class="ml-2 px-2 py-0.5 text-xs bg-gradient-to-r from-yellow-400 to-orange-400 text-white rounded-full font-medium">Upgrade</span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <?php elseif ($_SESSION['role'] === 'instructor'): ?>
                    <!-- Navigation instructeur -->
                    <div class="flex items-center space-x-1">
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-tachometer-alt mr-1 text-xs"></i>
                            Tableau de bord
                        </a>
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
                        <a href="<?php echo BASE_URL; ?>/messages.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'messages.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-envelope mr-1 text-xs"></i>
                            Messages
                        </a>
                    </div>
                    <?php elseif ($_SESSION['role'] === 'admin'): ?>
                    <!-- Navigation administrateur -->
                    <div class="flex items-center space-x-1">
                        <a href="<?php echo BASE_URL; ?>/admin.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-cog mr-1 text-xs"></i>
                            Administration
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?page=users" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['page']) && $_GET['page'] == 'users') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-users mr-1 text-xs"></i>
                            Utilisateurs
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?page=courses" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['page']) && $_GET['page'] == 'courses') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-book mr-1 text-xs"></i>
                            Cours
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin.php?page=analytics" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'admin.php' && isset($_GET['page']) && $_GET['page'] == 'analytics') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-chart-bar mr-1 text-xs"></i>
                            Analytiques
                        </a>
                        <a href="<?php echo BASE_URL; ?>/admin/certificates-management.php" 
                           class="<?php echo (basename($_SERVER['PHP_SELF']) == 'certificates-management.php') ? 'px-3 py-2 rounded-md text-sm font-medium text-white bg-indigo-600' : 'px-3 py-2 rounded-md text-sm font-medium text-gray-700 hover:text-indigo-600 hover:bg-gray-100'; ?>">
                            <i class="fas fa-certificate mr-1 text-xs"></i>
                            Certificats
                        </a>
                    </div>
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
                
                <!-- Menu utilisateur -->
                <div class="flex items-center space-x-4">
                    <?php if (SessionManager::isLoggedIn()): ?>
                        <!-- Notifications -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="p-2 text-slate-400 hover:text-slate-600 transition-colors duration-200">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5-5V6a4 4 0 00-8 0v6l-5 5h5m10 0v1a3 3 0 01-6 0v-1m6 0H9"/>
                                </svg>
                                <span id="notification-count" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center hidden">0</span>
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
                                        <?php echo strtoupper(substr(SessionManager::get('user_name'), 0, 1)); ?>
                                    </span>
                                </div>
                                <span class="hidden sm:block text-sm font-medium text-slate-700"><?php echo Security::escapeOutput(SessionManager::get('user_name')); ?></span>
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
</header>