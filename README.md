# KIRA Academy · LMS + CRM

Aplikasi pendaftaran calon siswa (CRM) dan pembelajaran (LMS) KIRA Academy – PT Tirta Widya Pradipta.
Laravel 13 + Filament + MySQL + Tailwind CSS. Produksi: **https://lms.academykira.com**.

Dokumen desain dan rencana kerja ada di `docs/`.

## Menjalankan di laptop (Laragon)

Butuh PHP 8.3+ (lokal: `C:\laragon\bin\php\php-8.5-Win32-vs17-x64\php.exe`), MySQL 8 Laragon, Node 22+.

```powershell
composer install
npm install
copy .env.example .env      # sekali saja, lalu: php artisan key:generate
php artisan migrate
npm run build                # atau: npm run dev
php artisan serve            # buka http://127.0.0.1:8000
```

Database lokal: `kira_lms` (aplikasi) dan `kira_lms_test` (tes), user `root` tanpa sandi.

## Tes

```powershell
php artisan test
```

## Deploy (Rumahweb, tanpa SSH)

Setiap push ke `main` menjalankan `.github/workflows/deploy.yml`:

1. Tes di GitHub Actions (PHP 8.4 + MySQL 8).
2. `composer install --no-dev` dan `npm run build`.
3. Seluruh aplikasi (termasuk `vendor/` dan `public/build/`) dibungkus menjadi satu `release.zip`,
   diunggah lewat FTPS bersama `deploy/unzip.php` (sebagai `public/_unzip.php`), lalu dibongkar di server
   dengan memanggil skrip itu memakai `X-Deploy-Token`. Skrip dan zip terhapus sendiri setelah berhasil.
   File `deploy/root.htaccess` dipasang sebagai `.htaccess` di akar folder, sehingga semua permintaan
   dilayani dari `public/` dan `.env`, `vendor/`, `storage/` tidak bisa dibuka dari browser.
4. Memanggil `POST https://lms.academykira.com/_ops/deploy` dengan header `X-Deploy-Token`:
   menjalankan migrasi, membuat Admin pertama bila belum ada, lalu `optimize`.
   Tanpa token yang cocok, endpoint ini membalas 404.

### Secrets GitHub (Settings → Secrets and variables → Actions)

| Nama | Isi |
|---|---|
| `FTP_SERVER` | `ftp.academykira.com` |
| `FTP_USERNAME` | akun FTP khusus folder subdomain aplikasi |
| `FTP_PASSWORD` | sandi akun FTP tersebut |
| `DEPLOY_TOKEN` | string acak panjang (sama persis dengan `DEPLOY_TOKEN` di `.env` server) |

### Persiapan server sekali jalan (DirectAdmin)

1. **Subdomain** `lms.academykira.com` dibuat, PHP diatur ke **8.4** lewat *Per Domain Settings*.
   Pastikan ekstensi aktif: `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `fileinfo`, `zip`, `gd`, `openssl`.
2. **Database MySQL** + user-nya dibuat.
3. **Akun FTP** khusus folder subdomain dibuat (folder akarnya = folder subdomain).
4. **SSL** untuk subdomain diaktifkan (Let's Encrypt di DirectAdmin).
5. **`.env` produksi** dibuat lewat File Manager di akar folder subdomain, berisi:

   ```
   APP_NAME="KIRA Academy"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://lms.academykira.com
   APP_KEY=            # buat di laptop: php artisan key:generate --show
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=        # nama database dari langkah 2
   DB_USERNAME=
   DB_PASSWORD=

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_CHANNEL=daily

   DEPLOY_TOKEN=       # sama dengan secret DEPLOY_TOKEN
   INITIAL_ADMIN_EMAIL=
   INITIAL_ADMIN_PASSWORD=   # hapus baris ini setelah login pertama
   ```

6. Setelah deploy pertama berhasil: login di `https://lms.academykira.com/panel`, ganti kata sandi,
   lalu **hapus `INITIAL_ADMIN_PASSWORD` dari `.env`**, lalu jalankan ulang workflow (langkah di bawah).

> **Penting:** server menyimpan salinan isi `.env` (cache konfigurasi). Setiap kali `.env` di server
> diubah, perubahan baru berlaku setelah workflow dijalankan ulang: GitHub → tab **Actions** →
> **Deploy ke Rumahweb** → **Run workflow** (cabang `main`).
7. Cek: `https://lms.academykira.com/.env` harus **tidak** menampilkan isi file.

Kredensial tidak pernah ditulis di repo; hanya di `.env` server dan GitHub Secrets.
