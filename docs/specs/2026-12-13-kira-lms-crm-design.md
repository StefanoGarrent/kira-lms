---
title: Desain Aplikasi LMS + CRM KIRA Academy
tanggal: 2026-12-13
status: draf, menunggu persetujuan pemilik proyek (Stefano)
---

# Desain Aplikasi LMS + CRM KIRA Academy

Kembali ke [[MOC - Skripsi]] · [[00_Konteks_Riset_dan_Keputusan]] · [[Acuan_Desain_Landing_Page_KIRA]]

## 1. Maksud dan alasan

KIRA Academy – PT Tirta Widya Pradipta (cabang tunggal Ruko Daan Mogot Baru, Kalideres, Jakarta Barat)
segera membuka layanan; semester pertama mulai **Januari 2027**. Lembaga **belum punya sistem apa pun**
(addendum 01c). Tanpa aplikasi, cadangannya Excel/Google Form. Owner meminta aplikasi dikerjakan sekarang.

Aplikasi ini sekaligus objek skripsi "Rancang Bangun LMS Berbasis Web dengan Integrasi CRM ... Metode
Scrum". Jadi aplikasi harus benar-benar dipakai lembaga **dan** pengembangannya tercatat jujur sebagai
sprint Scrum (log dengan tanggal sebenarnya).

Keberhasilan: **formulir pendaftaran sudah bisa diisi paling lambat Selasa, 15 Desember 2026** (lebih
cepat lebih baik), dan sebelum kelas pertama (11, 18, atau 25 Januari 2027; belum pasti) calon siswa
yang mendaftar dari tombol "Daftar" di academykira.com lalu staf mengelola trial sampai calon siswa menjadi siswa resmi di kelas, tanpa
Excel. Fitur akademik lain menyusul sesuai kapan dipakai.

## 2. Tujuan, bukan tujuan, anti-tujuan

**Tujuan**
- Satu aplikasi, satu login, 6 peran: Direktur, Manajer Operasional, Admin, Instruktur, Siswa, Orang Tua.
- Rilis bertahap mengikuti kalender operasional (bagian 6).
- Jembatan CRM → LMS: calon siswa → trial → asesmen + rekomendasi → keputusan penempatan → siswa resmi
  di kelas, tercatat resmi (inti kebaruan skripsi).
- Tampilan sesuai merek KIRA (palet, font, sudut membulat).
- Pencatatan sprint (backlog, sprint, review, retro) sejak sprint pertama, tanggal sebenarnya.

**Bukan tujuan**
- Billing/SPP/payment gateway, HRIS/penggajian, WA/email blast massal, deteksi churn.
- Kelas umum/profesional/korporat, program Drone/UGOT/Agentic AI (kurikulum belum ada). Data master
  tetap bisa menampung program baru nanti.
- Multi-cabang.
- Aplikasi mobile native (cukup web responsif).

**Anti-tujuan (gagal walau "berfungsi")**
- Rilis 1 tidak siap sebelum kelas Januari karena terlalu banyak dikerjakan sekaligus.
- Data siswa/orang tua/nilai bocor ke peran yang tidak berhak.
- Halaman siswa berat di HP (kendala BYOD: WiFi, storage, cache).
- Log sprint yang tanggalnya tidak sesuai kenyataan.
- Label standar luar ("Standar SG") atau kepala lama "WIDYA.X" muncul di keluaran.

## 3. Batasan

- **Stack:** PHP Laravel (versi terbaru yang didukung hosting) + MySQL + Tailwind CSS; **Filament**
  sebagai panel staf. Sesuai naskah Pra-TA.
- **Hosting (dicek pemilik proyek 2026-12-13):** akun Rumahweb (DirectAdmin) yang sama dengan landing
  page; aplikasi di subdomain **`app.academykira.com`**. PHP 8.2–8.5 tersedia dan bisa diatur per
  domain (pakai **8.4** untuk subdomain aplikasi; situs utama tetap). Ekstensi PHP dicek ulang setelah
  pindah ke 8.x. **Tidak ada SSH**: `composer install` dan build aset dijalankan di **GitHub Actions**,
  hasilnya (termasuk `vendor/`) diunggah lewat **FTPS** seperti deploy landing page; migrasi database
  dijalankan lewat mekanisme yang diproteksi (route rahasia atau cron sekali jalan). Tidak ada queue
  worker permanen: notifikasi/email lewat **cron per menit** (`schedule:run`). MySQL via phpMyAdmin,
  kuota disk 20 GB. Opsi lanjutan: minta SSH ke support Rumahweb atau pindah ke VPS kecil bila beban naik.
