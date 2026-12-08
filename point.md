# point.md — Handoff Proyek SMART HEALTHCARE (PAW)

> Tempel isi file ini di awal obrolan baru (akun lain) supaya Claude bisa lanjut tanpa mengulang dari nol.

## 1. Konteks
- Tugas kuliah PAW (Univ. 17 Agustus 1945 Surabaya), Kelompok 1: Adilson Manuel Moreira, Rafi Ramdha Bhaktiar, Calson Matthew Teny. Dosen: Agus Hermanto.
- Studi kasus: **RS Nusantara Medika** (3 cabang: Surabaya, Sidoarjo, Mojokerto) butuh sistem web terintegrasi: pendaftaran online, antrean, jadwal dokter, rekam medis elektronik, pembayaran + simulasi klaim BPJS, farmasi, dashboard laporan.
- Laporan: `Laporan_Kelompok_1_PAW.docx` (analisis, use case, activity, ERD 14 tabel, arsitektur Laravel MVC, UI/UX).
- Repo: https://github.com/rafiramdhan19/web-SMART-HEALTHCARE-INTEGRATED-MANAGEMENT-SYSTEM
  → saat dicek isinya **hanya skeleton Laravel bawaan (1 commit, belum ada kode aplikasi)**. Ada AGENTS.md / CLAUDE.md bawaan Laravel Boost, README masih README Laravel.
- Aktor: Pasien, Dokter, Petugas Administrasi, Petugas Farmasi, Administrator, Manajemen → role: `pasien, dokter, administrasi, farmasi, admin, manajemen`.

## 2. Yang sudah dikerjakan (overlay kode di zip `smart-healthcare-overlay.zip`)
Salin isi zip ke root repo (menimpa `bootstrap/app.php` dan migration users bawaan).

| # | Tugas | Wujud di kode |
|---|-------|---------------|
| 1 | HTML 5.2 & CSS modern | `resources/views/**` (semantik: header/nav/main/section/details, ARIA, skip-link), `public/css/app.css` (custom properties, Grid/Flex, clamp, dark mode, `color-mix`) |
| 2 | JS & DOM | `public/js/app.js` (toggle nav, validasi klien, dropdown dinamis, toast, konfirmasi) |
| 3 | Instal & konfigurasi Laravel | `bootstrap/app.php` (routing api, alias middleware, JSON error), `config/bpjs.php`, `.env` (lihat §4) |
| 4 | Authentication & authorization | `AuthController` (login/register/logout, regenerate session), `RoleMiddleware` (`role:admin,...`), `ApiToken` (Bearer, hash SHA-256) |
| 5 | Database & migration | 14 tabel sesuai ERD: `0001_01_01_000000_create_users_table.php` (roles, branches, specialties, users, sessions) + `2026_01_01_000001_create_clinical_tables.php`; seeder 3 cabang, 6 role, dokter, jadwal 7 hari, obat |
| 6 | CRUD & business logic | CRUD pasien (web+API), obat (API+Fetch), pendaftaran → `RegistrationService` (transaksi + `lockForUpdate`, nomor antrean `B{cabang}-001`, cek kuota/duplikat/jadwal), `RecordService` (rekam medis+resep, stok berkurang atomik), jadwal berubah → pendaftar ditandai `perlu_jadwal_ulang` |
| 7 | REST API | `routes/api.php` + `Api/*Controller` (login, branches, doctors, schedules, queue, patients, registrations, bpjs-claim, medical-records, medicines, dashboard/summary) |
| 8 | API eksternal | `BpjsService` → `Http::` ke `BPJS_API_URL` (default JSONPlaceholder `/posts` sebagai simulasi), timeout+retry, **fallback `pending_bpjs`** bila API mati |
| 9 | Async JS & Fetch | `api()` wrapper (Bearer, AbortController timeout 8 dtk, error 401/422/jaringan), cascade cabang→dokter→jadwal, polling antrean 10 dtk, refresh dashboard 30 dtk |
| 10 | Fitur lanjutan sesuai kasus | anti-duplikasi pasien (NIK unik + No. RM tunggal), antrean aman konkurensi, re-schedule otomatis, fallback BPJS, dashboard lintas cabang |
| 11 | Security & validasi | FormRequest/validate di semua input, CSRF, throttle login, password hashed, token API ter-hash, cegah IDOR (pasien hanya data sendiri, dokter hanya pasiennya), security headers + CSP, XSS aman (Blade escape, `Option()` di JS) |
| 12 | Pengujian & error handling | `tests/Feature/SmartHealthcareTest.php` (±15 tes: auth, role, NIK ganda, antrean, kuota, reschedule, BPJS sukses/gagal, API 401/403/404/422, stok obat); error `/api/*` selalu JSON |

