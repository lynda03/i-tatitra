#!/bin/bash

# Configuration de l'intégration des notifications email pour I-Tatitra
# Ce script configure les colonnes de base de données et le CRON pour les rappels automatiques

echo "=== Configuration des notifications email I-Tatitra ==="
echo ""

# Exécuter les modifications de la base de données
echo "1. Ajout des colonnes de suivi des rappels dans la base de données..."
mysql -u root -p i_tatitra < /opt/lampp/htdocs/I-Tatitra/sql/add_email_reminder_columns.sql
if [ $? -eq 0 ]; then
    echo "   ✓ Colonnes ajoutées avec succès"
else
    echo "   ✗ Erreur lors de l'ajout des colonnes"
    exit 1
fi

# Créer le répertoire de logs s'il n'existe pas
echo ""
echo "2. Création des répertoires de logs..."
mkdir -p /opt/lampp/htdocs/I-Tatitra/logs/emails
chmod 755 /opt/lampp/htdocs/I-Tatitra/logs
chmod 755 /opt/lampp/htdocs/I-Tatitra/logs/emails
echo "   ✓ Répertoires créés"

# Configurer le CRON pour les rappels automatiques
echo ""
echo "3. Configuration du CRON pour les rappels automatiques..."
echo ""
echo "Ajoutez la ligne suivante à votre crontab (crontab -e) :"
echo ""
echo "# Envoi quotidien des rappels d'expiration d'abonnement I-Tatitra (à 9h00)"
echo "0 9 * * * /usr/bin/php /opt/lampp/htdocs/I-Tatitra/cron/send-email-reminders.php >> /opt/lampp/htdocs/I-Tatitra/logs/cron.log 2>&1"
echo ""

# Créer un fichier de configuration email si nécessaire
echo "4. Création du fichier de configuration email..."
CONFIG_FILE="/opt/lampp/htdocs/I-Tatitra/config/email.php"
if [ ! -f "$CONFIG_FILE" ]; then
    cat > "$CONFIG_FILE" << 'EOF'
<?php
// Configuration des emails
return [
    // Mode : 'development' pour les logs, 'production' pour l'envoi réel
    'mode' => 'development',
    
    // Informations de l'expéditeur
    'from_email' => 'noreply@i-tatitra.mg',
    'from_name' => 'I-Tatitra',
    
    // Email de support
    'support_email' => 'support@i-tatitra.mg',
    
    // Configuration SMTP (pour une utilisation future)
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'username' => '',
        'password' => '',
        'encryption' => 'tls'
    ],
    
    // Répertoire des logs
    'log_directory' => '/opt/lampp/htdocs/I-Tatitra/logs/emails/',
    
    // Durée de rétention des logs en jours
    'log_retention_days' => 30
];
EOF
    echo "   ✓ Fichier de configuration créé"
else
    echo "   ✓ Fichier de configuration existe déjà"
fi

echo ""
echo "=== Configuration terminée ==="
echo ""
echo "Actions recommandées :"
echo "1. Vérifiez la configuration email dans /opt/lampp/htdocs/I-Tatitra/config/email.php"
echo "2. Passez en mode 'production' quand vous êtes prêt à envoyer de vrais emails"
echo "3. Configurez le CRON avec la commande : crontab -e"
echo "4. Testez les notifications via /opt/lampp/htdocs/I-Tatitra/test-email-notifications.php"
echo ""
echo "Pour tester manuellement l'envoi des rappels :"
echo "php /opt/lampp/htdocs/I-Tatitra/cron/send-email-reminders.php"
echo ""