- **Merek:** Teal `#009B91`, Teal gelap `#007A72`, Turquoise `#00BDAA`, Orange `#FF8A00`, Light Aqua
  `#DDF7F3`, Ink `#0B3B38`; Montserrat (judul), Poppins (isi); logo PNG dari aset HD. Tanpa animasi berat.
- **Bahasa antarmuka:** Bahasa Indonesia.
- **Pengembang:** satu orang (Stefano), dibantu Claude. Sprint 1 minggu.
- **Product Owner:** Pak Andi Saputra (Manajer Operasional). Review sprint bersama beliau.
- **Data pribadi anak:** data siswa, nilai, kredensial orang tua harus terlindungi (wawancara 01).

## 4. Pendekatan yang dipertimbangkan

| Pendekatan | Kelebihan | Kekurangan |
|---|---|---|
| **A. Laravel + Filament untuk staf, Blade sendiri untuk publik/siswa/orang tua** (dipilih) | Tabel, formulir, filter, hak akses staf sangat cepat dibuat; waktu fokus ke logika inti; tema bisa diberi warna & font KIRA | Tampilan panel staf mengikuti gaya Filament; di skripsi dijelaskan Filament sebagai komponen antarmuka, rancangan proses & data tetap buatan sendiri |
| B. Laravel + Blade + Livewire seluruhnya buatan sendiri | Kontrol tampilan penuh | ± 2× lebih lama untuk bagian staf; Rilis 1 berisiko lewat Januari |
| C. Laravel API + frontend terpisah (Vue/React) | Pemisahan rapi | Dua aplikasi untuk di-deploy di shared hosting; terlalu berat untuk tenggat |

**Dipilih: A**, oleh pemilik proyek (2026-12-13), atas rekomendasi Claude karena tenggat Januari.

## 5. Yang sudah diputuskan

### 5.1 Peran dan hak akses

| Peran | Masuk lewat | Hak utama |
|---|---|---|
| Direktur | Panel staf | Melihat semua laporan & data; **boleh mengubah data untuk koreksi**; setiap perubahan tercatat di log aktivitas dan diberitahukan ke peran terkait (01c no. 11) |
| Manajer Operasional | Panel staf | Mengawasi operasional; menetapkan jadwal trial; menyetujui rapor; melihat laporan |
| Admin (juga fungsi koordinator & CS) | Panel staf | Mengelola calon siswa, data induk, enrollment, jadwal kelas, keputusan penempatan setelah trial, menyerahkan rapor ke orang tua |
| Instruktur | Panel staf | Kelas yang diampu: presensi, materi, asesmen trial, mengisi nilai |
| Siswa | Portal (Blade) | Jadwal, materi, tugas/karya miliknya |
| Orang Tua | Portal (Blade) | Hanya melihat data anaknya: rapor → rekap presensi → jadwal → galeri karya; boleh berkomentar di karya anak |

Akun siswa & orang tua dibuat otomatis saat calon siswa dikonversi menjadi siswa. Tidak ada
pendaftaran akun mandiri oleh publik.

### 5.2 Alur inti CRM → LMS (Rilis 1)

1. **Formulir pendaftaran publik** (`app.academykira.com/daftar`, Blade, bermerek KIRA): data anak
   (nama, tanggal lahir/usia, sekolah, kelas/jenjang sekolah), data orang tua (nama, WA, email),
   **"Dari mana Anda mengetahui KIRA?"** (iklan/Instagram, canvasing, flyer, kerja sama sekolah,
   lainnya), minat kelas. Setelah kirim: halaman terima kasih + tombol WA admin. Tombol "Daftar" di
   landing page diarahkan ke sini dengan mengganti `registerUrl` di repo landing page.
2. **Calon siswa (leads)** masuk dengan status **Baru**. Admin juga bisa menambah manual (walk-in, WA).
   Status: Baru → Trial Dijadwalkan → Selesai Trial → Terdaftar / Tidak Lanjut. Riwayat tindak lanjut
   (catatan + tanggal) per calon siswa. Sekolah mitra dicatat sebagai entitas tersendiri bila kanalnya
   kerja sama sekolah.
