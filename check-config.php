<?php
/**
 * Script de vérification de configuration I-Tatitra
 * À exécuter AVANT la mise en production
 *
 * Usage: php check-config.php
 * Ou via navigateur: http://localhost/i-tatitra/check-config.php
 */

// Démarrer la session pour vérifier les permissions admin
session_start();

// En mode web, vérifier les permissions admin
if (php_sapi_name() !== 'cli') {
    require_once 'config/constants.php';
    require_once 'config/database.php';

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        die('Accès refusé. Connexion admin requise.');
    }
}

$checks = [];
$errors = [];
$warnings = [];
$criticalErrors = 0;

// ===========================================
// VÉRIFICATIONS SYSTÈME
// ===========================================

// PHP Version
$checks['php_version'] = [
    'name' => 'Version PHP',
    'status' => version_compare(PHP_VERSION, '8.2.0', '>=') ? 'ok' : 'error',
    'value' => PHP_VERSION,
    'required' => '8.2.0+',
    'critical' => true
];
if ($checks['php_version']['status'] === 'error') {
    $errors[] = "PHP 8.2+ requis, version actuelle: " . PHP_VERSION;
    $criticalErrors++;
}

// Extensions PHP requises
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'gd', 'curl', 'openssl', 'zip'];
foreach ($requiredExtensions as $ext) {
    $loaded = extension_loaded($ext);
    $checks["ext_$ext"] = [
        'name' => "Extension $ext",
        'status' => $loaded ? 'ok' : 'error',
        'value' => $loaded ? 'Installée' : 'Manquante',
        'required' => 'Obligatoire',
        'critical' => true
    ];
    if (!$loaded) {
        $errors[] = "Extension PHP '$ext' manquante";
        $criticalErrors++;
    }
}

// ===========================================
// VÉRIFICATIONS FICHIERS
// ===========================================

// Fichiers de configuration
$configFiles = [
    'config/database.php' => true,
    'config/session.php' => true,
    'config/constants.php' => true,
    'config/paypal.php' => false,
    'config/email.php' => false,
];

foreach ($configFiles as $file => $required) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $checks["file_$file"] = [
        'name' => "Fichier $file",
        'status' => $exists ? 'ok' : ($required ? 'error' : 'warning'),
        'value' => $exists ? 'Présent' : 'Manquant',
        'required' => $required ? 'Obligatoire' : 'Optionnel',
        'critical' => $required
    ];
    if (!$exists && $required) {
        $errors[] = "Fichier de configuration '$file' manquant";
        $criticalErrors++;
    } elseif (!$exists) {
        $warnings[] = "Fichier '$file' manquant (optionnel)";
    }
}

// Fichiers dangereux qui ne devraient plus exister
$dangerousFiles = [
    'quick-login-instructor.php',
    'debug-instructor.php',
    'debug-session.php',
    'test-endpoints.php',
    'reset-passwords.php'
];

foreach ($dangerousFiles as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    if ($exists) {
        $checks["danger_$file"] = [
            'name' => "Fichier dangereux: $file",
            'status' => 'error',
            'value' => 'PRÉSENT',
            'required' => 'DOIT ÊTRE SUPPRIMÉ',
            'critical' => true
        ];
        $errors[] = "⚠️ Fichier dangereux '$file' toujours présent! SUPPRIMER IMMÉDIATEMENT";
        $criticalErrors++;
    }
}

// ===========================================
// VÉRIFICATIONS DOSSIERS
// ===========================================

$directories = [
    'uploads' => true,
    'logs' => true,
    'cache' => true,
    'config' => true
];

foreach ($directories as $dir => $writable) {
    $path = __DIR__ . '/' . $dir;
    $exists = is_dir($path);
    $isWritable = $exists && is_writable($path);

    $checks["dir_$dir"] = [
        'name' => "Dossier $dir",
        'status' => ($exists && ($isWritable || !$writable)) ? 'ok' : 'error',
        'value' => $exists ? ($isWritable ? 'Écrivable' : 'Lecture seule') : 'Manquant',
        'required' => $writable ? 'Écrivable' : 'Présent',
        'critical' => true
    ];

    if (!$exists) {
        $errors[] = "Dossier '$dir' manquant";
        $criticalErrors++;
    } elseif ($writable && !$isWritable) {
        $errors[] = "Dossier '$dir' non écrivable";
        $criticalErrors++;
    }
}

// Vérifier la présence des .htaccess de protection
$htaccessFiles = [
    'config/.htaccess',
    'logs/.htaccess',
    'cache/.htaccess'
];

foreach ($htaccessFiles as $file) {
    $exists = file_exists(__DIR__ . '/' . $file);
    $checks["htaccess_$file"] = [
        'name' => "Protection $file",
        'status' => $exists ? 'ok' : 'warning',
        'value' => $exists ? 'Présent' : 'Manquant',
        'required' => 'Recommandé',
        'critical' => false
    ];
    if (!$exists) {
        $warnings[] = "Fichier de protection '$file' manquant (recommandé)";
    }
}

