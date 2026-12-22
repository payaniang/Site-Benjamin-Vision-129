@echo off
setlocal
cd /d "%~dp0backend"
if not exist .env copy .env.example .env
where php >nul 2>nul
if errorlevel 1 (
  echo PHP est introuvable. Ouvrez ce projet depuis Laragon ou installez PHP.
  pause
  exit /b 1
)
where composer >nul 2>nul
if errorlevel 1 (
  echo Composer est introuvable. Installez Composer puis relancez ce fichier.
  pause
  exit /b 1
)
composer install
if errorlevel 1 goto failed
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
if errorlevel 1 goto failed
echo.
echo Installation terminee. Le dossier du projet doit etre dans Laragon www.
echo Visitez http://benjamin-vision-129.test
pause
exit /b 0
:failed
echo Installation interrompue. Verifiez Composer, MySQL et la base benjamin_vision_129.
pause
exit /b 1
