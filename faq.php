<?php
$pageTitle = 'FAQ - I-Tatitra';
$showNavigation = true;
require_once 'config/constants.php';
require_once 'config/session.php';

SessionManager::start();

include 'views/layouts/header.php';
?>

<div class="flex-1 bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow p-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-6">Foire aux questions</h1>

            <div class="space-y-6">
                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Comment puis-je m'inscrire à I-Tatitra ?</h3>
                    <p class="text-gray-600">Cliquez sur le bouton "S'inscrire" en haut à droite de la page d'accueil, puis remplissez le formulaire d'inscription avec vos informations personnelles.</p>
                </div>

                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Quels types de permis puis-je apprendre ?</h3>
                    <p class="text-gray-600">Actuellement, nous proposons des formations pour le permis B (voiture). D'autres types de permis seront bientôt disponibles.</p>
                </div>

                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Les examens blancs sont-ils illimités ?</h3>
                    <p class="text-gray-600">Avec un abonnement premium, vous avez accès à des examens blancs illimités. Le plan gratuit vous donne accès à un nombre limité d'examens par mois.</p>
                </div>

                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Puis-je suivre mes progrès ?</h3>
                    <p class="text-gray-600">Oui ! Votre tableau de bord personnel vous permet de suivre vos progrès, vos points d'expérience et vos statistiques détaillées.</p>
                </div>

                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Comment fonctionne le système de gamification ?</h3>
                    <p class="text-gray-600">Vous gagnez des points d'expérience (XP) en répondant correctement aux questions et en complétant des leçons. Ces points vous permettent de débloquer des badges et de progresser dans les niveaux.</p>
                </div>

                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Que faire si j'oublie mon mot de passe ?</h3>
                    <p class="text-gray-600">Sur la page de connexion, cliquez sur "Mot de passe oublié ?" et suivez les instructions pour réinitialiser votre mot de passe.</p>
                </div>

                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Puis-je utiliser I-Tatitra sur mobile ?</h3>
                    <p class="text-gray-600">Oui, notre plateforme est entièrement responsive et fonctionne parfaitement sur tous les appareils mobiles et tablettes.</p>
                </div>

                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Comment contacter le support technique ?</h3>
                    <p class="text-gray-600">Vous pouvez nous contacter via la page Contact ou envoyer un email à support@i-tatitra.com. Notre équipe vous répondra dans les plus brefs délais.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>