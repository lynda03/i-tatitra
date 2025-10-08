# Checklist de Sécurité pour Déploiement en Production

## 🔐 I-Tatitra - Guide de Sécurisation

---

## ⚡ **ACTIONS CRITIQUES AVANT DÉPLOIEMENT**

### 1. Configuration de la Base de Données
**Fichier**: `config/database.php`

#### ❌ Configuration actuelle (DANGEREUX en production):
```php
private $host = '127.0.0.1';
private $database = 'i_tatitra';
private $username = 'root';
private $password = '';  // ⚠️ MOT DE PASSE VIDE
```

#### ✅ Configuration recommandée:
```php
private $host = '127.0.0.1';
private $database = 'i_tatitra';
private $username = 'i_tatitra_user';  // Utilisateur dédié, non-root
private $password = 'VotreMotDePasseComplexe123!@#';  // Mot de passe fort
```

#### Commandes MySQL pour créer l'utilisateur:
```sql
-- Se connecter en tant que root
mysql -u root -p

-- Créer l'utilisateur dédié
CREATE USER 'i_tatitra_user'@'localhost' IDENTIFIED BY 'VotreMotDePasseComplexe123!@#';

-- Accorder uniquement les privilèges nécessaires
GRANT SELECT, INSERT, UPDATE, DELETE ON i_tatitra.* TO 'i_tatitra_user'@'localhost';

-- Appliquer les changements
FLUSH PRIVILEGES;

-- Vérifier les privilèges
SHOW GRANTS FOR 'i_tatitra_user'@'localhost';
```

---

### 2. Configuration PHP (php.ini)

#### ❌ En développement:
```ini
display_errors = On
display_startup_errors = On
error_reporting = E_ALL
```

#### ✅ En production:
```ini
display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL
log_errors = On
error_log = /var/log/php/error.log

; Performance
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0

; Sécurité
expose_php = Off
allow_url_fopen = Off
allow_url_include = Off
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
```

---

### 3. Configuration PayPal
**Fichier**: `config/paypal.php`

#### ❌ Mode actuel (Sandbox):
```php
define('PAYPAL_MODE', 'sandbox');
define('PAYPAL_CLIENT_ID_SANDBOX', 'AQlMhZTgmXOG...');
define('PAYPAL_CLIENT_SECRET_SANDBOX', 'ELlMhZTgmXOG...');
```

#### ✅ Mode production:
```php
define('PAYPAL_MODE', 'live');  // ⚠️ CHANGER EN 'live'
define('PAYPAL_CLIENT_ID_LIVE', 'VotreCléClientProduction');
define('PAYPAL_CLIENT_SECRET_LIVE', 'VotreCléSecrèteProduction');
```

**Comment obtenir les clés de production**:
1. Aller sur https://developer.paypal.com
2. Se connecter avec le compte business PayPal
3. My Apps & Credentials → Live
4. Créer une app ou utiliser une app existante
5. Copier Client ID et Secret

---

### 4. Configuration Email
**Fichier**: `config/email.php`

#### À compléter:
```php
define('SMTP_HOST', 'smtp.votrefournisseur.com');  // Ex: smtp.gmail.com
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'noreply@i-tatitra.com');
define('SMTP_PASSWORD', 'VotreMotDePasseEmail');  // ⚠️ À configurer
define('SMTP_FROM_EMAIL', 'noreply@i-tatitra.com');
define('SMTP_FROM_NAME', 'I-Tatitra');
```

**Recommandations**:
- Utiliser un service SMTP dédié (SendGrid, Mailgun, AWS SES)
- Activer l'authentification 2FA sur le compte email
- Utiliser un "App Password" si Gmail/Outlook

---

### 5. HTTPS et Certificat SSL

#### ⚠️ Obligatoire pour la production

