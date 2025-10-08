# Guide de Déploiement - I-Tatitra

## Vue d'ensemble

Ce guide détaille le processus de déploiement de la plateforme I-Tatitra en production, incluant la configuration serveur, la sécurité, et la maintenance.

## Prérequis Système

### Serveur Web
- **Apache 2.4+** ou **Nginx 1.18+**
- **PHP 8.2+** avec extensions requises
- **MySQL 8.0+** ou **MariaDB 10.6+**
- **SSL/TLS** certificat valide
- **Minimum 4GB RAM**, 8GB recommandé
- **Minimum 50GB stockage**, 100GB recommandé

### Extensions PHP Requises
```bash
# Extensions obligatoires
php-pdo
php-pdo-mysql
php-json
php-gd
php-curl
php-mbstring
php-xml
php-zip
php-intl
php-bcmath

# Extensions recommandées
php-opcache
php-apcu
php-redis (si Redis utilisé)
```

### Outils de Développement
```bash
# Node.js pour TailwindCSS
node >= 16.0.0
npm >= 8.0.0

# Composer pour dépendances PHP (si utilisé)
composer >= 2.0.0
```

## Installation Production

### 1. Préparation du Serveur

#### Configuration Apache
```apache
# /etc/apache2/sites-available/i-tatitra.conf
<VirtualHost *:80>
    ServerName i-tatitra.com
    DocumentRoot /var/www/i-tatitra
    
    # Redirection HTTPS
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</VirtualHost>

<VirtualHost *:443>
    ServerName i-tatitra.com
    DocumentRoot /var/www/i-tatitra
    
    # SSL Configuration
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    
    # Security Headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    
    # PHP Configuration
    php_value upload_max_filesize 50M
    php_value post_max_size 50M
    php_value max_execution_time 300
    php_value memory_limit 256M
    
    # Logs
    ErrorLog ${APACHE_LOG_DIR}/i-tatitra_error.log
    CustomLog ${APACHE_LOG_DIR}/i-tatitra_access.log combined
</VirtualHost>
```

#### Configuration Nginx (Alternative)
```nginx
# /etc/nginx/sites-available/i-tatitra
server {
    listen 80;
    server_name i-tatitra.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name i-tatitra.com;
    root /var/www/i-tatitra;
    index index.php index.html;
    
    # SSL Configuration
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512;
    
    # Security Headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header X-XSS-Protection "1; mode=block";
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains";
    
    # PHP Processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Static Files
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
    
    # Security
    location ~ /\. {
        deny all;
    }
    
    location ~ /(config|logs|database)/ {
        deny all;
    }
}
```

### 2. Déploiement des Fichiers

#### Structure de Déploiement
```bash
/var/www/i-tatitra/
├── public/              # Document root public
│   ├── index.php
│   ├── assets/
│   └── uploads/
├── app/                 # Code application (hors document root)
│   ├── config/
│   ├── controllers/
│   ├── models/
│   └── views/
├── storage/             # Fichiers temporaires et logs
│   ├── logs/
│   ├── cache/
│   └── sessions/
└── vendor/              # Dépendances (si Composer)
```

#### Script de Déploiement
```bash
#!/bin/bash
# deploy.sh

set -e

# Variables
DEPLOY_PATH="/var/www/i-tatitra"
BACKUP_PATH="/var/backups/i-tatitra"
REPO_URL="https://github.com/your-repo/i-tatitra.git"

echo "🚀 Début du déploiement I-Tatitra"

# Sauvegarde
echo "📦 Création de la sauvegarde..."
mkdir -p $BACKUP_PATH
tar -czf "$BACKUP_PATH/backup-$(date +%Y%m%d-%H%M%S).tar.gz" -C $DEPLOY_PATH .

# Mise à jour du code
echo "📥 Mise à jour du code..."
cd $DEPLOY_PATH
git pull origin main

# Installation des dépendances
echo "📦 Installation des dépendances..."
npm install --production
npm run build

# Permissions
echo "🔒 Configuration des permissions..."
chown -R www-data:www-data $DEPLOY_PATH
chmod -R 755 $DEPLOY_PATH
chmod -R 777 $DEPLOY_PATH/storage
chmod -R 777 $DEPLOY_PATH/uploads

# Cache
echo "🗑️ Nettoyage du cache..."
rm -rf $DEPLOY_PATH/storage/cache/*

# Base de données
echo "🗄️ Mise à jour de la base de données..."
php $DEPLOY_PATH/scripts/migrate.php

# Redémarrage des services
echo "🔄 Redémarrage des services..."
systemctl reload apache2
systemctl restart php8.2-fpm

echo "✅ Déploiement terminé avec succès!"
```

### 3. Configuration Base de Données

