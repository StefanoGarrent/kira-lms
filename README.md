# KIRA Academy · LMS + CRM

Aplikasi pendaftaran calon siswa (CRM) dan pembelajaran (LMS) KIRA Academy – PT Tirta Widya Pradipta.
Laravel 13 + Filament + MySQL + Tailwind CSS. Produksi: **https://app.academykira.com**.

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

## Deploy

Lihat bagian "Persiapan server sekali jalan" (ditambahkan pada Task 6) dan `.github/workflows/deploy.yml`.
