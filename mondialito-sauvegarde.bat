@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo === Mondialito Sports : sauvegarde Git et envoi sur GitHub ===
if exist ".git" (
  echo Un depot Git existe deja ici : simple commit de l'etat actuel.
) else (
  git init -b main
  git remote add origin https://github.com/sidibeabdoulhafiz-cyber/mondialitosports.git
)
git add -A
git status --short | find /c /v "" 
git commit -m "Sauvegarde initiale avant modernisation (etat existant)"
git push -u origin main
if errorlevel 1 ( echo ATTENTION : l'envoi vers GitHub a echoue. Le commit local est quand meme fait. & pause & exit /b 1 )
echo.
echo Termine : le projet est sauvegarde sur GitHub.
pause