// ===========================================
// VÉRIFICATIONS CONFIGURATION
// ===========================================

// Base de données
require_once 'config/database.php';

try {
    $db = Database::getInstance();
    $checks['db_connection'] = [
        'name' => 'Connexion BDD',
        'status' => 'ok',
        'value' => 'Connectée',
        'required' => 'Obligatoire',
        'critical' => true
    ];

    // Vérifier si le mot de passe est vide
    $reflection = new ReflectionClass($db);
    $property = $reflection->getProperty('password');
    $property->setAccessible(true);
    $password = $property->getValue($db);

    if (empty($password)) {
        $checks['db_password'] = [
            'name' => 'Mot de passe BDD',
            'status' => 'error',
            'value' => 'VIDE',
            'required' => 'Obligatoire',
            'critical' => true
        ];
        $errors[] = "⚠️ CRITIQUE: Mot de passe MySQL vide! Configurer immédiatement";
        $criticalErrors++;
    } else {
        $checks['db_password'] = [
            'name' => 'Mot de passe BDD',
            'status' => 'ok',
            'value' => 'Configuré',
            'required' => 'Obligatoire',
            'critical' => true
        ];
    }
} catch (Exception $e) {
    $checks['db_connection'] = [
        'name' => 'Connexion BDD',
        'status' => 'error',
        'value' => 'Erreur: ' . $e->getMessage(),
        'required' => 'Obligatoire',
        'critical' => true
    ];
    $errors[] = "Impossible de se connecter à la base de données: " . $e->getMessage();
    $criticalErrors++;
}

