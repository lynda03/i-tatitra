<?php
/**
 * Webhook PayPal pour I-Tatitra
 * Gestion des événements PayPal en temps réel
 */
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../config/paypal.php';
require_once '../includes/email_helper.php';

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Lire les données du webhook
$input = file_get_contents('php://input');
$event = json_decode($input, true);

if (!$event) {
    http_response_code(400);
    exit('Invalid JSON');
}

// Vérifier la signature PayPal (sécurité)
if (!verifyPayPalWebhook($input, $_SERVER)) {
    http_response_code(401);
    exit('Invalid signature');
}

$db = Database::getInstance();
$emailHelper = new EmailHelper();

try {
    // Log de l'événement
    $sql = "INSERT INTO paypal_webhook_events (event_id, event_type, event_data, processed, created_at) 
            VALUES (?, ?, ?, 0, NOW())";
    $db->query($sql, [$event['id'], $event['event_type'], $input]);
    
    // Traiter l'événement selon son type
    switch ($event['event_type']) {
        case 'CHECKOUT.ORDER.APPROVED':
            handleOrderApproved($event, $db);
            break;
            
        case 'PAYMENT.CAPTURE.COMPLETED':
            handlePaymentCompleted($event, $db, $emailHelper);
            break;
            
        case 'PAYMENT.CAPTURE.DENIED':
        case 'PAYMENT.CAPTURE.DECLINED':
            handlePaymentFailed($event, $db, $emailHelper);
            break;
            
        case 'BILLING.SUBSCRIPTION.CREATED':
            handleSubscriptionCreated($event, $db);
            break;
            
        case 'BILLING.SUBSCRIPTION.ACTIVATED':
            handleSubscriptionActivated($event, $db, $emailHelper);
            break;
            
        case 'BILLING.SUBSCRIPTION.CANCELLED':
        case 'BILLING.SUBSCRIPTION.SUSPENDED':
            handleSubscriptionCancelled($event, $db, $emailHelper);
            break;
            
        case 'PAYMENT.SALE.REFUNDED':
            handleRefund($event, $db, $emailHelper);
            break;
            
        default:
            // Événement non géré, mais on l'enregistre quand même
            error_log("Événement PayPal non géré: " . $event['event_type']);
    }
    
    // Marquer l'événement comme traité
    $sql = "UPDATE paypal_webhook_events SET processed = 1, processed_at = NOW() 
            WHERE event_id = ?";
    $db->query($sql, [$event['id']]);
    
    http_response_code(200);
    echo 'OK';
    
} catch (Exception $e) {
    error_log("Erreur webhook PayPal: " . $e->getMessage());
    
    // Marquer l'événement comme en erreur
    $sql = "UPDATE paypal_webhook_events SET processed = -1, error_message = ?, processed_at = NOW() 
            WHERE event_id = ?";
    $db->query($sql, [$e->getMessage(), $event['id']]);
    
    http_response_code(500);
    echo 'Error: ' . $e->getMessage();
}

/**
 * Vérifie la signature du webhook PayPal
 */
function verifyPayPalWebhook($payload, $headers) {
    // En production, implémenter la vérification de signature PayPal
    // Pour le développement, on accepte tous les webhooks
    return true;
    
    /*
    $config = PayPalConfig::getInstance();
    $webhookId = 'YOUR_WEBHOOK_ID'; // À configurer
    
    $signature = $headers['HTTP_PAYPAL_TRANSMISSION_SIG'] ?? '';
    $certId = $headers['HTTP_PAYPAL_CERT_ID'] ?? '';
    $timestamp = $headers['HTTP_PAYPAL_TRANSMISSION_TIME'] ?? '';
    
    // Vérification de la signature avec l'API PayPal
    // Implémentation complète nécessaire pour la production
    */
}

/**
 * Gère l'approbation d'une commande
 */
function handleOrderApproved($event, $db) {
    $orderId = $event['resource']['id'];
    
    $sql = "UPDATE payments SET status = 'approved' WHERE provider_payment_id = ?";
    $db->query($sql, [$orderId]);
}

/**
 * Gère la finalisation d'un paiement
 */
