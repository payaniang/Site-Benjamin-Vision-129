@echo off
setlocal
cd /d "%~dp0backend"
if not exist vendor\autoload.php (
  echo Les dependances Laravel ne sont pas installees. Lancez installateur.bat depuis le dossier principal.
  pause
  exit /b 1
)
start "Benjamin Vision 129" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
