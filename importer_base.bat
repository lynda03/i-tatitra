@echo off
echo ===================================
echo Import de la base de donnees I-Tatitra
echo ===================================
echo.

cd c:\xampp\mysql\bin

echo Etape 1: Creation de la base de donnees...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS i_tatitra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
echo Base de donnees creee!
echo.

echo Etape 2: Import du fichier SQL...
mysql -u root i_tatitra < "c:\xampp\htdocs\I-Tatitra\i_tatitra.sql"
if %errorlevel% equ 0 (
    echo.
    echo ===================================
    echo SUCCES! Base de donnees importee!
    echo ===================================
    echo.
    echo Prochaines etapes:
    echo 1. Ouvrez: http://localhost/I-Tatitra/create_database.php
    echo 2. Configurez la connexion
    echo 3. Accedez a l'application!
) else (
    echo.
    echo ERREUR lors de l'import!
    echo Utilisez phpMyAdmin a la place.
)

echo.
pause
