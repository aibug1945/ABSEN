@echo off
setlocal enabledelayedexpansion
chcp 65001 >nul
title Absensi Online - Setup Otomatis & Server

echo ==============================================================
echo   SISTEM ABSENSI ONLINE (POS BAKUM ^& OUTSOURCING)
echo   Setup Otomatis ^& Jalankan Server Lokal
echo ==============================================================
echo.

cd /d "%~dp0"

REM === 1. DETEKSI PHP (PATH, XAMPP, LARAGON, HERD) ===
set "PHP_BIN="
where php >nul 2>&1
if %errorlevel%==0 (
    for /f "delims=" %%i in ('where php') do (
        if not defined PHP_BIN set "PHP_BIN=%%i"
    )
)
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN if exist "C:\php\php.exe" set "PHP_BIN=C:\php\php.exe"
if not defined PHP_BIN (
    for /d %%d in ("C:\laragon\bin\php\php-*") do (
        if exist "%%d\php.exe" set "PHP_BIN=%%d\php.exe"
    )
)

if not defined PHP_BIN (
    echo [!] PHP belum terpasang di laptop ini.
    where winget >nul 2>&1
    if %errorlevel%==0 (
        echo [*] Mengunduh dan memasang PHP 8.2 otomatis lewat winget...
        winget install --id PHP.PHP.8.2 --source winget --accept-source-agreements --accept-package-agreements
        echo.
        echo [!] Instalasi PHP selesai. Silakan TUTUP jendela ini lalu klik 2x start.bat lagi.
        pause
        exit /b 0
    ) else (
        echo [X] Winget tidak tersedia. Silakan install XAMPP atau PHP 8.2+ terlebih dahulu.
        pause
        exit /b 1
    )
)

for %%f in ("%PHP_BIN%") do set "PHP_DIR=%%~dpf"
set "PATH=%PHP_DIR%;%PATH%"
echo [OK] PHP ditemukan: %PHP_BIN%

REM === 2. DETEKSI NODE.JS & NPM ===
set "NODE_BIN="
where node >nul 2>&1
if %errorlevel%==0 (
    for /f "delims=" %%i in ('where node') do (
        if not defined NODE_BIN set "NODE_BIN=%%i"
    )
)
if not defined NODE_BIN if exist "C:\Program Files\nodejs\node.exe" (
    set "NODE_BIN=C:\Program Files\nodejs\node.exe"
    set "PATH=C:\Program Files\nodejs;%PATH%"
)

if not defined NODE_BIN (
    echo [!] Node.js belum terpasang di laptop ini.
    where winget >nul 2>&1
    if %errorlevel%==0 (
        echo [*] Mengunduh dan memasang Node.js LTS otomatis lewat winget...
        winget install --id OpenJS.NodeJS.LTS --source winget --accept-source-agreements --accept-package-agreements
        echo.
        echo [!] Instalasi Node.js selesai. Silakan TUTUP jendela ini lalu klik 2x start.bat lagi.
        pause
        exit /b 0
    ) else (
        echo [X] Silakan install Node.js LTS dari https://nodejs.org terlebih dahulu.
        pause
        exit /b 1
    )
)
echo [OK] Node.js ditemukan: %NODE_BIN%

REM === 3. DETEKSI ATAU UNDUH COMPOSER OTOMATIS ===
set "COMPOSER_CMD="
where composer >nul 2>&1
if %errorlevel%==0 (
    set "COMPOSER_CMD=composer"
) else (
    if not exist "tools" mkdir "tools"
    if not exist "tools\composer.phar" (
        echo [*] Mengunduh Composer otomatis ke folder tools...
        powershell -NoProfile -Command "Invoke-WebRequest -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile 'tools\composer.phar'"
        if not exist "tools\composer.phar" (
            echo [X] Gagal mengunduh Composer. Pastikan laptop terhubung internet saat setup pertama.
            pause
            exit /b 1
        )
    )
    set "COMPOSER_CMD="%PHP_BIN%" "tools\composer.phar""
)
echo [OK] Composer siap digunakan.
echo.

REM === 4. PASANG DEPENDENCY BACKEND (VENDOR) JIKA BELUM ADA ===
if not exist "vendor\autoload.php" (
    echo [*] Memasang library Laravel (composer install)...
    call %COMPOSER_CMD% install --no-interaction --prefer-dist
    if errorlevel 1 (
        echo [X] Gagal menjalankan composer install.
        pause
        exit /b 1
    )
) else (
    echo [OK] Library Laravel (vendor) sudah tersedia.
)

REM === 5. PASANG DEPENDENCY FRONTEND & BUILD ASET JIKA BELUM ADA ===
if not exist "node_modules" (
    echo [*] Memasang library frontend (npm install)...
    call npm.cmd install
    if errorlevel 1 (
        echo [X] Gagal menjalankan npm install.
        pause
        exit /b 1
    )
)

if not exist "public\build\manifest.json" (
    echo [*] Membangun tampilan CSS ^& JS (npm run build)...
    call npm.cmd run build
    if errorlevel 1 (
        echo [X] Gagal menjalankan npm run build.
        pause
        exit /b 1
    )
) else (
    echo [OK] Aset tampilan (public\build) sudah siap.
)

REM === 6. SIAPKAN FILE .ENV, APP KEY, DATABASE SQLITE & STORAGE ===
if not exist ".env" (
    echo [*] Membuat file .env dari .env.example...
    copy ".env.example" ".env" >nul
    "%PHP_BIN%" artisan key:generate --force
)

if not exist "database\database.sqlite" (
    echo [*] Membuat database lokal SQLite ^& akun Admin awal...
    type nul > "database\database.sqlite"
    "%PHP_BIN%" artisan migrate --seed --force
) else (
    "%PHP_BIN%" artisan migrate --force >nul 2>&1
)

if not exist "public\storage" (
    echo [*] Menghubungkan folder penyimpanan foto absensi...
    "%PHP_BIN%" artisan storage:link
)

REM === 7. TAMPILKAN INFO AKSES & JALANKAN SERVER ===
set "LAN_IP="
for /f "usebackq delims=" %%i in (`powershell -NoProfile -Command "(Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -notmatch 'Loopback|vEthernet|WSL' -and $_.IPAddress -notmatch '^169\.254\.' } | Select-Object -First 1 -ExpandProperty IPAddress)"`) do set "LAN_IP=%%i"

echo.
echo ==============================================================
echo   SERVER ABSENSI ONLINE SIAP DIGUNAKAN!
echo ==============================================================
echo   Akses di Laptop ini  : http://localhost:8000
if defined LAN_IP (
echo   IP Jaringan Kantor   : http://%LAN_IP%:8000
)
echo.
echo   Akun Admin Default   :
echo     Email    : admin@absensi.local
echo     Password : admin123
echo.
echo   Catatan: Untuk GPS ^& Kamera di HP lewat jaringan kantor,
echo   gunakan HTTPS (lihat panduan di README.md).
echo   Tekan CTRL + C untuk menghentikan server.
echo ==============================================================
echo.

start "" "http://localhost:8000"
"%PHP_BIN%" artisan serve --host=0.0.0.0 --port=8000

pause
