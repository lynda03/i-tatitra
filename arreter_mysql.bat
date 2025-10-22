@echo off
echo ================================================
echo Arret du service MySQL qui bloque XAMPP
echo ================================================
echo.

echo Recherche des services MySQL...
sc query | findstr /i "mysql"
echo.

echo Tentative d'arret du service MySQL...
net stop MySQL
net stop MySQL80
net stop MySQL57

echo.
echo Verification du port 3306...
netstat -ano | findstr :3306

echo.
echo ================================================
echo Si le port 3306 n'apparait plus ci-dessus,
echo vous pouvez maintenant demarrer MySQL dans XAMPP!
echo ================================================
echo.

pause
