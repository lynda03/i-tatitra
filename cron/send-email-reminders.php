<?php
/**
 * Script CRON pour envoyer les rappels d'expiration automatiques
 * À exécuter quotidiennement via crontab
 * Exemple: 0 9 * * * /usr/bin/php /opt/lampp/htdocs/I-Tatitra/cron/send-email-reminders.php
 */

// Définir le chemin de base
define('BASE_PATH', dirname(__DIR__));

// Charger les dépendances
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/email_helper.php';

// Log de début
$log_file = BASE_PATH . '/logs/cron.log';
$log_message = "[" . date('Y-m-d H:i:s') . "] Début de l'envoi des rappels d'expiration\n";
file_put_contents($log_file, $log_message, FILE_APPEND);

try {
    // Envoyer les rappels automatiques
    $total_sent = EmailHelper::sendAutomaticExpirationReminders();
    
    // Log de succès
    $log_message = "[" . date('Y-m-d H:i:s') . "] Rappels envoyés avec succès: $total_sent emails\n";
    file_put_contents($log_file, $log_message, FILE_APPEND);
    
    echo "Rappels d'expiration envoyés: $total_sent\n";
    
} catch (Exception $e) {
    // Log d'erreur
    $log_message = "[" . date('Y-m-d H:i:s') . "] ERREUR: " . $e->getMessage() . "\n";
    file_put_contents($log_file, $log_message, FILE_APPEND);
    
    echo "Erreur lors de l'envoi des rappels: " . $e->getMessage() . "\n";
    exit(1);
}

// Nettoyer les anciens logs d'emails (garder seulement les 30 derniers jours)
$email_log_dir = BASE_PATH . '/logs/emails/';
if (is_dir($email_log_dir)) {
    $files = glob($email_log_dir . '*.log');
    $thirty_days_ago = strtotime('-30 days');
    
    foreach ($files as $file) {
        if (filemtime($file) < $thirty_days_ago) {
            unlink($file);
            $log_message = "[" . date('Y-m-d H:i:s') . "] Log supprimé: " . basename($file) . "\n";
            file_put_contents($log_file, $log_message, FILE_APPEND);
        }
    }
}

echo "Script terminé avec succès\n";
exit(0);
?>