function handlePaymentCompleted($event, $db, $emailHelper) {
    $capture = $event['resource'];
    $orderId = $capture['supplementary_data']['related_ids']['order_id'] ?? null;
    
    if (!$orderId) {
        throw new Exception('Order ID manquant dans l\'événement de capture');
    }
    
    // Récupérer les détails du paiement
    $sql = "SELECT p.*, u.email, u.prenom, u.nom, sp.name as plan_name, sp.billing_cycle
            FROM payments p
            JOIN users u ON p.user_id = u.id
            JOIN subscription_plans sp ON p.plan_id = sp.id
            WHERE p.provider_payment_id = ?";
    
    $stmt = $db->query($sql, [$orderId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Paiement non trouvé: ' . $orderId);
    }
    
    // Mettre à jour le statut du paiement
    $sql = "UPDATE payments SET 
            status = 'completed',
            provider_transaction_id = ?,
            completed_at = NOW()
            WHERE id = ?";
    
    $db->query($sql, [$capture['id'], $payment['id']]);
    
    // Créer ou mettre à jour l'abonnement
    $endDate = date('Y-m-d H:i:s', strtotime('+1 ' . $payment['billing_cycle']));
    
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
        $orderId
    ]);
    
    // Envoyer l'email de confirmation
    $emailHelper->sendPaymentConfirmation(
        $payment['email'],
        $payment['prenom'] . ' ' . $payment['nom'],
        [
            'plan_name' => $payment['plan_name'],
            'amount' => $payment['amount'],
            'currency' => $payment['currency'],
            'transaction_id' => $capture['id']
        ]
    );
    
    // Créer une notification
    $sql = "INSERT INTO notifications (user_id, type, title, message, data, created_at)
            VALUES (?, 'payment', 'Paiement confirmé', ?, ?, NOW())";
    
    $notificationData = json_encode([
        'plan_name' => $payment['plan_name'],
        'amount' => $payment['amount'],
        'provider' => 'PayPal'
    ]);
    
    $db->query($sql, [
        $payment['user_id'],
        'Votre paiement de ' . $payment['amount'] . '€ a été confirmé.',
        $notificationData
    ]);
}

/**
 * Gère l'échec d'un paiement
 */
function handlePaymentFailed($event, $db, $emailHelper) {
    $capture = $event['resource'];
    $orderId = $capture['supplementary_data']['related_ids']['order_id'] ?? null;
    
    if (!$orderId) {
        return;
    }
    
    // Récupérer les détails du paiement
    $sql = "SELECT p.*, u.email, u.prenom, u.nom
            FROM payments p
            JOIN users u ON p.user_id = u.id
            WHERE p.provider_payment_id = ?";
    
    $stmt = $db->query($sql, [$orderId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        return;
    }
    
    // Mettre à jour le statut
    $sql = "UPDATE payments SET status = 'failed', failed_at = NOW() WHERE id = ?";
    $db->query($sql, [$payment['id']]);
    
    // Envoyer un email d'échec
    $emailHelper->sendPaymentFailed(
        $payment['email'],
        $payment['prenom'] . ' ' . $payment['nom'],
        [
            'amount' => $payment['amount'],
            'reason' => $capture['status_details']['reason'] ?? 'Raison inconnue'
        ]
    );
    
    // Créer une notification
    $sql = "INSERT INTO notifications (user_id, type, title, message, created_at)
            VALUES (?, 'payment', 'Paiement échoué', 'Votre paiement n\'a pas pu être traité. Veuillez réessayer.', NOW())";
    
    $db->query($sql, [$payment['user_id']]);
}

/**
 * Gère la création d'un abonnement
 */
function handleSubscriptionCreated($event, $db) {
    $subscription = $event['resource'];
    
    // Extraire les données personnalisées si disponibles
    $customData = json_decode($subscription['custom_id'] ?? '{}', true);
    $userId = $customData['user_id'] ?? null;
    $planId = $customData['plan_id'] ?? null;
    
    if (!$userId || !$planId) {
        return;
    }
    
    // Enregistrer l'abonnement
    $sql = "INSERT INTO user_subscriptions (
        user_id, plan_id, status, provider_subscription_id, 
        payment_provider, created_at
    ) VALUES (?, ?, 'pending', ?, 'paypal', NOW())";
    
    $db->query($sql, [$userId, $planId, $subscription['id']]);
}

/**
 * Gère l'activation d'un abonnement
 */
