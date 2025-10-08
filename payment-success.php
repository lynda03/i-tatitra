<?php
// Page de confirmation de paiement réussi
session_start();
require_once 'config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$session_id = $_GET['session_id'] ?? null;

// Vérifier que la session correspond
if (!$session_id || $session_id !== session_id()) {
    header('Location: dashboard.php');
    exit;
}

// Récupérer les détails de l'abonnement
try {
    $stmt = $conn->prepare("
        SELECT 
            us.*,
            sp.name as plan_name,
            sp.slug as plan_slug,
            sp.features,
            p.amount as payment_amount,
            p.created_at as payment_date
        FROM user_subscriptions us
        JOIN subscription_plans sp ON us.plan_id = sp.id
        LEFT JOIN payments p ON p.subscription_id = us.id
        WHERE us.user_id = ?
        ORDER BY us.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subscription) {
        header('Location: pricing.php');
        exit;
    }
    
    $features = json_decode($subscription['features'], true);
    
} catch (Exception $e) {
    error_log("Erreur lors de la récupération de l'abonnement : " . $e->getMessage());
    header('Location: dashboard.php');
    exit;
}

include 'includes/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-green-50 to-blue-50 py-12">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Animation de succès -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-24 h-24 bg-green-100 rounded-full mb-4 animate-pulse">
                <i class="fas fa-check-circle text-5xl text-green-600"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Paiement réussi !</h1>
            <p class="text-lg text-gray-600">Bienvenue dans le plan <?php echo htmlspecialchars($subscription['plan_name']); ?></p>
        </div>
        
        <!-- Carte de confirmation -->
        <div class="bg-white rounded-lg shadow-xl overflow-hidden">
            <!-- En-tête avec gradient -->
            <div class="bg-gradient-to-r from-green-600 to-blue-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="text-white">
                        <p class="text-sm opacity-90">Numéro de commande</p>
                        <p class="text-lg font-semibold">#<?php echo str_pad($subscription['id'], 8, '0', STR_PAD_LEFT); ?></p>
                    </div>
                    <div class="text-white text-right">
                        <p class="text-sm opacity-90">Date</p>
                        <p class="text-lg font-semibold">
                            <?php echo date('d/m/Y', strtotime($subscription['payment_date'])); ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Détails de l'abonnement -->
            <div class="p-6">
                <div class="mb-6 pb-6 border-b">
                    <h2 class="text-xl font-semibold text-gray-900 mb-4">Détails de votre abonnement</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Plan souscrit</p>
                            <p class="text-lg font-medium text-gray-900 flex items-center">
                                <?php 
                                $icons = [
                                    'basic' => 'fa-user text-blue-500',
                                    'premium' => 'fa-star text-indigo-600',
                                    'enterprise' => 'fa-building text-purple-600'
                                ];
                                $icon = $icons[$subscription['plan_slug']] ?? 'fa-circle text-gray-400';
                                ?>
                                <i class="fas <?php echo $icon; ?> mr-2"></i>
                                <?php echo htmlspecialchars($subscription['plan_name']); ?>
                            </p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Montant payé</p>
                            <p class="text-lg font-medium text-gray-900">
                                <?php echo number_format($subscription['payment_amount'], 2, ',', ' '); ?>€
                            </p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Statut</p>
                            <p class="text-lg font-medium">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Actif
                                </span>
                            </p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-600">Prochaine facturation</p>
                            <p class="text-lg font-medium text-gray-900">
                                <?php echo date('d/m/Y', strtotime($subscription['current_period_end'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Fonctionnalités incluses -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-3">Fonctionnalités incluses</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <?php foreach ($features as $feature): ?>
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-500 mt-0.5 mr-2"></i>
                            <span class="text-gray-700"><?php echo htmlspecialchars($feature); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Email de confirmation -->
                <div class="bg-blue-50 rounded-lg p-4 mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-envelope text-blue-600 mt-1 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-blue-900">Email de confirmation envoyé</p>
                            <p class="text-sm text-blue-700 mt-1">
                                Un email de confirmation avec votre facture a été envoyé à 
                                <strong><?php echo htmlspecialchars($_SESSION['user_email']); ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="dashboard.php" 
                       class="flex-1 text-center px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg font-medium hover:from-indigo-700 hover:to-purple-700 transition">
                        <i class="fas fa-home mr-2"></i>
                        Accéder au tableau de bord
                    </a>
                    
                    <a href="my-subscription.php" 
                       class="flex-1 text-center px-6 py-3 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition">
                        <i class="fas fa-cog mr-2"></i>
                        Gérer mon abonnement
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Prochaines étapes -->
        <div class="mt-8 bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-rocket text-indigo-600 mr-2"></i>
                Prochaines étapes
            </h3>
            
            <div class="space-y-3">
                <div class="flex items-start">
                    <span class="flex-shrink-0 w-8 h-8 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-sm font-semibold">
                        1
                    </span>
                    <div class="ml-3">
                        <p class="font-medium text-gray-900">Explorez vos nouvelles fonctionnalités</p>
                        <p class="text-sm text-gray-600 mt-1">
                            Découvrez toutes les fonctionnalités premium maintenant disponibles dans votre compte.
                        </p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <span class="flex-shrink-0 w-8 h-8 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-sm font-semibold">
                        2
                    </span>
                    <div class="ml-3">
                        <p class="font-medium text-gray-900">Commencez votre apprentissage</p>
                        <p class="text-sm text-gray-600 mt-1">
                            Accédez à tous les cours et contenus premium de la plateforme.
                        </p>
                    </div>
                </div>
                
                <div class="flex items-start">
                    <span class="flex-shrink-0 w-8 h-8 bg-indigo-100 text-indigo-600 rounded-full flex items-center justify-center text-sm font-semibold">
                        3
                    </span>
                    <div class="ml-3">
                        <p class="font-medium text-gray-900">Besoin d'aide ?</p>
                        <p class="text-sm text-gray-600 mt-1">
                            Notre équipe support est disponible 24/7 pour répondre à toutes vos questions.
                            <a href="support.php" class="text-indigo-600 hover:underline ml-1">Contactez-nous</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- FAQ rapide -->
        <div class="mt-8 text-center text-sm text-gray-600">
            <p class="mb-2">Questions fréquentes :</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="#" class="text-indigo-600 hover:underline">Comment annuler ?</a>
                <span>•</span>
                <a href="#" class="text-indigo-600 hover:underline">Modifier mon plan</a>
                <span>•</span>
                <a href="#" class="text-indigo-600 hover:underline">Télécharger ma facture</a>
            </div>
        </div>
    </div>
</div>

<!-- Script pour l'animation -->
<script>
// Animation de confettis (optionnel)
document.addEventListener('DOMContentLoaded', function() {
    // Afficher une notification de succès
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Félicitations !',
            text: 'Votre abonnement a été activé avec succès.',
            confirmButtonText: 'Super !',
            confirmButtonColor: '#4F46E5'
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