#### Création de la Base
```sql
-- Création utilisateur dédié
CREATE USER 'i_tatitra_prod'@'localhost' IDENTIFIED BY 'mot_de_passe_fort';
CREATE DATABASE i_tatitra_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON i_tatitra_prod.* TO 'i_tatitra_prod'@'localhost';
FLUSH PRIVILEGES;
```

#### Configuration PHP
```php
// config/database.php - Production
define('DB_HOST', 'localhost');
define('DB_NAME', 'i_tatitra_prod');
define('DB_USER', 'i_tatitra_prod');
define('DB_PASS', 'mot_de_passe_fort');

// Configuration PDO optimisée
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
    PDO::ATTR_PERSISTENT => true, // Connexions persistantes
];
```

### 4. Configuration Sécurité

#### Variables d'Environnement
```bash
# /etc/environment ou .env
ENVIRONMENT=production
DEBUG_MODE=false
PAYPAL_CLIENT_ID=your_production_client_id
PAYPAL_CLIENT_SECRET=your_production_secret
PAYPAL_MODE=live
ENCRYPTION_KEY=your_32_character_encryption_key
SESSION_SECRET=your_session_secret_key
```

#### Configuration PHP Production
```ini
; /etc/php/8.2/apache2/php.ini
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = /var/log/php/error.log
max_execution_time = 300
memory_limit = 256M
upload_max_filesize = 50M
post_max_size = 50M
session.cookie_secure = 1
session.cookie_httponly = 1
session.use_strict_mode = 1
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 4000
```

#### Firewall Configuration
```bash
# UFW Configuration
ufw default deny incoming
ufw default allow outgoing
ufw allow ssh
ufw allow 'Apache Full'
ufw enable

# Fail2ban pour protection brute force
apt install fail2ban
systemctl enable fail2ban
```

## Optimisation Performance

### 1. Cache et Optimisations

#### Configuration OPcache
```ini
; OPcache optimisé pour production
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=0
opcache.validate_timestamps=0
opcache.save_comments=0
opcache.fast_shutdown=1
```

#### Cache Redis (Optionnel)
```bash
# Installation Redis
apt install redis-server
systemctl enable redis-server

# Configuration PHP Redis
apt install php-redis
```

```php
// Utilisation Redis pour sessions
ini_set('session.save_handler', 'redis');
ini_set('session.save_path', 'tcp://127.0.0.1:6379');
```

### 2. Optimisation Base de Données

#### Configuration MySQL
```ini
# /etc/mysql/mysql.conf.d/mysqld.cnf
[mysqld]
innodb_buffer_pool_size = 2G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
query_cache_size = 128M
query_cache_type = 1
max_connections = 200
wait_timeout = 300
```

#### Index Recommandés
```sql
-- Index pour optimisation des requêtes fréquentes
CREATE INDEX idx_user_sessions ON user_sessions(user_id, last_activity);
CREATE INDEX idx_quiz_results ON quiz_results(user_id, quiz_id, completed_at);
CREATE INDEX idx_performance_metrics ON performance_metrics(recorded_at, type);
CREATE INDEX idx_course_progress ON course_progress(user_id, course_id);
```

### 3. CDN et Assets

#### Configuration CDN
```php
// config/cdn.php
define('CDN_URL', 'https://cdn.i-tatitra.com');
define('ASSETS_VERSION', '1.0.0');

function asset_url($path) {
    if (ENVIRONMENT === 'production') {
        return CDN_URL . '/' . $path . '?v=' . ASSETS_VERSION;
    }
    return '/' . $path;
}
```

#### Compression Assets
```bash
# Minification et compression
npm run build:production

# Compression Gzip
gzip -9 assets/css/style.css
gzip -9 assets/js/app.js
```

## Monitoring et Logs

### 1. Configuration Logs

#### Rotation des Logs
```bash
# /etc/logrotate.d/i-tatitra
/var/www/i-tatitra/storage/logs/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
    postrotate
        systemctl reload apache2
    endscript
}
```

#### Monitoring Système
```bash
# Installation monitoring tools
apt install htop iotop nethogs
apt install prometheus-node-exporter

# Monitoring personnalisé
crontab -e
# Vérification santé toutes les 5 minutes
*/5 * * * * /var/www/i-tatitra/scripts/health-check.sh
```

### 2. Alertes et Notifications

