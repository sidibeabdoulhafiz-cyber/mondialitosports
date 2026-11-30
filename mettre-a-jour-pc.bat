@echo off
setlocal
rem ----------------------------------------------------------------------------
rem  Mondialito Sports : met a jour ce PC avec la derniere version de GitHub.
rem  Double-clic sur ce fichier (a la racine du projet).
rem ----------------------------------------------------------------------------
cd /d "%~dp0"
if not exist artisan (
    echo Fichier artisan introuvable : ce fichier doit etre a la racine du projet.
    goto :erreur
)

echo [1/6] Mise de cote de vos modifications locales eventuelles...
git stash push -u -m "auto avant mise a jour %date% %time%" >nul 2>&1

echo [2/6] Recuperation de la derniere version sur GitHub...
git pull --ff-only
if errorlevel 1 (
    echo.
    echo Impossible de recuperer la mise a jour : votre copie a des changements que GitHub n'a pas.
    echo Envoyez une capture de ce message a Claude.
    goto :erreur
)

echo [3/6] Bibliotheques PHP...
call composer install --no-interaction
if errorlevel 1 goto :erreur

echo [4/6] Base de donnees...
call php artisan migrate --force
if errorlevel 1 goto :erreur

echo [5/6] Styles et scripts...
call npm install --no-audit --no-fund
call npm run build
if errorlevel 1 goto :erreur
git checkout -- public/build >nul 2>&1

echo [6/6] Nettoyage...
call php artisan optimize:clear

echo.
echo Termine. Rechargez le site avec Ctrl+F5.
pause
exit /b 0

:erreur
echo.
echo Une etape a echoue : voir le message ci-dessus.
pause
exit /b 1
