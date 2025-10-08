<?php
require_once 'config/constants.php';
require_once 'config/database.php';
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
    $result = $authController->register($_POST, $_POST[CSRF_TOKEN_NAME] ?? '');
    
    if ($result['success']) {
        $_SESSION['flash_message'] = $result['message'];
        $_SESSION['flash_type'] = 'success';
        header('Location: ' . $result['redirect']);
        exit();
    } else {
        $error = $result['message'];
    }
}

$pageTitle = 'Inscription - I-Tatitra';
$showNavigation = false;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen flex flex-col lg:flex-row">
    <!-- Côté gauche - Formulaire -->
    <div class="flex-1 flex items-start justify-center px-4 sm:px-6 lg:px-8 py-8 lg:py-12 lg:items-center">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <img src="<?php echo ASSETS_URL; ?>/images/logo.jpg" alt="I-Tatitra Logo" class="mx-auto h-20 w-auto rounded-xl shadow-md mb-4">
                <h1 class="text-3xl font-bold text-slate-900">Créer un compte</h1>
                <p class="mt-2 text-slate-600">
                    Rejoignez I-Tatitra et commencez votre apprentissage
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
                
                <!-- Nom et Prénom -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="prenom" class="label">Prénom</label>
                        <input 
                            id="prenom" 
                            name="prenom" 
                            type="text" 
                            required 
                            class="input-field"
                            placeholder="Votre prénom"
                            value="<?php echo Security::escapeOutput($_POST['prenom'] ?? ''); ?>"
                        >
                    </div>
                    <div>
                        <label for="nom" class="label">Nom</label>
                        <input 
                            id="nom" 
                            name="nom" 
                            type="text" 
                            required 
                            class="input-field"
                            placeholder="Votre nom"
                            value="<?php echo Security::escapeOutput($_POST['nom'] ?? ''); ?>"
                        >
                    </div>
                </div>
                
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
                
                <!-- Téléphone -->
                <div>
                    <label for="telephone" class="label">Téléphone (optionnel)</label>
                    <input 
                        id="telephone" 
                        name="telephone" 
                        type="tel" 
                        class="input-field"
                        placeholder="06 12 34 56 78"
                        value="<?php echo Security::escapeOutput($_POST['telephone'] ?? ''); ?>"
                    >
                </div>
                
                <!-- Date de naissance -->
                <div>
                    <label for="date_naissance" class="label">Date de naissance (optionnel)</label>
                    <input 
                        id="date_naissance" 
                        name="date_naissance" 
                        type="date" 
                        class="input-field"
                        value="<?php echo Security::escapeOutput($_POST['date_naissance'] ?? ''); ?>"
                    >
                </div>
                
                <!-- Type de permis -->
                <div>
                    <label for="type_permis" class="label">Type de permis visé</label>
                    <select 
                        id="type_permis" 
                        name="type_permis" 
                        required 
                        class="input-field"
                    >
                        <?php foreach (PERMIS_TYPES as $type => $description): ?>
                        <option value="<?php echo $type; ?>" <?php echo ($_POST['type_permis'] ?? 'B') === $type ? 'selected' : ''; ?>>
                            <?php echo Security::escapeOutput($description); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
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
                    <p class="mt-1 text-xs text-slate-500">
                        Au moins 8 caractères avec majuscule, minuscule, chiffre et caractère spécial
                    </p>
                </div>
                
                <!-- Confirmation mot de passe -->
                <div>
                    <label for="password_confirm" class="label">Confirmer le mot de passe</label>
                    <input 
                        id="password_confirm" 
                        name="password_confirm" 
                        type="password" 
                        required 
                        class="input-field"
                        placeholder="••••••••"
                    >
                </div>
                
                <!-- Conditions d'utilisation -->
                <div class="flex items-start space-x-3">
                    <input 
                        id="terms" 
                        name="terms" 
                        type="checkbox" 
                        required
                        class="mt-1 w-4 h-4 text-primary-600 border-slate-300 rounded focus:ring-primary-500"
                    >
                    <label for="terms" class="text-sm text-slate-700">
                        J'accepte les 
                        <a href="#" class="text-primary-600 hover:text-primary-700 underline">conditions d'utilisation</a> 
                        et la 
                        <a href="#" class="text-primary-600 hover:text-primary-700 underline">politique de confidentialité</a>
                    </label>
                </div>
                
                <!-- Bouton d'inscription -->
                <button type="submit" class="bg-indigo-500 hover:bg-indigo-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg w-full">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    Créer mon compte
                </button>
                
                <!-- Lien de connexion -->
                <div class="text-center">
                    <p class="text-slate-600">
                        Déjà un compte ?
                        <a href="<?php echo BASE_URL; ?>/login.php" class="text-indigo-600 hover:text-indigo-700 font-medium transition-colors">
                            Se connecter
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Côté droit - Avantages -->
    <div class="hidden lg:flex lg:flex-1 bg-gradient-to-br from-emerald-500 via-emerald-600 to-indigo-600 relative overflow-hidden lg:min-h-screen">
        <!-- Background pattern -->
        <div class="absolute inset-0 opacity-20">
            <div class="absolute transform rotate-12 top-20 right-20 w-32 h-32 bg-white rounded-full"></div>
            <div class="absolute transform -rotate-12 bottom-32 right-32 w-16 h-16 bg-amber-400 rounded-full"></div>
            <div class="absolute transform rotate-45 top-1/2 right-8 w-8 h-8 bg-white rounded-full"></div>
        </div>
        
        <div class="relative flex items-center justify-center px-8 text-white">
            <div class="max-w-lg">
                <div class="mb-8 text-center">
                    <svg class="w-24 h-24 mx-auto text-white mb-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                    </svg>
                </div>
                
                <h2 class="text-3xl font-bold mb-6 text-center">
                    Rejoignez I-Tatitra
                </h2>
                
                <div class="space-y-6">
                    <!-- Avantage 1 -->
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-white bg-opacity-20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Accès illimité</h3>
                            <p class="text-secondary-100 text-sm">Cours et examens disponibles 24h/24, 7j/7</p>
                        </div>
                    </div>
                    
                    <!-- Avantage 2 -->
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-white bg-opacity-20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Suivi personnalisé</h3>
                            <p class="text-secondary-100 text-sm">Statistiques détaillées et recommandations</p>
                        </div>
                    </div>
                    
                    <!-- Avantage 3 -->
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-white bg-opacity-20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Taux de réussite élevé</h3>
                            <p class="text-secondary-100 text-sm">95% de nos apprenants obtiennent leur code</p>
                        </div>
                    </div>
                    
                    <!-- Avantage 4 -->
                    <div class="flex items-start space-x-4">
                        <div class="w-10 h-10 bg-white bg-opacity-20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-6-3a2 2 0 11-4 0 2 2 0 014 0zm-2 4a5 5 0 00-4.546 2.916A5.986 5.986 0 0010 16a5.986 5.986 0 004.546-2.084A5 5 0 0010 11z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold mb-1">Support expert</h3>
                            <p class="text-secondary-100 text-sm">Équipe d'instructeurs certifiés disponible</p>
                        </div>
                    </div>
                </div>
                
                <!-- Badge gratuit -->
                <div class="mt-8 text-center">
                    <span class="inline-flex items-center px-4 py-2 bg-amber-500 text-white text-sm font-medium rounded-full">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                        </svg>
                        Inscription gratuite
                    </span>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>