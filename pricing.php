<?php
/**
 * Page des tarifs - I-Tatitra
 * Affichage des plans d'abonnement
 */

session_start();
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'utils/Security.php';

// Note: pricing.php ne nécessite pas forcément d'être connecté
$pageTitle = 'Tarifs - I-Tatitra';
$showNavigation = true;

$page_title = "Tarifs et Abonnements";
$current_page = "pricing";

// Plans tarifaires en dur (en attendant la base de données)
$plans = [
    [
        'id' => 1,
        'name' => 'Gratuit',
        'slug' => 'free',
        'price' => 0,
        'billing_cycle' => 'month',
        'description' => 'Parfait pour commencer',
        'features' => [
            'Accès aux cours de base',
            '5 examens par mois',
            'Support par email',
            'Progression sauvegardée'
        ],
        'is_popular' => false
    ],
    [
        'id' => 2,
        'name' => 'Premium',
        'slug' => 'premium',
        'price' => 19.99,
        'billing_cycle' => 'month',
        'description' => 'Pour les apprenants sérieux',
        'features' => [
            'Accès à tous les cours',
            'Examens illimités',
            'Support prioritaire 24/7',
            'Certificats de réussite',
            'Suivi de progression avancé',
            'Mode hors ligne'
        ],
        'is_popular' => true
    ],
    [
        'id' => 3,
        'name' => 'Pro',
        'slug' => 'pro',
        'price' => 39.99,
        'billing_cycle' => 'month',
        'description' => 'Pour les professionnels',
        'features' => [
            'Tout du plan Premium',
            'Sessions de coaching 1-to-1',
            'Matériel pédagogique avancé',
            'Statistiques détaillées',
            'API d\'intégration',
            'Formation personnalisée'
        ],
        'is_popular' => false
    ]
];

$current_subscription = null;
?>

<?php include 'views/layouts/header.php'; ?>

