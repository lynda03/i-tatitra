<?php
session_start();
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/paypal.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$page_title = "Paiement Sécurisé";
$current_page = "checkout";

// Récupérer les paramètres
$plan_slug = $_GET['plan'] ?? '';
$billing_type = $_GET['billing'] ?? 'monthly';
$coupon_code = $_GET['coupon'] ?? '';

if (empty($plan_slug)) {
    header('Location: pricing.php');
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Récupérer le plan sélectionné
    $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1");
    $stmt->execute([$plan_slug]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        header('Location: pricing.php');
        exit();
    }
    
    $plan['features'] = json_decode($plan['features'], true) ?? [];
    
    // Calculer le prix selon le type de facturation
    $price = $plan['price'];
    $original_price = $price;
    $discount_percentage = 0;
    
    if ($billing_type === 'yearly' && $price > 0) {
        $original_price = $price * 12;
        $price = $original_price * 0.8; // 20% de réduction annuelle
        $discount_percentage = 20;
    }
    
    // Vérifier le coupon si fourni
    $coupon = null;
    $coupon_discount = 0;
    if (!empty($coupon_code)) {
        $stmt = $pdo->prepare("
            SELECT * FROM discount_coupons 
            WHERE code = ? 
            AND is_active = 1 
            AND (valid_from IS NULL OR valid_from <= NOW())
            AND (valid_until IS NULL OR valid_until >= NOW())
            AND (max_uses IS NULL OR used_count < max_uses)
        ");
        $stmt->execute([$coupon_code]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($coupon) {
            $applicable_plans = json_decode($coupon['applicable_plans'], true) ?? [];
            if (empty($applicable_plans) || in_array($plan['id'], $applicable_plans)) {
                if ($coupon['type'] === 'percentage') {
                    $coupon_discount = $price * ($coupon['value'] / 100);
                } else {
                    $coupon_discount = min($coupon['value'], $price);
                }
            }
        }
    }
    
    $final_price = max(0, $price - $coupon_discount);
    
    // Récupérer les informations utilisateur
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Erreur lors du chargement du plan.";
    header('Location: pricing.php');
    exit();
}

// Charger la configuration PayPal
$paypal_config = PayPalConfig::getInstance();
$paypal_client_id = $paypal_config->getClientId();

include 'views/layouts/header.php';
?>

<div class="min-h-screen bg-gray-50 py-12">
    <div class="max-w-6xl mx-auto px-4">
        
        <!-- Breadcrumb -->
        <nav class="mb-8">
            <ol class="flex items-center space-x-2 text-sm">
                <li><a href="pricing.php" class="text-indigo-600 hover:text-indigo-800">Tarifs</a></li>
                <li><span class="text-gray-400">/</span></li>
                <li class="text-gray-900 font-medium">Paiement</li>
            </ol>
        </nav>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Formulaire de paiement -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-2xl font-bold text-gray-900 mb-6">Informations de paiement</h2>
                    
                    <!-- Informations personnelles -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Informations de facturation</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Prénom</label>
                                <input type="text" id="billing-firstname" 
                                       value="<?php echo htmlspecialchars($user['firstname'] ?? ''); ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nom</label>
                                <input type="text" id="billing-lastname" 
                                       value="<?php echo htmlspecialchars($user['lastname'] ?? ''); ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" id="billing-email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                                <input type="tel" id="billing-phone" 
                                       placeholder="+33 6 12 34 56 78"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Adresse</label>
                                <input type="text" id="billing-address" 
                                       placeholder="123 Rue de la Paix"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Ville</label>
                                <input type="text" id="billing-city" 
                                       placeholder="Paris"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Code postal</label>
                                <input type="text" id="billing-postal" 
                                       placeholder="75001"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Pays</label>
                                <select id="billing-country" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                    <option value="FR">France</option>
                                    <option value="BE">Belgique</option>
                                    <option value="CH">Suisse</option>
                                    <option value="CA">Canada</option>
                                    <option value="MG">Madagascar</option>
                                    <option value="CI">Côte d'Ivoire</option>
                                    <option value="SN">Sénégal</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <!-- Méthode de paiement -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Méthode de paiement</h3>
                        
                        <!-- Tabs de méthode -->
                        <div class="flex space-x-4 mb-6">
                            <button id="card-tab" onclick="selectPaymentMethod('card')" 
                                    class="px-4 py-2 bg-indigo-600 text-white rounded-lg font-medium transition">
                                <i class="fas fa-credit-card mr-2"></i>Carte bancaire
                            </button>
                            <button id="paypal-tab" onclick="selectPaymentMethod('paypal')"
                                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg font-medium transition">
                                <i class="fab fa-paypal mr-2"></i>PayPal
                            </button>
                        </div>
                        
                        <!-- Formulaire carte -->
                        <div id="card-form">
                            <div id="card-element" class="p-4 border border-gray-300 rounded-lg">
                                <!-- Stripe Card Element sera injecté ici -->
                            </div>
                            <div id="card-errors" class="text-red-600 text-sm mt-2"></div>
                        </div>
                        
                        <!-- PayPal -->
                        <div id="paypal-form" class="hidden">
                            <div id="paypal-button-container" class="p-4 border border-gray-300 rounded-lg">
                                <!-- PayPal Button sera injecté ici -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- Conditions -->
                    <div class="mb-6">
                        <label class="flex items-start">
                            <input type="checkbox" id="terms-checkbox" class="mt-1 mr-3">
                            <span class="text-sm text-gray-600">
                                J'accepte les <a href="#" class="text-indigo-600 hover:underline">conditions générales de vente</a> 
                                et la <a href="#" class="text-indigo-600 hover:underline">politique de confidentialité</a>
                            </span>
                        </label>
                    </div>
                    
                    <!-- Bouton de paiement -->
                    <button id="submit-payment" class="w-full py-3 px-6 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg font-medium hover:from-indigo-700 hover:to-purple-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span id="payment-button-text">
                            <i class="fas fa-lock mr-2"></i>
                            Payer <?php echo number_format($final_price, 2, ',', ' '); ?>€
                            <?php echo $billing_type === 'yearly' ? '/ an' : '/ mois'; ?>
                        </span>
                        <span id="payment-spinner" class="hidden">
                            <i class="fas fa-spinner fa-spin mr-2"></i>
                            Traitement en cours...
                        </span>
                    </button>
                    
                    <!-- Sécurité -->
                    <div class="mt-6 flex items-center justify-center space-x-4 text-sm text-gray-600">
                        <div class="flex items-center">
                            <i class="fas fa-shield-alt mr-2"></i>
                            Paiement 100% sécurisé
                        </div>
                        <div class="flex items-center">
                            <i class="fab fa-stripe text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Résumé de commande -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Résumé de la commande</h3>
                    
                    <!-- Plan sélectionné -->
                    <div class="border-b pb-4 mb-4">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($plan['name']); ?></h4>
                                <p class="text-sm text-gray-600">
                                    Facturation <?php echo $billing_type === 'yearly' ? 'annuelle' : 'mensuelle'; ?>
                                </p>
                            </div>
                            <?php 
                            $icons = [
                                'free' => 'fa-gift text-gray-400',
                                'basic' => 'fa-user text-blue-500',
                                'premium' => 'fa-star text-indigo-600',
                                'enterprise' => 'fa-building text-purple-600'
                            ];
                            $icon = $icons[$plan['slug']] ?? 'fa-circle text-gray-400';
                            ?>
                            <i class="fas <?php echo $icon; ?> text-2xl"></i>
                        </div>
                        
                        <!-- Features principales -->
                        <ul class="mt-3 space-y-2">
                            <?php foreach (array_slice($plan['features'], 0, 4) as $feature): ?>
                            <li class="flex items-start text-sm text-gray-600">
                                <i class="fas fa-check text-green-500 mt-0.5 mr-2 flex-shrink-0"></i>
                                <?php echo htmlspecialchars($feature); ?>
                            </li>
                            <?php endforeach; ?>
                            <?php if (count($plan['features']) > 4): ?>
                            <li class="text-sm text-indigo-600">
                                + <?php echo count($plan['features']) - 4; ?> autres avantages
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    
                    <!-- Détails du prix -->
                    <div class="space-y-2 mb-4">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Sous-total</span>
                            <span class="text-gray-900">
                                <?php echo number_format($original_price, 2, ',', ' '); ?>€
                            </span>
                        </div>
                        
                        <?php if ($discount_percentage > 0): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-green-600">Réduction annuelle (-<?php echo $discount_percentage; ?>%)</span>
                            <span class="text-green-600">
                                -<?php echo number_format($original_price - $price, 2, ',', ' '); ?>€
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($coupon && $coupon_discount > 0): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-green-600">
                                Code promo (<?php echo htmlspecialchars($coupon_code); ?>)
                                <?php if ($coupon['type'] === 'percentage'): ?>
                                    -<?php echo $coupon['value']; ?>%
                                <?php endif; ?>
                            </span>
                            <span class="text-green-600">
                                -<?php echo number_format($coupon_discount, 2, ',', ' '); ?>€
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <div id="coupon-applied" class="hidden flex justify-between text-sm">
                            <span class="text-green-600">Code promo</span>
                            <span class="text-green-600" id="coupon-discount-amount"></span>
                        </div>
                    </div>
                    
                    <!-- Code promo -->
                    <?php if (!$coupon): ?>
                    <div class="mb-4">
                        <div class="flex">
                            <input type="text" id="coupon-input" 
                                   placeholder="Code promo"
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-l-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            <button onclick="applyCoupon()" 
                                    class="px-4 py-2 bg-gray-800 text-white rounded-r-lg hover:bg-gray-900 transition text-sm font-medium">
                                Appliquer
                            </button>
                        </div>
                        <div id="coupon-message" class="mt-2 text-sm"></div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Total -->
                    <div class="border-t pt-4">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-semibold text-gray-900">Total</span>
                            <div class="text-right">
                                <span class="text-2xl font-bold text-indigo-600" id="total-price">
                                    <?php echo number_format($final_price, 2, ',', ' '); ?>€
                                </span>
                                <p class="text-sm text-gray-600">
                                    <?php echo $billing_type === 'yearly' ? 'par an' : 'par mois'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Garantie -->
                    <div class="mt-6 p-3 bg-green-50 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mt-0.5 mr-3"></i>
                            <div>
                                <p class="text-sm font-medium text-green-900">Garantie 30 jours</p>
                                <p class="text-xs text-green-700 mt-1">Satisfait ou remboursé sans conditions</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Badges de confiance -->
                    <div class="mt-6 pt-4 border-t">
                        <div class="grid grid-cols-2 gap-3 text-center text-xs text-gray-600">
                            <div>
                                <i class="fas fa-lock text-lg mb-1"></i>
                                <p>SSL 256-bit</p>
                            </div>
                            <div>
                                <i class="fas fa-shield-alt text-lg mb-1"></i>
                                <p>Paiement sécurisé</p>
                            </div>
                            <div>
                                <i class="fas fa-undo text-lg mb-1"></i>
                                <p>Annulation facile</p>
                            </div>
                            <div>
                                <i class="fas fa-headset text-lg mb-1"></i>
                                <p>Support 24/7</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Scripts JavaScript -->
<script src="https://www.paypal.com/sdk/js?client-id=<?php echo $paypal_client_id; ?>&currency=EUR"></script>
<script>
// Configuration PayPal
const paypalClientId = '<?php echo $paypal_client_id; ?>';

// Style pour l'élément de carte
const cardStyle = {
    base: {
        color: '#32325d',
        fontFamily: '"Helvetica Neue", Helvetica, sans-serif',
        fontSmoothing: 'antialiased',
        fontSize: '16px',
        '::placeholder': {
            color: '#aab7c4'
        }
    },
    invalid: {
        color: '#fa755a',
        iconColor: '#fa755a'
    }
};

// Créer l'élément de carte
const cardElement = elements.create('card', {style: cardStyle});
cardElement.mount('#card-element');

// Gérer les erreurs en temps réel
cardElement.addEventListener('change', function(event) {
    const displayError = document.getElementById('card-errors');
    if (event.error) {
        displayError.textContent = event.error.message;
    } else {
        displayError.textContent = '';
    }
});

// Variables globales
let selectedPaymentMethod = 'card';
let finalPrice = <?php echo $final_price; ?>;
let currentCouponCode = '<?php echo $coupon_code; ?>';

// Changer de méthode de paiement
function selectPaymentMethod(method) {
    selectedPaymentMethod = method;
    
    // Mettre à jour les boutons
    document.querySelectorAll('.payment-tab').forEach(tab => {
        tab.classList.remove('bg-indigo-600', 'text-white');
        tab.classList.add('bg-gray-200', 'text-gray-700');
    });
    
    const activeTab = document.getElementById(method + '-tab');
    activeTab.classList.remove('bg-gray-200', 'text-gray-700');
    activeTab.classList.add('bg-indigo-600', 'text-white');
    
    // Afficher/cacher les formulaires
    document.getElementById('card-form').classList.toggle('hidden', method !== 'card');
    document.getElementById('paypal-form').classList.toggle('hidden', method !== 'paypal');
}

// Appliquer un code promo
async function applyCoupon() {
    const couponInput = document.getElementById('coupon-input');
    const messageDiv = document.getElementById('coupon-message');
    const couponCode = couponInput.value.trim();
    
    if (!couponCode) {
        messageDiv.innerHTML = '<span class="text-red-600">Veuillez entrer un code promo</span>';
        return;
    }
    
    messageDiv.innerHTML = '<span class="text-gray-600"><i class="fas fa-spinner fa-spin mr-2"></i>Vérification...</span>';
    
    try {
        const response = await fetch('api/validate-coupon.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                coupon_code: couponCode,
                plan_id: <?php echo $plan_id; ?>,
                billing_type: '<?php echo $billing_type; ?>',
                original_price: <?php echo $price; ?>
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentCouponCode = couponCode;
            const discount = data.discount;
            finalPrice = data.final_price;
            
            // Mettre à jour l'affichage
            messageDiv.innerHTML = '<span class="text-green-600"><i class="fas fa-check mr-2"></i>' + data.message + '</span>';
            
            // Mettre à jour le résumé
            document.getElementById('coupon-applied').classList.remove('hidden');
            document.getElementById('coupon-discount-amount').textContent = '-' + formatPrice(discount) + '€';
            document.getElementById('total-price').textContent = formatPrice(finalPrice) + '€';
            document.getElementById('payment-button-text').innerHTML = 
                '<i class="fas fa-lock mr-2"></i>Payer ' + formatPrice(finalPrice) + '€' +
                '<?php echo $billing_type === 'yearly' ? ' / an' : ' / mois'; ?>';
            
            // Cacher le formulaire de code promo
            couponInput.value = '';
            couponInput.parentElement.parentElement.style.display = 'none';
        } else {
            messageDiv.innerHTML = '<span class="text-red-600"><i class="fas fa-times mr-2"></i>' + data.message + '</span>';
        }
    } catch (error) {
        messageDiv.innerHTML = '<span class="text-red-600">Erreur lors de la vérification du code promo</span>';
    }
}

// Formater le prix
function formatPrice(price) {
    return price.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

// Soumettre le paiement
document.getElementById('submit-payment').addEventListener('click', async function(e) {
    e.preventDefault();
    
    // Vérifier les conditions
    const termsCheckbox = document.getElementById('terms-checkbox');
    if (!termsCheckbox.checked) {
        alert('Veuillez accepter les conditions générales de vente');
        return;
    }
    
    // Valider le formulaire
    const form = document.getElementById('checkout-form');
    if (!form.reportValidity()) {
        return;
    }
    
    // Désactiver le bouton et afficher le spinner
    const submitButton = e.target;
    submitButton.disabled = true;
    document.getElementById('payment-button-text').classList.add('hidden');
    document.getElementById('payment-spinner').classList.remove('hidden');
    
    if (selectedPaymentMethod === 'card') {
        // Traitement Stripe
        try {
            // Créer un payment method
            const {paymentMethod, error} = await stripe.createPaymentMethod({
                type: 'card',
                card: cardElement,
                billing_details: {
                    name: document.getElementById('first_name').value + ' ' + document.getElementById('last_name').value,
                    email: document.getElementById('email').value,
                    phone: document.getElementById('phone').value,
                    address: {
                        line1: document.getElementById('address').value,
                        city: document.getElementById('city').value,
                        postal_code: document.getElementById('postal_code').value,
                        country: document.getElementById('country').value
                    }
                }
            });
            
            if (error) {
                // Afficher l'erreur
                document.getElementById('card-errors').textContent = error.message;
                submitButton.disabled = false;
                document.getElementById('payment-button-text').classList.remove('hidden');
                document.getElementById('payment-spinner').classList.add('hidden');
                return;
            }
            
            // Envoyer au serveur
            const response = await fetch('api/process-payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    payment_method_id: paymentMethod.id,
                    plan_id: <?php echo $plan_id; ?>,
                    billing_type: '<?php echo $billing_type; ?>',
                    final_price: finalPrice,
                    coupon_code: currentCouponCode,
                    billing_details: {
                        first_name: document.getElementById('first_name').value,
                        last_name: document.getElementById('last_name').value,
                        email: document.getElementById('email').value,
                        phone: document.getElementById('phone').value,
                        address: document.getElementById('address').value,
                        city: document.getElementById('city').value,
                        postal_code: document.getElementById('postal_code').value,
                        country: document.getElementById('country').value
                    }
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Paiement réussi
                window.location.href = 'payment-success.php?session_id=' + result.session_id;
            } else if (result.requires_action) {
                // Authentification 3D Secure requise
                const {error} = await stripe.confirmCardPayment(result.client_secret);
                
                if (error) {
                    alert('Erreur lors de l\'authentification: ' + error.message);
                    submitButton.disabled = false;
                    document.getElementById('payment-button-text').classList.remove('hidden');
                    document.getElementById('payment-spinner').classList.add('hidden');
                } else {
                    // Authentification réussie
                    window.location.href = 'payment-success.php?session_id=' + result.session_id;
                }
            } else {
                // Erreur
                alert('Erreur: ' + result.message);
                submitButton.disabled = false;
                document.getElementById('payment-button-text').classList.remove('hidden');
                document.getElementById('payment-spinner').classList.add('hidden');
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('Une erreur est survenue lors du traitement du paiement');
            submitButton.disabled = false;
            document.getElementById('payment-button-text').classList.remove('hidden');
            document.getElementById('payment-spinner').classList.add('hidden');
        }
    } else if (selectedPaymentMethod === 'paypal') {
        // Redirection vers PayPal (à implémenter)
        alert('Le paiement PayPal sera bientôt disponible');
        submitButton.disabled = false;
        document.getElementById('payment-button-text').classList.remove('hidden');
        document.getElementById('payment-spinner').classList.add('hidden');
    }
});

// Auto-remplir le pays avec la France par défaut
document.addEventListener('DOMContentLoaded', function() {
    const countrySelect = document.getElementById('country');
    if (countrySelect && countrySelect.value === '') {
        countrySelect.value = 'FR';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
