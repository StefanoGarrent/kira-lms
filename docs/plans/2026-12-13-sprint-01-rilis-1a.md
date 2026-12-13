# Sprint 1 · Rilis 1a (Formulir Pendaftaran Calon Siswa) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pada Selasa 15 Desember 2026, orang tua bisa mendaftarkan anak lewat `https://app.academykira.com/daftar`, dan staf KIRA melihat serta menindaklanjuti calon siswa di panel staf.

**Architecture:** Satu aplikasi Laravel baru (repo `C:\Garrent\Coding\Job\Mitsindo\Kira-LMS`). Halaman publik memakai Blade + Tailwind (Vite); panel staf memakai Filament di `/panel`. Deploy tanpa SSH: GitHub Actions menjalankan tes, `composer install --no-dev`, build aset, upload FTPS ke folder subdomain, lalu memanggil endpoint operasional bertoken untuk migrasi.

**Tech Stack:** Laravel (versi stabil terbaru saat instalasi, harus jalan di PHP 8.4), Filament (versi stabil terbaru yang kompatibel), MySQL 8, Tailwind CSS via Vite, PHPUnit, GitHub Actions, SamKirkland/FTP-Deploy-Action.

**Spec:** `04_Pengembangan_Aplikasi/specs/2026-12-13-kira-lms-crm-design.md` (vault skripsi)

## Global Constraints

- Produksi memakai **PHP 8.4** (Rumahweb, per domain); lokal memakai Laragon PHP 8.5 (`C:\laragon\bin\php\php-8.5-Win32-vs17-x64\php.exe`) dan MySQL 8.0.30. Jangan pakai fitur yang hanya ada di 8.5.
- **Tidak ada SSH** di server. Semua `composer`/`artisan` produksi lewat GitHub Actions atau endpoint operasional bertoken.
- Domain aplikasi: **`app.academykira.com`**. Landing page: `https://academykira.com`.
- Merek: Teal `#009B91`, Teal gelap `#007A72`, Turquoise `#00BDAA`, Orange `#FF8A00`, Light Aqua `#DDF7F3`, Ink `#0B3B38`; Montserrat (judul), Poppins (isi); sudut membulat; tanpa animasi berat. Logo dari `C:\Garrent\Coding\Job\Mitsindo\Kira-Academy\src\assets\brand\logo-horizontal.png`.
- Bahasa antarmuka **Bahasa Indonesia**; nama kode (kelas, kolom) bahasa Inggris.
- Kanal (urutan tampil): Iklan / Instagram (media sosial), Canvasing, Flyer, Kerja sama sekolah, Lainnya.
- Kelas pintu masuk (minat): AI Fantasy Zoo (SD 1–3), AI Smart Life (SD 4–6), AI Magic World (SMP), AI Super Builder (SMA), Belum tahu.
- Persetujuan orang tua atas pengolahan data anak **wajib**; waktunya disimpan.
- Kredensial (DB, FTP, token, kata sandi admin) tidak pernah ditulis di repo atau di chat; hanya di `.env` server dan GitHub Secrets, diisi pemilik proyek.
- Setiap task selesai → commit kecil. Catatan sprint ditulis dengan **tanggal sebenarnya**.

## Review Focus

1. **Nomor WA dalam berbagai format** (`0812-9503-1000`, `+62 812 9503 1000`, `6281295031000`): semuanya disimpan `6281295031000`; nomor terlalu pendek/panjang ditolak dengan pesan Indonesia. → Task 2 & 3.
2. **Orang tua menekan kirim dua kali / mendaftar ulang anak yang sama**: tidak membuat baris ganda selama data lama masih aktif; tetap diarahkan ke halaman terima kasih. → Task 3.
3. **Bot mengisi kolom jebakan (honeypot) atau mengirim beruntun**: tidak tersimpan; pengiriman ke-6 dalam 1 menit dari IP yang sama ditolak (429). → Task 3.
4. **Tanggal lahir tidak masuk akal** (di masa depan, usia < 5 atau > 18 tahun): ditolak dengan pesan jelas. → Task 3.
5. **Endpoint operasional atau panel dibuka orang luar**: tanpa token benar → 404; pengguna non-staf/nonaktif tidak bisa masuk panel; tidak ada rute publik yang menampilkan data calon siswa. → Task 4 & 6.

---

### Task 1: Kerangka proyek, tema merek, dan catatan sprint