<div class="bg-gradient-to-br from-indigo-50 via-white to-purple-50">
    <!-- Hero Section -->
    <div class="pt-20 pb-16 px-4">
        <div class="max-w-7xl mx-auto text-center">
            <h1 class="text-5xl font-bold text-gray-900 mb-4">
                Choisissez votre plan d'apprentissage
            </h1>
            <p class="text-xl text-gray-600 mb-8">
                Débloquez tout votre potentiel avec nos plans flexibles et abordables
            </p>

            <?php if ($current_subscription): ?>
            <div class="inline-flex items-center px-4 py-2 bg-green-100 text-green-800 rounded-full mb-8">
                <i class="fas fa-check-circle mr-2"></i>
                Vous êtes actuellement abonné au <strong class="ml-1"><?php echo Security::escapeOutput($current_subscription['plan_name']); ?></strong>
            </div>
            <?php endif; ?>

            <!-- Toggle Mensuel/Annuel -->
            <div class="inline-flex items-center bg-gray-100 rounded-lg p-1">
                <button id="monthly-btn" class="px-6 py-2 rounded-md bg-white shadow-sm font-medium text-gray-900 transition">
                    Mensuel
                </button>
                <button id="yearly-btn" class="px-6 py-2 rounded-md font-medium text-gray-600 transition">
                    Annuel <span class="text-green-600 text-sm ml-1">-20%</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Plans Grid -->
    <div class="max-w-7xl mx-auto px-4 pb-20">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php foreach ($plans as $index => $plan): ?>
            <div class="relative bg-white rounded-2xl shadow-xl overflow-hidden transform hover:scale-105 transition duration-300
                        <?php echo $plan['slug'] === 'premium' ? 'ring-4 ring-indigo-600' : ''; ?>">

                <?php if ($plan['slug'] === 'premium'): ?>
                <div class="absolute top-0 right-0 bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-4 py-1 rounded-bl-lg">
                    <span class="text-xs font-bold">POPULAIRE</span>
                </div>
                <?php endif; ?>

                <div class="p-8">
                    <!-- Plan Name & Icon -->
                    <div class="text-center mb-6">
                        <?php
                        $icons = [
                            'free' => 'fa-gift text-gray-400',
                            'basic' => 'fa-user text-blue-500',
                            'premium' => 'fa-star text-indigo-600',
                            'enterprise' => 'fa-building text-purple-600'
                        ];
                        $icon = $icons[$plan['slug']] ?? 'fa-circle text-gray-400';
                        ?>
                        <i class="fas <?php echo $icon; ?> text-5xl mb-4"></i>
                        <h3 class="text-2xl font-bold text-gray-900"><?php echo Security::escapeOutput($plan['name']); ?></h3>
                        <p class="text-gray-600 mt-2"><?php echo Security::escapeOutput($plan['description'] ?? ''); ?></p>
                    </div>

                    <!-- Price -->
                    <div class="text-center mb-6">
                        <div class="flex items-end justify-center">
                            <span class="text-5xl font-bold text-gray-900 monthly-price">
                                <?php echo $plan['price'] == 0 ? 'Gratuit' : number_format($plan['price'], 2, ',', ' ') . '€'; ?>
                            </span>
                            <span class="text-5xl font-bold text-gray-900 yearly-price hidden">
                                <?php echo $plan['price'] == 0 ? 'Gratuit' : number_format($plan['price'] * 0.8, 2, ',', ' ') . '€'; ?>
                            </span>
                            <?php if ($plan['price'] > 0): ?>
                            <span class="text-gray-600 ml-2 mb-2">/mois</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($plan['price'] > 0): ?>
                        <p class="text-sm text-gray-500 mt-2 yearly-saving hidden">
                            Économisez <?php echo number_format($plan['price'] * 12 * 0.2, 2, ',', ' '); ?>€ par an
                        </p>
                        <?php endif; ?>
                    </div>

                    <!-- Features -->
                    <ul class="space-y-3 mb-8">
                        <?php foreach ($plan['features'] as $feature): ?>
                        <li class="flex items-start">
                            <i class="fas fa-check text-green-500 mt-1 mr-3 flex-shrink-0"></i>
                            <span class="text-gray-700"><?php echo Security::escapeOutput($feature); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>

                    <!-- CTA Button -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($current_subscription && $current_subscription['plan_slug'] === $plan['slug']): ?>
                        <button class="w-full py-3 px-6 bg-gray-100 text-gray-600 rounded-lg font-medium cursor-not-allowed" disabled>
                            Plan actuel
                        </button>
                        <?php else: ?>
                        <button onclick="selectPlan('<?php echo $plan['slug']; ?>')"
                                class="w-full py-3 px-6 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg font-medium hover:from-indigo-700 hover:to-purple-700 transition">
                            <?php echo $plan['price'] == 0 ? 'Commencer gratuitement' : 'Choisir ce plan'; ?>
                        </button>
                        <?php endif; ?>
                    <?php else: ?>
                    <a href="login.php?redirect=pricing"
                       class="block w-full py-3 px-6 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg font-medium text-center hover:from-indigo-700 hover:to-purple-700 transition">
                        Se connecter pour s'abonner
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="bg-white py-20">
        <div class="max-w-4xl mx-auto px-4">
            <h2 class="text-3xl font-bold text-center text-gray-900 mb-12">Questions Fréquentes</h2>

            <div class="space-y-6">
                <div class="faq-item">
                    <button class="w-full text-left flex justify-between items-center p-6 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <span class="font-semibold text-gray-900">Puis-je changer de plan à tout moment ?</span>
                        <i class="fas fa-chevron-down text-gray-600"></i>
                    </button>
                    <div class="faq-answer hidden p-6 text-gray-700">
                        Oui, vous pouvez upgrader ou downgrader votre plan à tout moment. Les changements prennent effet immédiatement et sont calculés au prorata.
                    </div>
                </div>

                <div class="faq-item">
                    <button class="w-full text-left flex justify-between items-center p-6 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <span class="font-semibold text-gray-900">Y a-t-il une période d'essai ?</span>
                        <i class="fas fa-chevron-down text-gray-600"></i>
                    </button>
                    <div class="faq-answer hidden p-6 text-gray-700">
                        Oui, tous les plans payants incluent une période d'essai de 7 jours. Aucune carte de crédit n'est requise pour commencer.
                    </div>
                </div>

                <div class="faq-item">
                    <button class="w-full text-left flex justify-between items-center p-6 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <span class="font-semibold text-gray-900">Comment puis-je annuler mon abonnement ?</span>
                        <i class="fas fa-chevron-down text-gray-600"></i>
                    </button>
                    <div class="faq-answer hidden p-6 text-gray-700">
                        Vous pouvez annuler votre abonnement à tout moment depuis votre tableau de bord. Vous conserverez l'accès jusqu'à la fin de votre période de facturation actuelle.
                    </div>
                </div>

                <div class="faq-item">
                    <button class="w-full text-left flex justify-between items-center p-6 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <span class="font-semibold text-gray-900">Quels moyens de paiement acceptez-vous ?</span>
                        <i class="fas fa-chevron-down text-gray-600"></i>
                    </button>
                    <div class="faq-answer hidden p-6 text-gray-700">
                        Nous acceptons toutes les principales cartes de crédit (Visa, Mastercard, American Express) ainsi que PayPal et les virements bancaires pour les plans Entreprise.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Trust Badges -->
    <div class="py-12 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex flex-wrap justify-center items-center gap-8">
                <div class="flex items-center text-gray-600">
                    <i class="fas fa-shield-alt text-2xl mr-3"></i>
                    <span>Paiements sécurisés</span>
                </div>
                <div class="flex items-center text-gray-600">
                    <i class="fas fa-lock text-2xl mr-3"></i>
                    <span>SSL 256-bit</span>
                </div>
                <div class="flex items-center text-gray-600">
                    <i class="fab fa-stripe text-3xl mr-3"></i>
                    <span>Powered by Stripe</span>
                </div>
                <div class="flex items-center text-gray-600">
                    <i class="fas fa-undo text-2xl mr-3"></i>
                    <span>Garantie 30 jours</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle Mensuel/Annuel
