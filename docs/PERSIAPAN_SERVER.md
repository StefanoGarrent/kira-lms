# Persiapan Server untuk Tayang Perdana `app.academykira.com`

Daftar tugas yang dikerjakan **pemilik proyek (Stefano)** sebelum PR #1 di-merge dan aplikasi tayang.
Centang setiap langkah yang sudah selesai. **Jangan tulis kata sandi, token, atau APP_KEY di file ini.**

Target tayang: **Selasa, 15 Desember 2026**.

---

## A. DirectAdmin (Rumahweb)

### 1. Subdomain `app`
- [ ] Buka **Subdomain Management** → tambah subdomain `app` (hasilnya `app.academykira.com`).
- [ ] Catat folder subdomain (biasanya `domains/academykira.com/public_html/app`): `____________________`
- [ ] **Select PHP Version** → **Per Domain Settings** → atur `app.academykira.com` ke **PHP 8.4**.
      Situs utama `academykira.com` dibiarkan seperti sekarang.
- [ ] Di halaman PHP yang sama, pastikan ekstensi tercentang:
  - [ ] `pdo_mysql`
  - [ ] `mbstring`
  - [ ] `intl`
  - [ ] `bcmath`
  - [ ] `fileinfo`
  - [ ] `zip`
  - [ ] `gd`
  - [ ] `openssl`

### 2. Database MySQL
- [ ] **MySQL Management** → buat database baru + user-nya.
- [ ] Catat **nama database**: `____________________` (biasanya berawalan nama akun, mis. `akun_kiralms`)
- [ ] Catat **nama user**: `____________________`
- [ ] Simpan **kata sandi user** di tempat aman (bukan di file ini).

### 3. Akun FTP khusus aplikasi
- [ ] **FTP Management** → buat akun baru, mis. `deploy-app@academykira.com`.
- [ ] Folder akar akun FTP = **folder subdomain** dari langkah 1 (**bukan** `public_html`),
      supaya deploy aplikasi tidak bisa menyentuh landing page.
- [ ] Catat **username FTP**: `____________________`
- [ ] Simpan **kata sandi FTP** di tempat aman.

### 4. SSL
- [ ] **SSL Certificates** → aktifkan Let's Encrypt untuk `app.academykira.com`.

---

## B. Laptop: buat dua kode rahasia

### 5. APP_KEY dan DEPLOY_TOKEN
Jalankan di PowerShell, di folder `C:\Garrent\Coding\Job\Mitsindo\Kira-LMS`.

- [ ] **APP_KEY** (hasilnya diawali `base64:`):

  ```powershell
  & 'C:\laragon\bin\php\php-8.5-Win32-vs17-x64\php.exe' artisan key:generate --show
  ```

- [ ] **DEPLOY_TOKEN** (string acak 48 karakter):

  ```powershell
  -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 48 | ForEach-Object {[char]$_})
  ```

- [ ] Simpan keduanya di tempat aman. **Jangan kirim ke chat.**

---

## C. File `.env` di server

### 6. Buat `.env` lewat File Manager
- [ ] Buka **File Manager** → masuk ke **akar folder subdomain** (langkah 1).
      File `.env` diletakkan di sini, sejajar dengan folder `app/` dan `vendor/` nanti, **bukan** di dalam `public/`.
- [ ] Buat file bernama `.env` dengan isi berikut, lalu lengkapi bagian yang kosong:

  ```
  APP_NAME="KIRA Academy"
  APP_ENV=production
  APP_DEBUG=false
  APP_URL=https://app.academykira.com
  APP_KEY=
  APP_LOCALE=id

  DB_CONNECTION=mysql
  DB_HOST=localhost
  DB_PORT=3306
  DB_DATABASE=
  DB_USERNAME=
  DB_PASSWORD=

  SESSION_DRIVER=database
  CACHE_STORE=database
  QUEUE_CONNECTION=database
  LOG_CHANNEL=daily

  DEPLOY_TOKEN=
  INITIAL_ADMIN_EMAIL=
  INITIAL_ADMIN_PASSWORD=
  ```

  | Isian | Diisi dengan |
  |---|---|
  | `APP_KEY` | hasil perintah pertama di langkah 5 |
  | `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | dari langkah 2 |
  | `DEPLOY_TOKEN` | hasil perintah kedua di langkah 5 |
  | `INITIAL_ADMIN_EMAIL` | email Anda untuk akun Admin pertama |
  | `INITIAL_ADMIN_PASSWORD` | kata sandi sementara (dihapus setelah login pertama) |

- [ ] Simpan file.

---

## D. GitHub

### 7. Isi 4 secrets
Buka https://github.com/StefanoGarrent/kira-lms → **Settings** → **Secrets and variables** → **Actions** →
**New repository secret**.

- [ ] `FTP_SERVER` = `ftp.academykira.com`
- [ ] `FTP_USERNAME` = username FTP dari langkah 3
- [ ] `FTP_PASSWORD` = kata sandi FTP dari langkah 3
- [ ] `DEPLOY_TOKEN` = **sama persis** dengan `DEPLOY_TOKEN` di `.env` server

---

## E. Setelah semua di atas selesai

- [ ] Kabari Claude: "server sudah siap". Claude akan merge PR #1; deploy berjalan otomatis.
- [ ] Setelah deploy berhasil, login di https://app.academykira.com/panel dengan akun Admin pertama.
- [ ] Ganti kata sandi Admin (menu profil).
- [ ] Hapus baris `INITIAL_ADMIN_PASSWORD` dari `.env` di server.
- [ ] Jalankan ulang workflow agar perubahan `.env` berlaku: GitHub → tab **Actions** →
      **Deploy ke Rumahweb** → **Run workflow** (cabang `main`).
- [ ] Cek keamanan: buka https://app.academykira.com/.env → **tidak boleh** menampilkan isi file.
- [ ] Buat akun staf lain (Manajer Operasional, Admin, Instruktur, Direktur) lewat menu **Akun Staf**.

Bila ada menu DirectAdmin yang namanya berbeda atau tidak ditemukan, kirim tangkapan layarnya ke Claude.
