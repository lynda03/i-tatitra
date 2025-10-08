<?php
/**
 * Helper class pour l'envoi d'emails
 * Gère les notifications liées aux abonnements et aux paiements
 */

require_once __DIR__ . '/../config/database.php';

class EmailHelper {
    private static $fromEmail = 'noreply@i-tatitra.mg';
    private static $fromName = 'I-Tatitra';
    private static $isDevelopment = true; // Mode développement - logs au lieu d'envois réels
    private static $logDir = __DIR__ . '/../logs/emails/';
    
    /**
     * Envoyer un email de confirmation de paiement
     */
    public static function sendPaymentConfirmation($user_id, $payment_details) {
        try {
            $conn = Database::getInstance()->getConnection();
            
            // Récupérer les infos utilisateur
            $stmt = $conn->prepare("SELECT name, email FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return false;
            }
            
            $subject = "Confirmation de paiement - I-Tatitra";
            
            $amount = number_format($payment_details['amount'] / 100, 2, ',', ' ');
            $plan_name = $payment_details['plan_name'] ?? 'Plan';
            $invoice_id = $payment_details['invoice_id'] ?? null;
            
            $message = self::getEmailTemplate('payment_confirmation', [
                'user_name' => $user['name'],
                'amount' => $amount,
                'currency' => strtoupper($payment_details['currency'] ?? 'EUR'),
                'plan_name' => $plan_name,
                'payment_date' => date('d/m/Y H:i'),
                'invoice_id' => $invoice_id,
                'invoice_url' => $invoice_id ? "https://i-tatitra.mg/api/download-invoice.php?invoice_id={$invoice_id}" : null
            ]);
            
            return self::sendEmail($user['email'], $subject, $message);
            
        } catch (Exception $e) {
            error_log("Erreur envoi confirmation paiement: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer un rappel d'expiration d'abonnement
     */
    public static function sendExpirationReminder($user_id, $days_remaining) {
        try {
            $conn = Database::getInstance()->getConnection();
            
            // Récupérer les infos utilisateur et abonnement
            $stmt = $conn->prepare("
                SELECT u.name, u.email, us.current_period_end, sp.name as plan_name
                FROM utilisateurs u
                JOIN user_subscriptions us ON u.id = us.user_id
                JOIN subscription_plans sp ON us.plan_id = sp.id
                WHERE u.id = ? AND us.status = 'active'
            ");
            $stmt->execute([$user_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$data) {
                return false;
            }
            
            $subject = "Votre abonnement expire bientôt - I-Tatitra";
            
            $message = self::getEmailTemplate('expiration_reminder', [
                'user_name' => $data['name'],
                'days_remaining' => $days_remaining,
                'plan_name' => $data['plan_name'],
                'expiration_date' => date('d/m/Y', strtotime($data['current_period_end'])),
                'renewal_url' => 'https://i-tatitra.mg/pricing.php'
            ]);
            
            return self::sendEmail($data['email'], $subject, $message);
            
        } catch (Exception $e) {
            error_log("Erreur envoi rappel expiration: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer une confirmation d'annulation
     */
    public static function sendCancellationConfirmation($user_id) {
        try {
            $conn = Database::getInstance()->getConnection();
            
            $stmt = $conn->prepare("
                SELECT u.name, u.email, us.current_period_end, sp.name as plan_name
                FROM utilisateurs u
                JOIN user_subscriptions us ON u.id = us.user_id
                JOIN subscription_plans sp ON us.plan_id = sp.id
                WHERE u.id = ?
            ");
            $stmt->execute([$user_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$data) {
                return false;
            }
            
            $subject = "Confirmation d'annulation d'abonnement - I-Tatitra";
            
            $message = self::getEmailTemplate('cancellation_confirmation', [
                'user_name' => $data['name'],
                'plan_name' => $data['plan_name'],
                'end_date' => date('d/m/Y', strtotime($data['current_period_end']))
            ]);
            
            return self::sendEmail($data['email'], $subject, $message);
            
        } catch (Exception $e) {
            error_log("Erreur envoi confirmation annulation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer une confirmation de réactivation
     */
    public static function sendReactivationConfirmation($user_id) {
        try {
            $conn = Database::getInstance()->getConnection();
            
            $stmt = $conn->prepare("
                SELECT u.name, u.email, sp.name as plan_name
                FROM utilisateurs u
                JOIN user_subscriptions us ON u.id = us.user_id
                JOIN subscription_plans sp ON us.plan_id = sp.id
                WHERE u.id = ? AND us.status = 'active'
            ");
            $stmt->execute([$user_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$data) {
                return false;
            }
            
            $subject = "Votre abonnement a été réactivé - I-Tatitra";
            
            $message = self::getEmailTemplate('reactivation_confirmation', [
                'user_name' => $data['name'],
                'plan_name' => $data['plan_name']
            ]);
            
            return self::sendEmail($data['email'], $subject, $message);
            
        } catch (Exception $e) {
            error_log("Erreur envoi confirmation réactivation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer une facture par email
     */
    public static function sendInvoiceEmail($user_id, $invoice_id) {
        try {
            $conn = Database::getInstance()->getConnection();
            
            $stmt = $conn->prepare("
                SELECT 
                    u.name, u.email,
                    i.invoice_number, i.issued_date,
                    p.amount, p.currency,
                    sp.name as plan_name
                FROM invoices i
                JOIN payments p ON i.payment_id = p.id
                JOIN users u ON p.user_id = u.id
                JOIN subscription_plans sp ON p.plan_id = sp.id
                WHERE i.id = ? AND p.user_id = ?
            ");
            $stmt->execute([$invoice_id, $user_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$data) {
                return false;
            }
            
            $subject = "Votre facture I-Tatitra - " . $data['invoice_number'];
            $amount = number_format($data['amount'] / 100, 2, ',', ' ');
            
            $message = self::getEmailTemplate('invoice_email', [
                'user_name' => $data['name'],
                'invoice_number' => $data['invoice_number'],
                'invoice_date' => date('d/m/Y', strtotime($data['issued_date'])),
                'plan_name' => $data['plan_name'],
                'amount' => $amount,
                'currency' => strtoupper($data['currency']),
                'invoice_url' => "https://i-tatitra.mg/api/download-invoice.php?invoice_id={$invoice_id}"
            ]);
            
            return self::sendEmail($data['email'], $subject, $message);
            
        } catch (Exception $e) {
            error_log("Erreur envoi facture: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer une notification de changement de plan
     */
    public static function sendPlanChangeNotification($user_id, $old_plan, $new_plan) {
        try {
            $conn = Database::getInstance()->getConnection();
            
            $stmt = $conn->prepare("SELECT name, email FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return false;
            }
            
            $subject = "Changement de plan confirmé - I-Tatitra";
            
            $message = self::getEmailTemplate('plan_change', [
                'user_name' => $user['name'],
                'old_plan' => $old_plan,
                'new_plan' => $new_plan
            ]);
            
            return self::sendEmail($user['email'], $subject, $message);
            
        } catch (Exception $e) {
            error_log("Erreur envoi notification changement plan: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifier et envoyer les rappels d'expiration automatiques
     * À appeler via CRON quotidiennement
     */
    public static function sendAutomaticExpirationReminders() {
        try {
            $conn = Database::getInstance()->getConnection();
            
            // Rappel 7 jours avant expiration
            $stmt = $conn->prepare("
                SELECT DISTINCT u.id 
                FROM utilisateurs u
                JOIN user_subscriptions us ON u.id = us.user_id
                WHERE us.status = 'active'
                AND DATE(us.current_period_end) = DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND us.reminder_sent_7days = 0
            ");
            $stmt->execute();
            $users7days = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($users7days as $user_id) {
                if (self::sendExpirationReminder($user_id, 7)) {
                    // Marquer comme envoyé
                    $updateStmt = $conn->prepare("
                        UPDATE user_subscriptions 
                        SET reminder_sent_7days = 1 
                        WHERE user_id = ?
                    ");
                    $updateStmt->execute([$user_id]);
                }
            }
            
            // Rappel 3 jours avant expiration
            $stmt = $conn->prepare("
                SELECT DISTINCT u.id 
                FROM utilisateurs u
                JOIN user_subscriptions us ON u.id = us.user_id
                WHERE us.status = 'active'
                AND DATE(us.current_period_end) = DATE_ADD(CURDATE(), INTERVAL 3 DAY)
                AND us.reminder_sent_3days = 0
            ");
            $stmt->execute();
            $users3days = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($users3days as $user_id) {
                if (self::sendExpirationReminder($user_id, 3)) {
                    // Marquer comme envoyé
                    $updateStmt = $conn->prepare("
                        UPDATE user_subscriptions 
                        SET reminder_sent_3days = 1 
                        WHERE user_id = ?
                    ");
                    $updateStmt->execute([$user_id]);
                }
            }
            
            // Rappel 1 jour avant expiration
            $stmt = $conn->prepare("
                SELECT DISTINCT u.id 
                FROM utilisateurs u
                JOIN user_subscriptions us ON u.id = us.user_id
                WHERE us.status = 'active'
                AND DATE(us.current_period_end) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                AND us.reminder_sent_1day = 0
            ");
            $stmt->execute();
            $users1day = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($users1day as $user_id) {
                if (self::sendExpirationReminder($user_id, 1)) {
                    // Marquer comme envoyé
                    $updateStmt = $conn->prepare("
                        UPDATE user_subscriptions 
                        SET reminder_sent_1day = 1 
                        WHERE user_id = ?
                    ");
                    $updateStmt->execute([$user_id]);
                }
            }
            
            $total = count($users7days) + count($users3days) + count($users1day);
            error_log("Rappels d'expiration envoyés: $total");
            
            return $total;
            
        } catch (Exception $e) {
            error_log("Erreur envoi rappels automatiques: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Obtenir un template d'email formaté
     */
    private static function getEmailTemplate($template_name, $variables = []) {
        $templates = [
            'payment_confirmation' => '
                <h2>Bonjour {{user_name}},</h2>
                <p>Nous avons bien reçu votre paiement pour votre abonnement I-Tatitra.</p>
                <div style="background: #f3f4f6; padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <h3 style="margin-top: 0;">Détails du paiement :</h3>
                    <p><strong>Plan :</strong> {{plan_name}}</p>
                    <p><strong>Montant :</strong> {{amount}} {{currency}}</p>
                    <p><strong>Date :</strong> {{payment_date}}</p>
                </div>
                {{#invoice_id}}
                <p><a href="{{invoice_url}}" style="background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">Télécharger la facture</a></p>
                {{/invoice_id}}
                <p>Votre abonnement est maintenant actif et vous pouvez profiter de tous les avantages de votre plan.</p>
            ',
            
            'expiration_reminder' => '
                <h2>Bonjour {{user_name}},</h2>
                <p>Votre abonnement <strong>{{plan_name}}</strong> expire dans <strong>{{days_remaining}} jour(s)</strong>.</p>
                <div style="background: #fef3c7; padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <p style="margin: 0;"><strong>Date d\'expiration :</strong> {{expiration_date}}</p>
                </div>
                <p>Pour continuer à profiter de tous les avantages de votre plan, pensez à renouveler votre abonnement avant son expiration.</p>
                <p><a href="{{renewal_url}}" style="background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">Renouveler mon abonnement</a></p>
            ',
            
            'cancellation_confirmation' => '
                <h2>Bonjour {{user_name}},</h2>
                <p>Nous confirmons l\'annulation de votre abonnement <strong>{{plan_name}}</strong>.</p>
                <div style="background: #fee2e2; padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <p style="margin: 0;">Votre abonnement restera actif jusqu\'au <strong>{{end_date}}</strong>.</p>
                </div>
                <p>Après cette date, vous retrouverez automatiquement le plan gratuit avec ses fonctionnalités de base.</p>
                <p>Nous espérons vous revoir bientôt parmi nos abonnés !</p>
                <p><a href="https://i-tatitra.mg/pricing.php" style="background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">Voir nos offres</a></p>
            ',
            
            'reactivation_confirmation' => '
                <h2>Bonjour {{user_name}},</h2>
                <p>Excellente nouvelle ! 🎉</p>
                <p>Votre abonnement <strong>{{plan_name}}</strong> a été réactivé avec succès.</p>
                <div style="background: #dcfce7; padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <p style="margin: 0;">Vous pouvez à nouveau profiter de tous les avantages de votre plan premium.</p>
                </div>
                <p><a href="https://i-tatitra.mg/dashboard.php" style="background: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">Accéder à mon tableau de bord</a></p>
            ',
            
            'invoice_email' => '
                <h2 style="margin: 0 0 20px 0;">Votre facture I-Tatitra</h2>
                <p>Bonjour {{user_name}},</p>
                <p>Veuillez trouver ci-dessous les détails de votre facture.</p>
                <div style="background: #f3f4f6; border-radius: 8px; padding: 20px; margin: 20px 0;">
                    <h3 style="margin: 0 0 15px 0; color: #1f2937;">Facture {{invoice_number}}</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; color: #6b7280;">Date :</td>
                            <td style="padding: 8px 0; text-align: right;"><strong>{{invoice_date}}</strong></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; color: #6b7280;">Plan :</td>
                            <td style="padding: 8px 0; text-align: right;"><strong>{{plan_name}}</strong></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; color: #6b7280; border-top: 1px solid #e5e7eb;">Montant TTC :</td>
                            <td style="padding: 8px 0; text-align: right; border-top: 1px solid #e5e7eb;"><strong style="color: #059669; font-size: 18px;">{{amount}} {{currency}}</strong></td>
                        </tr>
                    </table>
                </div>
                <p style="text-align: center; margin: 25px 0;">
                    <a href="{{invoice_url}}" style="background: #3b82f6; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">Télécharger la facture PDF</a>
                </p>
                <p style="font-size: 14px; color: #6b7280; margin-top: 30px;">
                    Cette facture est également disponible dans votre espace client.<br>
                    Pour toute question concernant cette facture, contactez-nous à <a href="mailto:support@i-tatitra.mg" style="color: #3b82f6;">support@i-tatitra.mg</a>
                </p>
            ',
            
            'plan_change' => '
                <h2 style="margin: 0 0 20px 0;">Changement de plan confirmé</h2>
                <p>Bonjour {{user_name}},</p>
                <p>Votre changement de plan a été effectué avec succès.</p>
                <div style="background: #f3f4f6; border-radius: 8px; padding: 20px; margin: 20px 0;">
                    <h3 style="margin: 0 0 15px 0; color: #1f2937;">Détails du changement</h3>
                    <div style="padding: 15px 0;">
                        <p style="margin: 10px 0;"><span style="color: #6b7280;">Ancien plan :</span> <strong style="text-decoration: line-through;">{{old_plan}}</strong></p>
                        <p style="margin: 10px 0;"><span style="color: #6b7280;">Nouveau plan :</span> <strong style="color: #059669; font-size: 18px;">{{new_plan}}</strong></p>
                    </div>
                </div>
                <p>Les nouvelles fonctionnalités et limites de votre plan sont déjà actives.</p>
                <p style="text-align: center; margin-top: 25px;">
                    <a href="https://i-tatitra.mg/my-subscription" style="background: #3b82f6; color: white; padding: 10px 25px; text-decoration: none; border-radius: 5px; display: inline-block;">Voir mon abonnement</a>
                </p>
                <p style="font-size: 14px; color: #6b7280; margin-top: 30px;">
                    Si vous avez des questions sur votre nouveau plan, n\'hésitez pas à consulter notre <a href="https://i-tatitra.mg/pricing" style="color: #3b82f6;">page des tarifs</a> ou à nous contacter.
                </p>
            '
        ];
        
        $template = $templates[$template_name] ?? '';
        
        // Remplacer les variables simples
        foreach ($variables as $key => $value) {
            if ($value !== null) {
                $template = str_replace('{{' . $key . '}}', $value, $template);
            }
        }
        
        // Gérer les sections conditionnelles
        $template = preg_replace('/{{#\w+}}.*?{{\/\w+}}/s', '', $template);
        if (isset($variables['invoice_id']) && $variables['invoice_id']) {
            $template = str_replace(
                ['{{#invoice_id}}', '{{/invoice_id}}'],
                '',
                $template
            );
        }
        
        // Wrapper HTML complet
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . self::$fromName . '</title>
        </head>
        <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; background: #f9fafb;">
            <div style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center;">
                    <h1 style="color: white; margin: 0; font-size: 28px;">I-Tatitra</h1>
                    <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Votre plateforme d\'apprentissage en ligne</p>
                </div>
                <div style="padding: 30px;">
                    ' . $template . '
                    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 30px 0;">
                    <p style="color: #6b7280; font-size: 14px; text-align: center; margin: 0;">
                        © ' . date('Y') . ' I-Tatitra - Tous droits réservés<br>
                        Cet email a été envoyé automatiquement, merci de ne pas y répondre.
                    </p>
                </div>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Envoyer un email (mode dev ou production)
     */
    private static function sendEmail($to, $subject, $html_body) {
        if (self::$isDevelopment) {
            // En mode dev, sauvegarder dans un fichier log
            if (!is_dir(self::$logDir)) {
                mkdir(self::$logDir, 0777, true);
            }
            
            $logFile = self::$logDir . date('Y-m-d') . '_emails.log';
            $logEntry = "\n" . str_repeat('=', 60) . "\n";
            $logEntry .= "Date: " . date('Y-m-d H:i:s') . "\n";
            $logEntry .= "To: $to\n";
            $logEntry .= "Subject: $subject\n";
            $logEntry .= str_repeat('-', 60) . "\n";
            $logEntry .= "HTML Preview:\n";
            $logEntry .= strip_tags($html_body) . "\n";
            $logEntry .= str_repeat('=', 60) . "\n\n";
            
            file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
            
            return true;
        } else {
            // En production, utiliser mail() ou un service SMTP
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . self::$fromName . ' <' . self::$fromEmail . '>',
                'Reply-To: ' . self::$fromEmail,
                'X-Mailer: PHP/' . phpversion()
            ];
            
            return mail($to, $subject, $html_body, implode("\r\n", $headers));
        }
    }
}
