<?php
$pageTitle = 'Contact - I-Tatitra';
$showNavigation = true;
require_once 'config/constants.php';
require_once 'config/session.php';

SessionManager::start();

include 'views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Contactez-nous</h1>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Informations de contact</h2>
                    <div class="space-y-4">
                        <div class="flex items-center">
                            <i class="fas fa-envelope text-indigo-600 w-5 mr-3"></i>
                            <span>support@i-tatitra.com</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-phone text-indigo-600 w-5 mr-3"></i>
                            <span>+261 34 12 345 67</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-map-marker-alt text-indigo-600 w-5 mr-3"></i>
                            <span>Antananarivo, Madagascar</span>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold text-gray-900 mt-8 mb-4">Horaires d'ouverture</h3>
                    <div class="text-gray-600">
                        <p>Lundi - Vendredi: 8h00 - 18h00</p>
                        <p>Samedi: 9h00 - 17h00</p>
                        <p>Dimanche: Fermé</p>
                    </div>
                </div>

                <div>
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Envoyez-nous un message</h2>
                    <form class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nom complet</label>
                            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Sujet</label>
                            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                            <textarea rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" required></textarea>
                        </div>
                        <button type="submit" class="w-full bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                            Envoyer le message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>