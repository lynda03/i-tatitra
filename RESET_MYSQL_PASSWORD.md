# Réinitialisation du mot de passe MySQL

## Méthode 1: Via XAMPP (Recommandé)

1. Arrêtez MySQL depuis le panneau XAMPP
2. Ouvrez le fichier `c:\xampp\mysql\bin\my.ini`
3. Ajoutez cette ligne sous `[mysqld]`:
   ```
   skip-grant-tables
   ```
4. Redémarrez MySQL depuis XAMPP
5. Ouvrez une invite de commande et exécutez:
   ```
   cd c:\xampp\mysql\bin
   mysql -u root
   ```
6. Dans MySQL, exécutez:
   ```sql
   FLUSH PRIVILEGES;
   ALTER USER 'root'@'localhost' IDENTIFIED BY '';
   FLUSH PRIVILEGES;
   EXIT;
   ```
7. Supprimez la ligne `skip-grant-tables` du fichier `my.ini`
8. Redémarrez MySQL

## Méthode 2: Via le shell XAMPP

1. Ouvrez le shell XAMPP (bouton "Shell" dans le panneau XAMPP)
2. Exécutez:
   ```
   mysqladmin -u root password ""
   ```

## Méthode 3: Vérifier le mot de passe actuel

Le mot de passe peut être stocké dans:
- `c:\xampp\phpMyAdmin\config.inc.php` (ligne `$cfg['Servers'][$i]['password']`)
- `c:\xampp\passwords.txt` (si le fichier existe)

## Après la réinitialisation

1. Mettez à jour le fichier `config/database.php` avec le nouveau mot de passe
2. Testez la connexion avec: `php test_mysql.php`
