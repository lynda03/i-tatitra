<?php
$pageTitle = 'Centre d\'aide - I-Tatitra';
$showNavigation = true;
require_once 'config/constants.php';
require_once 'config/session.php';

SessionManager::start();

include 'views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Centre d'aide</h1>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                <!-- Catégorie Premiers pas -->
                <div class="border border-gray-200 rounded-lg p-6">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-rocket text-indigo-600 text-2xl mr-3"></i>
                        <h2 class="text-xl font-semibold text-gray-900">Premiers pas</h2>
                    </div>
                    <ul class="space-y-2 text-sm">
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Comment m'inscrire ?</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Naviguer dans l'interface</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Mon premier cours</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Passer un examen blanc</a></li>
                    </ul>
                </div>

                <!-- Catégorie Cours et examens -->
                <div class="border border-gray-200 rounded-lg p-6">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-graduation-cap text-green-600 text-2xl mr-3"></i>
                        <h2 class="text-xl font-semibold text-gray-900">Cours & Examens</h2>
                    </div>
                    <ul class="space-y-2 text-sm">
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Types de questions</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Système de notation</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Révision espacée</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Suivre mes progrès</a></li>
                    </ul>
                </div>

                <!-- Catégorie Compte -->
                <div class="border border-gray-200 rounded-lg p-6">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-user-cog text-blue-600 text-2xl mr-3"></i>
                        <h2 class="text-xl font-semibold text-gray-900">Mon compte</h2>
                    </div>
                    <ul class="space-y-2 text-sm">
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Modifier mes informations</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Mot de passe oublié</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Paramètres de confidentialité</a></li>
                        <li><a href="faq.php" class="text-indigo-600 hover:text-indigo-800">Supprimer mon compte</a></li>
                    </ul>
                </div>
            </div>

            <div class="bg-indigo-50 rounded-lg p-6 mb-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-indigo-900 mb-2">Besoin d'aide supplémentaire ?</h3>
                        <p class="text-indigo-700">Notre équipe support est là pour vous aider !</p>
                    </div>
                    <div class="flex space-x-4">
                        <a href="contact.php" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition">
                            Nous contacter
                        </a>
                        <a href="faq.php" class="bg-white text-indigo-600 px-6 py-2 rounded-lg hover:bg-gray-50 transition">
                            Voir la FAQ
                        </a>
                    </div>
                </div>
            </div>

            <!-- Articles d'aide populaires -->
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Articles populaires</h2>
            <div class="space-y-4">
                <div class="border-l-4 border-indigo-500 pl-4">
                    <h3 class="font-semibold text-gray-900">Comment maximiser mes chances de réussir l'examen ?</h3>
                    <p class="text-gray-600 text-sm">Conseils et stratégies pour optimiser votre apprentissage...</p>
                </div>
                <div class="border-l-4 border-green-500 pl-4">
                    <h3 class="font-semibold text-gray-900">Comprendre le système de points et badges</h3>
                    <p class="text-gray-600 text-sm">Découvrez comment fonctionne notre système de gamification...</p>
                </div>
                <div class="border-l-4 border-blue-500 pl-4">
                    <h3 class="font-semibold text-gray-900">Utiliser la révision espacée efficacement</h3>
                    <p class="text-gray-600 text-sm">La science derrière notre méthode de révision adaptative...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>