# Documentation Technique - I-Tatitra

## Vue d'ensemble

I-Tatitra est une plateforme d'apprentissage du code de la route en ligne développée en PHP avec une architecture MVC moderne. Cette documentation couvre l'architecture, les fonctionnalités, l'installation et la maintenance du système.

## Architecture Technique

### Stack Technologique
- **Backend**: PHP 8.2+ avec architecture MVC
- **Base de données**: MySQL/MariaDB avec PDO
- **Frontend**: HTML5, CSS3, JavaScript ES6+, TailwindCSS 3.4
- **Serveur**: Apache/XAMPP avec configuration .htaccess
- **APIs**: REST avec authentification par session

### Structure des Dossiers
```
I-Tatitra/
├── admin/                  # Interface administration
├── api/                    # APIs REST organisées par modules
├── assets/                 # CSS, JS, images
├── certificates/           # Gestion des certificats
├── config/                 # Configuration système
├── controllers/            # Contrôleurs MVC
├── database/              # Scripts SQL et migrations
├── docs/                  # Documentation
├── includes/              # Helpers et utilitaires
├── instructor/            # Interface instructeur
├── models/                # Modèles de données
├── utils/                 # Classes utilitaires
├── views/                 # Vues et layouts
└── widgets/               # Composants réutilisables
```

## Fonctionnalités Principales

### 1. Système d'Authentification
- Inscription/connexion sécurisée
- Gestion des rôles (étudiant, instructeur, admin)
- Récupération de mot de passe
- Sessions sécurisées avec CSRF protection

### 2. Gestion des Cours
- Création de formations avec chapitres et leçons
- Support multimédia (vidéos, images, documents)
- Progression trackée par utilisateur
- Système de prérequis

### 3. Système de Quiz Avancé
- Multiple types de questions (QCM, vrai/faux, texte)
- Mode examen sécurisé avec anti-triche
- Correction automatique et manuelle
- Statistiques détaillées

### 4. Gamification
- Système de points XP
- Badges et achievements
- Niveaux et classements
- Récompenses personnalisées

### 5. Révision Espacée
- Algorithme SM-2 pour optimiser la mémorisation
- Calendrier de révision personnalisé
- Cartes de révision interactives
- Suivi des performances

### 6. Système de Devoirs
- Création et assignation de devoirs
- Soumissions avec fichiers
- Correction et notation
- Feedback détaillé

### 7. Certificats Automatiques
- Génération PDF automatique
- Vérification par QR code
- Templates personnalisables
- Système de validation

### 8. Messagerie Privée
- Messages entre utilisateurs
- Notifications en temps réel
- Pièces jointes
- Historique des conversations

### 9. Monétisation PayPal
- Intégration PayPal REST API v2
- Plans d'abonnement flexibles
- Gestion des coupons de réduction
- Webhooks pour synchronisation

### 10. Tests End-to-End
- Framework de tests automatisés
- Interface de gestion des tests
- Rapports détaillés
- Tests de sécurité et performance

### 11. Monitoring et Performance
- Métriques en temps réel
- Alertes automatiques
- Dashboard de surveillance
- Export de rapports

## Installation et Configuration

### Prérequis
- PHP 8.2+
- MySQL/MariaDB 8.0+
- Apache avec mod_rewrite
- Extensions PHP : PDO, JSON, GD, cURL

### Installation
1. Cloner le projet dans le dossier web
2. Importer la base de données depuis `i_tatitra(1).sql`
3. Configurer `config/database.php`
4. Configurer `config/paypal.php` avec les clés API
5. Installer les dépendances TailwindCSS : `npm install`
6. Compiler les styles : `npm run build`

### Configuration Base de Données
```php
// config/database.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'i_tatitra');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## Sécurité

### Mesures Implémentées
- Protection CSRF sur tous les formulaires
- Validation et sanitisation des entrées
- Requêtes préparées (PDO)
- Hashage sécurisé des mots de passe
- Sessions sécurisées avec rotation d'ID
- Protection XSS avec htmlspecialchars
- Validation des permissions par rôle

### Mode Examen Sécurisé
- Détection de changement d'onglet
- Blocage du clic droit et raccourcis
- Surveillance du temps
- Détection de copier-coller
- Logs d'activité suspecte

## Performance et Optimisation

### Cache et Optimisations
- Classe `CacheManager` pour mise en cache
- Optimisation des requêtes SQL
- Compression des assets
- Lazy loading des images
- Minification CSS/JS

### Monitoring
- Classe `SystemMonitor` pour métriques
- Alertes automatiques sur seuils
- Surveillance mémoire et CPU
- Logs des erreurs PHP et JavaScript
- Dashboard temps réel

## APIs REST

### Structure des Endpoints
```
/api/
├── analytics/          # Statistiques et rapports
├── assignments/        # Gestion des devoirs
├── badges/            # Système de badges
├── certificates/      # Certificats
├── monitoring/        # Métriques système
├── paypal/           # Intégration PayPal
└── tests/            # Framework de tests
```

### Authentification
Toutes les APIs utilisent l'authentification par session PHP avec vérification des rôles.

### Format des Réponses
```json
{
  "success": true|false,
  "message": "Message descriptif",
  "data": {...},
  "errors": [...]
}
```

## Maintenance

### Tâches Cron Recommandées
```bash
# Nettoyage des sessions expirées (quotidien)
0 2 * * * php /path/to/cron/cleanup-sessions.php

# Envoi des rappels email (quotidien)
0 8 * * * php /path/to/cron/send-email-reminders.php

# Nettoyage des métriques anciennes (hebdomadaire)
0 3 * * 0 php /path/to/cron/cleanup-metrics.php
```

### Logs et Debugging
- Logs PHP dans `/logs/`
- Logs emails dans `/logs/emails/`
- Mode debug configurable dans `.htaccess`
- Monitoring des erreurs JavaScript

### Sauvegarde
- Sauvegarde quotidienne de la base de données
- Sauvegarde des fichiers uploadés
- Rotation des logs
- Test de restauration mensuel

## Support et Contact

Pour toute question technique ou problème, consulter :
- Cette documentation
- Les commentaires dans le code source
- Les logs d'erreur système
- Le dashboard de monitoring

---

*Documentation générée le 11 septembre 2025 - Version 1.0*