3. **Jadwal trial:** tanggal, jam, ruang lab, instruktur; status Terjadwal / Selesai / Batal.
4. **Asesmen trial** diisi Instruktur: skor 1–4 per lima aspek + catatan observasi + **rekomendasi
   penempatan** (modul/kelas; reguler atau akselerasi bila sudah kompeten).
5. **Rapor trial** (PDF, kepala KIRA Academy) berisi hasil asesmen + saran keputusan, untuk dibagikan ke
   orang tua.
6. **Keputusan penempatan** ditetapkan Admin, tersimpan resmi.
7. **Konversi menjadi siswa:** satu tombol → data siswa + nomor induk dibuat, siswa dimasukkan ke kelas
   (kapasitas maks 10), akun siswa & orang tua dibuat; kredensial dibagikan Admin (di luar sistem,
   mis. WA).
8. **Laporan jumlah calon siswa per kanal** (prioritas manajemen, 01b A3) dengan filter periode.

### 5.3 Data akademik

- **Kurikulum:** jalur "AI Coding Robotic" **17 modul** berurutan per jenjang (SD/SMP/SMA), atribut
  aplikasi, bahasa, mikrokontroler; dimuat dari snapshot kurikulum resmi. Program lain bisa ditambah.
- **Kelas pembukaan:** AI Fantasy Zoo (SD 1–3), AI Smart Life (SD 4–6), AI Magic World (SMP),
  AI Super Builder (SMA); nama mengikuti kurikulum (01c no. 17).
- **Semester:** 13–14 pertemuan, 1,5 jam per sesi, jadwal tetap. **Satu semester memuat beberapa modul**
  (bergantung jenjang); satu modul mencakup beberapa pertemuan. Relasi modul ↔ pertemuan fleksibel.
- **Kapasitas & akselerasi:** maks 10 siswa/kelas; kelas baru dibuka bila ≥ 10 anak; bila kurang, siswa
  masuk kelas berjalan yang belum penuh dan mengejar mandiri; kelas baru yang mengejar kelas berjalan
  ditandai **mode akselerasi**.
- **Tidak ada kelas pengganti**; siswa absen belajar mandiri lewat materi di LMS; sistem menandai siswa
  berisiko tertinggal dari rekap presensi.

### 5.4 Penilaian & rapor (Rilis 3)

- Lima aspek resmi: Pemahaman materi dan konsep; Keterampilan praktik; Kreativitas dan pemecahan
  masalah; Penyelesaian proyek; Sikap dan kerja sama. Skala 1–4 (Exemplary, Proficient, Developing,
  Beginning) ditulis sebagai **rubrik penilaian internal lembaga**; predikat akhir tidak ditampilkan.
- Alur: Instruktur mengisi (Draft) → Manajer Operasional menyetujui (Disetujui) → Admin menyerahkan
  (Terkirim). Riwayat status tersimpan.
- Rapor PDF mengikuti struktur template narasumber (2 halaman: identitas + aspek; catatan
  perkembangan, catatan instruktur 4 kolom, proyek, pengesahan, nomor rapor, QR verifikasi) dengan
  kepala & format nomor **KIRA Academy** (izin 01c no. 15). Terbit akhir semester; diakses di portal
  orang tua; tautan dikirim Admin via WA/email di luar sistem.

### 5.5 Pembagian rilis

| Rilis | Target | Isi |
|---|---|---|
| **1a** | **Selasa 15 Desember 2026** | Fondasi minimal (Laravel + Filament + tema KIRA, login staf), **formulir pendaftaran publik** (data anak & orang tua, kanal, persetujuan data), daftar calon siswa di panel Admin (lihat, cari, ubah status, catatan tindak lanjut), deploy otomatis ke `app.academykira.com`, tombol "Daftar" di landing page diarahkan ke formulir |
| **1b** | Sebelum kelas pertama (paling awal 11 Januari 2027) | Sisa Rilis 1: 6 peran + log aktivitas, data master (jenjang, 17 modul, semester, ruang, kelas), jadwal trial, asesmen & rapor trial, keputusan penempatan, daftar tunggu, konversi menjadi siswa + akun, portal minimal, laporan per kanal |
| **2** | Minggu-minggu awal semester | Jadwal kelas 13–14 pertemuan, presensi (Hadir/Izin/Sakit/Alpa) + penanda risiko tertinggal, materi per pertemuan (ringan untuk HP), ruang belajar siswa, portal orang tua (jadwal & presensi), notifikasi internal |
| **3** | Sebelum akhir semester | Penilaian lima aspek + persetujuan + rapor PDF ber-QR + halaman verifikasi, portofolio karya (video kelompok, komentar orang tua, Performance Week), dashboard per peran, notifikasi koreksi Direktur; lalu Black-Box Testing & SUS untuk skripsi |

