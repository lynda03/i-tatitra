# 🚀 Guide Rapide - I-Tatitra

## Démarrage en 5 Minutes

---

## 📦 **INSTALLATION RAPIDE**

### 1️⃣ Première Installation

```bash
# 1. Accéder au script d'installation
http://localhost/I-Tatitra/setup.php

# 2. Suivre l'assistant (5 étapes)
# - Configuration BDD
# - Import SQL
# - Création compte admin
# - Permissions
# - Finalisation

# 3. IMPORTANT: Supprimer setup.php après
rm setup.php
```

### 2️⃣ Vérification Configuration

```bash
# Via ligne de commande
php check-config.php

# Ou via navigateur (connexion admin requise)
http://localhost/I-Tatitra/check-config.php

# Objectif: 0 erreur critique
```

---

## 🔧 **CONFIGURATION**

### Variables Essentielles (.env)

```bash
# 1. Copier le template
cp .env.example .env

# 2. Éditer les valeurs critiques
nano .env

# Minimum requis:
DB_PASSWORD=VotreMotDePasse123!
SMTP_PASSWORD=VotreMotDePasseEmail
PAYPAL_MODE=live
PAYPAL_CLIENT_ID_LIVE=VotreCléProduction
```

### Fichiers à Configurer

| Fichier | Critique | Action |
|---------|----------|--------|
| `config/database.php` | 🔴 Oui | Mot de passe MySQL |
| `config/email.php` | 🟡 Recommandé | Credentials SMTP |
| `config/paypal.php` | 🟡 Si utilisé | Mode 'live' + clés |
| `.htaccess` | 🔴 Oui | Activer HTTPS en prod |

---

## ✅ **CHECKLIST PRE-PRODUCTION**

```
Configuration:
☐ Mot de passe MySQL ≠ vide
☐ Email SMTP configuré
☐ PayPal en mode 'live' (si utilisé)
☐ HTTPS activé dans .htaccess
☐ display_errors = Off dans .htaccess

Sécurité:
☐ Aucun fichier test-*.php présent
☐ Aucun fichier debug-*.php présent
☐ setup.php supprimé
☐ .htaccess protection actifs (config, logs, cache)
☐ check-config.php → 0 erreur critique

Permissions:
☐ Fichiers: 644
☐ Dossiers: 755
☐ config/: 750
☐ uploads/, logs/, cache/: 775

Tests:
☐ Inscription fonctionne
☐ Connexion fonctionne (3 rôles)
☐ Upload fichiers OK
☐ Paiement PayPal OK
☐ Emails envoyés
```

---

## 🔒 **ACTIVATION HTTPS (Production)**

### Dans .htaccess, décommenter:

```apache
# 1. Désactiver les erreurs
php_flag display_errors Off

# 2. Forcer HTTPS
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# 3. HSTS
Header always set Strict-Transport-Security "max-age=31536000"
```

### Dans config/constants.php:

```php
define('SITE_URL', 'https://www.i-tatitra.com');
```

---

## 🛠️ **COMMANDES UTILES**

### Développement

```bash
# Compiler CSS
npm run build

# Watch CSS (développement)
npm run dev

# Vérifier configuration
php check-config.php

# Tester syntaxe PHP
php -l fichier.php
```

### Base de Données

```bash
# Importer
mysql -u root -p i_tatitra < i_tatitra.sql

# Exporter (backup)
mysqldump -u root -p i_tatitra > backup_$(date +%Y%m%d).sql

# Créer utilisateur dédié
mysql -u root -p
> CREATE USER 'i_tatitra_user'@'localhost' IDENTIFIED BY 'MotDePasse123!';
> GRANT SELECT,INSERT,UPDATE,DELETE ON i_tatitra.* TO 'i_tatitra_user'@'localhost';
> FLUSH PRIVILEGES;
```

### Permissions (Linux/Mac)

```bash
# Fichiers
find . -type f -exec chmod 644 {} \;

# Dossiers
find . -type d -exec chmod 755 {} \;

# Dossiers spéciaux
chmod 775 uploads/ logs/ cache/
chmod 750 config/
chmod 640 config/*.php
```

---

## 📂 **STRUCTURE DU PROJET**

```
I-Tatitra/
├── config/          # Configurations (protégé)
├── controllers/     # Logique métier
├── models/          # Accès données
├── views/           # Templates
├── api/             # Endpoints REST
├── utils/           # Outils (Security, Cache, etc.)
├── admin/           # Interface admin
├── instructor/      # Interface instructeur
├── tests/           # Tests automatisés
├── uploads/         # Fichiers utilisateurs
├── logs/            # Logs système
├── cache/           # Cache fichiers
└── assets/          # CSS, JS, images
```

---

## 🔑 **ACCÈS PAR DÉFAUT**

