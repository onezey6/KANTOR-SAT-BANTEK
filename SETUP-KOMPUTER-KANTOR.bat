@echo off
title Setup Sistem Komando Kantor - SAT BANTEK
cd /d "%~dp0"

echo ========================================================
echo   SETUP OTOMATIS KOMPUTER KANTOR (XAMPP + LARAVEL)
echo ========================================================
echo Pastikan Apache dan MySQL di XAMPP Control Panel sudah START!
echo.

where php >nul 2>&1
if errorlevel 1 (
    if exist "C:\xampp\php\php.exe" (
        set "PATH=C:\xampp\php;%PATH%"
    )
)

if exist ".git" (
    git pull --rebase --autostash origin main
)

where composer >nul 2>&1
if not errorlevel 1 (
    call composer run setup
) else if exist "C:\xampp\htdocs\web scan logistik\composer.phar" (
    php "C:\xampp\htdocs\web scan logistik\composer.phar" run setup
) else (
    echo [GAGAL] Composer tidak ditemukan. Jalankan UPDATE-DAN-JALANKAN.bat jika folder vendor sudah tersedia.
    pause
    exit /b 1
)

if errorlevel 1 (
    echo.
    echo [GAGAL] Pastikan MySQL XAMPP sudah menyala dan Composer terpasang.
    pause
    exit /b 1
)

echo.
echo [BERHASIL] Project siap dijalankan di http://127.0.0.1:8000
set "PHP_SERVE=php"
if exist "C:\xampp\php\ext\php_gd.dll" set "PHP_SERVE=%PHP_SERVE% -d extension=gd"
if exist "C:\xampp\php\ext\php_zip.dll" set "PHP_SERVE=%PHP_SERVE% -d extension=zip"
%PHP_SERVE% artisan serve --host=0.0.0.0 --port=8000
pause
