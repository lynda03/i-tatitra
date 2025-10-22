# Comment mettre à jour le mot de passe MySQL

## Si vous connaissez votre mot de passe MySQL

1. Ouvrez le fichier: `c:\xampp\htdocs\I-Tatitra\config\database.php`

2. Modifiez la ligne:
```php
define('DB_PASS', '');  // Mot de passe vide
```

En:
```php
define('DB_PASS', 'VOTRE_MOT_DE_PASSE');  // Remplacez par votre mot de passe
```

3. Sauvegardez le fichier

4. Testez la connexion:
```bash
php test_connection.php
```

## Si vous ne connaissez pas votre mot de passe

Suivez les instructions dans le fichier `RESET_MYSQL_PASSWORD.md`
