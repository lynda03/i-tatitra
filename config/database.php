<?php
// Configuration de la base de données
// IMPORTANT: Copiez ce fichier en database.php et configurez vos identifiants

define('DB_HOST', 'localhost');
define('DB_NAME', 'i_tatitra');
define('DB_USER', 'root');  // Changez selon votre configuration
define('DB_PASS', '');      // Changez selon votre configuration
define('DB_CHARSET', 'utf8mb4');

// Connexion à la base de données
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données: ' . $e->getMessage());
}
?>