Akun demo (password semua `password`): `admin, petugas, farmasi, manajemen, pasien, dokter1, dokter2, dokter3`.
Akun pasien tambahan: **`calson` / `12345678`** (NIK diacak di seeder). Catatan: username petugas administrasi = `petugas` (role-nya `administrasi`).

## 3. PENTING — status verifikasi
- Lingkungan pembuatan **tidak punya PHP/Composer & tanpa internet** → kode **belum pernah dijalankan** dan tes **belum dijalankan**. Kemungkinan ada typo kecil / ketidakcocokan versi.
- Asumsi: Laravel 12 (README repo menyebut Laravel Boost). Jika versi lain, cek `bootstrap/app.php`.
- Langkah pertama di sesi berikutnya: jalankan `php artisan test`, perbaiki error yang muncul.

## 4. Cara pasang
```bash
git clone <repo> && cd web-SMART-HEALTHCARE-INTEGRATED-MANAGEMENT-SYSTEM
composer install && cp .env.example .env && php artisan key:generate
# unzip smart-healthcare-overlay.zip di root repo (timpa file yang diminta)
# .env: DB_CONNECTION=mysql (atau sqlite), DB_DATABASE=smart_healthcare, SESSION_DRIVER=database,
#       BPJS_API_URL=https://jsonplaceholder.typicode.com
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

## 5. Belum selesai / ide lanjutan
- UI web untuk kelola **jadwal dokter** (saat ini hanya API `PATCH /api/schedules/{id}/status` + seeder), kelola user/cabang oleh admin.
- Tombol "panggil antrean" (ubah status `menunggu → dipanggil`) untuk petugas/dokter.
- Resep banyak obat di form dokter (UI baru 1 baris; API sudah mendukung banyak).
- Job/schedule ulang klaim untuk pembayaran `pending_bpjs`.
- Policy per-record untuk akses rekam medis pasien oleh dokter lain (kini dibatasi per dokter pada saat input).
- Isi README repo, tambahkan screenshot, dan lengkapi bagian laporan (daftar entitas ERD kosong di docx).
- Ubah laporan agar sesuai implementasi: tabel tambahan kolom `schedules.kuota`, `payments.bpjs_reference`, `users.api_token`, `doctors.user_id`, `patients.user_id`.

## 6. Preferensi pengguna
- Berbahasa Indonesia, santai. Minta file `point.md` ini disertakan agar obrolan bisa dilanjutkan di akun lain.

## 7. UPDATE SESI UI/UX (restyle sesuai Figma)
Figma: https://www.figma.com/design/JzyTdI3AEsu6WYS509K3Ht/ (page "Prototype" desktop 1440x1024: Login + 4 portal [Pasien, Dokter, Admin RS, Farmasi]; page "mobile" 440x956 [16 layar app pasien]).

**Status: BAGIAN SELESAI (tahap 1 dari 3).**
- Figma MCP kena limit paket Starter -> screenshot, warna, font TIDAK terbaca. Yang terbaca hanya struktur (nama layer, teks, ukuran, posisi). Maka palet warna di `public/css/app.css` (`:root`) adalah PERKIRAAN (teal/biru medis, sidebar navy). Ganti 1 tempat itu kalau palet Figma berbeda.
- Sudah dikerjakan:
  - `layouts/app.blade.php`: app shell sidebar 260px (logo, label portal per role, menu berikon, kartu user, Keluar) + topbar 79px (judul halaman, subtitle, chip cabang); guest -> tanpa shell. Sprite ikon SVG di `partials/icons.blade.php`, flash di `partials/flash.blade.php`.
  - `auth/login` & `auth/register`: layout 2 panel (brand 640 / form 800), daftar centang fitur, tombol "demo cepat" (hanya env local/testing; JS di `app.js`, password `password`).
  - `dashboard`: kartu statistik berikon. Semua `<h1>` konten dipindah jadi `<h2 class="page-h">` (judul utama ada di topbar via `@section('title')`).
  - CSS: tabel, badge status (`data-state`), tombol (.btn/.ghost/.block), form, responsif (<900px sidebar jadi drawer, tombol `.nav-toggle`).
  - JS: `.nav-toggle` kini membuka `#sidebar`.
- BELUM diverifikasi di Laravel asli (hanya dicek lewat mock HTML + Playwright). Jalankan `php artisan test` dan buka tiap halaman.

