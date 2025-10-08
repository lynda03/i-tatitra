<?php
/**
 * Script CRON pour l'envoi automatique de notifications
 * À exécuter quotidiennement : 0 9 * * * /usr/bin/php /path/to/cron/notifications.php
 */

require_once '../config/constants.php';
require_once '../models/User.php';
require_once '../models/Notification.php';

try {
    $userModel = new User();
    $notificationModel = new Notification();
    
    echo "Début du traitement des notifications automatiques...\n";
    
    // 1. Rappels d'étude pour les utilisateurs inactifs
    $inactiveUsers = $userModel->getInactiveUsers(7); // 7 jours d'inactivité
    foreach ($inactiveUsers as $user) {
        $notificationModel->createReminderNotification($user['id'], 'study');
        echo "Rappel d'étude envoyé à {$user['email']}\n";
    }
    
    // 2. Encouragements pour les utilisateurs réguliers
    $regularUsers = $userModel->getRegularUsers();
    foreach ($regularUsers as $user) {
        // Vérifier s'ils n'ont pas passé d'examen récemment
        $lastExam = $userModel->getLastExamDate($user['id']);
        if (!$lastExam || strtotime($lastExam) < strtotime('-3 days')) {
            $notificationModel->createReminderNotification($user['id'], 'exam');
            echo "Rappel d'examen envoyé à {$user['email']}\n";
        }
    }
    
    // 3. Nettoyage des anciennes notifications
    $cleaned = $notificationModel->cleanup(30);
    echo "Nettoyage terminé : {$cleaned} notifications supprimées\n";
    
    // 4. Notifications de badges automatiques
    $usersForBadges = $userModel->getUsersEligibleForBadges();
    foreach ($usersForBadges as $user) {
        $badges = $userModel->checkAndAwardBadges($user['id']);
        foreach ($badges as $badge) {
            $notificationModel->createBadgeNotification($user['id'], $badge);
            echo "Badge {$badge} attribué à {$user['email']}\n";
        }
    }
    
    echo "Traitement terminé avec succès.\n";
    
} catch (Exception $e) {
    echo "Erreur lors du traitement : " . $e->getMessage() . "\n";
    exit(1);
}
?>