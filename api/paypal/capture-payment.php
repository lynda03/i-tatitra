<?php
/**
 * API PayPal - Capturer un paiement
 * Endpoint pour finaliser un paiement PayPal approuvé
 */
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/paypal.php';
require_once '../../includes/email_helper.php';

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

$paypalOrderId = $input['order_id'] ?? null;

if (!$paypalOrderId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de commande PayPal requis']);
    exit();
}

try {
    $db = Database::getInstance();
    $paypalManager = new PayPalManager();
    $emailHelper = new EmailHelper();
    
    // Récupérer le paiement en base
    $sql = "SELECT p.*, u.email, u.prenom, u.nom, sp.name as plan_name, sp.billing_cycle
            FROM payments p
            JOIN users u ON p.user_id = u.id
            JOIN subscription_plans sp ON p.plan_id = sp.id
            WHERE p.provider_payment_id = ? AND p.user_id = ?";
    
    $stmt = $db->query($sql, [$paypalOrderId, $_SESSION['user_id']]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Paiement non trouvé');
    }
    
    if ($payment['status'] === 'completed') {
        echo json_encode([
            'success' => true,
            'message' => 'Paiement déjà traité',
            'payment_id' => $payment['id']
        ]);
        exit();
    }
    
    // Capturer le paiement PayPal
    $captureResult = $paypalManager->capturePayment($paypalOrderId);
    
    if (!$captureResult) {
        throw new Exception('Erreur lors de la capture du paiement PayPal');
    }
    
    // Vérifier le statut de la capture
    $captureStatus = $captureResult['status'] ?? '';
    
    if ($captureStatus !== 'COMPLETED') {
        // Mettre à jour le statut en échec
        $sql = "UPDATE payments SET status = 'failed', failed_at = NOW() WHERE id = ?";
        $db->query($sql, [$payment['id']]);
        
        throw new Exception('Paiement non approuvé par PayPal: ' . $captureStatus);
    }
    
    // Récupérer les détails de la capture
    $captureId = $captureResult['id'];
    $metadata = json_decode($payment['metadata'], true) ?? [];
    
    // Mettre à jour le paiement
    $sql = "UPDATE payments SET 
            status = 'completed',
            provider_transaction_id = ?,
            completed_at = NOW()
            WHERE id = ?";
    
    $db->query($sql, [$captureId, $payment['id']]);
    
    // Créer ou mettre à jour l'abonnement
    $billingType = $metadata['billing_type'] ?? 'monthly';
    $endDate = date('Y-m-d H:i:s', strtotime('+1 ' . ($billingType === 'yearly' ? 'year' : 'month')));
    
    $sql = "INSERT INTO user_subscriptions (
        user_id, plan_id, status, start_date, end_date, payment_provider, 
        provider_subscription_id, created_at
    ) VALUES (?, ?, 'active', NOW(), ?, 'paypal', ?, NOW())
    ON DUPLICATE KEY UPDATE
        plan_id = VALUES(plan_id),
        status = 'active',
        end_date = VALUES(end_date),
        updated_at = NOW()";
    
    $db->query($sql, [
        $payment['user_id'],
        $payment['plan_id'],
        $endDate,
        $paypalOrderId
    ]);
    
    // Utiliser le coupon si applicable
    $couponCode = $metadata['coupon_code'] ?? '';
    if (!empty($couponCode)) {
        $couponDiscount = $metadata['coupon_discount'] ?? 0;
        
        // Enregistrer l'utilisation du coupon
        $sql = "SELECT id FROM discount_coupons WHERE code = ?";
        $stmt = $db->query($sql, [$couponCode]);
        $coupon = $stmt->fetch();
        
        if ($coupon) {
            $sql = "INSERT INTO coupon_usage (coupon_id, user_id, payment_id, discount_amount, used_at)
                    VALUES (?, ?, ?, ?, NOW())";
            $db->query($sql, [$coupon['id'], $payment['user_id'], $payment['id'], $couponDiscount]);
        }
    }
    
    // Envoyer l'email de confirmation
    $emailHelper->sendPaymentConfirmation(
        $payment['email'],
        $payment['prenom'] . ' ' . $payment['nom'],
        [
            'plan_name' => $payment['plan_name'],
            'amount' => $payment['amount'],
            'currency' => $payment['currency'],
            'transaction_id' => $captureId,
            'billing_type' => $billingType
        ]
    );
    
    // Créer une notification
    $sql = "INSERT INTO notifications (user_id, type, title, message, data, created_at)
            VALUES (?, 'payment', 'Paiement confirmé', ?, ?, NOW())";
    
    $notificationData = json_encode([
        'plan_name' => $payment['plan_name'],
        'amount' => $payment['amount'],
        'provider' => 'PayPal',
        'transaction_id' => $captureId
    ]);
    
    $message = 'Votre paiement de ' . number_format($payment['amount'], 2, ',', ' ') . '€ a été confirmé. Votre abonnement ' . $payment['plan_name'] . ' est maintenant actif.';
    
    $db->query($sql, [
        $payment['user_id'],
        $message,
        $notificationData
    ]);
    
    // Ajouter des points XP pour l'achat
    $xpPoints = 100; // Points pour un achat
    $sql = "UPDATE utilisateurs SET 
            xp_points = xp_points + ?,
            updated_at = NOW()
            WHERE id = ?";
    $db->query($sql, [$xpPoints, $payment['user_id']]);
    
    // Vérifier les nouveaux badges
    $sql = "CALL CheckUserBadges(?)";
    $db->query($sql, [$payment['user_id']]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Paiement confirmé avec succès',
        'payment_id' => $payment['id'],
        'transaction_id' => $captureId,
        'subscription_active' => true
    ]);
    
} catch (Exception $e) {
    error_log("Erreur capture paiement PayPal: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la finalisation du paiement: ' . $e->getMessage()
    ]);
}
?>
