<?php
// Script de vérification de la base de données

echo "=== Vérification de la configuration ===\n\n";

// Vérifier la connexion MySQL
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    echo "✓ Connexion à MySQL réussie\n";
    
    // Vérifier si la base de données existe
    $result = $pdo->query("SHOW DATABASES LIKE 'i_tatitra'");
    if ($result->rowCount() > 0) {
        echo "✓ Base de données 'i_tatitra' existe\n";
        
        // Se connecter à la base de données
        $pdo->exec("USE i_tatitra");
        
        // Compter les tables
        $tables = $pdo->query("SHOW TABLES");
        $tableCount = $tables->rowCount();
        echo "✓ Nombre de tables: $tableCount\n\n";
        
        if ($tableCount > 0) {
            echo "Tables présentes:\n";
            while ($table = $tables->fetch(PDO::FETCH_NUM)) {
                echo "  - " . $table[0] . "\n";
            }
            
            // Vérifier la table users
            $users = $pdo->query("SELECT COUNT(*) as count FROM users");
            $userCount = $users->fetch()['count'];
            echo "\n✓ Nombre d'utilisateurs: $userCount\n";
        } else {
            echo "⚠ Aucune table trouvée. Vous devez importer le fichier i_tatitra.sql\n";
        }
    } else {
        echo "✗ Base de données 'i_tatitra' n'existe pas\n";
        echo "\nPour créer la base de données:\n";
        echo "1. Accédez à phpMyAdmin: http://localhost/phpmyadmin\n";
        echo "2. Créez une nouvelle base de données nommée 'i_tatitra'\n";
        echo "3. Importez le fichier i_tatitra.sql\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Erreur de connexion: " . $e->getMessage() . "\n";
}

echo "\n=== Fin de la vérification ===\n";
?>