**Étapes**:
1. Obtenir un certificat SSL (Let's Encrypt gratuit, ou commercial)
2. Installer le certificat sur le serveur Apache/Nginx
3. Forcer HTTPS dans .htaccess:

```apache
# Forcer HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Sécurité Headers
Header always set X-Frame-Options "SAMEORIGIN"
Header always set X-Content-Type-Options "nosniff"
Header always set X-XSS-Protection "1; mode=block"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
Header always set Permissions-Policy "geolocation=(), microphone=(), camera=()"
```

4. Mettre à jour `config/constants.php`:
```php
define('SITE_URL', 'https://www.i-tatitra.com');  // Avec HTTPS
```

5. Mettre à jour `config/session.php`:
```php
ini_set('session.cookie_secure', 1);  // Cookies seulement sur HTTPS
```

---

### 6. Permissions des Fichiers et Dossiers

```bash
# Se placer dans le dossier du projet
cd /var/www/i-tatitra

# Fichiers: lecture seule
find . -type f -exec chmod 644 {} \;

# Dossiers: lecture et exécution
find . -type d -exec chmod 755 {} \;

# Dossiers spéciaux: écriture nécessaire
chmod 775 uploads/
chmod 775 logs/
chmod 775 cache/

# Configuration: plus restrictif
chmod 750 config/
chmod 640 config/*.php

# Propriétaire: utilisateur web server
chown -R www-data:www-data .

# Ou pour Apache sur certains systèmes:
chown -R apache:apache .
```

---

### 7. Protection Apache avec .htaccess

#### .htaccess racine (à créer ou modifier):
```apache
# Protection basique
Options -Indexes
ServerSignature Off

# Bloquer l'accès aux fichiers sensibles
<FilesMatch "\.(env|log|sql|md|json|lock)$">
    Order Deny,Allow
    Deny from all
</FilesMatch>

# Protéger les fichiers de configuration
<FilesMatch "(composer\.(json|lock)|package\.(json|lock))$">
    Order Deny,Allow
    Deny from all
</FilesMatch>

# Bloquer les fichiers commençant par un point
<FilesMatch "^\.">
    Order Deny,Allow
    Deny from all
</FilesMatch>

# Protection XSS
<IfModule mod_headers.c>
    Header set X-XSS-Protection "1; mode=block"
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
</IfModule>

# Limite de taille d'upload
php_value upload_max_filesize 10M
php_value post_max_size 10M
```

---

## 🔒 **CHECKLIST DE SÉCURITÉ COMPLÈTE**

### Configuration Serveur
- [ ] PHP 8.2+ installé
- [ ] `display_errors = Off` dans php.ini
- [ ] `log_errors = On` avec chemin de log configuré
- [ ] OPcache activé et configuré
- [ ] `expose_php = Off`
- [ ] Limite mémoire appropriée (128M minimum)
- [ ] Limite temps d'exécution (max_execution_time = 60)

### Base de Données
- [ ] Utilisateur MySQL dédié (non-root)
- [ ] Mot de passe complexe configuré
- [ ] Privilèges minimaux accordés
- [ ] Connexions externes désactivées (si non nécessaire)
- [ ] Sauvegardes automatiques configurées (cron job)
- [ ] Sauvegardes testées et restaurables

### HTTPS et Certificats
- [ ] Certificat SSL installé et valide
- [ ] HTTPS forcé via .htaccess
- [ ] HSTS activé (Strict-Transport-Security)
- [ ] Certificat vérifié sur https://www.ssllabs.com/

### Configuration Application
- [ ] `config/database.php` - Credentials sécurisés
- [ ] `config/paypal.php` - Mode 'live' et clés production
- [ ] `config/email.php` - SMTP configuré
- [ ] `config/constants.php` - SITE_URL avec HTTPS
- [ ] `.gitignore` présent et correctement configuré

### Fichiers et Permissions
- [ ] Permissions fichiers: 644
- [ ] Permissions dossiers: 755
- [ ] Dossier config/: 750
- [ ] Fichiers config/*.php: 640
- [ ] Dossiers uploads/, logs/, cache/: 775 avec propriétaire web server
- [ ] .htaccess de protection présents (config/, logs/, cache/)

### Sécurité Web
- [ ] Fichiers de test supprimés (test-*.php, debug-*.php)
- [ ] Fichiers obsolètes supprimés (*-old.php, *-broken.php)
- [ ] Scripts de maintenance sécurisés ou supprimés
- [ ] Headers de sécurité configurés (X-Frame-Options, etc.)
- [ ] CSRF protection active sur tous les formulaires
- [ ] Rate limiting configuré

### PayPal et Paiements
- [ ] Mode PayPal en 'live'
- [ ] Clés API production configurées
- [ ] Webhook URL configuré dans le dashboard PayPal
- [ ] URL de retour pointant vers le domaine production
- [ ] Tests de paiement effectués en production

### Email et Notifications
- [ ] SMTP configuré avec credentials valides
- [ ] Emails de test envoyés avec succès
- [ ] Templates d'email vérifiés
- [ ] Expéditeur configuré (From:)
- [ ] Rate limiting email activé

### Monitoring et Logs
- [ ] SystemMonitor configuré avec alertes
- [ ] Logs PHP accessibles et surveillés
- [ ] Logs Apache/Nginx accessibles
- [ ] Rotation des logs configurée (logrotate)
- [ ] Espace disque surveillé
- [ ] Monitoring uptime externe (UptimeRobot, Pingdom)

### Backups
- [ ] Backup automatique BDD (quotidien minimum)
- [ ] Backup fichiers uploads/ (hebdomadaire minimum)
- [ ] Backups stockés hors serveur
- [ ] Procédure de restauration testée
- [ ] Retention définie (ex: 30 jours)

### Tests Avant Mise en Production
- [ ] Inscription nouvel utilisateur fonctionne
- [ ] Connexion fonctionne pour tous les rôles
- [ ] Formulaires protégés par CSRF
- [ ] Upload de fichiers fonctionne et sécurisé
- [ ] Paiement PayPal testé en production
- [ ] Emails envoyés correctement
- [ ] Permissions par rôle vérifiées
- [ ] Mode examen sécurisé testé
- [ ] Responsive design vérifié
- [ ] Performance testée (temps de chargement)

---

## 🛡️ **MESURES DE SÉCURITÉ AVANCÉES**

### Fail2Ban (Protection anti-bruteforce)
```bash
# Installer Fail2Ban
apt-get install fail2ban

# Créer une règle pour I-Tatitra
nano /etc/fail2ban/filter.d/i-tatitra.conf
```

Contenu:
```ini
[Definition]
failregex = ^<HOST> .* "POST /login.php
            ^<HOST> .* "POST /api/auth/login.php
ignoreregex =
```

Jail configuration:
```ini
[i-tatitra]
enabled = true
filter = i-tatitra
logpath = /var/log/apache2/access.log
maxretry = 5
bantime = 3600
findtime = 600
```

### WAF (Web Application Firewall)
Installer ModSecurity:
```bash
apt-get install libapache2-mod-security2
```

### Rate Limiting Nginx
```nginx
limit_req_zone $binary_remote_addr zone=login:10m rate=5r/m;

location /login.php {
    limit_req zone=login burst=10 nodelay;
}
```

---

## 📊 **MONITORING RECOMMANDÉ**

### Services Externes (Gratuits)
1. **UptimeRobot** - Monitoring uptime (gratuit jusqu'à 50 moniteurs)
2. **Pingdom** - Tests de performance
3. **Google Search Console** - Surveiller indexation et erreurs
4. **Cloudflare** - CDN + Protection DDoS (gratuit)

### Logs à Surveiller
- `/var/log/apache2/error.log` - Erreurs serveur
- `/var/log/php/error.log` - Erreurs PHP
- `/var/www/i-tatitra/logs/` - Logs application
- `/var/log/mysql/error.log` - Erreurs MySQL
- `/var/log/fail2ban.log` - Tentatives d'intrusion

---

## 🚨 **PLAN D'URGENCE**

### En cas de problème critique

#### 1. Mise en maintenance
Créer `maintenance.php` à la racine:
```php
<?php
http_response_code(503);
header('Retry-After: 3600');
?>
<!DOCTYPE html>
<html>
<body>
    <h1>Maintenance en cours</h1>
    <p>Le site sera de retour sous peu.</p>
</body>
</html>
```

Modifier `.htaccess`:
```apache
RewriteEngine On
RewriteCond %{REQUEST_URI} !^/maintenance\.php$
RewriteRule ^(.*)$ /maintenance.php [L,R=503]
```

#### 2. Rollback rapide
```bash
# Restaurer la BDD
mysql -u root -p i_tatitra < backup_YYYYMMDD.sql

# Restaurer les fichiers
rsync -av backup_files/ /var/www/i-tatitra/
```

#### 3. Contacts d'urgence
Créer un document avec:
- Contact hébergeur
- Contact support PayPal
- Contact expert sécurité
- Procédures de restauration

---

## ✅ **VALIDATION FINALE**

### Tests de Sécurité Externes
1. **SSL Labs**: https://www.ssllabs.com/ssltest/
   - Objectif: Note A ou A+

2. **Security Headers**: https://securityheaders.com/
   - Objectif: Note A

3. **Observatory Mozilla**: https://observatory.mozilla.org/
   - Objectif: Score 80+

### Tests de Pénétration
Considérer un audit de sécurité professionnel:
- Scan de vulnérabilités (Nessus, OpenVAS)
- Test d'intrusion (Pentest)
- Audit de code source

---

## 📞 **SUPPORT ET RESSOURCES**

### Documentation Officielle
- PHP Security: https://www.php.net/manual/en/security.php
- OWASP Top 10: https://owasp.org/www-project-top-ten/
- PayPal Integration: https://developer.paypal.com/docs/

### Communautés
- Stack Overflow: https://stackoverflow.com/
- Reddit r/PHP: https://reddit.com/r/PHP
- Reddit r/webdev: https://reddit.com/r/webdev

---

**Date de création**: 2025-10-07
**Version**: 1.0
**Maintenir ce document à jour** après chaque modification de sécurité
