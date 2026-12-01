@echo off
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP tidak ditemukan. Gunakan Terminal Laragon atau tambahkan PHP ke PATH. & pause & exit /b 1)
if not exist vendor (call composer install || (echo composer install gagal & pause & exit /b 1))
if not exist .env copy .env.example .env >nul
php artisan key:generate --force
php artisan eventra:install
echo.
echo Jalankan: php artisan serve  (http://127.0.0.1:8000)
pause