**Sisa pekerjaan (urutan saran):**
1. Cek ulang Figma saat limit reset (atau minta user kirim screenshot/ekspor frame + kode hex): samakan warna, font, radius, bayangan; layar rinci: Dokter/Rekam Medis & Resep (2:596), Admin/Data Pasien (3:228), Farmasi/Resep Masuk (4:419) dll.
2. Halaman baru dari Figma yang belum ada di app: Pasien (Beranda, Jadwal Dokter, Antrean & Status, Pendaftaran Berhasil), Dokter (Jadwal Praktik, Daftar Pasien), Admin (Data Cabang, Laporan), Farmasi (Resep Masuk, Stok Obat, Pengeluaran Obat). Butuh route+controller+view; banner "API BPJS terganggu" di Admin Beranda.
3. Restyle view yang masih pakai markup lama (patients/form, registrations/create, records, payments, medicines) agar persis mengikuti frame Figma masing-masing.
4. Versi mobile (page "mobile"): 440px, 16 layar (Selamat Datang, Masuk, Daftar, Beranda, Cari Dokter, Detail Dokter, Konfirmasi Janji, Chat, Jadwal Saya, Profil, Laporan Kesehatan) -> CSS responsif/halaman mobile pasien.

## 8. UPDATE SESI PORTAL PASIEN + PERBAIKAN BUG (Des 2026)
Pengguna menjalankan `php artisan test` di Windows (PHP lokal ada). Lingkungan Claude TIDAK punya PHP, jadi kode di bawah belum dijalankan oleh Claude; pengguna yang menjalankan tes.

**Bug yang sudah diperbaiki**
- Tes memakai username `administrasi` padahal seeder membuat `petugas` -> 3 tes gagal. Sudah diganti `petugas` di `tests/Feature/SmartHealthcareTest.php` (baris 54, 61, 62, 153). Hati-hati jangan ada kurung `)` berlebih.
- 429 Too Many Requests di /login = `throttle:5,1` (wajar). Tunggu 1 menit / `php artisan cache:clear`.
- Menu "Data Pasien"/"Data Obat" admin malah buka `/api/patients` (JSON Unauthenticated): nama route `patients.index` & `medicines.index` bentrok antara `routes/web.php` dan `routes/api.php`. Fix: `->name('api.')` pada grup route di `routes/api.php`. Setelah itu jalankan `php artisan route:clear`.

**Fitur baru (portal pasien, mengikuti screenshot sidebar Figma: Beranda, Pendaftaran Online, Jadwal Dokter, Antrean & Status)**
- Sidebar terang dengan item aktif hijau mint, hanya untuk role `pasien` (class `.theme-light` di `layouts/app.blade.php`; role lain tetap sidebar gelap). Ikon `i-calendar` ditambah.
- Route baru di `routes/web.php`: `GET /jadwal` (`schedules.index`, role pasien/administrasi/admin), `GET /antrean` (`queues.index`, role pasien), `GET /registrations/{id}` (`registrations.show`, halaman "Pendaftaran Berhasil", pasien hanya miliknya -> 403 bila bukan).
- Controller baru: `ScheduleController`, `QueueController`; diubah: `RegistrationController` (show + pasien diarahkan ke halaman berhasil setelah daftar), `DashboardController` (data `next` & `stat` untuk Beranda pasien).
- View baru: `schedules/index`, `queues/index`, `registrations/show`; `dashboard` kini punya Beranda pasien (kartu janji berikutnya, statistik, menu cepat). Tombol "Daftar" di Jadwal Dokter langsung POST ke `registrations.store`.
- Antrean & Status: nomor antrean, status (polling 10 dtk lewat `data-queue-id`), "sedang dipanggil", "antrean di depan Anda".
- Seeder: akun `calson` (pw `12345678`, NIK acak). Tes baru: `tests/Feature/PatientPortalTest.php` (5 tes).
- Palet warna masih perkiraan (Figma tidak terbaca); warna mint sidebar pasien diperkirakan dari screenshot (#d3f6ea / teks #0f766e).

**Sisa pekerjaan (urutan saran)**
1. Jalankan `php artisan route:clear && php artisan test`, perbaiki error (kode portal pasien belum pernah dieksekusi).
2. Tombol "panggil antrean" (menunggu -> dipanggil) untuk petugas/dokter agar fitur "sedang dipanggil" terlihat hidup.
3. Halaman lain dari Figma: Dokter (Jadwal Praktik, Daftar Pasien), Admin (Data Cabang, Laporan, banner "API BPJS terganggu"), Farmasi (Resep Masuk, Stok Obat, Pengeluaran Obat).
4. UI kelola jadwal dokter oleh admin (saat ini hanya API `PATCH /api/schedules/{id}/status`), kelola user/cabang.
5. Versi mobile pasien (440px): Cari Dokter, Detail Dokter, Konfirmasi Janji, Jadwal Saya, Profil, Laporan Kesehatan.
6. README repo, screenshot, sesuaikan laporan dengan implementasi (lihat §5).
