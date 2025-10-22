<?php
echo "=== Test de connexion avec 127.0.0.1 ===\n\n";

try {
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✓ Connexion MySQL réussie avec 127.0.0.1!\n\n";
    
    // Vérifier si la base de données existe
    $result = $pdo->query("SHOW DATABASES LIKE 'i_tatitra'");
    if ($result->rowCount() > 0) {
        echo "✓ Base de données 'i_tatitra' existe\n";
        
        // Tester la connexion complète
        require_once 'config/database.php';
        echo "✓ Fichier config/database.php chargé avec succès\n";
        echo "✓ Connexion complète réussie!\n\n";
        
        // Compter les tables
        $pdo->exec("USE i_tatitra");
        $tables = $pdo->query("SHOW TABLES");
        echo "Nombre de tables: " . $tables->rowCount() . "\n";
        
    } else {
        echo "✗ Base de données 'i_tatitra' n'existe pas\n";
        echo "\nCréation de la base de données...\n";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS i_tatitra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✓ Base de données créée!\n";
        echo "\nImportez maintenant le fichier i_tatitra.sql via phpMyAdmin\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Erreur: " . $e->getMessage() . "\n";
}

echo "\n=== Fin du test ===\n";
?>
