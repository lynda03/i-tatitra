# Documentation du Système de Notifications Email I-Tatitra

## Vue d'ensemble

Le système de notifications email de I-Tatitra gère l'envoi automatique et manuel d'emails liés à la monétisation et aux abonnements. Il supporte deux modes : développement (logs) et production (envoi réel).

## Architecture

### 1. EmailHelper (`/includes/email_helper.php`)

Classe principale gérant tous les types d'emails :

#### Méthodes disponibles :

```php
// Confirmation de paiement
EmailHelper::sendPaymentConfirmation($user_id, $payment_id)

// Rappel d'expiration d'abonnement  
EmailHelper::sendExpirationReminder($user_id, $days_until_expiration)

// Confirmation d'annulation
EmailHelper::sendCancellationConfirmation($user_id)

// Confirmation de réactivation
EmailHelper::sendReactivationConfirmation($user_id)

// Envoi de facture
EmailHelper::sendInvoiceEmail($user_id, $invoice_id)

// Notification de changement de plan
EmailHelper::sendPlanChangeNotification($user_id, $old_plan, $new_plan)

// Rappels automatiques (CRON)
EmailHelper::sendAutomaticExpirationReminders()
```

### 2. Configuration (`/config/email.php`)

```php
return [
    'mode' => 'development', // ou 'production'
    'from_email' => 'noreply@i-tatitra.mg',
    'from_name' => 'I-Tatitra',
    'support_email' => 'support@i-tatitra.mg',
    'log_directory' => '/opt/lampp/htdocs/I-Tatitra/logs/emails/',
    'log_retention_days' => 30
];
```

### 3. Script CRON (`/cron/send-email-reminders.php`)

Exécution quotidienne recommandée à 9h00 :

```bash
0 9 * * * /usr/bin/php /opt/lampp/htdocs/I-Tatitra/cron/send-email-reminders.php
```

Fonctionnalités :
- Envoi des rappels J-7, J-3, J-1 avant expiration
- Marquage dans la DB pour éviter les doublons
- Nettoyage automatique des logs anciens
- Journalisation complète

### 4. Base de données

Colonnes ajoutées à `user_subscriptions` :
- `reminder_sent_7days` : Flag rappel 7 jours
- `reminder_sent_3days` : Flag rappel 3 jours  
- `reminder_sent_1day` : Flag rappel 1 jour

Trigger automatique pour reset lors du renouvellement.

## Intégration dans les workflows

### Paiement réussi
Dans `/api/process-payment.php` :
```php
if ($payment_intent->status === 'succeeded') {
    EmailHelper::sendPaymentConfirmation($user_id, $payment_id);
}
```

### Annulation d'abonnement
Dans `/api/manage-subscription.php` :
```php
case 'cancel':
    // Update DB...
    EmailHelper::sendCancellationConfirmation($user_id);
```

### Réactivation d'abonnement
```php
case 'reactivate':
    // Update DB...
    EmailHelper::sendReactivationConfirmation($user_id);
```

## Mode développement

En mode développement, les emails sont sauvegardés dans `/logs/emails/` au format JSON :

```json
{
    "to": "user@example.com",
    "subject": "Confirmation de paiement",
    "body": "<!-- HTML content -->",
    "headers": "From: I-Tatitra...",
    "timestamp": "2025-08-17 09:00:00"
}
```

## Mode production

En mode production, les emails sont envoyés via la fonction PHP `mail()`.

Pour passer en production :
1. Éditer `/config/email.php`
2. Changer `'mode' => 'production'`
3. Optionnel : Configurer SMTP pour meilleure délivrabilité

## Tests

### Page de test admin

Accéder à `/test-email-notifications.php` pour :
- Tester tous les types d'emails
- Voir les logs récents
- Vérifier les templates
- Simuler différents scénarios

### Test manuel du CRON

```bash
php /opt/lampp/htdocs/I-Tatitra/cron/send-email-reminders.php
```

## Templates HTML

Tous les templates utilisent :
- CSS inline pour compatibilité maximale
- Design responsive
- Couleurs de marque I-Tatitra
- Liens call-to-action clairs
- Footer avec infos de contact

## Sécurité

- Toutes les requêtes DB utilisent PDO avec prepared statements
- Validation des user_id avant envoi
- Protection contre les injections dans les templates
- Logs sécurisés avec permissions restrictives

## Monitoring

### Logs CRON
```bash
tail -f /opt/lampp/htdocs/I-Tatitra/logs/cron.log
```

### Logs emails (dev mode)
```bash
ls -la /opt/lampp/htdocs/I-Tatitra/logs/emails/
```

## Dépannage

### Emails non reçus
1. Vérifier le mode (dev/prod) dans `/config/email.php`
2. Vérifier les logs CRON
3. Tester avec la page de test admin
4. Vérifier les flags de rappel dans la DB

### Doublons de rappels
- Les flags `reminder_sent_*` empêchent les doublons
- Reset automatique lors du renouvellement

### Performance
- Les requêtes utilisent des index sur les dates d'expiration
- Limite de batch pour éviter les timeouts
- Nettoyage automatique des logs anciens

## Améliorations futures

1. **SMTP/Transactionnel** : Intégrer SendGrid, Mailgun ou autre
2. **Templates multilingues** : Support français/anglais
3. **Tracking** : Ouvertures, clics, bounces
4. **Queue system** : Redis/RabbitMQ pour envoi asynchrone
5. **Préférences utilisateur** : Opt-out par type d'email
6. **Tests automatisés** : PHPUnit pour validation
7. **Webhooks** : Notifications temps réel des événements

## Support

Pour toute question ou problème :
- Email : support@i-tatitra.mg
- Documentation : `/docs/EMAIL_NOTIFICATIONS.md`
- Logs : `/logs/emails/` et `/logs/cron.log`
