<?php
// Configuration générale
define('SITE_NAME', 'I-Tatitra');
define('SITE_URL', 'http://localhost/i-tatitra');
define('ADMIN_EMAIL', 'admin@i-tatitra.com');

// Chemins
define('ROOT_PATH', __DIR__ . '/..');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// URLs
define('BASE_URL', '/I-Tatitra');
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

// Sécurité
define('CSRF_TOKEN_NAME', '_token');
define('SESSION_TIMEOUT', 7200); // 2 heures
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// Types de permis
define('PERMIS_TYPES', [
    'B' => 'Permis B - Voiture',
    'A' => 'Permis A - Moto',
    'C' => 'Permis C - Poids lourd',
    'D' => 'Permis D - Transport en commun',
    'AM' => 'Permis AM - Cyclomoteur',
    'BATEAU' => 'Permis Bateau'
]);

// Rôles utilisateurs
define('USER_ROLES', [
    'APPRENANT' => 'apprenant',
    'INSTRUCTEUR' => 'instructeur',
    'ADMIN' => 'admin'
]);

// États des examens
define('EXAM_STATUS', [
    'EN_COURS' => 'en_cours',
    'TERMINE' => 'termine',
    'ABANDONNE' => 'abandonne'
]);

// Messages système
define('SUCCESS_MESSAGES', [
    'LOGIN' => 'Connexion réussie !',
    'REGISTER' => 'Inscription réussie !',
    'PROFILE_UPDATED' => 'Profil mis à jour avec succès !',
    'EXAM_COMPLETED' => 'Examen terminé avec succès !',
    'PASSWORD_RESET' => 'Mot de passe réinitialisé avec succès !'
]);

define('ERROR_MESSAGES', [
    'LOGIN_FAILED' => 'Email ou mot de passe incorrect',
    'ACCESS_DENIED' => 'Accès non autorisé',
    'INVALID_TOKEN' => 'Token CSRF invalide',
    'SESSION_EXPIRED' => 'Session expirée, veuillez vous reconnecter',
    'ACCOUNT_LOCKED' => 'Compte temporairement verrouillé suite à plusieurs tentatives échouées'
]);

// Configuration des examens
define('EXAM_CONFIG', [
    'DURATION_MINUTES' => 40,
    'QUESTIONS_COUNT' => 40,
    'PASSING_SCORE' => 35,
    'MAX_ERRORS' => 5
]);

// Configuration des badges
define('BADGES', [
    'PREMIER_COURS' => [
        'name' => 'Premier pas',
        'description' => 'Terminer votre premier cours',
        'icon' => 'academic-cap',
        'color' => 'primary'
    ],
    'SERIE_PARFAITE' => [
        'name' => 'Série parfaite',
        'description' => 'Réussir 10 questions consécutives',
        'icon' => 'star',
        'color' => 'accent'
    ],
    'EXPERT' => [
        'name' => 'Expert',
        'description' => 'Obtenir 95% de réussite sur 100 questions',
        'icon' => 'trophy',
        'color' => 'secondary'
    ],
    'ASSIDU' => [
        'name' => 'Assidu',
        'description' => 'Se connecter 7 jours consécutifs',
        'icon' => 'calendar',
        'color' => 'primary'
    ]
]);
?>