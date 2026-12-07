@echo off
title Setup Sistem Komando Kantor - SAT BANTEK
cd /d "%~dp0"

echo ========================================================
echo   SETUP OTOMATIS KOMPUTER KANTOR (XAMPP + LARAVEL)
echo ========================================================
echo Pastikan Apache dan MySQL di XAMPP Control Panel sudah START!
echo.

call composer run setup
if errorlevel 1 (
    echo.
    echo [GAGAL] Pastikan MySQL XAMPP sudah menyala dan Composer terpasang.
    pause
    exit /b 1
)

echo.
echo [BERHASIL] Project siap dijalankan di http://127.0.0.1:8000
php artisan serve --host=0.0.0.0 --port=8000
pause