Après installation via setup.php:

**Administrateur**:
- Email: Celui configuré dans setup.php
- Mot de passe: Celui configuré dans setup.php

**Dashboards**:
- Admin: `/admin-dashboard.php`
- Instructeur: `/instructor-dashboard.php`
- Étudiant: `/student-dashboard.php`

**Outils**:
- Tests: `/tests/` (admin uniquement)
- Config Check: `/check-config.php` (admin uniquement)

---

## 🚨 **DÉPANNAGE RAPIDE**

### Problème: Erreur de connexion BDD

```bash
# Vérifier credentials
php check-config.php

# Tester manuellement
mysql -u root -p -h 127.0.0.1 i_tatitra
```

### Problème: Fichiers non uploadés

```bash
# Vérifier permissions
ls -la uploads/
chmod 775 uploads/
chown www-data:www-data uploads/  # Linux
```

### Problème: CSS non chargé

```bash
# Recompiler
npm run build

# Vider cache navigateur
Ctrl + Shift + R
```

### Problème: Erreur 500

```bash
# Activer affichage erreurs temporairement
# Dans .htaccess, temporairement:
php_flag display_errors On

# Voir les logs
tail -f logs/error.log
```

---

## 📊 **MONITORING**

### Vérifications Quotidiennes

```bash
# 1. Vérifier logs d'erreurs
tail -n 100 logs/error.log

# 2. Vérifier espace disque
df -h

# 3. Vérifier sauvegardes
ls -lh backups/

# 4. Tester site
curl -I https://www.i-tatitra.com
```

### Vérifications Hebdomadaires

```bash
# 1. Relancer check-config
php check-config.php

# 2. Vérifier mises à jour
composer outdated
npm outdated

# 3. Tester restore backup
mysql -u root -p i_tatitra_test < backup_latest.sql
```

---

## 📚 **DOCUMENTATION COMPLÈTE**

| Fichier | Description | Quand le lire |
|---------|-------------|---------------|
| **LIRE_MOI_IMPORTANT.md** | Résumé corrections | En premier |
| **RESUME_FINAL_CORRECTIONS.md** | Rapport complet | Comprendre tout |
| **SECURITE_PRODUCTION.md** | Guide déploiement | Avant prod |
| **ANALYSE_PROBLEMES.md** | Problèmes détectés | Pour détails |
| **GUIDE_RAPIDE.md** | Ce fichier | Usage quotidien |
| **CLAUDE.md** | Architecture code | Développement |

---

## 🎯 **WORKFLOW MISE EN PRODUCTION**

### Étape par Étape

```bash
# 1. Développement local OK
npm run build
php check-config.php  # 0 erreur

# 2. Staging/Pré-production
git push staging
# Tester toutes les fonctionnalités

# 3. Configuration production
# Éditer .env avec vraies valeurs
# Activer HTTPS dans .htaccess
# Configurer PayPal mode 'live'

# 4. Déploiement
git push production
# ou rsync vers serveur

# 5. Post-déploiement
php check-config.php  # Sur serveur
# Tester tous les workflows
# Vérifier SSL (ssllabs.com)
# Configurer monitoring
# Configurer sauvegardes

# 6. Nettoyage
rm setup.php
rm check-config.php  # Optionnel en prod
```

---

## ⚡ **TIPS & ASTUCES**

### Performance

```php
// Activer cache en production
// Dans config/cache.php
define('CACHE_ENABLED', true);

// Utiliser les fonctions cache
$data = cache_remember('key', 3600, function() {
    return expensiveOperation();
});
```

### Sécurité

```php
// Toujours utiliser SessionManager
SessionManager::requireAuth();
SessionManager::requireRole('admin');

// Toujours valider les entrées
$input = Security::sanitizeInput($_POST['data']);

// Toujours vérifier CSRF
Security::verifyCSRFToken($_POST['_token']);
```

### Debugging

```php
// Logs personnalisés
error_log("Debug: " . print_r($data, true));

// Avec context
error_log("User $userId performed action X");
```

---

## 📞 **SUPPORT**

### En cas de problème

1. Consulter [SECURITE_PRODUCTION.md](SECURITE_PRODUCTION.md)
2. Vérifier les logs: `logs/error.log`
3. Lancer: `php check-config.php`
4. Vérifier [ANALYSE_PROBLEMES.md](ANALYSE_PROBLEMES.md)

### Ressources

- Documentation PHP: https://php.net
- Documentation MySQL: https://dev.mysql.com/doc/
- Documentation PayPal: https://developer.paypal.com
- TailwindCSS: https://tailwindcss.com

---

**Dernière mise à jour**: 2025-10-07
**Version**: 1.0
**Statut**: ✅ Production Ready (après configuration finale)
