@echo off
echo === Correction de la connexion MySQL ===
echo.

cd c:\xampp\mysql\bin

echo Test 1: Connexion MySQL sans mot de passe...
mysql -u root -e "SELECT 'Connexion reussie!' as Status;"
if %errorlevel% equ 0 (
    echo Connexion OK!
    echo.
    echo Creation de la base de donnees i_tatitra...
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS i_tatitra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    mysql -u root -e "SHOW DATABASES LIKE 'i_tatitra';"
    echo.
    echo Base de donnees creee avec succes!
) else (
    echo Echec de connexion. Mot de passe requis.
    echo.
    set /p password="Entrez le mot de passe MySQL root (ou appuyez sur Entree si vide): "
    mysql -u root -p%password% -e "SELECT 'Connexion reussie!' as Status;"
    if %errorlevel% equ 0 (
        echo Connexion OK avec mot de passe!
        echo.
        echo Creation de la base de donnees...
        mysql -u root -p%password% -e "CREATE DATABASE IF NOT EXISTS i_tatitra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
        echo.
        echo IMPORTANT: Mettez a jour config/database.php avec ce mot de passe: %password%
    ) else (
        echo Echec de connexion. Verifiez le mot de passe.
    )
)

echo.
pause
