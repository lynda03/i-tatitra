<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'controllers/AuthController.php';
require_once 'utils/Security.php';

SessionManager::start();

// Si déjà connecté, rediriger
if (SessionManager::isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController = new AuthController();
    $result = $authController->forgotPassword(
        $_POST['email'] ?? '',
        $_POST[CSRF_TOKEN_NAME] ?? ''
    );
    
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['message'];
    }
}

$pageTitle = 'Mot de passe oublié - I-Tatitra';
$showNavigation = false;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen flex items-center justify-center bg-slate-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Header -->
        <div class="text-center">
            <div class="mx-auto w-16 h-16 bg-gradient-to-br from-indigo-500 to-violet-600 rounded-xl flex items-center justify-center mb-4">
                <span class="text-white font-bold text-2xl">IT</span>
            </div>
            <h1 class="text-3xl font-bold text-slate-900">Mot de passe oublié</h1>
            <p class="mt-2 text-slate-600">
                Entrez votre email pour recevoir un lien de réinitialisation
            </p>
        </div>
        
        <!-- Messages -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-3">
            <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo Security::escapeOutput($error); ?></span>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg flex items-center space-x-3">
            <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span><?php echo Security::escapeOutput($success); ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Formulaire -->
        <form class="space-y-6" method="POST" action="">
            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
            
            <!-- Email -->
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Adresse email</label>
                <input 
                    id="email" 
                    name="email" 
                    type="email" 
                    required 
                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="votre@email.com"
                    value="<?php echo Security::escapeOutput($_POST['email'] ?? ''); ?>"
                >
            </div>
            
            <!-- Bouton -->
            <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg w-full">
                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                Envoyer le lien de réinitialisation
            </button>
            
            <!-- Liens -->
            <div class="text-center space-y-2">
                <p class="text-slate-600">
                    <a href="<?php echo BASE_URL; ?>/login.php" class="text-indigo-600 hover:text-indigo-700 font-medium transition-colors">
                        ← Retour à la connexion
                    </a>
                </p>
                <p class="text-slate-600">
                    Pas encore de compte ?
                    <a href="<?php echo BASE_URL; ?>/register.php" class="text-indigo-600 hover:text-indigo-700 font-medium transition-colors">
                        Créer un compte
                    </a>
                </p>
            </div>
        </form>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>