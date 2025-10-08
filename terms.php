<?php
$pageTitle = 'Conditions d\'utilisation - I-Tatitra';
$showNavigation = true;
require_once 'config/constants.php';
require_once 'config/session.php';

SessionManager::start();

include 'views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Conditions d'utilisation</h1>
            <div class="prose max-w-none">
                <p class="text-gray-600 mb-4">Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">1. Acceptation des conditions</h2>
                <p>En utilisant la plateforme I-Tatitra, vous acceptez les présentes conditions d'utilisation.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">2. Description du service</h2>
                <p>I-Tatitra est une plateforme d'apprentissage en ligne du code de la route, proposant des cours interactifs et des examens blancs.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">3. Compte utilisateur</h2>
                <p>Vous êtes responsable de maintenir la confidentialité de votre compte et de toutes les activités qui s'y déroulent.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">4. Propriété intellectuelle</h2>
                <p>Tout le contenu de la plateforme est protégé par les droits d'auteur et appartient à I-Tatitra.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">5. Limitation de responsabilité</h2>
                <p>I-Tatitra ne peut être tenu responsable des dommages directs ou indirects résultant de l'utilisation du service.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>