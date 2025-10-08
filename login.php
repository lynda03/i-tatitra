<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'controllers/AuthController.php';
require_once 'utils/Security.php';

SessionManager::start();

// Si déjà connecté, rediriger vers le dashboard approprié
if (SessionManager::isLoggedIn()) {
    $userRole = SessionManager::getUserRole();
    if ($userRole === 'admin') {
        header('Location: admin-dashboard.php');
    } elseif ($userRole === 'instructeur') {
        header('Location: instructor-dashboard.php');
    } else {
        header('Location: student-dashboard.php');
    }
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController = new AuthController();
    $result = $authController->login(
        $_POST['email'] ?? '',
        $_POST['password'] ?? '',
        $_POST[CSRF_TOKEN_NAME] ?? ''
    );
    
    if ($result['success']) {
        $_SESSION['flash_message'] = $result['message'];
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . $result['redirect']);
        exit();
    } else {
        $error = $result['message'];
    }
}

$pageTitle = 'Connexion - I-Tatitra';
$showNavigation = false;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen flex">
    <!-- Côté gauche - Formulaire -->
    <div class="flex-1 flex items-center justify-center px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <img src="<?php echo ASSETS_URL; ?>/images/logo.jpg" alt="I-Tatitra Logo" class="mx-auto h-20 w-auto rounded-xl shadow-md mb-4">
                <h1 class="text-3xl font-bold text-slate-900">Connexion</h1>
                <p class="mt-2 text-slate-600">
                    Connectez-vous à votre compte I-Tatitra
                </p>
            </div>
            
            <!-- Messages d'erreur -->
            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3">
                <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span><?php echo Security::escapeOutput($error); ?></span>
            </div>
            <?php endif; ?>
            
            <!-- Formulaire -->
            <form class="space-y-6" method="POST" action="">
                <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                
                <!-- Email -->
                <div>
                    <label for="email" class="label">Adresse email</label>
                    <input 
                        id="email" 
                        name="email" 
                        type="email" 
                        required 
                        class="input-field"
                        placeholder="votre@email.com"
                        value="<?php echo Security::escapeOutput($_POST['email'] ?? ''); ?>"
                    >
                </div>
                
                <!-- Mot de passe -->
                <div>
                    <label for="password" class="label">Mot de passe</label>
                    <input 
                        id="password" 
                        name="password" 
                        type="password" 
                        required 
                        class="input-field"
                        placeholder="••••••••"
                    >
                </div>
                
                <!-- Options -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input 
                            id="remember-me" 
                            name="remember-me" 
                            type="checkbox" 
                            class="w-4 h-4 text-primary-600 border-slate-300 rounded focus:ring-primary-500"
                        >
                        <label for="remember-me" class="ml-2 text-sm text-slate-700">
                            Se souvenir de moi
                        </label>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/forgot-password.php" class="text-sm text-primary-600 hover:text-primary-700 transition-colors">
                        Mot de passe oublié ?
                    </a>
                </div>
                
                <!-- Bouton de connexion -->
                <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg w-full">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    Se connecter
                </button>
                
                <!-- Lien d'inscription -->
                <div class="text-center">
                    <p class="text-slate-600">
                        Pas encore de compte ?
                        <a href="<?php echo BASE_URL; ?>/register.php" class="text-indigo-600 hover:text-indigo-700 font-medium transition-colors">
                            Créer un compte
                        </a>
                    </p>
                </div>
            </form>
            
            <!-- Comptes de démonstration -->
            <div class="mt-8 p-4 bg-slate-50 rounded-lg">
                <h3 class="text-sm font-medium text-slate-900 mb-2">Comptes de démonstration :</h3>
                <div class="text-xs text-slate-600 space-y-1">
                    <p><strong>Admin:</strong> admin@i-tatitra.com / Admin123!</p>
                    <p><strong>Apprenant:</strong> apprenant@demo.com / Demo123!</p>
                    <p><strong>Instructeur:</strong> instructeur@demo.com / Demo123!</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Côté droit - Image/Illustration -->
    <div class="hidden lg:flex lg:flex-1 bg-gradient-to-br from-indigo-500 via-indigo-600 to-violet-600 relative overflow-hidden">
        <!-- Background pattern -->
        <div class="absolute inset-0 opacity-20">
            <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                <defs>
                    <pattern id="login-grid" width="10" height="10" patternUnits="userSpaceOnUse">
                        <path d="M 10 0 L 0 0 0 10" fill="none" stroke="currentColor" stroke-width="0.5"/>
                    </pattern>
                </defs>
                <rect width="100" height="100" fill="url(#login-grid)"/>
            </svg>
        </div>
        
        <div class="relative flex items-center justify-center px-8 text-white">
            <div class="max-w-lg text-center">
                <div class="mb-8">
                    <svg class="w-32 h-32 mx-auto text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <h2 class="text-3xl font-bold mb-4">
                    Reprenez votre apprentissage
                </h2>
                <p class="text-xl text-indigo-100 mb-8 leading-relaxed">
                    Accédez à vos cours, suivez votre progression et continuez votre préparation au code de la route.
                </p>
                
                <!-- Stats de connexion -->
                <div class="flex justify-center space-x-8 text-center">
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg px-4 py-3">
                        <div class="text-2xl font-bold text-amber-300">24/7</div>
                        <div class="text-sm text-indigo-100">Accès illimité</div>
                    </div>
                    <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg px-4 py-3">
                        <div class="text-2xl font-bold text-emerald-300">∞</div>
                        <div class="text-sm text-indigo-100">Essais d'examen</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Éléments décoratifs -->
        <div class="absolute top-20 right-20 w-16 h-16 bg-amber-400 rounded-full opacity-70"></div>
        <div class="absolute bottom-32 left-16 w-8 h-8 bg-emerald-400 rounded-full opacity-60"></div>
        <div class="absolute top-1/3 left-8 w-4 h-4 bg-white rounded-full opacity-50"></div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>