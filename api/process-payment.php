<?php
// API de traitement des paiements Stripe
session_start();
require_once '../config/database.php';
require_once '../config/stripe.php';
require_once '../vendor/autoload.php'; // Stripe PHP SDK

// Headers pour l'API
header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Récupérer les données POST
$input = json_decode(file_get_contents('php://input'), true);

// Valider les données requises
if (!isset($input['payment_method_id']) || !isset($input['plan_id']) || 
    !isset($input['billing_type']) || !isset($input['final_price'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$user_id = $_SESSION['user_id'];
$payment_method_id = $input['payment_method_id'];
$plan_id = intval($input['plan_id']);
$billing_type = $input['billing_type'];
$final_price = floatval($input['final_price']);
$coupon_code = $input['coupon_code'] ?? null;
$billing_details = $input['billing_details'] ?? [];

try {
    // Récupérer le plan
    $stmt = $conn->prepare("SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        throw new Exception('Plan invalide');
    }
    
    // Calculer le prix correct
    $base_price = $billing_type === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly'];
    $calculated_price = $base_price;
    
    // Appliquer le coupon si présent
    $coupon_id = null;
    if ($coupon_code) {
        $stmt = $conn->prepare("
            SELECT * FROM coupons 
            WHERE code = ? 
            AND is_active = 1 
            AND (valid_from IS NULL OR valid_from <= NOW())
            AND (valid_until IS NULL OR valid_until >= NOW())
            AND (max_uses IS NULL OR uses_count < max_uses)
        ");
        $stmt->execute([$coupon_code]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($coupon) {
            $coupon_id = $coupon['id'];
            
            // Calculer la réduction
            if ($coupon['discount_type'] === 'percentage') {
                $discount = $base_price * ($coupon['discount_value'] / 100);
            } else {
                $discount = $coupon['discount_value'];
            }
            
            $calculated_price = max(0, $base_price - $discount);
        }
    }
    
    // Vérifier que le prix correspond
    if (abs($calculated_price - $final_price) > 0.01) {
        throw new Exception('Prix incorrect');
    }
    
    // Configurer Stripe
    \Stripe\Stripe::setApiKey($stripe_config['mode'] === 'live' ? 
        $stripe_config['live_secret_key'] : 
        $stripe_config['test_secret_key']);
    
    // Récupérer ou créer le client Stripe
    $stmt = $conn->prepare("SELECT stripe_customer_id FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user['stripe_customer_id']) {
        $stripe_customer_id = $user['stripe_customer_id'];
    } else {
        // Créer un nouveau client Stripe
        $customer = \Stripe\Customer::create([
            'email' => $billing_details['email'] ?? $_SESSION['user_email'],
            'name' => ($billing_details['first_name'] ?? '') . ' ' . ($billing_details['last_name'] ?? ''),
            'phone' => $billing_details['phone'] ?? null,
            'address' => [
                'line1' => $billing_details['address'] ?? null,
                'city' => $billing_details['city'] ?? null,
                'postal_code' => $billing_details['postal_code'] ?? null,
                'country' => $billing_details['country'] ?? 'FR'
            ],
            'metadata' => [
                'user_id' => $user_id
            ]
        ]);
        
        $stripe_customer_id = $customer->id;
        
        // Sauvegarder l'ID du client Stripe
        $stmt = $conn->prepare("UPDATE utilisateurs SET stripe_customer_id = ? WHERE id = ?");
        $stmt->execute([$stripe_customer_id, $user_id]);
    }
    
    // Attacher la méthode de paiement au client
    $payment_method = \Stripe\PaymentMethod::retrieve($payment_method_id);
    $payment_method->attach(['customer' => $stripe_customer_id]);
    
    // Créer l'intention de paiement
    $payment_intent = \Stripe\PaymentIntent::create([
        'amount' => intval($final_price * 100), // Montant en centimes
        'currency' => 'eur',
        'customer' => $stripe_customer_id,
        'payment_method' => $payment_method_id,
        'description' => 'Abonnement ' . $plan['name'] . ' - ' . ucfirst($billing_type),
        'metadata' => [
            'user_id' => $user_id,
            'plan_id' => $plan_id,
            'billing_type' => $billing_type,
            'coupon_code' => $coupon_code
        ],
        'confirm' => true,
        'return_url' => 'https://localhost/I-Tatitra/payment-success.php'
    ]);
    
    // Démarrer une transaction
    $conn->beginTransaction();
    
    // Créer ou mettre à jour l'abonnement
    $end_date = $billing_type === 'yearly' ? 
        date('Y-m-d H:i:s', strtotime('+1 year')) : 
        date('Y-m-d H:i:s', strtotime('+1 month'));
    
    // Vérifier si l'utilisateur a déjà un abonnement
    $stmt = $conn->prepare("SELECT id FROM user_subscriptions WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $existing_subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_subscription) {
        // Mettre à jour l'abonnement existant
        $stmt = $conn->prepare("
            UPDATE user_subscriptions 
            SET plan_id = ?, 
                status = 'active',
                stripe_subscription_id = ?,
                current_period_start = NOW(),
                current_period_end = ?,
                updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->execute([$plan_id, $payment_intent->id, $end_date, $user_id]);
        $subscription_id = $existing_subscription['id'];
    } else {
        // Créer un nouvel abonnement
        $stmt = $conn->prepare("
            INSERT INTO user_subscriptions 
            (user_id, plan_id, status, stripe_subscription_id, current_period_start, current_period_end) 
            VALUES (?, ?, 'active', ?, NOW(), ?)
        ");
        $stmt->execute([$user_id, $plan_id, $payment_intent->id, $end_date]);
        $subscription_id = $conn->lastInsertId();
    }
    
    // Enregistrer le paiement
    $stmt = $conn->prepare("
        INSERT INTO payments 
        (user_id, subscription_id, amount, currency, payment_method, stripe_payment_intent_id, status, coupon_id) 
        VALUES (?, ?, ?, 'EUR', 'card', ?, ?, ?)
    ");
    $stmt->execute([
        $user_id, 
        $subscription_id, 
        $final_price, 
        $payment_intent->id,
        $payment_intent->status === 'succeeded' ? 'completed' : 'pending',
        $coupon_id
    ]);
    
    // Si un coupon a été utilisé, incrémenter le compteur
    if ($coupon_id) {
        $stmt = $conn->prepare("
            UPDATE coupons 
            SET uses_count = uses_count + 1 
            WHERE id = ?
        ");
        $stmt->execute([$coupon_id]);
        
        // Enregistrer l'utilisation du coupon
        $stmt = $conn->prepare("
            INSERT INTO coupon_uses (coupon_id, user_id, used_at) 
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$coupon_id, $user_id]);
    }
    
    // Sauvegarder les informations de facturation
    $stmt = $conn->prepare("
        UPDATE utilisateurs 
        SET phone = COALESCE(?, phone),
            address = COALESCE(?, address),
            city = COALESCE(?, city),
            postal_code = COALESCE(?, postal_code),
            country = COALESCE(?, country)
        WHERE id = ?
    ");
    $stmt->execute([
        $billing_details['phone'] ?? null,
        $billing_details['address'] ?? null,
        $billing_details['city'] ?? null,
        $billing_details['postal_code'] ?? null,
        $billing_details['country'] ?? null,
        $user_id
    ]);
    
    // Valider la transaction
    $conn->commit();
    
    // Vérifier si une action supplémentaire est requise (3D Secure)
    if ($payment_intent->status === 'requires_action' && 
        $payment_intent->next_action->type === 'use_stripe_sdk') {
        echo json_encode([
            'success' => false,
            'requires_action' => true,
            'client_secret' => $payment_intent->client_secret,
            'session_id' => session_id()
        ]);
    } else if ($payment_intent->status === 'succeeded') {
        // Paiement réussi - Envoyer l'email de confirmation
        require_once '../includes/email_helper.php';
        
        // Récupérer l'ID du dernier paiement pour l'inclure dans l'email
        $stmt = $conn->prepare("SELECT id FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user_id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($payment) {
            EmailHelper::sendPaymentConfirmation($user_id, $payment['id']);
        }
        
        echo json_encode([
            'success' => true,
            'session_id' => session_id(),
            'subscription_id' => $subscription_id
        ]);
    } else {
        // Statut inattendu
        throw new Exception('Statut de paiement inattendu: ' . $payment_intent->status);
    }
    
} catch (\Stripe\Exception\CardException $e) {
    // Erreur de carte
    $conn->rollBack();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getError()->message
    ]);
} catch (\Stripe\Exception\ApiErrorException $e) {
    // Erreur API Stripe
    $conn->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de paiement. Veuillez réessayer.'
    ]);
} catch (Exception $e) {
    // Autre erreur
    $conn->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