// HTTPS
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
           (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

$checks['https'] = [
    'name' => 'HTTPS',
    'status' => $isHttps ? 'ok' : 'warning',
    'value' => $isHttps ? 'Activé' : 'Désactivé',
    'required' => 'Recommandé en production',
    'critical' => false
];

if (!$isHttps && php_sapi_name() !== 'cli') {
    $warnings[] = "HTTPS non activé. Obligatoire en production!";
}

// PHP.ini settings
$phpSettings = [
    'display_errors' => ['expected' => '0', 'critical' => false],
    'log_errors' => ['expected' => '1', 'critical' => false],
    'expose_php' => ['expected' => '0', 'critical' => false],
    'session.cookie_httponly' => ['expected' => '1', 'critical' => true],
];

foreach ($phpSettings as $setting => $config) {
    $value = ini_get($setting);
    $isCorrect = ($value == $config['expected']);

    $checks["php_$setting"] = [
        'name' => "PHP: $setting",
        'status' => $isCorrect ? 'ok' : ($config['critical'] ? 'error' : 'warning'),
        'value' => $value,
        'required' => $config['expected'],
        'critical' => $config['critical']
    ];

    if (!$isCorrect && $config['critical']) {
        $errors[] = "PHP setting '$setting' devrait être '" . $config['expected'] . "' (actuellement: '$value')";
        $criticalErrors++;
    } elseif (!$isCorrect) {
        $warnings[] = "PHP setting '$setting' recommandé: '" . $config['expected'] . "' (actuellement: '$value')";
    }
}

// ===========================================
// AFFICHAGE DES RÉSULTATS
// ===========================================

if (php_sapi_name() === 'cli') {
    // Mode CLI
    echo "\n";
    echo "========================================\n";
    echo " I-TATITRA - VÉRIFICATION CONFIGURATION\n";
    echo "========================================\n\n";

    // Résumé
    $totalChecks = count($checks);
    $okCount = count(array_filter($checks, fn($c) => $c['status'] === 'ok'));
    $errorCount = count(array_filter($checks, fn($c) => $c['status'] === 'error'));
    $warningCount = count(array_filter($checks, fn($c) => $c['status'] === 'warning'));

    echo "Total vérifications: $totalChecks\n";
    echo "✅ OK: $okCount\n";
    echo "⚠️  Avertissements: $warningCount\n";
    echo "❌ Erreurs: $errorCount\n";
    echo "🔴 Erreurs critiques: $criticalErrors\n\n";

    // Erreurs critiques
    if (!empty($errors)) {
        echo "❌ ERREURS CRITIQUES:\n";
        echo str_repeat("=", 40) . "\n";
        foreach ($errors as $error) {
            echo "  - $error\n";
        }
        echo "\n";
    }

    // Avertissements
    if (!empty($warnings)) {
        echo "⚠️  AVERTISSEMENTS:\n";
        echo str_repeat("=", 40) . "\n";
        foreach ($warnings as $warning) {
            echo "  - $warning\n";
        }
        echo "\n";
    }

    // Conclusion
    if ($criticalErrors > 0) {
        echo "🔴 STATUT: ÉCHEC\n";
        echo "⚠️  Corriger les erreurs critiques avant de mettre en production!\n\n";
        exit(1);
    } elseif (!empty($warnings)) {
        echo "🟡 STATUT: ATTENTION\n";
        echo "⚠️  Quelques avertissements à considérer avant la production.\n\n";
        exit(0);
    } else {
        echo "✅ STATUT: OK\n";
        echo "🎉 Configuration prête pour la production!\n\n";
        exit(0);
    }
} else {
    // Mode Web - Interface HTML
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Vérification Configuration - I-Tatitra</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8fafc; padding: 2rem; }
            .container { max-width: 1200px; margin: 0 auto; }
            h1 { color: #1e293b; margin-bottom: 1rem; }
            .summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin: 2rem 0; }
            .summary-card { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
            .summary-card h3 { font-size: 2rem; margin-bottom: 0.5rem; }
            .summary-card.ok h3 { color: #10b981; }
            .summary-card.warning h3 { color: #f59e0b; }
            .summary-card.error h3 { color: #ef4444; }
            .alert { padding: 1rem; border-radius: 8px; margin: 1rem 0; }
            .alert.error { background: #fef2f2; border-left: 4px solid #ef4444; color: #dc2626; }
            .alert.warning { background: #fffbeb; border-left: 4px solid #f59e0b; color: #d97706; }
            .alert.success { background: #f0fdf4; border-left: 4px solid #10b981; color: #059669; }
            table { width: 100%; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin: 2rem 0; }
            th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #e2e8f0; }
            th { background: #f8fafc; font-weight: 600; color: #475569; }
            .status { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.875rem; font-weight: 500; }
            .status.ok { background: #d1fae5; color: #065f46; }
            .status.warning { background: #fef3c7; color: #92400e; }
            .status.error { background: #fee2e2; color: #991b1b; }
            .critical { color: #dc2626; font-weight: 600; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🔍 Vérification de Configuration - I-Tatitra</h1>
            <p style="color: #64748b; margin-bottom: 2rem;">Date: <?php echo date('Y-m-d H:i:s'); ?></p>

            <!-- Résumé -->
            <div class="summary">
                <div class="summary-card ok">
                    <h3><?php echo count(array_filter($checks, fn($c) => $c['status'] === 'ok')); ?></h3>
                    <p>✅ Vérifications OK</p>
                </div>
                <div class="summary-card warning">
                    <h3><?php echo count(array_filter($checks, fn($c) => $c['status'] === 'warning')); ?></h3>
                    <p>⚠️ Avertissements</p>
                </div>
                <div class="summary-card error">
                    <h3><?php echo count(array_filter($checks, fn($c) => $c['status'] === 'error')); ?></h3>
                    <p>❌ Erreurs</p>
                </div>
                <div class="summary-card error">
                    <h3><?php echo $criticalErrors; ?></h3>
                    <p>🔴 Critiques</p>
                </div>
            </div>

            <!-- Alertes -->
            <?php if ($criticalErrors > 0): ?>
            <div class="alert error">
                <strong>🔴 ERREURS CRITIQUES DÉTECTÉES!</strong><br>
                Vous ne devez PAS mettre en production avant de corriger ces erreurs.
            </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
            <div class="alert error">
                <strong>❌ Erreurs à corriger:</strong>
                <ul style="margin-top: 0.5rem;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (!empty($warnings)): ?>
            <div class="alert warning">
                <strong>⚠️ Avertissements:</strong>
                <ul style="margin-top: 0.5rem;">
                    <?php foreach ($warnings as $warning): ?>
                    <li><?php echo htmlspecialchars($warning); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if ($criticalErrors === 0 && empty($warnings)): ?>
            <div class="alert success">
                <strong>✅ TOUTES LES VÉRIFICATIONS SONT OK!</strong><br>
                Votre configuration est prête pour la production.
            </div>
            <?php endif; ?>

            <!-- Détails des vérifications -->
            <h2 style="margin-top: 2rem; color: #1e293b;">Détails des Vérifications</h2>
            <table>
                <thead>
                    <tr>
                        <th>Vérification</th>
                        <th>Statut</th>
                        <th>Valeur</th>
                        <th>Requis</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checks as $check): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($check['name']); ?><?php echo $check['critical'] ? ' <span class="critical">*</span>' : ''; ?></td>
                        <td><span class="status <?php echo $check['status']; ?>"><?php echo strtoupper($check['status']); ?></span></td>
                        <td><?php echo htmlspecialchars($check['value']); ?></td>
                        <td><?php echo htmlspecialchars($check['required']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p style="color: #64748b; font-size: 0.875rem; margin-top: 1rem;">
                <span class="critical">*</span> = Vérification critique pour la production
            </p>

            <div style="margin-top: 2rem; padding: 1rem; background: #f1f5f9; border-radius: 8px;">
                <strong>📚 Prochaines étapes:</strong>
                <ol style="margin-top: 0.5rem; margin-left: 1.5rem;">
                    <li>Corriger toutes les erreurs critiques</li>
                    <li>Consulter SECURITE_PRODUCTION.md</li>
                    <li>Relancer cette vérification</li>
                    <li>Tester en environnement de staging</li>
                </ol>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
