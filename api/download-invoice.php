<?php
session_start();
require_once '../config/database.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

// Récupérer l'ID de la facture
$invoice_id = $_GET['id'] ?? null;

if (!$invoice_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de facture manquant']);
    exit();
}

try {
    // Vérifier que la facture appartient à l'utilisateur
    $stmt = $conn->prepare("
        SELECT i.*, p.amount, p.payment_method, p.transaction_id,
               sp.name as plan_name, sp.price, sp.billing_period
        FROM invoices i
        JOIN payments p ON i.payment_id = p.id
        JOIN subscription_plans sp ON p.plan_id = sp.id
        WHERE i.id = ? AND p.user_id = ?
    ");
    $stmt->execute([$invoice_id, $_SESSION['user_id']]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$invoice) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Facture non trouvée']);
        exit();
    }
    
    // Récupérer les informations de l'utilisateur
    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les informations de facturation
    $stmt = $conn->prepare("SELECT * FROM billing_info WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $billing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Générer un HTML simplifié de la facture (sans dépendance PDF pour l'instant)
    $amount_eur = $invoice['amount'] / 100;
    $amount_ht = $amount_eur / 1.2;
    $tva = $amount_eur - $amount_ht;
    
    $html = '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture #' . htmlspecialchars($invoice['invoice_number']) . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .header { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .company { color: #4F46E5; }
        .invoice-details { text-align: right; }
        .client-info { margin: 30px 0; }
        table { width: 100%; border-collapse: collapse; margin: 30px 0; }
        th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        th { background-color: #f8f9fa; }
        .totals { margin-left: auto; width: 300px; }
        .totals td { padding: 8px; }
        .total-row { font-weight: bold; font-size: 1.1em; border-top: 2px solid #333; }
        .footer { margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666; font-size: 0.9em; }
        @media print {
            body { margin: 20px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1 class="company">I-Tatitra</h1>
            <p>Plateforme d\'apprentissage en ligne<br>
            Email: support@i-tatitra.com<br>
            Tél: +261 34 00 000 00<br>
            Antananarivo, Madagascar</p>
        </div>
        <div class="invoice-details">
            <h2>FACTURE</h2>
            <p>N° ' . htmlspecialchars($invoice['invoice_number']) . '<br>
            Date: ' . date('d/m/Y', strtotime($invoice['issued_date'])) . '<br>
            <span style="color: #10B981; font-weight: bold;">PAYÉE</span></p>
        </div>
    </div>
    
    <div class="client-info">
        <h3>Facturer à:</h3>
        <p>' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '<br>
        ' . htmlspecialchars($user['email']) . '<br>';
    
    if ($billing) {
        $html .= htmlspecialchars($billing['address']) . '<br>';
        if ($billing['address2']) {
            $html .= htmlspecialchars($billing['address2']) . '<br>';
        }
        $html .= htmlspecialchars($billing['postal_code'] . ' ' . $billing['city']) . '<br>';
        $html .= htmlspecialchars($billing['country']);
    }
    
    $html .= '</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th>Période</th>
                <th>Prix unitaire</th>
                <th>Quantité</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Abonnement ' . htmlspecialchars($invoice['plan_name']) . '</td>
                <td>' . ($invoice['billing_period'] == 'monthly' ? 'Mensuel' : 'Annuel') . '</td>
                <td>' . number_format($invoice['price'], 2, ',', ' ') . ' €</td>
                <td>1</td>
                <td>' . number_format($amount_eur, 2, ',', ' ') . ' €</td>
            </tr>
        </tbody>
    </table>
    
    <table class="totals">
        <tr>
            <td>Sous-total HT:</td>
            <td style="text-align: right;">' . number_format($amount_ht, 2, ',', ' ') . ' €</td>
        </tr>
        <tr>
            <td>TVA (20%):</td>
            <td style="text-align: right;">' . number_format($tva, 2, ',', ' ') . ' €</td>
        </tr>
        <tr class="total-row">
            <td>Total TTC:</td>
            <td style="text-align: right;">' . number_format($amount_eur, 2, ',', ' ') . ' €</td>
        </tr>
    </table>
    
    <div style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 30px 0;">
        <h3>Notes:</h3>
        <p>Merci pour votre confiance ! Cette facture confirme votre abonnement à I-Tatitra.<br>
        Pour toute question concernant cette facture, veuillez nous contacter à support@i-tatitra.com</p>
    </div>
    
    <div style="margin: 30px 0;">
        <p><strong>Détails du paiement:</strong><br>
        Méthode: ' . ucfirst($invoice['payment_method']) . '<br>
        Transaction: ' . htmlspecialchars($invoice['transaction_id']) . '<br>
        Date: ' . date('d/m/Y H:i', strtotime($invoice['issued_date'])) . '</p>
    </div>
    
    <div class="footer">
        <p>I-Tatitra - Plateforme d\'apprentissage en ligne<br>
        SIRET: 123 456 789 00001 - TVA: FR12345678901<br>
        www.i-tatitra.com - support@i-tatitra.com</p>
    </div>
    
    <div class="no-print" style="margin-top: 30px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #4F46E5; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Imprimer la facture
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; margin-left: 10px; background: #6B7280; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Fermer
        </button>
    </div>
</body>
</html>';
    
    // Envoyer le HTML comme réponse
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    
} catch (Exception $e) {
    error_log("Erreur lors de la génération de la facture : " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la génération de la facture']);
}
?>