**Files:**
- Create: repo `C:\Garrent\Coding\Job\Mitsindo\Kira-LMS` (via `composer create-project laravel/laravel`)
- Create: `resources/views/layouts/public.blade.php`, `resources/css/app.css` (token merek), `public/images/kira-logo.png`
- Create: `README.md` (cara menjalankan lokal, deploy, daftar secrets), `docs/specs/` (salinan spec), `docs/plans/` (salinan plan ini)
- Create (vault): `04_Pengembangan_Aplikasi/sprint/Product_Backlog.md`, `04_Pengembangan_Aplikasi/sprint/Sprint_01.md`
- Test: `tests/Feature/HealthTest.php`

**Interfaces:**
- Produces: layout Blade `layouts.public` dengan slot `title` dan konten; kelas Tailwind memakai token `--color-teal`, `--color-teal-dark`, `--color-turquoise`, `--color-orange`, `--color-aqua`, `--color-ink`, `--font-heading`, `--font-body` (nama sama dengan landing page).
- Produces: DB lokal `kira_lms` dan `kira_lms_test` (MySQL Laragon, user `root` tanpa sandi); `phpunit.xml` memakai `DB_CONNECTION=mysql`, `DB_DATABASE=kira_lms_test`.

- [ ] **Step 1:** Perbarui Composer lokal (`php composer.phar self-update` di `C:\laragon\bin\composer`) lalu `composer create-project laravel/laravel Kira-LMS` memakai PHP 8.5 Laragon. Catat versi Laravel yang terpasang di README. Pastikan `composer.json` → `"php": "^8.2"` (bukan 8.5).
- [ ] **Step 2:** `git init`, commit awal "chore: kerangka Laravel".
- [ ] **Step 3:** Buat database `kira_lms` & `kira_lms_test` di MySQL Laragon; atur `.env` lokal dan `phpunit.xml`.
- [ ] **Step 4:** Tulis tes `HealthTest::test_home_redirects_to_registration_form` — `GET /` → redirect ke `/daftar`. Jalankan, pastikan GAGAL.
- [ ] **Step 5:** Rute `/` → redirect 302 ke `route('registration.create')` (rute dibuat Task 3; untuk sementara definisikan nama rute dengan closure placeholder yang mengembalikan view kosong). Pasang font lokal `@fontsource/montserrat` & `@fontsource/poppins` (npm, tanpa CDN), token warna di `app.css` (`@theme`), salin logo. Jalankan `npm run build` dan tes, pastikan LULUS.
- [ ] **Step 6:** Tulis `Product_Backlog.md` (item dari spec bagian 5.5/5.5b, prioritas Rilis 1a → 1b → 2 → 3) dan `Sprint_01.md` (tanggal mulai **2026-12-13**, target sprint, item diambil, kolom hasil/review/retro dikosongkan untuk diisi akhir sprint).
- [ ] **Step 7:** Commit "chore: tema merek KIRA dan layout publik".

### Task 2: Model calon siswa (Lead) dan normalisasi WA

**Files:**
- Create: `app/Enums/LeadStatus.php`, `app/Enums/LeadSource.php`, `app/Enums/EntryClass.php`
- Create: `app/Support/PhoneNumber.php`
- Create: migrasi `create_leads_table`, `create_lead_follow_ups_table`; `app/Models/Lead.php`, `app/Models/LeadFollowUp.php`; `database/factories/LeadFactory.php`
- Test: `tests/Unit/PhoneNumberTest.php`, `tests/Feature/LeadModelTest.php`