document.getElementById('monthly-btn').addEventListener('click', function() {
    this.classList.add('bg-white', 'shadow-sm', 'text-gray-900');
    this.classList.remove('text-gray-600');
    document.getElementById('yearly-btn').classList.remove('bg-white', 'shadow-sm', 'text-gray-900');
    document.getElementById('yearly-btn').classList.add('text-gray-600');

    document.querySelectorAll('.monthly-price').forEach(el => el.classList.remove('hidden'));
    document.querySelectorAll('.yearly-price').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.yearly-saving').forEach(el => el.classList.add('hidden'));
});

document.getElementById('yearly-btn').addEventListener('click', function() {
    this.classList.add('bg-white', 'shadow-sm', 'text-gray-900');
    this.classList.remove('text-gray-600');
    document.getElementById('monthly-btn').classList.remove('bg-white', 'shadow-sm', 'text-gray-900');
    document.getElementById('monthly-btn').classList.add('text-gray-600');

    document.querySelectorAll('.monthly-price').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.yearly-price').forEach(el => el.classList.remove('hidden'));
    document.querySelectorAll('.yearly-saving').forEach(el => el.classList.remove('hidden'));
});

// FAQ Accordion
document.querySelectorAll('.faq-item button').forEach(button => {
    button.addEventListener('click', function() {
        const answer = this.nextElementSibling;
        const icon = this.querySelector('i');

        if (answer.classList.contains('hidden')) {
            answer.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            answer.classList.add('hidden');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    });
});

// Select Plan
function selectPlan(planSlug) {
    const isYearly = !document.querySelector('.yearly-price').classList.contains('hidden');
    window.location.href = `checkout.php?plan=${planSlug}&billing=${isYearly ? 'yearly' : 'monthly'}`;
}
</script>

<?php include 'views/layouts/footer.php'; ?>