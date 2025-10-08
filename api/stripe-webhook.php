<?php
// Webhook Stripe pour gérer les événements de paiement
require_once '../config/database.php';
require_once '../config/stripe.php';
require_once '../vendor/autoload.php';

// Récupérer le payload et la signature
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// Endpoint secret du webhook (à configurer dans Stripe Dashboard)
$endpoint_secret = $stripe_config['webhook_secret'];

try {
    // Vérifier la signature du webhook
    $event = \Stripe\Webhook::constructEvent(
        $payload, $sig_header, $endpoint_secret
    );
} catch(\UnexpectedValueException $e) {
    // Payload invalide
    http_response_code(400);
    exit();
} catch(\Stripe\Exception\SignatureVerificationException $e) {
    // Signature invalide
    http_response_code(400);
    exit();
}

// Log l'événement
try {
    $stmt = $conn->prepare("
        INSERT INTO stripe_webhook_events (event_id, event_type, data, processed) 
        VALUES (?, ?, ?, 0)
    ");
    $stmt->execute([
        $event->id,
        $event->type,
        json_encode($event->data)
    ]);
} catch (Exception $e) {
    error_log("Erreur lors de l'enregistrement du webhook: " . $e->getMessage());
}

// Traiter l'événement selon son type
switch ($event->type) {
    case 'payment_intent.succeeded':
        handlePaymentIntentSucceeded($event->data->object, $conn);
        break;
        
    case 'payment_intent.payment_failed':
        handlePaymentIntentFailed($event->data->object, $conn);
        break;
        
    case 'customer.subscription.created':
        handleSubscriptionCreated($event->data->object, $conn);
        break;
        
    case 'customer.subscription.updated':
        handleSubscriptionUpdated($event->data->object, $conn);
        break;
        
    case 'customer.subscription.deleted':
        handleSubscriptionDeleted($event->data->object, $conn);
        break;
        
    case 'invoice.payment_succeeded':
        handleInvoicePaymentSucceeded($event->data->object, $conn);
        break;
        
    case 'invoice.payment_failed':
        handleInvoicePaymentFailed($event->data->object, $conn);
        break;
        
    default:
        // Type d'événement non géré
        error_log('Type d\'événement Stripe non géré: ' . $event->type);
}

// Marquer l'événement comme traité
try {
    $stmt = $conn->prepare("
        UPDATE stripe_webhook_events 
        SET processed = 1, processed_at = NOW() 
        WHERE event_id = ?
    ");
    $stmt->execute([$event->id]);
} catch (Exception $e) {
    error_log("Erreur lors de la mise à jour du statut du webhook: " . $e->getMessage());
}

// Retourner une réponse 200 OK
http_response_code(200);

// Fonctions de traitement des événements

function handlePaymentIntentSucceeded($payment_intent, $conn) {
    try {
        // Récupérer les métadonnées
        $user_id = $payment_intent->metadata->user_id ?? null;
        $plan_id = $payment_intent->metadata->plan_id ?? null;
        
        if (!$user_id) {
            return;
        }
        
        // Mettre à jour le statut du paiement
        $stmt = $conn->prepare("
            UPDATE payments 
            SET status = 'completed', 
                updated_at = NOW() 
            WHERE stripe_payment_intent_id = ?
        ");
        $stmt->execute([$payment_intent->id]);
        
        // Activer l'abonnement si nécessaire
        if ($plan_id) {
            $stmt = $conn->prepare("
                UPDATE user_subscriptions 
                SET status = 'active' 
                WHERE user_id = ? AND plan_id = ?
            ");
            $stmt->execute([$user_id, $plan_id]);
        }
        
        // Envoyer un email de confirmation
        sendPaymentConfirmationEmail($user_id, $payment_intent->amount / 100);
        
    } catch (Exception $e) {
        error_log("Erreur handlePaymentIntentSucceeded: " . $e->getMessage());
    }
}

function handlePaymentIntentFailed($payment_intent, $conn) {
    try {
        // Mettre à jour le statut du paiement
        $stmt = $conn->prepare("
            UPDATE payments 
            SET status = 'failed', 
                failure_reason = ?,
                updated_at = NOW() 
            WHERE stripe_payment_intent_id = ?
        ");
        $stmt->execute([
            $payment_intent->last_payment_error->message ?? 'Unknown error',
            $payment_intent->id
        ]);
        
        // Envoyer un email d'échec de paiement
        $user_id = $payment_intent->metadata->user_id ?? null;
        if ($user_id) {
            sendPaymentFailedEmail($user_id);
        }
        
    } catch (Exception $e) {
        error_log("Erreur handlePaymentIntentFailed: " . $e->getMessage());
    }
}

function handleSubscriptionCreated($subscription, $conn) {
    try {
        // Récupérer l'utilisateur par l'ID client Stripe
        $stmt = $conn->prepare("
            SELECT id FROM utilisateurs WHERE stripe_customer_id = ?
        ");
        $stmt->execute([$subscription->customer]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return;
        }
        
        // Récupérer le plan correspondant
        $stripe_price_id = $subscription->items->data[0]->price->id;
        $stmt = $conn->prepare("
            SELECT id FROM subscription_plans 
            WHERE stripe_price_id_monthly = ? OR stripe_price_id_yearly = ?
        ");
        $stmt->execute([$stripe_price_id, $stripe_price_id]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) {
            return;
        }
        
        // Créer ou mettre à jour l'abonnement
        $stmt = $conn->prepare("
            INSERT INTO user_subscriptions 
            (user_id, plan_id, status, stripe_subscription_id, 
             current_period_start, current_period_end, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                plan_id = VALUES(plan_id),
                status = VALUES(status),
                stripe_subscription_id = VALUES(stripe_subscription_id),
                current_period_start = VALUES(current_period_start),
                current_period_end = VALUES(current_period_end),
                updated_at = NOW()
        ");
        
        $stmt->execute([
            $user['id'],
            $plan['id'],
            $subscription->status,
            $subscription->id,
            date('Y-m-d H:i:s', $subscription->current_period_start),
            date('Y-m-d H:i:s', $subscription->current_period_end)
        ]);
        
    } catch (Exception $e) {
        error_log("Erreur handleSubscriptionCreated: " . $e->getMessage());
    }
}

function handleSubscriptionUpdated($subscription, $conn) {
    try {
        // Mettre à jour l'abonnement existant
        $stmt = $conn->prepare("
            UPDATE user_subscriptions 
            SET status = ?,
                current_period_start = ?,
                current_period_end = ?,
                updated_at = NOW()
            WHERE stripe_subscription_id = ?
        ");
        
        $stmt->execute([
            $subscription->status,
            date('Y-m-d H:i:s', $subscription->current_period_start),
            date('Y-m-d H:i:s', $subscription->current_period_end),
            $subscription->id
        ]);
        
    } catch (Exception $e) {
        error_log("Erreur handleSubscriptionUpdated: " . $e->getMessage());
    }
}

function handleSubscriptionDeleted($subscription, $conn) {
    try {
        // Marquer l'abonnement comme annulé
        $stmt = $conn->prepare("
            UPDATE user_subscriptions 
            SET status = 'cancelled',
                cancelled_at = NOW(),
                updated_at = NOW()
            WHERE stripe_subscription_id = ?
        ");
        $stmt->execute([$subscription->id]);
        
        // Envoyer un email de confirmation d'annulation
        $stmt = $conn->prepare("
            SELECT u.id, u.email 
            FROM utilisateurs u
            JOIN user_subscriptions us ON u.id = us.user_id
            WHERE us.stripe_subscription_id = ?
        ");
        $stmt->execute([$subscription->id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            sendSubscriptionCancelledEmail($user['id']);
        }
        
    } catch (Exception $e) {
        error_log("Erreur handleSubscriptionDeleted: " . $e->getMessage());
    }
}

function handleInvoicePaymentSucceeded($invoice, $conn) {
    try {
        // Créer une entrée de facture
        $stmt = $conn->prepare("
            SELECT u.id as user_id, us.id as subscription_id
            FROM utilisateurs u
            JOIN user_subscriptions us ON u.id = us.user_id
            WHERE u.stripe_customer_id = ?
            LIMIT 1
        ");
        $stmt->execute([$invoice->customer]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            $stmt = $conn->prepare("
                INSERT INTO invoices 
                (user_id, subscription_id, stripe_invoice_id, amount, 
                 currency, status, invoice_pdf, created_at)
                VALUES (?, ?, ?, ?, ?, 'paid', ?, NOW())
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['subscription_id'],
                $invoice->id,
                $invoice->amount_paid / 100,
                strtoupper($invoice->currency),
                $invoice->invoice_pdf
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Erreur handleInvoicePaymentSucceeded: " . $e->getMessage());
    }
}

function handleInvoicePaymentFailed($invoice, $conn) {
    try {
        // Enregistrer l'échec de paiement
        $stmt = $conn->prepare("
            SELECT u.id as user_id
            FROM utilisateurs u
            WHERE u.stripe_customer_id = ?
        ");
        $stmt->execute([$invoice->customer]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Envoyer un email d'alerte
            sendPaymentFailedEmail($user['id']);
            
            // Si c'est le 3ème échec, suspendre l'abonnement
            if ($invoice->attempt_count >= 3) {
                $stmt = $conn->prepare("
                    UPDATE user_subscriptions 
                    SET status = 'past_due'
                    WHERE user_id = ? AND status = 'active'
                ");
                $stmt->execute([$user['id']]);
            }
        }
        
    } catch (Exception $e) {
        error_log("Erreur handleInvoicePaymentFailed: " . $e->getMessage());
    }
}

// Fonctions d'envoi d'emails (à implémenter selon votre système d'emails)
function sendPaymentConfirmationEmail($user_id, $amount) {
    // Implémenter l'envoi d'email
}

function sendPaymentFailedEmail($user_id) {
    // Implémenter l'envoi d'email
}

function sendSubscriptionCancelledEmail($user_id) {
    // Implémenter l'envoi d'email
}
?>