**Interfaces:**
- Produces: `enum LeadStatus: string` — `New='baru'`, `TrialScheduled='trial_dijadwalkan'`, `TrialDone='selesai_trial'`, `WaitingClass='menunggu_kelas'`, `Enrolled='terdaftar'`, `Dropped='tidak_lanjut'`; method `label(): string` (Indonesia: "Baru", "Trial dijadwalkan", "Selesai trial", "Menunggu kelas", "Terdaftar", "Tidak lanjut"); `isActive(): bool` (false untuk `Enrolled`, `Dropped`).
- Produces: `enum LeadSource: string` — `SocialMedia='media_sosial'`, `Canvassing='canvasing'`, `Flyer='flyer'`, `SchoolPartnership='kerja_sama_sekolah'`, `Other='lainnya'`; `label()`: "Iklan / Instagram (media sosial)", "Canvasing", "Flyer", "Kerja sama sekolah", "Lainnya".
- Produces: `enum EntryClass: string` — `FantasyZoo='ai_fantasy_zoo'`, `SmartLife='ai_smart_life'`, `MagicWorld='ai_magic_world'`, `SuperBuilder='ai_super_builder'`, `Undecided='belum_tahu'`; `label()` memuat jenjang, mis. "AI Fantasy Zoo (SD 1–3)".
- Produces: `PhoneNumber::normalize(string $raw): ?string` → `'62…'` hanya digit, atau `null` bila tidak valid (setelah normalisasi panjang 10–15 digit dan diawali `628`).
- Produces: tabel `leads`: `id`, `child_name` string, `child_birth_date` date, `child_school` string nullable, `child_grade` string (mis. "SD kelas 3"), `entry_class` (EntryClass), `parent_name` string, `parent_whatsapp` string(15) index, `parent_email` string nullable, `source` (LeadSource), `source_note` string nullable, `consent_at` datetime, `status` (LeadStatus, default `baru`) index, timestamps. Model `Lead` dengan cast enum & date, `followUps(): HasMany`, scope `active()`.
- Produces: tabel `lead_follow_ups`: `id`, `lead_id` FK cascade, `user_id` FK nullable, `note` text, `contacted_at` datetime, timestamps. `LeadFollowUp::lead()`, `::user()`.

- [ ] **Step 1:** Tulis `PhoneNumberTest`: `normalize('0812-9503-1000') === '6281295031000'`; `normalize('+62 812 9503 1000') === '6281295031000'`; `normalize('6281295031000') === '6281295031000'`; `normalize('812 9503 1000') === '6281295031000'`; `normalize('12345') === null`; `normalize('021-5551234') === null` (bukan nomor HP). Jalankan → GAGAL.
- [ ] **Step 2:** Implementasi `PhoneNumber::normalize`. Jalankan → LULUS.
- [ ] **Step 3:** Tulis `LeadModelTest`: factory membuat lead berstatus `LeadStatus::New`; `Lead::active()` tidak mengembalikan lead `Enrolled`/`Dropped`; relasi follow-up tersimpan. Jalankan → GAGAL.
- [ ] **Step 4:** Enum, migrasi, model, factory. Jalankan `php artisan migrate` dan tes → LULUS.
- [ ] **Step 5:** Commit "feat: model calon siswa dan normalisasi nomor WA".

### Task 3: Formulir pendaftaran publik

**Files:**
- Create: `app/Http/Controllers/RegistrationController.php`, `app/Http/Requests/StoreRegistrationRequest.php`, `app/Actions/RegisterLead.php`
- Create: `resources/views/registration/create.blade.php`, `resources/views/registration/thanks.blade.php`
- Modify: `routes/web.php`, `bootstrap/app.php` atau `AppServiceProvider` (rate limiter `registration`)
- Modify: `config/kira.php` (create) — `whatsapp_admin` = `'6281295031000'`, `landing_url` = `'https://academykira.com'`
- Test: `tests/Feature/RegistrationTest.php`

**Interfaces:**
- Consumes: `Lead`, enum Task 2, `PhoneNumber::normalize`.
- Produces: rute `GET /daftar` (`registration.create`), `POST /daftar` (`registration.store`, middleware `throttle:registration` = 5/menit/IP), `GET /daftar/terima-kasih` (`registration.thanks`).
- Produces: `RegisterLead::handle(array $validated): Lead` — bila sudah ada lead `active()` dengan `parent_whatsapp` sama dan `child_name` sama (tanpa beda huruf besar/kecil & spasi tepi), perbarui lead itu (field terisi terbaru, `consent_at` baru) alih-alih membuat baris baru; selain itu buat lead baru berstatus `New`.

Isi formulir (label Indonesia, urutan ini): Nama anak · Tanggal lahir anak · Sekolah (opsional) · Kelas di sekolah (pilihan SD kelas 1–6, SMP kelas 7–9, SMA kelas 10–12) · Kelas yang diminati (EntryClass) · Nama orang tua/wali · Nomor WhatsApp · Email (opsional) · Dari mana Anda mengetahui KIRA? (LeadSource; bila "Lainnya" atau "Kerja sama sekolah" muncul isian keterangan) · Centang: "Saya setuju KIRA Academy menyimpan dan mengolah data di atas untuk keperluan pendaftaran dan komunikasi kelas." · Kolom jebakan tersembunyi `website`. Halaman terima kasih: konfirmasi bahwa admin akan menghubungi lewat WhatsApp untuk jadwal trial, tombol "Chat Admin via WhatsApp" (`https://wa.me/6281295031000`), tombol kembali ke landing page. Tampilan satu kolom, ramah HP, bermerek KIRA.

