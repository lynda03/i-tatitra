<?php
// Page de gestion de l'abonnement utilisateur
session_start();
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$db = Database::getInstance();

$pageTitle = 'Mon abonnement - I-Tatitra';
$showNavigation = true;

// Récupérer les informations d'abonnement
try {
    // Abonnement actuel
    $stmt = $db->query("
        SELECT 
            us.*,
            sp.name as plan_name,
            sp.slug as plan_slug,
            sp.features,
            sp.price_monthly,
            sp.price_yearly
        FROM user_subscriptions us
        JOIN subscription_plans sp ON us.plan_id = sp.id
        WHERE us.user_id = ?
        AND us.status = 'active'
    ", [$user_id]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Historique des paiements
    $stmt = $db->query("
        SELECT 
            p.*,
            sp.name as plan_name
        FROM payments p
        JOIN user_subscriptions us ON p.subscription_id = us.id
        JOIN subscription_plans sp ON us.plan_id = sp.id
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC
        LIMIT 10
    ", [$user_id]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Plans disponibles pour upgrade
    $stmt = $db->query("
        SELECT * FROM subscription_plans 
        WHERE is_active = 1 
        AND slug != 'free'
        ORDER BY price_monthly ASC
    ");
    $available_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Erreur : " . $e->getMessage());
}

include 'views/layouts/header.php';
?>

<div class="bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- En-tête -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Mon abonnement</h1>
            <p class="text-gray-600 mt-2">Gérez votre abonnement et vos informations de facturation</p>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Colonne principale -->
            <div class="lg:col-span-2 space-y-6">
                
                <?php if ($subscription): ?>
                <!-- Abonnement actuel -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
                        <h2 class="text-xl font-semibold text-white">Abonnement actuel</h2>
                    </div>
                    
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-6">
                            <div>
                                <div class="flex items-center mb-2">
                                    <?php 
                                    $icons = [
                                        'basic' => 'fa-user text-blue-500',
                                        'premium' => 'fa-star text-indigo-600',
                                        'enterprise' => 'fa-building text-purple-600'
                                    ];
                                    $icon = $icons[$subscription['plan_slug']] ?? 'fa-circle text-gray-400';
                                    ?>
                                    <i class="fas <?php echo $icon; ?> text-2xl mr-3"></i>
                                    <h3 class="text-2xl font-bold text-gray-900">
                                        <?php echo htmlspecialchars($subscription['plan_name']); ?>
                                    </h3>
                                </div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Actif
                                </span>
                            </div>
                            
                            <div class="text-right">
                                <p class="text-sm text-gray-600">Prochaine facturation</p>
                                <p class="text-lg font-semibold text-gray-900">
                                    <?php echo date('d/m/Y', strtotime($subscription['current_period_end'])); ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Fonctionnalités -->
                        <div class="mb-6">
                            <h4 class="font-medium text-gray-900 mb-3">Fonctionnalités incluses :</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                <?php 
                                $features = json_decode($subscription['features'], true);
                                foreach ($features as $feature): 
                                ?>
                                <div class="flex items-start text-sm">
                                    <i class="fas fa-check text-green-500 mt-0.5 mr-2"></i>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($feature); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="flex flex-wrap gap-3">
                            <button onclick="showUpgradeModal()" 
                                    class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                                <i class="fas fa-arrow-up mr-2"></i>
                                Changer de plan
                            </button>
                            <button onclick="showCancelModal()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                                <i class="fas fa-pause mr-2"></i>
                                Suspendre l'abonnement
                            </button>
                            <button onclick="showBillingModal()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                                <i class="fas fa-credit-card mr-2"></i>
                                Méthode de paiement
                            </button>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Pas d'abonnement -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="text-center py-8">
                        <i class="fas fa-user-slash text-5xl text-gray-400 mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">Aucun abonnement actif</h3>
                        <p class="text-gray-600 mb-6">
                            Vous utilisez actuellement le plan gratuit. Passez à un plan premium pour débloquer toutes les fonctionnalités.
                        </p>
                        <a href="pricing.php" 
                           class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg font-medium hover:from-indigo-700 hover:to-purple-700 transition">
                            <i class="fas fa-rocket mr-2"></i>
                            Voir les plans disponibles
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Historique des paiements -->
                <div class="bg-white rounded-lg shadow-md">
                    <div class="px-6 py-4 border-b">
                        <h2 class="text-xl font-semibold text-gray-900">Historique des paiements</h2>
                    </div>
                    
                    <div class="p-6">
                        <?php if ($payments && count($payments) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <th class="pb-3">Date</th>
                                        <th class="pb-3">Description</th>
                                        <th class="pb-3">Montant</th>
                                        <th class="pb-3">Statut</th>
                                        <th class="pb-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td class="py-3 text-sm text-gray-900">
                                            <?php echo date('d/m/Y', strtotime($payment['created_at'])); ?>
                                        </td>
                                        <td class="py-3 text-sm text-gray-900">
                                            <?php echo htmlspecialchars($payment['plan_name']); ?>
                                        </td>
                                        <td class="py-3 text-sm font-medium text-gray-900">
                                            <?php echo number_format($payment['amount'], 2, ',', ' '); ?>€
                                        </td>
                                        <td class="py-3">
                                            <?php if ($payment['status'] === 'completed'): ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Payé
                                            </span>
                                            <?php elseif ($payment['status'] === 'pending'): ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                En attente
                                            </span>
                                            <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                Échoué
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3">
                                            <button onclick="downloadInvoice(<?php echo $payment['id']; ?>)" 
                                                    class="text-indigo-600 hover:text-indigo-800 text-sm">
                                                <i class="fas fa-download mr-1"></i>
                                                Facture
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-gray-600 text-center py-4">Aucun paiement effectué</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Colonne latérale -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Informations de facturation -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Informations de facturation</h3>
                    
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm text-gray-600">Nom</p>
                            <p class="font-medium text-gray-900">
                                <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Non renseigné'); ?>
                            </p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Email</p>
                            <p class="font-medium text-gray-900">
                                <?php echo htmlspecialchars($_SESSION['user_email']); ?>
                            </p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Méthode de paiement</p>
                            <p class="font-medium text-gray-900">
                                <i class="fas fa-credit-card mr-2"></i>
                                •••• •••• •••• 4242
                            </p>
                        </div>
                    </div>
                    
                    <button onclick="editBillingInfo()" 
                            class="w-full mt-4 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm">
                        <i class="fas fa-edit mr-2"></i>
                        Modifier les informations
                    </button>
                </div>
                
                <!-- Support -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Besoin d'aide ?</h3>
                    
                    <div class="space-y-3">
                        <a href="#" class="flex items-center text-gray-700 hover:text-indigo-600 transition">
                            <i class="fas fa-question-circle mr-3"></i>
                            Centre d'aide
                        </a>
                        <a href="#" class="flex items-center text-gray-700 hover:text-indigo-600 transition">
                            <i class="fas fa-file-alt mr-3"></i>
                            Conditions d'utilisation
                        </a>
                        <a href="#" class="flex items-center text-gray-700 hover:text-indigo-600 transition">
                            <i class="fas fa-shield-alt mr-3"></i>
                            Politique de confidentialité
                        </a>
                        <a href="support.php" class="flex items-center text-gray-700 hover:text-indigo-600 transition">
                            <i class="fas fa-headset mr-3"></i>
                            Contacter le support
                        </a>
                    </div>
                </div>
                
                <!-- FAQ rapide -->
                <div class="bg-blue-50 rounded-lg p-4">
                    <h4 class="font-medium text-blue-900 mb-2">
                        <i class="fas fa-info-circle mr-2"></i>
                        Bon à savoir
                    </h4>
                    <ul class="text-sm text-blue-800 space-y-1">
                        <li>• Vous pouvez changer de plan à tout moment</li>
                        <li>• Annulation possible sans frais</li>
                        <li>• Garantie satisfait ou remboursé 30 jours</li>
                        <li>• Factures disponibles en téléchargement</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script>
function showUpgradeModal() {
    // Implémenter la modal de changement de plan
    alert('Fonctionnalité de changement de plan à venir');
}

function showCancelModal() {
    // Implémenter la modal d'annulation
    if (confirm('Êtes-vous sûr de vouloir suspendre votre abonnement ?')) {
        // Traiter l'annulation
        alert('Fonctionnalité de suspension à venir');
    }
}

function showBillingModal() {
    // Implémenter la modal de méthode de paiement
    alert('Gestion des méthodes de paiement à venir');
}

function editBillingInfo() {
    // Implémenter l'édition des informations de facturation
    alert('Édition des informations de facturation à venir');
}

function downloadInvoice(paymentId) {
    // Télécharger la facture
    window.location.href = 'api/download-invoice.php?payment_id=' + paymentId;
}
</script>

<?php include 'views/layouts/footer.php'; ?>
