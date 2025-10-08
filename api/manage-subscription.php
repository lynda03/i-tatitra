<?php
session_start();
require_once '../config/database.php';
require_once '../includes/subscription_helper.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            // Récupérer les informations d'abonnement actuelles
            $subscription = SubscriptionHelper::getCurrentPlan($_SESSION['user_id'], $conn);
            
            if ($subscription) {
                // Récupérer l'historique des paiements
                $stmt = $conn->prepare("
                    SELECT p.*, sp.name as plan_name 
                    FROM payments p
                    JOIN subscription_plans sp ON p.plan_id = sp.id
                    WHERE p.user_id = ? AND p.status = 'completed'
                    ORDER BY p.created_at DESC
                    LIMIT 10
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Récupérer les factures
                $stmt = $conn->prepare("
                    SELECT i.*, p.amount, sp.name as plan_name
                    FROM invoices i
                    JOIN payments p ON i.payment_id = p.id
                    JOIN subscription_plans sp ON p.plan_id = sp.id
                    WHERE p.user_id = ?
                    ORDER BY i.issued_date DESC
                    LIMIT 10
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Calculer l'utilisation actuelle
                $usage = [
                    'courses' => SubscriptionHelper::getUsage($_SESSION['user_id'], 'courses', $conn),
                    'exams' => SubscriptionHelper::getUsage($_SESSION['user_id'], 'exams', $conn),
                    'revision_cards' => SubscriptionHelper::getUsage($_SESSION['user_id'], 'revision_cards', $conn)
                ];
                
                echo json_encode([
                    'success' => true,
                    'subscription' => $subscription,
                    'days_remaining' => SubscriptionHelper::getDaysRemaining($_SESSION['user_id'], $conn),
                    'payments' => $payments,
                    'invoices' => $invoices,
                    'usage' => $usage,
                    'limits' => SubscriptionHelper::getPlanLimits($subscription['slug'])
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'subscription' => null,
                    'message' => 'Aucun abonnement actif'
                ]);
            }
            break;
            
        case 'POST':
            // Gérer les actions sur l'abonnement
            switch ($action) {
                case 'cancel':
                    // Annuler l'abonnement à la fin de la période
                    $stmt = $conn->prepare("
                        UPDATE user_subscriptions 
                        SET cancel_at_period_end = 1, 
                            updated_at = NOW()
                        WHERE user_id = ? AND status = 'active'
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    
                    // Envoyer un email de confirmation d'annulation
                    require_once '../includes/email_helper.php';
                    EmailHelper::sendCancellationConfirmation($_SESSION['user_id']);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Abonnement annulé. Il restera actif jusqu\'à la fin de la période.'
                    ]);
                    break;
                    
                case 'reactivate':
                    // Réactiver un abonnement annulé
                    $stmt = $conn->prepare("
                        UPDATE user_subscriptions 
                        SET cancel_at_period_end = 0,
                            updated_at = NOW()
                        WHERE user_id = ? AND status = 'active'
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    
                    // Envoyer un email de confirmation de réactivation
                    require_once '../includes/email_helper.php';
                    EmailHelper::sendReactivationConfirmation($_SESSION['user_id']);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Abonnement réactivé avec succès'
                    ]);
                    break;
                    
                case 'change_plan':
                    // Changement de plan (placeholder)
                    $new_plan_id = $_POST['plan_id'] ?? null;
                    
                    if (!$new_plan_id) {
                        echo json_encode([
                            'success' => false,
                            'message' => 'ID du nouveau plan manquant'
                        ]);
                        break;
                    }
                    
                    // Vérifier que le plan existe
                    $stmt = $conn->prepare("SELECT * FROM subscription_plans WHERE id = ? AND active = 1");
                    $stmt->execute([$new_plan_id]);
                    $new_plan = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$new_plan) {
                        echo json_encode([
                            'success' => false,
                            'message' => 'Plan invalide'
                        ]);
                        break;
                    }
                    
                    // TODO: Implémenter la logique de changement de plan avec Stripe
                    echo json_encode([
                        'success' => false,
                        'message' => 'Le changement de plan sera disponible prochainement'
                    ]);
                    break;
                    
                case 'update_payment':
                    // Mise à jour du moyen de paiement (placeholder)
                    echo json_encode([
                        'success' => false,
                        'message' => 'La mise à jour du moyen de paiement sera disponible prochainement'
                    ]);
                    break;
                    
                default:
                    echo json_encode([
                        'success' => false,
                        'message' => 'Action non reconnue'
                    ]);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    }
    
} catch (Exception $e) {
    error_log("Erreur dans manage-subscription.php : " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