- [ ] **Step 1:** Tulis `RegistrationTest`:
  - `test_form_renders` — `GET /daftar` 200, memuat teks "Dari mana Anda mengetahui KIRA?" dan kelima label kanal.
  - `test_valid_submission_creates_lead_and_redirects` — POST data valid (WA `0812-9503-1000`) → redirect `registration.thanks`; DB punya 1 lead, `parent_whatsapp = '6281295031000'`, `status = 'baru'`, `consent_at` tidak null.
  - `test_consent_is_required` — tanpa centang → error di `consent`, 0 lead.
  - `test_invalid_whatsapp_rejected` — WA `12345` → error di `parent_whatsapp` dengan pesan "Nomor WhatsApp tidak valid.", 0 lead.
  - `test_birth_date_out_of_range_rejected` — tanggal besok, usia 3 tahun, usia 19 tahun → masing-masing error di `child_birth_date`.
  - `test_duplicate_submission_updates_existing_lead` — kirim dua kali data sama (WA beda format) → tetap 1 lead.
  - `test_honeypot_filled_stores_nothing` — `website` terisi → redirect thanks, 0 lead.
  - `test_rate_limited_after_five_attempts` — pengiriman ke-6 dalam 1 menit → 429.
  - `test_source_note_required_for_other_and_school` — `source=lainnya` tanpa `source_note` → error.
  Jalankan → GAGAL.
- [ ] **Step 2:** Implementasi request (aturan + pesan Indonesia; usia dihitung dari `child_birth_date` 5–18 tahun pada hari kirim), action, controller, view, rate limiter. Jalankan → LULUS.
- [ ] **Step 3:** Cek manual di browser lokal ukuran HP (375 px) dan desktop; perbaiki tata letak bila ada yang terpotong.
- [ ] **Step 4:** Commit "feat: formulir pendaftaran calon siswa".

### Task 4: Panel staf Filament dan akun staf

**Files:**
- Create: `app/Enums/UserRole.php`; migrasi `add_role_and_is_active_to_users_table`
- Modify: `app/Models/User.php` (implements `FilamentUser`)
- Create: `app/Providers/Filament/PanelPanelProvider.php` (via `php artisan filament:install --panels`, id `panel`, path `/panel`)
- Create: `app/Console/Commands/BootstrapAdmin.php` (`kira:bootstrap-admin`)
- Test: `tests/Feature/PanelAccessTest.php`, `tests/Feature/BootstrapAdminTest.php`

**Interfaces:**
- Produces: `enum UserRole: string` — `Director='direktur'`, `OperationsManager='manajer_operasional'`, `Admin='admin'`, `Instructor='instruktur'`, `Student='siswa'`, `Parent='orang_tua'`; `isStaff(): bool` (4 pertama), `label()` Indonesia.
- Produces: `users.role` (UserRole, default `admin` hanya untuk staf yang dibuat lewat panel; tidak ada pendaftaran publik), `users.is_active` bool default true. `User::canAccessPanel(Panel $panel): bool` = `is_active && role->isStaff()`.
- Produces: `kira:bootstrap-admin` — bila tabel `users` kosong dan `env('INITIAL_ADMIN_EMAIL')` + `env('INITIAL_ADMIN_PASSWORD')` terisi, buat satu user role `Admin`; bila sudah ada user, tidak melakukan apa-apa. Mengembalikan kode 0 di kedua kasus.
- Produces: panel `/panel`: warna primer `#009B91`, aksen (warning) `#FF8A00`, font Poppins, logo KIRA, judul "KIRA Academy". Login Filament bawaan; registrasi panel mati.

- [ ] **Step 1:** Tulis `PanelAccessTest`: tamu → `GET /panel` redirect ke login; staf aktif (tiap 4 peran staf) → 200; user `siswa`/`orang_tua` → 403; staf `is_active=false` → 403. `BootstrapAdminTest`: DB kosong + env terisi → 1 user Admin; dijalankan lagi → tetap 1 user; env kosong → 0 user. Jalankan → GAGAL.
- [ ] **Step 2:** Pasang Filament, enum, migrasi, `canAccessPanel`, tema panel, command. Jalankan → LULUS.
- [ ] **Step 3:** Buat staf lokal lewat `kira:bootstrap-admin` dengan nilai env lokal; login manual dan pastikan tampilan bermerek.
- [ ] **Step 4:** Commit "feat: panel staf Filament dan peran pengguna".

