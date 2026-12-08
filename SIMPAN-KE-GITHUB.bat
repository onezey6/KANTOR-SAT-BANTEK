@echo off
title Simpan Perubahan ke GitHub - SAT BANTEK
cd /d "%~dp0"

echo ====================================================================
echo   SIMPAN & KIRIM PERUBAHAN KE GITHUB (KANTOR <-> LAPTOP RUMAH)
echo ====================================================================
echo.

git status -s
echo.
set /p COMMIT_MSG="Masukkan catatan update (kosongkan untuk otomatis): "
if "%COMMIT_MSG%"=="" (
    for /f "tokens=1-4 delims=/ " %%a in ('date /t') do set TODAY=%%d-%%b-%%c
    set COMMIT_MSG=Update aplikasi SAT BANTEK (%DATE% %TIME:~0,5%)
)

git add -A
git diff --cached --quiet
if errorlevel 1 (
    git commit -m "%COMMIT_MSG%"
    if errorlevel 1 (
        echo [GAGAL] Commit gagal dibuat.
        pause
        exit /b 1
    )
) else (
    echo Tidak ada perubahan baru untuk di-commit. Memeriksa sinkronisasi...
)

echo.
echo Menarik update terbaru lalu mengirim ke GitHub...
git pull --rebase --autostash origin main
git push origin main
if errorlevel 1 (
    echo.
    echo [GAGAL] Tidak dapat mengirim ke GitHub. Cek koneksi internet / login GitHub.
    pause
    exit /b 1
)

echo.
echo [BERHASIL] Semua perubahan sudah tersimpan di GitHub!
echo Di laptop rumah, cukup jalankan UPDATE-DAN-JALANKAN.bat untuk lanjut bekerja.
pause