### 5.5b Perkiraan sprint Rilis 1 (sprint 1 minggu, dicatat dengan tanggal sebenarnya)

| Sprint | Tanggal | Target |
|---|---|---|
| 1 | 13–15 Des 2026 (sprint pendek) | Rilis 1a tayang |
| 2 | 16–22 Des | 6 peran + log aktivitas, data master kurikulum & kelas, jadwal trial |
| 3 | 23–29 Des | Asesmen trial, rapor trial PDF, keputusan penempatan, laporan per kanal |
| 4 | 30 Des–5 Jan 2027 | Konversi menjadi siswa, akun siswa & orang tua, portal minimal, daftar tunggu |
| 5 | 6–10 Jan | Cadangan waktu, uji coba bersama staf, perbaikan; siap untuk kemungkinan kelas 11 Jan |

### 5.6 Pencatatan Scrum (untuk skripsi)

- Product backlog = item fitur dari dokumen ini, diprioritaskan bersama Pak Andi.
- Setiap sprint (1 minggu): target, item yang diambil, hasil (increment), catatan review dengan Product
  Owner, retrospektif. Disimpan di vault `04_Pengembangan_Aplikasi/sprint/` dengan **tanggal sebenarnya**.
- Riwayat git (commit per item) menjadi bukti pendukung.

## 5.7 Keputusan Claude setelah pemeriksaan builder (bisa dikoreksi)

- **Akun siswa & orang tua:** satu akun orang tua bisa membawahi beberapa anak (kakak-adik). Orang tua
  login dengan nomor WA atau email + kata sandi. **Siswa login dengan email + kata sandi** (keputusan
  pemilik proyek 2026-12-13, bukan nomor induk). Setiap akun butuh email unik; bila anak belum punya
  email, Admin mencatatnya dan akun siswa dibuat setelah email tersedia. Saat konversi, sistem mencari orang tua yang sudah ada berdasarkan
  nomor WA; Admin mengonfirmasi sebelum digabung. Aturan akses: orang tua hanya melihat anak yang
  terhubung ke akunnya.
- **Trial berbentuk slot yang bisa berisi beberapa anak** (bisa juga satu anak). Asesmen diisi per anak.
- **Rapor trial tidak melalui persetujuan Manajer Operasional.** Instruktur mengisi asesmen, Admin
  menetapkan keputusan dan menerbitkan rapor trial. Alur persetujuan hanya untuk rapor semester.
- **Bila tidak ada kelas yang muat:** calon siswa berstatus **Menunggu Kelas** (daftar tunggu per
  modul/jenjang). Admin membuka kelas baru bila sudah ≥ 10 anak, atau memasukkan anak ke kelas berjalan
  yang belum penuh. Kapasitas 10 tidak bisa dilewati. Tanda **akselerasi** melekat pada **kelas**.
- **Portal di Rilis 1:** akun dibuat saat konversi. Portal Rilis 1 berisi versi minimal: profil anak,
  kelas, dan jadwal kelas. Presensi, materi, dan lainnya menyusul di Rilis 2.
- **Persetujuan data (UU PDP):** formulir publik memuat centang persetujuan orang tua atas pengolahan
  data anak; persetujuan dan waktunya disimpan bersama data calon siswa.

## 6. Diserahkan ke builder

- Versi Laravel/Filament/PHP (sesuai hosting), struktur tabel & relasi detail, paket PDF & QR.
- Cara mendeploy ke shared hosting (Git + Composer via SSH, atau build lokal lalu upload), backup DB.
- Detail tampilan panel Filament dan halaman Blade dalam batas merek.
- Format nomor induk siswa dan nomor rapor berawalan KIRA.
- Validasi formulir publik & perlindungan spam (mis. honeypot/rate limit) tanpa CAPTCHA pihak ketiga
  bila tidak perlu.
- Pemecahan Rilis 1 menjadi sprint mingguan.
- Data awal (seed) kurikulum dari `00_Pra_TA/Wawancara/Kurikulum_AI_Coding_Robotic_snapshot_2026-11-25.xlsx`.
