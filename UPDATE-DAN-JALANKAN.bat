@echo off
title Auto-Update & Jalankan Sistem Komando Kantor - SAT BANTEK
cd /d "%~dp0"

echo ====================================================================
echo   AUTO-UPDATE DARI GITHUB & JALANKAN SISTEM KOMANDO - SAT BANTEK
echo ====================================================================
echo Pastikan Apache dan MySQL di XAMPP Control Panel sudah START!
echo.

where php >nul 2>&1
if errorlevel 1 (
    if exist "C:\xampp\php\php.exe" (
        set "PATH=C:\xampp\php;%PATH%"
    ) else (
        echo [GAGAL] PHP tidak ditemukan di PATH maupun C:\xampp\php\php.exe
        pause
        exit /b 1
    )
)

set "PHP_CMD=php"
if exist "C:\xampp\php\ext\php_gd.dll" set "PHP_CMD=%PHP_CMD% -d extension=gd"
if exist "C:\xampp\php\ext\php_zip.dll" set "PHP_CMD=%PHP_CMD% -d extension=zip"

if exist ".git" (
    echo [1/5] Mengambil update terbaru dari GitHub ^(origin/main^)...
    git pull --rebase --autostash origin main
    if errorlevel 1 (
        echo [PERINGATAN] Gagal mengambil update dari GitHub. Lanjut dengan versi lokal...
    )
) else (
    echo [1/5] Folder bukan repositori Git, melewati git pull...
)

echo.
echo [2/5] Memeriksa dependensi Composer...
if not exist "vendor\autoload.php" (
    where composer >nul 2>&1
    if not errorlevel 1 (
        call composer install --no-interaction
    ) else if exist "C:\xampp\htdocs\web scan logistik\composer.phar" (
        php "C:\xampp\htdocs\web scan logistik\composer.phar" install --no-interaction
    ) else (
        echo [GAGAL] Folder vendor belum ada dan Composer tidak ditemukan.
        pause
        exit /b 1
    )
)

echo.
echo [3/5] Memeriksa konfigurasi .env dan database...
if not exist ".env" (
    copy ".env.example" ".env" >nul
    %PHP_CMD% artisan key:generate --ansi
)
%PHP_CMD% -r "try { (new PDO('mysql:host=127.0.0.1;port=3306', 'root', ''))->exec('CREATE DATABASE IF NOT EXISTS kantor_bantek CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); } catch (Throwable $e) {}"

echo.
echo [4/5] Menjalankan migrasi database dan membersihkan cache...
%PHP_CMD% artisan migrate --force
if errorlevel 1 (
    echo [GAGAL] Pastikan MySQL di XAMPP Control Panel sudah berjalan!
    pause
    exit /b 1
)
if not exist "public\storage" (
    %PHP_CMD% artisan storage:link
)
%PHP_CMD% artisan optimize:clear

echo.
echo [5/5] Menyalakan server aplikasi di http://127.0.0.1:8000 ...
echo Biarkan jendela ini tetap terbuka selama aplikasi digunakan.
start "" http://127.0.0.1:8000
%PHP_CMD% artisan serve --host=0.0.0.0 --port=8000
pause