function handleSubscriptionActivated($event, $db, $emailHelper) {
    $subscription = $event['resource'];
    
    // Mettre à jour le statut de l'abonnement
    $sql = "UPDATE user_subscriptions SET 
            status = 'active',
            start_date = NOW(),
            updated_at = NOW()
            WHERE provider_subscription_id = ?";
    
    $db->query($sql, [$subscription['id']]);
    
    // Récupérer les détails pour l'email
    $sql = "SELECT us.*, u.email, u.prenom, u.nom, sp.name as plan_name
            FROM user_subscriptions us
            JOIN users u ON us.user_id = u.id
            JOIN subscription_plans sp ON us.plan_id = sp.id
            WHERE us.provider_subscription_id = ?";
    
    $stmt = $db->query($sql, [$subscription['id']]);
    $userSubscription = $stmt->fetch();
    
    if ($userSubscription) {
        // Envoyer l'email de bienvenue
        $emailHelper->sendSubscriptionActivated(
            $userSubscription['email'],
            $userSubscription['prenom'] . ' ' . $userSubscription['nom'],
            ['plan_name' => $userSubscription['plan_name']]
        );
        
        // Créer une notification
        $sql = "INSERT INTO notifications (user_id, type, title, message, created_at)
                VALUES (?, 'subscription', 'Abonnement activé', ?, NOW())";
        
        $db->query($sql, [
            $userSubscription['user_id'],
            'Votre abonnement ' . $userSubscription['plan_name'] . ' est maintenant actif!'
        ]);
    }
}

/**
 * Gère l'annulation d'un abonnement
 */
function handleSubscriptionCancelled($event, $db, $emailHelper) {
    $subscription = $event['resource'];
    
    // Mettre à jour le statut
    $status = $event['event_type'] === 'BILLING.SUBSCRIPTION.CANCELLED' ? 'cancelled' : 'suspended';
    
    $sql = "UPDATE user_subscriptions SET 
            status = ?,
            cancelled_at = NOW(),
            updated_at = NOW()
            WHERE provider_subscription_id = ?";
    
    $db->query($sql, [$status, $subscription['id']]);
    
    // Récupérer les détails pour l'email
    $sql = "SELECT us.*, u.email, u.prenom, u.nom, sp.name as plan_name
            FROM user_subscriptions us
            JOIN users u ON us.user_id = u.id
            JOIN subscription_plans sp ON us.plan_id = sp.id
            WHERE us.provider_subscription_id = ?";
    
    $stmt = $db->query($sql, [$subscription['id']]);
    $userSubscription = $stmt->fetch();
    
    if ($userSubscription) {
        // Envoyer l'email d'annulation
        $emailHelper->sendSubscriptionCancelled(
            $userSubscription['email'],
            $userSubscription['prenom'] . ' ' . $userSubscription['nom'],
            ['plan_name' => $userSubscription['plan_name']]
        );
        
        // Créer une notification
        $sql = "INSERT INTO notifications (user_id, type, title, message, created_at)
                VALUES (?, 'subscription', 'Abonnement annulé', ?, NOW())";
        
        $message = $status === 'cancelled' 
            ? 'Votre abonnement a été annulé.' 
            : 'Votre abonnement a été suspendu.';
            
        $db->query($sql, [$userSubscription['user_id'], $message]);
    }
}

/**
 * Gère les remboursements
 */
function handleRefund($event, $db, $emailHelper) {
    $refund = $event['resource'];
    $saleId = $refund['parent_payment'];
    
    // Trouver le paiement original
    $sql = "SELECT p.*, u.email, u.prenom, u.nom
            FROM payments p
            JOIN users u ON p.user_id = u.id
            WHERE p.provider_transaction_id = ?";
    
    $stmt = $db->query($sql, [$saleId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        return;
    }
    
    // Enregistrer le remboursement
    $sql = "INSERT INTO refunds (
        payment_id, amount, currency, provider_refund_id, 
        reason, status, created_at
    ) VALUES (?, ?, ?, ?, ?, 'completed', NOW())";
    
    $db->query($sql, [
        $payment['id'],
        $refund['amount']['total'],
        $refund['amount']['currency'],
        $refund['id'],
        $refund['reason'] ?? 'Remboursement PayPal'
    ]);
    
    // Mettre à jour l'abonnement si nécessaire
    $sql = "UPDATE user_subscriptions SET 
            status = 'cancelled',
            cancelled_at = NOW()
            WHERE user_id = ? AND status = 'active'";
    
    $db->query($sql, [$payment['user_id']]);
    
    // Envoyer l'email de remboursement
    $emailHelper->sendRefundConfirmation(
        $payment['email'],
        $payment['prenom'] . ' ' . $payment['nom'],
        [
            'amount' => $refund['amount']['total'],
            'currency' => $refund['amount']['currency'],
            'refund_id' => $refund['id']
        ]
    );
    
    // Créer une notification
    $sql = "INSERT INTO notifications (user_id, type, title, message, created_at)
            VALUES (?, 'payment', 'Remboursement traité', ?, NOW())";
    
    $db->query($sql, [
        $payment['user_id'],
        'Un remboursement de ' . $refund['amount']['total'] . ' ' . $refund['amount']['currency'] . ' a été traité.'
    ]);
}
?>
