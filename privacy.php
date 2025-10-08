<?php
$pageTitle = 'Politique de confidentialité - I-Tatitra';
$showNavigation = true;
require_once 'config/constants.php';
require_once 'config/session.php';

SessionManager::start();

include 'views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Politique de confidentialité</h1>
            <div class="prose max-w-none">
                <p class="text-gray-600 mb-4">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">1. Collecte des données</h2>
                <p>Nous collectons les informations que vous nous fournissez lors de votre inscription et utilisation de notre plateforme.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">2. Utilisation des données</h2>
                <p>Vos données sont utilisées pour :</p>
                <ul class="list-disc pl-6 mt-2">
                    <li>Fournir nos services d'apprentissage</li>
                    <li>Suivre vos progrès</li>
                    <li>Améliorer notre plateforme</li>
                    <li>Vous contacter concernant votre compte</li>
                </ul>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">3. Protection des données</h2>
                <p>Nous prenons des mesures techniques et organisationnelles appropriées pour protéger vos données personnelles.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">4. Vos droits</h2>
                <p>Vous avez le droit d'accéder, rectifier, supprimer ou porter vos données personnelles.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">5. Contact</h2>
                <p>Pour toute question concernant cette politique, contactez-nous à : privacy@i-tatitra.com</p>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>