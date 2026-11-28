@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo ============================================================
echo  Mondialito Sports - Lot 1 : securite, connexion, e-mails,
echo  correctifs, referencement (SEO) et partage
echo ============================================================
echo.

REM --- 1. Sauvegarde de l'etat actuel AVANT toute modification ---
if not exist ".git" (
  echo [1/6] Premiere sauvegarde Git de votre projet actuel...
  git init -b main
  git remote add origin https://github.com/sidibeabdoulhafiz-cyber/mondialitosports.git
  git add -A
  git commit -q -m "Sauvegarde initiale avant modernisation (etat existant)"
  git push -u origin main
  if errorlevel 1 echo ATTENTION : envoi GitHub impossible pour l'instant. La sauvegarde locale est faite.
) else (
  echo [1/6] Depot Git deja present : sauvegarde des eventuelles modifications en cours...
  git add -A
  git commit -q -m "Sauvegarde avant lot 1" 2>nul
)

REM --- 2. Installation des nouveaux fichiers ---
echo [2/6] Installation des fichiers du lot 1...
powershell -NoProfile -Command "Expand-Archive -Force 'mondialito-lot1.zip' '.'"
if errorlevel 1 ( echo ERREUR : extraction impossible. & pause & exit /b 1 )

REM Anciennes versions remplacees (migrations renommees, robots.txt devenu dynamique)
if exist "database\migrations\2026_04_24_055607_create_villes_table.php" del /q "database\migrations\2026_04_24_055607_create_villes_table.php"
if exist "database\migrations\2026_04_25_115129_create_type_tournois_table.php" del /q "database\migrations\2026_04_25_115129_create_type_tournois_table.php"
if exist "public\robots.txt" del /q "public\robots.txt"

REM --- 3. Compilation du CSS (nouvelles couleurs, bouton Partager) ---
echo [3/6] Compilation du style (npm run build)...
call npm run build
if errorlevel 1 echo Compilation impossible : la version deja compilee fournie dans le lot sera utilisee.

REM --- 4. Base de donnees locale ---
echo.
echo [4/6] La structure de la base a ete corrigee : la base LOCALE doit etre recreee
echo       (donnees de demonstration). Vous m'avez indique qu'elle ne contient rien d'important.
choice /C ON /M "Recreer la base locale maintenant (O = oui, N = non)"
if errorlevel 2 (
  echo Base non modifiee. Plus tard : php artisan migrate:fresh --seed
) else (
  php artisan migrate:fresh --seed --force
)

REM --- 5. Nettoyage des caches ---
echo [5/6] Nettoyage des caches...
php artisan optimize:clear

REM --- 6. Enregistrement et envoi sur GitHub ---
echo [6/6] Enregistrement sur GitHub...
git add -A
git commit -q -m "Lot 1 : securite admin, authentification (e-mail verifie, LWS), correctifs, SEO et partage"
git push -u origin main
if errorlevel 1 ( echo ATTENTION : l'envoi vers GitHub a echoue. Le commit local est fait. & pause & exit /b 1 )

echo.
echo Termine.
echo  - Comptes de demonstration (local) : admin@mondialito.ci / password
echo  - Les e-mails locaux (verification, mot de passe) sont ecrits dans storage\logs\laravel.log
pause