### Task 5: Pengelolaan calon siswa di panel

**Files:**
- Create: `app/Filament/Resources/LeadResource.php` (+ halaman List/View/Create/Edit), `app/Filament/Resources/LeadResource/RelationManagers/FollowUpsRelationManager.php`
- Create: `app/Filament/Resources/UserResource.php` (kelola akun staf; hanya `admin` & `direktur` yang boleh)
- Create: `app/Policies/LeadPolicy.php`, `app/Policies/UserPolicy.php`
- Test: `tests/Feature/LeadResourceTest.php`, `tests/Feature/UserResourceTest.php`

**Interfaces:**
- Consumes: `Lead`, `LeadFollowUp`, enum Task 2; `UserRole` Task 4.
- Produces: menu "Calon Siswa" dengan badge jumlah lead berstatus `New`. Tabel: Tgl daftar, Nama anak, Kelas di sekolah, Minat kelas, Orang tua, WhatsApp (tautan `wa.me`), Kanal, Status (badge). Pencarian: nama anak, nama orang tua, WA. Filter: status, kanal, rentang tanggal daftar. Urut default terbaru. Aksi baris: "Chat WA", ubah status. Halaman detail + relation manager "Riwayat tindak lanjut" (catatan, waktu kontak, staf pencatat = user login). Tambah manual (untuk walk-in/WA) memakai field yang sama dengan formulir publik; `consent_at` diisi saat staf mencentang "Orang tua sudah menyetujui".
- Produces: `LeadPolicy` — lihat/ubah/tambah: 4 peran staf (R1a, sebelum RBAC rinci Sprint 2); hapus: tidak ada (status "Tidak lanjut" dipakai sebagai pengganti hapus). `UserPolicy` — kelola akun staf: `admin`, `direktur`.
- Produces: menu "Akun Staf": nama, email, peran (4 peran staf), aktif/nonaktif, atur kata sandi awal.

- [ ] **Step 1:** Tulis `LeadResourceTest` (Livewire test helper Filament): staf melihat lead di tabel; pencarian WA `0812` menemukan lead `62812…`; filter status `baru`; menambah follow-up tersimpan dengan `user_id` staf; aksi hapus tidak tersedia; badge navigasi = jumlah lead `baru`. `UserResourceTest`: admin membuat akun instruktur; instruktur tidak bisa membuka halaman Akun Staf (403). Jalankan → GAGAL.
- [ ] **Step 2:** Implementasi resource, relation manager, policy. Jalankan → LULUS.
- [ ] **Step 3:** Cek manual alur: daftar lewat `/daftar` → muncul di panel → tambah catatan → ubah status.
- [ ] **Step 4:** Commit "feat: pengelolaan calon siswa di panel staf".

### Task 6: Deploy otomatis tanpa SSH

**Files:**
- Create: `app/Http/Controllers/OpsController.php`; rute `POST /_ops/deploy`
- Create: `.github/workflows/deploy.yml`
- Create: `deploy/root.htaccess` (diunggah sebagai `.htaccess` di akar folder subdomain)
- Modify: `README.md` (langkah server sekali jalan + daftar secrets)
- Test: `tests/Feature/OpsDeployTest.php`

**Interfaces:**
- Produces: `POST /_ops/deploy` dengan header `X-Deploy-Token`. Bila `config('kira.deploy_token')` (env `DEPLOY_TOKEN`) kosong atau token tidak cocok (`hash_equals`) → **404**. Bila cocok → menjalankan `migrate --force`, `kira:bootstrap-admin`, `optimize:clear`, `optimize`; respons JSON `{"ok":true}` 200. Dikecualikan dari CSRF; throttle 10/menit.
- Produces: `deploy/root.htaccess` — semua permintaan dialihkan (rewrite internal) ke `public/`; akses langsung ke `.env`, `vendor/`, `storage/`, `app/`, dll. menghasilkan 404/403.
- Produces: workflow `deploy.yml` — pemicu push/PR ke `main` + manual. Job `test`: service MySQL 8, PHP 8.4, `composer install`, `npm ci && npm run build`, `php artisan test`. Job `deploy` (hanya push ke `main`): `composer install --no-dev --optimize-autoloader`, build aset, upload FTPS (`SamKirkland/FTP-Deploy-Action`, `protocol: ftps`, exclude `.env`, `.git*`, `node_modules/`, `tests/`, `storage/logs/*`, `storage/framework/sessions/*`), lalu `curl -fsS -X POST -H "X-Deploy-Token: $DEPLOY_TOKEN" https://app.academykira.com/_ops/deploy`. Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `DEPLOY_TOKEN`.

