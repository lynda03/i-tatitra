<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Configuration Base de Données - I-Tatitra</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .form-group { margin: 15px 0; }
        label { font-weight: bold; display: block; margin-bottom: 5px; }
    </style>
</head>
<body>
    <h1>🔧 Configuration Base de Données I-Tatitra</h1>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['host'] ?? '127.0.0.1';
    $user = $_POST['user'] ?? 'root';
    $pass = $_POST['password'] ?? '';
    
    echo '<div class="info">Test de connexion en cours...</div>';
    
    try {
        // Test connexion
        $pdo = new PDO("mysql:host=$host", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        echo '<div class="success">✓ Connexion MySQL réussie!</div>';
        
        // Créer la base de données
        $pdo->exec("CREATE DATABASE IF NOT EXISTS i_tatitra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo '<div class="success">✓ Base de données "i_tatitra" créée avec succès!</div>';
        
        // Vérifier si la base existe
        $result = $pdo->query("SHOW DATABASES LIKE 'i_tatitra'");
        if ($result->rowCount() > 0) {
            echo '<div class="success">✓ Base de données "i_tatitra" confirmée!</div>';
            
            // Mettre à jour le fichier config/database.php
            $configContent = "<?php
// Configuration de la base de données
define('DB_HOST', '$host');
define('DB_NAME', 'i_tatitra');
define('DB_USER', '$user');
define('DB_PASS', '$pass');
define('DB_CHARSET', 'utf8mb4');

// Connexion à la base de données
try {
    \$dsn = \"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=\" . DB_CHARSET;
    \$options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    \$pdo = new PDO(\$dsn, DB_USER, DB_PASS, \$options);
} catch (PDOException \$e) {
    die('Erreur de connexion à la base de données: ' . \$e->getMessage());
}
?>";
            
            file_put_contents(__DIR__ . '/config/database.php', $configContent);
            echo '<div class="success">✓ Fichier config/database.php mis à jour!</div>';
            
            // Vérifier si des tables existent
            $pdo->exec("USE i_tatitra");
            $tables = $pdo->query("SHOW TABLES");
            $tableCount = $tables->rowCount();
            
            if ($tableCount === 0) {
                echo '<div class="info">⚠ La base de données est vide. Vous devez maintenant:</div>';
                echo '<ol>';
                echo '<li>Accéder à phpMyAdmin: <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a></li>';
                echo '<li>Sélectionner la base "i_tatitra"</li>';
                echo '<li>Cliquer sur "Importer"</li>';
                echo '<li>Sélectionner le fichier <strong>i_tatitra.sql</strong></li>';
                echo '<li>Cliquer sur "Exécuter"</li>';
                echo '</ol>';
            } else {
                echo '<div class="success">✓ Base de données contient ' . $tableCount . ' tables!</div>';
                echo '<div class="success"><strong>Configuration terminée! Votre application est prête.</strong></div>';
                echo '<p><a href="index.php" style="display: inline-block; background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">Accéder à l\'application</a></p>';
            }
        }
        
    } catch (PDOException $e) {
        echo '<div class="error">✗ Erreur: ' . htmlspecialchars($e->getMessage()) . '</div>';
        echo '<div class="info">Vérifiez vos identifiants MySQL et réessayez.</div>';
    }
}
?>

    <form method="POST">
        <div class="form-group">
            <label>Hôte MySQL:</label>
            <input type="text" name="host" value="127.0.0.1" required>
            <small>Généralement: localhost ou 127.0.0.1</small>
        </div>
        
        <div class="form-group">
            <label>Utilisateur MySQL:</label>
            <input type="text" name="user" value="root" required>
            <small>Par défaut: root</small>
        </div>
        
        <div class="form-group">
            <label>Mot de passe MySQL:</label>
            <input type="password" name="password" placeholder="Laissez vide si pas de mot de passe">
            <small>Laissez vide si vous n'avez pas défini de mot de passe</small>
        </div>
        
        <button type="submit">🚀 Créer la base de données et configurer</button>
    </form>
    
    <div class="info" style="margin-top: 30px;">
        <strong>💡 Aide:</strong>
        <ul>
            <li>Si vous ne connaissez pas votre mot de passe MySQL, essayez de laisser le champ vide</li>
            <li>Vérifiez que MySQL est démarré dans le panneau XAMPP</li>
            <li>Le mot de passe peut être trouvé dans: c:\xampp\passwords.txt</li>
        </ul>
    </div>
</body>
</html>
