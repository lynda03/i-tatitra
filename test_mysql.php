<?php
echo "=== Test de connexion MySQL ===\n\n";

// Test 1: Connexion sans mot de passe
echo "Test 1: Connexion avec root sans mot de passe...\n";
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    echo "✓ Connexion réussie!\n\n";
    $connected = true;
} catch (PDOException $e) {
    echo "✗ Échec: " . $e->getMessage() . "\n\n";
    $connected = false;
}

// Test 2: Connexion avec mot de passe vide explicite
if (!$connected) {
    echo "Test 2: Connexion avec root et mot de passe vide explicite...\n";
    try {
        $pdo = new PDO('mysql:host=localhost', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        echo "✓ Connexion réussie!\n\n";
        $connected = true;
    } catch (PDOException $e) {
        echo "✗ Échec: " . $e->getMessage() . "\n\n";
    }
}

// Test 3: Connexion via socket
if (!$connected) {
    echo "Test 3: Connexion via 127.0.0.1...\n";
    try {
        $pdo = new PDO('mysql:host=127.0.0.1', 'root', '');
        echo "✓ Connexion réussie!\n\n";
        $connected = true;
    } catch (PDOException $e) {
        echo "✗ Échec: " . $e->getMessage() . "\n\n";
    }
}

if ($connected) {
    echo "=== Vérification de la base de données ===\n\n";
    
    // Vérifier les bases de données
    $databases = $pdo->query("SHOW DATABASES");
    echo "Bases de données disponibles:\n";
    $dbExists = false;
    while ($db = $databases->fetch(PDO::FETCH_NUM)) {
        echo "  - " . $db[0];
        if ($db[0] === 'i_tatitra') {
            echo " ✓";
            $dbExists = true;
        }
        echo "\n";
    }
    
    if (!$dbExists) {
        echo "\n⚠ La base de données 'i_tatitra' n'existe pas.\n";
        echo "\nCréation de la base de données...\n";
        try {
            $pdo->exec("CREATE DATABASE IF NOT EXISTS i_tatitra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "✓ Base de données 'i_tatitra' créée avec succès!\n";
            echo "\nMaintenant, importez le fichier i_tatitra.sql:\n";
            echo "1. Accédez à phpMyAdmin: http://localhost/phpmyadmin\n";
            echo "2. Sélectionnez la base 'i_tatitra'\n";
            echo "3. Cliquez sur 'Importer'\n";
            echo "4. Sélectionnez le fichier i_tatitra.sql\n";
        } catch (PDOException $e) {
            echo "✗ Erreur lors de la création: " . $e->getMessage() . "\n";
        }
    } else {
        echo "\n✓ La base de données 'i_tatitra' existe!\n";
    }
} else {
    echo "\n⚠ Impossible de se connecter à MySQL.\n";
    echo "\nSolutions possibles:\n";
    echo "1. Vérifiez que MySQL est démarré dans XAMPP\n";
    echo "2. Vérifiez le mot de passe root dans phpMyAdmin\n";
    echo "3. Essayez de réinitialiser le mot de passe MySQL\n";
}

echo "\n=== Fin du test ===\n";
?>
