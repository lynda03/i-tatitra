<?php
$pageTitle = 'Mentions légales - I-Tatitra';
$showNavigation = true;
require_once 'config/constants.php';
require_once 'config/session.php';

SessionManager::start();

include 'views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Mentions légales</h1>
            <div class="prose max-w-none">

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">Éditeur du site</h2>
                <p><strong>I-Tatitra</strong><br>
                Plateforme d'apprentissage du code de la route<br>
                Antananarivo, Madagascar<br>
                Email : contact@i-tatitra.com</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">Hébergement</h2>
                <p>Ce site est hébergé par I-Tatitra<br>
                Antananarivo, Madagascar</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">Propriété intellectuelle</h2>
                <p>L'ensemble du contenu de ce site (textes, images, vidéos, etc.) est protégé par le droit d'auteur. Toute reproduction totale ou partielle est interdite sans autorisation préalable.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">Responsabilité</h2>
                <p>I-Tatitra met tout en œuvre pour offrir aux utilisateurs des informations précises et mises à jour. Cependant, des erreurs ou omissions peuvent survenir.</p>

                <h2 class="text-xl font-semibold text-gray-900 mt-8 mb-4">Données personnelles</h2>
                <p>Les informations recueillies font l'objet d'un traitement informatique destiné à la gestion de votre compte et à l'amélioration de nos services. Conformément à la loi, vous disposez d'un droit d'accès et de rectification aux informations vous concernant.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>