- [ ] **Step 1:** Tulis `OpsDeployTest`: tanpa header → 404; token salah → 404; `DEPLOY_TOKEN` kosong + header apa pun → 404; token benar → 200 dan tabel `leads` ada. Jalankan → GAGAL.
- [ ] **Step 2:** Implementasi controller, rute, config. Jalankan → LULUS.
- [ ] **Step 3:** Tulis workflow dan `root.htaccess`; README bagian "Persiapan server sekali jalan": (a) subdomain `app.academykira.com` PHP 8.4 + cek ekstensi `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `fileinfo`, `zip`, `gd`, `openssl`; (b) DB + user MySQL; (c) akun FTP khusus folder subdomain; (d) pemilik proyek membuat `.env` produksi lewat File Manager (APP_ENV=production, APP_DEBUG=false, APP_URL, APP_KEY dibuat lokal dengan `php artisan key:generate --show`, DB_*, DEPLOY_TOKEN, INITIAL_ADMIN_EMAIL, INITIAL_ADMIN_PASSWORD; hapus INITIAL_ADMIN_PASSWORD setelah login pertama); (e) izin tulis `storage/` & `bootstrap/cache/`; (f) aktifkan SSL subdomain.
- [ ] **Step 4:** Commit "ci: deploy otomatis ke Rumahweb via FTPS".
- [ ] **Step 5 (perlu persetujuan pemilik proyek):** Buat repo GitHub privat `kira-lms`, push, pemilik proyek mengisi secrets. Jalankan workflow; pastikan job test hijau dan deploy berhasil.
- [ ] **Step 6:** Uji produksi: buka `https://app.academykira.com/daftar` di HP, kirim satu pendaftaran uji, pastikan muncul di `/panel`, lalu ubah status lead uji menjadi "Tidak lanjut" dengan catatan "data uji". Cek `https://app.academykira.com/.env` → bukan isi file.

### Task 7: Sambungkan tombol "Daftar" di landing page

**Files (repo `Kira-Academy`):**
- Modify: `src/data/site.ts` (`registerUrl: 'https://app.academykira.com/daftar'`)
- Modify: komponen yang menampilkan teks tombol daftar ("DM kami di Instagram" → "Daftar Sekarang" untuk tombol yang memakai `registerUrl`; tombol Instagram galeri/kontak tetap Instagram)
- Modify: `tests/e2e/*.spec.ts`, `tests/unit/links.test.ts` yang mengharapkan `registerUrl` = Instagram
- Modify: `README.md` (contoh domain `app.academykira.com`), `PROGRESS.md`

**Interfaces:**
- Consumes: URL produksi Task 6 yang sudah lulus uji.

- [ ] **Step 1:** Di cabang baru `feat/daftar-ke-lms`, ubah tes yang mengharapkan tombol daftar → `https://app.academykira.com/daftar` dan teks "Daftar Sekarang"; jalankan `npm test` & `npm run test:e2e` → GAGAL.
- [ ] **Step 2:** Ubah `site.ts` dan teks tombol; tes → LULUS.
- [ ] **Step 3:** Commit, push cabang, buka PR (preview Vercel untuk dicek).
- [ ] **Step 4 (perlu persetujuan pemilik proyek):** Merge ke `main` → landing page otomatis ter-deploy. Cek tombol di academykira.com membuka formulir.

### Task 8: Tutup Sprint 1

**Files (vault):** `04_Pengembangan_Aplikasi/sprint/Sprint_01.md`, `00_Dashboard/MOC - Skripsi.md`, `00_Pra_TA/00_Konteks_Riset_dan_Keputusan.md` (§13)

- [ ] **Step 1:** Isi `Sprint_01.md`: tanggal selesai sebenarnya, item selesai/tidak selesai, tautan commit/PR, catatan review bersama Pak Andi (diisi dari keterangan pemilik proyek, bukan dikarang), retrospektif.
- [ ] **Step 2:** Tautkan spec, plan, dan catatan sprint di MOC; catat di riwayat konteks.