#### Script de Monitoring
```bash
#!/bin/bash
# scripts/health-check.sh

# Vérification base de données
mysql -u i_tatitra_prod -p'password' -e "SELECT 1" i_tatitra_prod > /dev/null 2>&1
if [ $? -ne 0 ]; then
    echo "ALERT: Database connection failed" | mail -s "I-Tatitra DB Alert" admin@i-tatitra.com
fi

# Vérification espace disque
DISK_USAGE=$(df -h /var/www/i-tatitra | awk 'NR==2 {print $5}' | sed 's/%//')
if [ $DISK_USAGE -gt 80 ]; then
    echo "ALERT: Disk usage is ${DISK_USAGE}%" | mail -s "I-Tatitra Disk Alert" admin@i-tatitra.com
fi

# Vérification charge système
LOAD=$(uptime | awk -F'load average:' '{print $2}' | awk '{print $1}' | sed 's/,//')
if (( $(echo "$LOAD > 5.0" | bc -l) )); then
    echo "ALERT: High system load: $LOAD" | mail -s "I-Tatitra Load Alert" admin@i-tatitra.com
fi
```

## Sauvegarde et Récupération

### 1. Stratégie de Sauvegarde

#### Script de Sauvegarde Automatique
```bash
#!/bin/bash
# scripts/backup.sh

BACKUP_DIR="/var/backups/i-tatitra"
DATE=$(date +%Y%m%d_%H%M%S)
RETENTION_DAYS=30

# Création répertoire
mkdir -p $BACKUP_DIR

# Sauvegarde base de données
mysqldump -u i_tatitra_prod -p'password' i_tatitra_prod | gzip > "$BACKUP_DIR/db_$DATE.sql.gz"

# Sauvegarde fichiers
tar -czf "$BACKUP_DIR/files_$DATE.tar.gz" -C /var/www/i-tatitra \
    --exclude='storage/cache' \
    --exclude='storage/logs' \
    --exclude='node_modules' \
    .

# Nettoyage anciennes sauvegardes
find $BACKUP_DIR -name "*.gz" -mtime +$RETENTION_DAYS -delete

# Upload vers stockage distant (optionnel)
# aws s3 sync $BACKUP_DIR s3://i-tatitra-backups/
```

#### Cron de Sauvegarde
```bash
# Sauvegarde quotidienne à 2h du matin
0 2 * * * /var/www/i-tatitra/scripts/backup.sh >> /var/log/backup.log 2>&1
```

### 2. Procédure de Récupération

#### Restauration Base de Données
```bash
# Arrêt de l'application
systemctl stop apache2

# Restauration DB
gunzip < /var/backups/i-tatitra/db_20250911_020000.sql.gz | mysql -u i_tatitra_prod -p'password' i_tatitra_prod

# Restauration fichiers
cd /var/www/i-tatitra
tar -xzf /var/backups/i-tatitra/files_20250911_020000.tar.gz

# Permissions
chown -R www-data:www-data /var/www/i-tatitra
chmod -R 755 /var/www/i-tatitra

# Redémarrage
systemctl start apache2
```

## Maintenance

### 1. Tâches de Maintenance Régulières

#### Nettoyage Automatique
```bash
#!/bin/bash
# scripts/maintenance.sh

# Nettoyage cache
rm -rf /var/www/i-tatitra/storage/cache/*

# Nettoyage sessions expirées
find /var/www/i-tatitra/storage/sessions -name "sess_*" -mtime +1 -delete

# Optimisation base de données
mysql -u i_tatitra_prod -p'password' i_tatitra_prod -e "OPTIMIZE TABLE performance_metrics, user_sessions, quiz_results;"

# Nettoyage logs anciens
find /var/www/i-tatitra/storage/logs -name "*.log" -mtime +7 -delete

# Analyse des performances
php /var/www/i-tatitra/scripts/performance-report.php
```

### 2. Mise à Jour de Sécurité

#### Procédure de Mise à Jour
```bash
# Mise à jour système
apt update && apt upgrade -y

# Mise à jour PHP
apt install php8.2 php8.2-fpm

# Redémarrage services
systemctl restart apache2
systemctl restart php8.2-fpm
systemctl restart mysql
```

## Checklist de Déploiement

### Pré-déploiement
- [ ] Tests complets en environnement de staging
- [ ] Sauvegarde complète de la production actuelle
- [ ] Vérification des certificats SSL
- [ ] Configuration des variables d'environnement
- [ ] Validation des permissions fichiers

### Déploiement
- [ ] Mise en mode maintenance
- [ ] Déploiement du code
- [ ] Migration base de données
- [ ] Compilation des assets
- [ ] Configuration du cache
- [ ] Tests de fumée

### Post-déploiement
- [ ] Vérification des logs d'erreur
- [ ] Test des fonctionnalités critiques
- [ ] Monitoring des performances
- [ ] Validation des paiements PayPal
- [ ] Test des notifications email
- [ ] Retrait du mode maintenance

---

*Guide de déploiement mis à jour le 11 septembre 2025 - Version 1.0*
