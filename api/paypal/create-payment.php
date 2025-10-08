<?php
/**
 * API PayPal - Créer un paiement
 * Endpoint pour créer un paiement PayPal
 */
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/paypal.php';

header('Content-Type: application/json');

// Vérifier l'authentification
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Lire les données
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

$planId = $input['plan_id'] ?? null;
$billingType = $input['billing_type'] ?? 'monthly';
$couponCode = $input['coupon_code'] ?? '';

if (!$planId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Plan requis']);
    exit();
}

try {
    $db = Database::getInstance();
    $paypalManager = new PayPalManager();
    
    // Récupérer le plan
    $sql = "SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1";
    $stmt = $db->query($sql, [$planId]);
    $plan = $stmt->fetch();
    
    if (!$plan) {
        throw new Exception('Plan non trouvé');
    }
    
    // Calculer le prix
    $price = $plan['price'];
    $originalPrice = $price;
    
    if ($billingType === 'yearly' && $price > 0) {
        $originalPrice = $price * 12;
        $price = $originalPrice * 0.8; // 20% de réduction
    }
    
    // Vérifier le coupon
    $couponDiscount = 0;
    $coupon = null;
    
    if (!empty($couponCode)) {
        $sql = "SELECT * FROM discount_coupons 
                WHERE code = ? AND is_active = 1 
                AND (valid_from IS NULL OR valid_from <= NOW())
                AND (valid_until IS NULL OR valid_until >= NOW())
                AND (max_uses IS NULL OR used_count < max_uses)";
        
        $stmt = $db->query($sql, [$couponCode]);
        $coupon = $stmt->fetch();
        
        if ($coupon) {
            $applicablePlans = json_decode($coupon['applicable_plans'], true) ?? [];
            if (empty($applicablePlans) || in_array($planId, $applicablePlans)) {
                if ($coupon['type'] === 'percentage') {
                    $couponDiscount = $price * ($coupon['value'] / 100);
                } else {
                    $couponDiscount = min($coupon['value'], $price);
                }
            }
        }
    }
    
    $finalPrice = max(0, $price - $couponDiscount);
    
    // Créer l'enregistrement de paiement
    $sql = "INSERT INTO payments (
        user_id, plan_id, amount, currency, status, payment_method, metadata, created_at
    ) VALUES (?, ?, ?, 'EUR', 'pending', 'paypal', ?, NOW())";
    
    $metadata = json_encode([
        'billing_type' => $billingType,
        'original_price' => $originalPrice,
        'coupon_code' => $couponCode,
        'coupon_discount' => $couponDiscount,
        'plan_name' => $plan['name']
    ]);
    
    $stmt = $db->query($sql, [$_SESSION['user_id'], $planId, $finalPrice, $metadata]);
    $paymentId = $db->lastInsertId();
    
    // Créer le paiement PayPal
    $paymentData = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'reference_id' => 'payment_' . $paymentId,
                'amount' => [
                    'currency_code' => 'EUR',
                    'value' => number_format($finalPrice, 2, '.', '')
                ],
                'description' => $plan['name'] . ' - ' . ($billingType === 'yearly' ? 'Annuel' : 'Mensuel'),
                'custom_id' => json_encode([
                    'payment_id' => $paymentId,
                    'user_id' => $_SESSION['user_id'],
                    'plan_id' => $planId
                ])
            ]
        ],
        'application_context' => [
            'return_url' => SITE_URL . '/payment-success.php?payment_id=' . $paymentId,
            'cancel_url' => SITE_URL . '/checkout.php?plan=' . $planId . '&billing=' . $billingType,
            'brand_name' => SITE_NAME,
            'locale' => 'fr-FR',
            'landing_page' => 'BILLING',
            'shipping_preference' => 'NO_SHIPPING',
            'user_action' => 'PAY_NOW'
        ]
    ];
    
    $paypalOrder = $paypalManager->createPayment($paymentData);
    
    if (!$paypalOrder) {
        throw new Exception('Erreur lors de la création du paiement PayPal');
    }
    
    // Mettre à jour l'enregistrement avec l'ID PayPal
    $sql = "UPDATE payments SET provider_payment_id = ? WHERE id = ?";
    $db->query($sql, [$paypalOrder['id'], $paymentId]);
    
    // Trouver l'URL d'approbation
    $approvalUrl = null;
    foreach ($paypalOrder['links'] as $link) {
        if ($link['rel'] === 'approve') {
            $approvalUrl = $link['href'];
            break;
        }
    }
    
    if (!$approvalUrl) {
        throw new Exception('URL d\'approbation PayPal non trouvée');
    }
    
    echo json_encode([
        'success' => true,
        'payment_id' => $paymentId,
        'paypal_order_id' => $paypalOrder['id'],
        'approval_url' => $approvalUrl
    ]);
    
} catch (Exception $e) {
    error_log("Erreur création paiement PayPal: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la création du paiement: ' . $e->getMessage()
    ]);
}
?>
