@echo off
setlocal enabledelayedexpansion
chcp 65001 >nul
title Absensi Online - Setup Otomatis dan Server

echo ==============================================================
echo   SISTEM ABSENSI ONLINE - POS BAKUM ^& OUTSOURCING
echo   Setup Otomatis ^& Jalankan Server Lokal
echo ==============================================================
echo.

cd /d "%~dp0"

REM === 1. DETEKSI PHP (PATH, XAMPP, LARAGON, C:\PHP) ===
set "PHP_BIN="
for /f "delims=" %%i in ('where php 2^>nul') do (
    if not defined PHP_BIN set "PHP_BIN=%%i"
)
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN if exist "C:\php\php.exe" set "PHP_BIN=C:\php\php.exe"
if not defined PHP_BIN (
    for /d %%d in ("C:\laragon\bin\php\php-*") do (
        if not defined PHP_BIN if exist "%%d\php.exe" set "PHP_BIN=%%d\php.exe"
    )
)

if defined PHP_BIN goto :php_ok

echo [!] PHP belum terpasang di laptop ini.
where winget >nul 2>&1
if errorlevel 1 goto :php_manual

echo [*] Mengunduh dan memasang PHP 8.2 otomatis lewat winget...
winget install --id PHP.PHP.8.2 --source winget --accept-source-agreements --accept-package-agreements
echo.
echo [!] Instalasi PHP selesai. Silakan TUTUP jendela ini lalu klik 2x start.bat lagi.
pause
exit /b 0

:php_manual
echo [X] Winget tidak tersedia. Silakan install XAMPP atau PHP 8.2+ terlebih dahulu.
pause
exit /b 1

:php_ok
for %%f in ("%PHP_BIN%") do set "PHP_DIR=%%~dpf"
set "PATH=%PHP_DIR%;%PATH%"
echo [OK] PHP ditemukan: %PHP_BIN%

REM === 2. DETEKSI NODE.JS & NPM ===
set "NODE_BIN="
for /f "delims=" %%i in ('where node 2^>nul') do (
    if not defined NODE_BIN set "NODE_BIN=%%i"
)
if not defined NODE_BIN if exist "C:\Program Files\nodejs\node.exe" (
    set "NODE_BIN=C:\Program Files\nodejs\node.exe"
    set "PATH=C:\Program Files\nodejs;%PATH%"
)

if defined NODE_BIN goto :node_ok

echo [!] Node.js belum terpasang di laptop ini.
where winget >nul 2>&1
if errorlevel 1 goto :node_manual

echo [*] Mengunduh dan memasang Node.js LTS otomatis lewat winget...
winget install --id OpenJS.NodeJS.LTS --source winget --accept-source-agreements --accept-package-agreements
echo.
echo [!] Instalasi Node.js selesai. Silakan TUTUP jendela ini lalu klik 2x start.bat lagi.
pause
exit /b 0

:node_manual
echo [X] Silakan install Node.js LTS dari https://nodejs.org terlebih dahulu.
pause
exit /b 1

:node_ok
echo [OK] Node.js ditemukan: %NODE_BIN%

REM === 3. DETEKSI ATAU UNDUH COMPOSER OTOMATIS ===
set "USE_PHAR=0"
where composer >nul 2>&1
if not errorlevel 1 goto :composer_ok

set "USE_PHAR=1"
if not exist "tools" mkdir "tools"
if exist "tools\composer.phar" goto :composer_ok

echo [*] Mengunduh Composer otomatis ke folder tools...
powershell -NoProfile -Command "Invoke-WebRequest -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile 'tools\composer.phar'"
if not exist "tools\composer.phar" (
    echo [X] Gagal mengunduh Composer. Pastikan laptop terhubung internet saat setup pertama.
    pause
    exit /b 1
)

:composer_ok
echo [OK] Composer siap digunakan.
echo.

REM === 4. PASANG DEPENDENCY BACKEND / VENDOR JIKA BELUM ADA ===
if exist "vendor\autoload.php" goto :vendor_ok

