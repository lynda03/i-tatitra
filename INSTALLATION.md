# Guide d'installation - I-Tatitra

## Prérequis
- XAMPP (Apache + MySQL + PHP 8.2+)
- Navigateur web moderne

## Étapes d'installation

### 1. Configuration de la base de données

1. Démarrez Apache et MySQL depuis le panneau de contrôle XAMPP
2. Accédez à phpMyAdmin : `http://localhost/phpmyadmin`
3. Créez une nouvelle base de données nommée `i_tatitra`
4. Importez le fichier `i_tatitra.sql` dans cette base de données

### 2. Configuration des fichiers

1. Copiez `config/database.example.php` en `config/database.php`
2. Modifiez `config/database.php` avec vos identifiants MySQL :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'i_tatitra');
   define('DB_USER', 'root');        // Votre utilisateur MySQL
   define('DB_PASS', '');            // Votre mot de passe MySQL
   ```

### 3. Permissions des dossiers

Assurez-vous que les dossiers suivants ont les permissions d'écriture :
- `uploads/`
- `cache/`
- `logs/`
- `c:\xampp\tmp` (pour les sessions PHP)

### 4. Configuration Apache

Si vous rencontrez l'erreur "Options FollowSymLinks", ajoutez dans votre fichier `.htaccess` ou dans la configuration Apache :
```apache
Options +FollowSymLinks
```

### 5. Accès à l'application

Une fois configuré, accédez à l'application via :
- URL : `http://localhost/I-Tatitra`

## Résolution des problèmes courants

### Erreur 500 - Internal Server Error
- Vérifiez que le fichier `config/database.php` existe
- Vérifiez que la base de données `i_tatitra` existe
- Vérifiez les logs Apache : `c:\xampp\apache\logs\error.log`
- Vérifiez les permissions des dossiers

### Erreur de connexion à la base de données
- Vérifiez que MySQL est démarré
- Vérifiez les identifiants dans `config/database.php`
- Vérifiez que la base de données `i_tatitra` existe

### Erreur de session
- Vérifiez que le dossier `c:\xampp\tmp` existe et a les bonnes permissions
- Vérifiez la configuration dans `php.ini` : `session.save_path="C:\xampp\tmp"`

## Comptes par défaut

Après l'importation de la base de données, vous pouvez vous connecter avec :
- Consultez le fichier SQL pour les comptes de test disponibles

## Support

Pour toute question ou problème, consultez la documentation ou contactez l'équipe de développement.
