# Sistem Web Absensi Online (Pos Bakum & Outsourcing)

Aplikasi absensi online berbasis **Laravel 12 + Tailwind CSS + Alpine.js + Leaflet** dengan fitur:
- **Pendaftaran Mandiri + Persetujuan Admin:** Pegawai mendaftar cukup dengan **Nama, Email, Password, dan Kategori (`Pos Bakum` / `Outsourcing`)**, lalu menunggu persetujuan Admin sebelum bisa absen.
- **Tampilan Khusus HP (Mobile-First / PWA) untuk Pegawai:** Cek GPS real-time dengan peta radius + foto selfie langsung dari kamera depan (tidak bisa upload foto galeri) + riwayat bulanan.
- **Dashboard Khusus Laptop untuk Admin:** Persetujuan akun, kelola pegawai, atur titik lokasi & radius langsung di peta interaktif, atur jadwal/shift secara fleksibel, monitoring foto & koordinat absen, serta **Export Excel (`.csv`)** dan **Cetak / Simpan PDF**.
- **Mudah Dipindah ke Laptop Lain (`start.bat`)** dan **Siap Pindah ke Hosting (cPanel + MySQL)**.

---

## 1. Akun Admin Default

| Field | Nilai |
| :--- | :--- |
| **Email** | `admin@absensi.local` |
| **Password** | `admin123` |

> Setelah masuk pertama kali, segera sesuaikan titik koordinat kantor di menu **Lokasi & Radius** dan atur jam kerja di menu **Jadwal & Shift**.

---

## 2. Cara Menjalankan & Memindahkan ke Laptop Lain

1. Jika ingin menyalin project ke laptop lain (via flashdisk/ZIP/Git), **tidak perlu** menyalin folder berikut agar ukuran file ringan:
   - `vendor/`
   - `node_modules/`
   - `database/database.sqlite` *(jika ingin database mulai bersih di laptop baru)*
2. Di laptop tujuan, cukup pastikan ada koneksi internet untuk setup pertama kali, lalu **klik 2x file `start.bat`**.
3. `start.bat` akan otomatis:
   - Mendeteksi PHP (XAMPP/Laragon/PATH) & Node.js (atau mengunduh otomatis lewat `winget` jika belum ada).
   - Mengunduh Composer, memasang library (`vendor` & `node_modules`), dan membangun tampilan.
   - Menyiapkan `.env`, database SQLite lokal, akun Admin default, dan folder foto.
   - Menjalankan server di `http://localhost:8000`.

---

## 3. Catatan Penting Akses dari HP di Jaringan Kantor

Browser HP (Chrome Android / Safari iOS) **mewajibkan HTTPS** untuk mengakses **GPS** dan **Kamera**.
- Saat testing di laptop sendiri, `http://localhost:8000` langsung bisa mengakses GPS & Kamera.
- Saat diakses dari HP lewat Wi-Fi kantor (`http://192.168.x.x:8000`), browser HP akan memblokir kamera & GPS sampai alamat tersebut memakai **HTTPS**.
- Solusi tercepat untuk server kantor agar langsung dapat HTTPS valid tanpa setting manual di HP pegawai: gunakan **Cloudflare Tunnel (`cloudflared`)** atau domain kantor dengan SSL Let's Encrypt yang diarahkan ke server lokal.

---

## 4. Panduan Pindah ke Hosting (cPanel + MySQL)

Project ini sudah siap dipindah ke shared hosting cPanel atau VPS tanpa ubah kode:

1. **Buat Database MySQL** di cPanel (catat nama database, username, dan password).
2. **Upload file project** ke hosting (folder `public/` diarahkan sebagai document root / `public_html`, atau sesuaikan `index.php`).
3. **Ubah file `.env`** dari SQLite menjadi MySQL:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://absensi.domainanda.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nama_database_cpanel
   DB_USERNAME=user_database_cpanel
   DB_PASSWORD=password_database_cpanel
   ```
4. **Jalankan migrasi & storage link** (via Terminal cPanel / SSH):
   ```bash
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. **Aktifkan SSL (AutoSSL / Let's Encrypt)** di cPanel agar situs berjalan di `https://` sehingga GPS & kamera HP langsung berjalan lancar.

---

## 5. Struktur Kode Utama (Dilengkapi Label Bahasa Indonesia)

- `routes/web.php` — Daftar alamat URL (login, register, absensi pegawai, panel admin)
- `app/Http/Controllers/AuthController.php` — Proses login, daftar mandiri, dan logout
- `app/Http/Controllers/User/AttendanceController.php` — Proses isi absensi (cek radius GPS di server + simpan foto), riwayat, dan profil
- `app/Http/Controllers/Admin/` — Controller Dashboard, Pegawai & Approval, Lokasi, Jadwal, dan Rekap Absensi
- `resources/views/user/` — Tampilan khusus HP untuk pegawai
- `resources/views/admin/` — Tampilan khusus laptop untuk admin
