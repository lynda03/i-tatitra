 <?php
// Activer l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

try {
    SessionManager::start();
} catch (Exception $e) {
    die('Erreur de session: ' . $e->getMessage());
}

$pageTitle = 'I-Tatitra - Apprentissage du code de la route en ligne';
$pageDescription = 'Plateforme moderne d\'apprentissage du code de la route. Cours interactifs, examens blancs et suivi personnalisé pour tous les types de permis.';
$showNavigation = false;

// Si l'utilisateur est connecté, rediriger vers le dashboard
if (SessionManager::isLoggedIn()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit();
}
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen">
    <!-- Hero Section -->
    <section class="relative bg-gradient-to-br from-indigo-500 via-indigo-600 to-violet-600 text-white overflow-hidden min-h-screen flex items-center">
        <!-- Background pattern -->
        <div class="absolute inset-0 opacity-10">
            <svg class="w-full h-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                <defs>
                    <pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse">
                        <path d="M 10 0 L 0 0 0 10" fill="none" stroke="currentColor" stroke-width="0.5"/>
                    </pattern>
                </defs>
                <rect width="100" height="100" fill="url(#grid)"/>
            </svg>
        </div>
        
        <!-- Navigation intégrée -->
        <nav class="absolute top-0 left-0 right-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <!-- Logo -->
                    <div class="flex items-center space-x-3">
                        <img src="<?php echo ASSETS_URL; ?>/images/logo.jpg" alt="I-Tatitra Logo" class="h-12 w-auto rounded-lg shadow-md">
                        <span class="text-xl font-bold text-white">I-Tatitra</span>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex items-center space-x-4">
                        <a href="<?php echo BASE_URL; ?>/login.php" class="text-white hover:text-indigo-200 font-medium transition-colors">
                            Se connecter
                        </a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-2 rounded-lg font-semibold transition-all duration-200 backdrop-blur-sm">
                            S'inscrire
                        </a>
                    </div>
                </div>
            </div>
        </nav>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
            <div class="text-center max-w-4xl mx-auto">
                <div>
                    <!-- Badge -->
                    <div class="inline-flex items-center px-4 py-2 bg-white bg-opacity-20 rounded-full text-sm font-medium backdrop-blur-sm mb-8">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Plateforme certifiée et approuvée
                    </div>
                    
                    <!-- Titre principal -->
                    <h1 class="text-4xl md:text-6xl font-bold mb-6 leading-tight">
                        Réussissez votre
                        <span class="block bg-gradient-to-r from-amber-300 to-emerald-300 bg-clip-text text-transparent">
                            code de la route
                        </span>
                        en ligne
                    </h1>
                    
                    <!-- Sous-titre -->
                    <p class="text-xl md:text-2xl text-primary-100 mb-8 max-w-2xl mx-auto leading-relaxed">
                        Apprenez la théorie depuis chez vous avec nos cours interactifs et examens blancs. 
                        Ne vous déplacez que pour la pratique !
                    </p>
                    
                    <!-- CTA Buttons -->
                    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center mb-12">
                        <a href="<?php echo BASE_URL; ?>/register.php" class="bg-amber-500 hover:bg-amber-600 text-white font-semibold text-lg px-8 py-4 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl w-full sm:w-auto">
                            <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Commencer gratuitement
                        </a>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="border-2 border-white text-white hover:bg-white hover:text-indigo-600 font-semibold text-lg px-8 py-4 rounded-xl transition-all duration-200 w-full sm:w-auto">
                            Se connecter
                        </a>
                    </div>
                    
                    <!-- Stats -->
                    <div class="flex flex-wrap justify-center gap-8 text-center">
                        <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-xl px-6 py-4">
                            <div class="text-2xl font-bold text-amber-300">95%</div>
                            <div class="text-sm text-indigo-100">Taux de réussite</div>
                        </div>
                        <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-xl px-6 py-4">
                            <div class="text-2xl font-bold text-emerald-300">2000+</div>
                            <div class="text-sm text-indigo-100">Questions</div>
                        </div>
                        <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-xl px-6 py-4">
                            <div class="text-2xl font-bold text-amber-300">24/7</div>
                            <div class="text-sm text-indigo-100">Disponible</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-4">
                    Une méthode d'apprentissage moderne et gamifiée
                </h2>
                <p class="text-xl text-slate-600 max-w-2xl mx-auto">
                    Découvrez nos fonctionnalités innovantes pour un apprentissage ludique, efficace et personnalisé
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="bg-white rounded-xl shadow-lg p-8 border border-slate-200 group hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                    <div class="w-16 h-16 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-900 mb-3">Cours interactifs</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Apprenez avec nos cours structurés, enrichis de vidéos, images et exercices pratiques pour une meilleure compréhension.
                    </p>
                </div>
                
                <!-- Feature 2 -->
                <div class="bg-white rounded-xl shadow-lg p-8 border border-slate-200 group hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                    <div class="w-16 h-16 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-900 mb-3">Examens blancs</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Entraînez-vous dans les conditions réelles avec nos examens blancs chronométrés et obtenez votre correction détaillée.
                    </p>
                </div>
                
                <!-- Feature 3: Révision espacée -->
                <div class="bg-white rounded-xl shadow-lg p-8 border border-slate-200 group hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                    <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-brain text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-900 mb-3">Révision espacée</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Mémorisez durablement avec notre système de répétition espacée basé sur l'algorithme SM-2.
                    </p>
                </div>
                
                <!-- Feature 4: Gamification -->
                <div class="bg-white rounded-xl shadow-lg p-8 border border-slate-200 group hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                    <div class="w-16 h-16 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-trophy text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-900 mb-3">Gamification motivante</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Gagnez des points, débloquez des badges et grimpez dans le classement. L'apprentissage devient un jeu!
                    </p>
                </div>
                
                <!-- Feature 5: Progression détaillée -->
                <div class="bg-white rounded-xl shadow-lg p-8 border border-slate-200 group hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                    <div class="w-16 h-16 bg-gradient-to-br from-violet-500 to-violet-600 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-900 mb-3">Progression détaillée</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Suivez votre progression en temps réel avec des statistiques détaillées et des recommandations personnalisées.
                    </p>
                </div>
                
                <!-- Feature 6: Support 24/7 -->
                <div class="bg-white rounded-xl shadow-lg p-8 border border-slate-200 group hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
                    <div class="w-16 h-16 bg-gradient-to-br from-red-500 to-red-600 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300">
                        <i class="fas fa-headset text-white text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-slate-900 mb-3">Gamification</h3>
                    <p class="text-slate-600 leading-relaxed">
                        Restez motivé avec notre système de badges, niveaux et défis qui rendent l'apprentissage ludique et engageant.
                    </p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Types de permis -->
    <section class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-900 mb-4">
                    Tous les types de permis
                </h2>
                <p class="text-xl text-slate-600 max-w-2xl mx-auto">
                    Préparez-vous pour tous les permis de conduire avec nos formations spécialisées
                </p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach (PERMIS_TYPES as $type => $description): ?>
                <div class="bg-white rounded-xl shadow-lg p-6 border border-slate-200 group hover:shadow-xl hover:border-indigo-200 transition-all duration-300">
                    <div class="flex items-center space-x-4 mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center text-white font-bold text-lg group-hover:scale-110 transition-transform duration-300">
                            <?php echo $type; ?>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-900"><?php echo $description; ?></h3>
                        </div>
                    </div>
                    <div class="text-sm text-slate-600 space-y-2">
                        <?php if ($type === 'B'): ?>
                        <p>• Voitures jusqu'à 3,5 tonnes</p>
                        <p>• Remorques jusqu'à 750 kg</p>
                        <p>• À partir de 18 ans</p>
                        <?php elseif ($type === 'A'): ?>
                        <p>• Motocyclettes sans limite de puissance</p>
                        <p>• À partir de 20 ans (A2+2ans)</p>
                        <p>• Formation obligatoire</p>
                        <?php elseif ($type === 'C'): ?>
                        <p>• Poids lourds de plus de 3,5 tonnes</p>
                        <p>• Transport de marchandises</p>
                        <p>• À partir de 21 ans</p>
                        <?php else: ?>
                        <p>• Formation spécialisée disponible</p>
                        <p>• Cours théoriques et pratiques</p>
                        <p>• Suivi personnalisé</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-br from-indigo-500 via-indigo-600 to-violet-600 text-white relative overflow-hidden">
        <!-- Background pattern -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute transform rotate-45 -top-16 -right-16 w-64 h-64 bg-white bg-opacity-10 rounded-full"></div>
            <div class="absolute transform rotate-12 -bottom-8 -left-8 w-32 h-32 bg-amber-300 bg-opacity-30 rounded-full"></div>
        </div>
        
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">
                Prêt à commencer votre apprentissage ?
            </h2>
            <p class="text-xl text-indigo-100 mb-8 max-w-2xl mx-auto">
                Rejoignez des milliers d'apprenants qui ont déjà réussi leur code de la route avec I-Tatitra
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="<?php echo BASE_URL; ?>/register.php" class="bg-amber-500 hover:bg-amber-600 text-white font-semibold text-lg px-8 py-4 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl">
                    Créer mon compte gratuit
                </a>
                <a href="#demo" class="border-2 border-white text-white hover:bg-white hover:text-indigo-600 font-semibold text-lg px-8 py-4 rounded-xl transition-all duration-200">
                    Voir la démonstration
                </a>
            </div>
        </div>
    </section>
</main>

<?php include 'views/layouts/footer.php'; ?>