echo [*] Memasang library Laravel - composer install...
if "%USE_PHAR%"=="1" (
    "%PHP_BIN%" "tools\composer.phar" install --no-interaction --prefer-dist
) else (
    call composer install --no-interaction --prefer-dist
)
if errorlevel 1 (
    echo [X] Gagal menjalankan composer install.
    pause
    exit /b 1
)
goto :step_node_modules

:vendor_ok
echo [OK] Library Laravel vendor sudah tersedia.

REM === 5. PASANG DEPENDENCY FRONTEND & BUILD ASET JIKA BELUM ADA ===
:step_node_modules
if exist "node_modules" goto :step_build

echo [*] Memasang library frontend - npm install...
call npm.cmd install
if errorlevel 1 (
    echo [X] Gagal menjalankan npm install.
    pause
    exit /b 1
)

:step_build
if exist "public\build\manifest.json" goto :build_ok

echo [*] Membangun tampilan CSS dan JS - npm run build...
call npm.cmd run build
if errorlevel 1 (
    echo [X] Gagal menjalankan npm run build.
    pause
    exit /b 1
)
goto :step_env

:build_ok
echo [OK] Aset tampilan public\build sudah siap.

REM === 6. SIAPKAN FILE .ENV, APP KEY, DATABASE SQLITE & STORAGE ===
:step_env
if exist ".env" goto :step_db

echo [*] Membuat file .env dari .env.example...
copy ".env.example" ".env" >nul
"%PHP_BIN%" artisan key:generate --force

:step_db
if exist "database\database.sqlite" goto :db_migrate

echo [*] Membuat database lokal SQLite dan akun Admin awal...
type nul > "database\database.sqlite"
"%PHP_BIN%" artisan migrate --seed --force
goto :step_storage

:db_migrate
"%PHP_BIN%" artisan migrate --force >nul 2>&1

:step_storage
if exist "public\storage" goto :step_ip

echo [*] Menghubungkan folder penyimpanan foto absensi...
"%PHP_BIN%" artisan storage:link

REM === 7. DETEKSI OTOMATIS SEMUA LINK AKSES HP DI JARINGAN SAMA ===
:step_ip
echo.
echo ==============================================================
echo   SERVER ABSENSI ONLINE SIAP DIGUNAKAN!
echo ==============================================================
echo   Akses di Laptop ini  : http://localhost:8000
"%PHP_BIN%" -r "$h=gethostname(); $ips=$h?(gethostbynamel($h)?:[]):[]; foreach($ips as $ip){ if(substr($ip,0,4)==='127.' || substr($ip,0,8)==='169.254.'){ continue; } echo '  Link Akses HP / WiFi : http://'.$ip.':8000'.PHP_EOL; } if($h){ echo '  Link Hostname Lokal  : http://'.strtolower($h).'.local:8000'.PHP_EOL; }"
echo.
echo   Info: Link dan QR Code untuk HP juga muncul otomatis di Dashboard Admin.
echo.
echo   Akun Admin Default   :
echo     Email    : admin@absensi.local
echo     Password : admin123
echo.
echo   Catatan: Untuk GPS dan Kamera di HP lewat jaringan kantor,
echo   gunakan HTTPS - lihat panduan di README.md.
echo   Tekan CTRL + C untuk menghentikan server.
echo ==============================================================
echo.

if /I "%~1"=="--check" (
    echo [OK] Mode cek selesai tanpa menyalakan server.
    exit /b 0
)

REM === 8. CEK PORT 8000 SEBELUM MENYALAKAN SERVER ===
netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul 2>&1
if not errorlevel 1 (
    echo [!] Peringatan: Port 8000 sedang dipakai aplikasi/server lain!
    echo     Tutup terminal server yang lama terlebih dahulu, atau akses:
    echo     http://localhost:8000
    echo.
    start "" "http://localhost:8000"
    pause
    exit /b 0
)

start "" "http://localhost:8000"
"%PHP_BIN%" artisan serve --host=0.0.0.0 --port=8000

echo.
echo Server dihentikan.
pause
