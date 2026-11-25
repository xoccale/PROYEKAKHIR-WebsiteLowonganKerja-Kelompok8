# PloyeeHub: Spesifikasi Proyek (PROYEKAKHIR-LowonganKerja-8)

Kelompok 8, tema Website Lowongan Kerja. Mata kuliah Pemrograman Berbasis Web Lanjut (PBWL).
Slogan: **Your Next Career Chapter Starts Here.** Nama produk selalu **PloyeeHub** (jangan JobFinder).

Dokumen ini adalah sumber kebenaran. Baca seluruhnya sebelum coding. Folder `design/stitch/` berisi
desain UI (kode HTML + screenshot per layar) dan WAJIB menjadi acuan visual.
Folder `modul/` (letakkan 7 PDF modul di sini) menjadi acuan teknis.

## 0. Aturan kerja

1. Kerjakan langsung di direktori proyek, bertahap sesuai Bagian 11. Jalankan `php artisan test` dan `npm run build` di akhir tiap fase. Jangan lanjut bila ada yang merah.
2. Kode lengkap, tanpa `...` sebagai pengganti kode. Jangan menghapus fitur yang sudah selesai.
3. **Semua tombol wajib berfungsi.** Tidak boleh ada tombol, tautan, atau menu yang tidak melakukan apa-apa. Elemen dari Stitch yang tidak bisa diimplementasikan dihapus, bukan dibiarkan (daftar di Bagian 4).
4. Tidak ada data statis pengganti database. Semua angka, daftar, dan grafik berasal dari query.
5. Semua pemeriksaan keamanan di backend. Menyembunyikan tombol bukan otorisasi (Modul 6 §5.1).
6. Jangan menyalin buta contoh kode modul. Ada salah ketik di modul (mis. `dropIfExists('program_studi')` padahal tabelnya `program_studis`, kunci factory `kode` vs `kode_prodi`). Cocokkan nama dengan migration sendiri.
7. Jangan membuat link hosting palsu di README. Isi hanya setelah deploy benar-benar berhasil.
8. Jangan memakai secret dari contoh modul (APP_KEY dan password di Modul 7 adalah contoh). Buat sendiri, simpan hanya di `.env` lokal dan Environment Variables Vercel. `.env` tidak boleh ter-commit.

## 1. Keputusan yang sudah disepakati

| Topik | Keputusan |
|---|---|
| Framework | Laravel 13, PHP 8.4 (min 8.3), Node >= 20 |
| DB lokal | MySQL/MariaDB (Laragon) |
| DB production | Supabase PostgreSQL via pooler (lokal/migrasi: Session pooler 5432; Vercel: Transaction pooler 6543 + `PDO::ATTR_EMULATE_PREPARES => true` bila muncul error prepared statement). Kode harus portable MySQL dan PostgreSQL. |
| Nama tabel lowongan | `job_listings`, model `JobListing`. JANGAN `jobs` (bentrok dengan tabel queue Laravel) |
| Portabilitas SQL | Tanpa SQL khusus MySQL. Pencarian: `whereRaw('LOWER(kolom) LIKE ?', [...])` (LIKE PostgreSQL case-sensitive). Enum disimpan sebagai string + PHP backed enum. |
| Frontend | Tailwind (dikompilasi Vite, BUKAN CDN), Alpine.js, Vue 3 + Inertia untuk workspace Job Seeker, Chart.js untuk grafik |
| Pola UI | Hibrida: MPA (Blade) + SPA Fetch (`/lowongan`) + SPA Inertia (workspace Job Seeker) |
| Auth web | Breeze (Blade) + session. Role via Spatie Permission |
| Auth API | Sanctum. Frontend sendiri memakai Sanctum stateful (cookie + CSRF), TANPA token di localStorage. Bearer token tetap didukung untuk Postman (`POST /api/v1/login`). Bila stateful bermasalah di Vercel, fallback Bearer seperti Modul 4. |
| File upload | Dev: disk lokal (`private` untuk CV/dokumen, `public` untuk foto/logo). Production: Supabase Storage via driver S3 (bucket CV privat). Dipilih lewat `.env`. Filesystem Vercel read-only. |
| Batas upload | CV <= 2 MB (PDF/DOC/DOCX). Dokumen pendukung <= 2 MB. Foto/logo <= 1 MB (jpg/png/webp). Alasan: body request Vercel +-4,5 MB. Teks di UI harus sama dengan batas ini. |
| Deploy | GitHub, GitHub Actions (build + test), Vercel (`vercel-php@0.8.0`, region `sin1`) |
| Repo | `PROYEKAKHIR-LowonganKerja-8` |

Verifikasi saat instalasi, jangan diasumsikan: versi Tailwind yang dibawa Breeze (v3 atau v4), versi PHP yang didukung `vercel-php@0.8.0`, dan nama middleware CSRF Laravel 13 (`PreventRequestForgery`, lihat Modul 6 §4.2). Catat versi pasti di README.

## 2. Role dan hak akses (Spatie)

Role: `admin`, `recruiter`, `job_seeker`. Permission contoh: `kelola pengguna`, `kelola kategori`, `kelola lowongan`, `kelola lamaran`, `verifikasi perusahaan`.

- Register publik hanya menerima `role in:job_seeker,recruiter`. Role di-assign di server (`assignRole`), tidak dibaca dari input sebagai otoritas. Admin hanya dari seeder atau panel admin.
- `user_id`, `role`, `is_active`, `status`, `verification_status` TIDAK boleh ada di `$fillable` yang menerima input publik. Isi di controller.
- Middleware: `auth`, `role:`, `EnsureUserIsActive` (akun nonaktif dilogout dan ditolak), `throttle:5,1` pada login web dan API, `can:`.
- Redirect setelah login sesuai role: admin -> `/admin/dashboard`, recruiter -> `/recruiter/dashboard`, job_seeker -> `/app` (Inertia).

Policy (auto-discovery di `app/Policies`):

| Policy | Aturan |
|---|---|
| `JobListingPolicy` | recruiter hanya `update/delete/viewApplicants` bila `listing.company.user_id == user.id`; admin semua; `publish` hanya bila perusahaan `verified` |
| `ApplicationPolicy` | job_seeker hanya `view` miliknya; recruiter hanya `view/updateStatus/downloadCv` bila lowongan milik perusahaannya; admin semua |
| `CompanyPolicy` | recruiter hanya `update` perusahaannya; admin `verify/update/delete` |
| `UserPolicy` | hanya admin; admin tidak boleh menghapus/menonaktifkan dirinya sendiri |

Gate: `apply-job` (hanya job_seeker aktif, lowongan `active`, belum lewat deadline, belum pernah melamar), `manage-categories` (admin).

## 3. Database (ERD)

```
users ──1:1── applicant_profiles
users ──1:1── companies                  (recruiter pemilik; user_id UNIQUE)
companies ──1:N── job_listings
job_categories ──1:N── job_listings
job_listings ──1:N── applications ──N:1── users (pelamar)
applications ──1:N── application_status_histories
users ──N:M── job_listings               via saved_jobs (pivot, toggle())
users ──1:N── activity_logs
+ tabel Spatie (roles, permissions, model_has_roles, model_has_permissions, role_has_permissions)
```

| Tabel | Kolom |
|---|---|
| `users` | name, email, password, phone, is_active, email_verified_at |
| `applicant_profiles` | user_id (unique), headline, bio, location, skills (text, dipisah koma), education, experience, portfolio_url, photo_path, cv_path |
| `companies` | user_id (unique), name, slug (unique), description, industry, location, address, website, employee_range, founded_year, logo_path, verification_status (pending/verified/rejected), verification_note, nib_number, npwp_number, nib_path (privat), verified_at |
| `job_categories` | name, slug (unique), icon (nama Material Symbol), description |
| `job_listings` | company_id, job_category_id, title, slug (unique), location, work_system (wfo/wfh/hybrid), employment_type (full_time/part_time/internship/contract/freelance), salary_min, salary_max, description, responsibilities, qualifications, benefits, deadline, status (draft/active/closed), is_featured, published_at |
| `applications` | job_listing_id, user_id, cv_path (privat), document_path (privat, nullable), portfolio_url, cover_letter (<=500), contact_email, contact_phone, status (pending/reviewed/interview/accepted/rejected), recruiter_note, interview_at, **UNIQUE(job_listing_id, user_id)** |
| `application_status_histories` | application_id, status, changed_by (nullable), created_at. Satu baris dibuat saat melamar dan setiap status berubah. Sumber tanggal di tracker. |
| `saved_jobs` | user_id, job_listing_id, UNIQUE(user_id, job_listing_id) |
| `activity_logs` | user_id (nullOnDelete), action, description, subject_type, subject_id |

Semua FK memakai `constrained()` + `cascadeOnDelete()` (kecuali `activity_logs` dan `changed_by`: `nullOnDelete()`). Urutan migration: users, job_categories, companies, applicant_profiles, job_listings, applications, application_status_histories, saved_jobs, activity_logs. Tambahkan index pada `status`, `deadline`, `company_id`, `job_category_id`.

Status lamaran (UI Stitch memakai 5 tahap, DESIGN.md memakai 4 status, jadi dipetakan):

| DB | Label UI | Dihitung sebagai di kartu statistik |
|---|---|---|
| pending | Menunggu / Baru | Menunggu |
| reviewed | Ditinjau | Diproses |
| interview | Wawancara | Diproses |
| accepted | Diterima | Diterima |
| rejected | Ditolak | Ditolak |

Tracker 4 langkah di "Lamaran Saya": Dikirim, Ditinjau, Wawancara, Keputusan. Tanggal tiap langkah dari `application_status_histories`.

## 4. Desain (Stitch): acuan visual utama

Lokasi: `design/stitch/<layar>/code.html` + `screen.png`. Aturan: `DESIGN.md` di `design/stitch/ployeehub_design_system/`.
Token: `design/tailwind.tokens.cjs` (47 warna, radius, spacing, tipografi). Tailwind v3: salin ke `theme.extend`. Tailwind v4: pindahkan ke `@theme` di `resources/css/app.css`. Font: Plus Jakarta Sans. Ikon: Material Symbols Outlined (pasang lewat npm agar tidak bergantung CDN).

Radius: ikuti konfigurasi di kode (DEFAULT .25rem, lg .5rem, xl .75rem), karena screenshot dirender dengannya. Tombol utama: latar `#FF7417`, teks `#0D1B2A` bold. Konten teks 14px/16px, kartu putih di atas kanvas krem `#FFF7EA`.

| Layar Stitch | Halaman |
|---|---|
| ployeehub_beranda | `/` |
| ployeehub_cari_pekerjaan_desktop + _mobile_filter_bottom_sheet | `/lowongan` (SPA Fetch, bottom sheet filter di mobile via Alpine) |
| ployeehub_detail_lowongan_modal_lamar | `/lowongan/{slug}` + modal Lamar (halaman detail disusun dari kode, modal dari layar ini) |
| ployeehub_profil_perusahaan_* | `/perusahaan/{slug}` |
| ployeehub_masuk_daftar | `/login`, `/register` (tab Masuk/Daftar, pilih peran) |
| ployeehub_dashboard_pencari_kerja, ployeehub_lamaran_saya | `/app`, `/app/lamaran` (Inertia + Vue) |
| ployeehub_dashboard_perusahaan_recruiter, ployeehub_daftar_pelamar_* | `/recruiter/dashboard`, `/recruiter/lowongan/{id}/pelamar` |
| ployeehub_admin_dashboard, ployeehub_verifikasi_perusahaan_admin | `/admin/dashboard`, `/admin/perusahaan` |

Halaman yang TIDAK ada di Stitch, dibuat dengan komponen yang sama: Tentang Kami, daftar Perusahaan, Lowongan Tersimpan, Profil Job Seeker (foto + CV), form buat/ubah lowongan, profil perusahaan (logo + dokumen verifikasi), Admin CRUD (pengguna, kategori, lowongan, lamaran), log aktivitas, halaman error 403/404/419.

**Yang diubah dari Stitch (wajib):**
- Tailwind CDN diganti build Vite. Semua `<img>` `googleusercontent.com` dihapus. Logo PloyeeHub = SVG lokal. Logo perusahaan = unggahan, fallback komponen avatar inisial (`<x-avatar>`).
- Data dummy memakai perusahaan FIKTIF. Jangan memakai nama/logo Gojek, BCA, Tokopedia, Telkom, dsb.
- Hapus klaim tak terbukti: "ISO 27001", "Terdaftar di Kominfo", "450k+ talenta", "98% respons", "Akreditasi 2024". Angka diambil dari DB. Footer memakai tahun dinamis `{{ date('Y') }}`.
- Angka yang dihitung nyata: kelengkapan profil (% kolom terisi), "% Cocok" (kecocokan skills pelamar dengan judul/kategori lowongan), tolok ukur gaji (rata-rata per kategori), rasio konversi (lamaran / pelamar aktif).
- Hapus elemen tanpa fitur: login Google/LinkedIn, ikon chat, tombol "Kirim Pesan ke HR", "Diskusi Gaji", "Ikuti Perusahaan", "Bagikan Profil" (boleh diganti salin-tautan bila diimplementasikan), Tim Kepemimpinan, Ulasan Karyawan, Foto Suasana Kerja, tautan Google Meet otomatis, panduan/artikel statis, "Unduh Laporan CSV" dan "Ekspor Data" (hapus, atau implementasikan sungguhan sebagai CSV dari data terfilter). Lonceng notifikasi: implementasikan sebagai notifikasi database untuk perubahan status lamaran, atau hapus.
- Kolom pencarian global di topbar dashboard: arahkan ke pencarian sungguhan (Job Seeker -> `/lowongan?q=`, recruiter -> pelamar/lowongan miliknya, admin -> pengguna/perusahaan/lowongan) atau hapus.
- Sidebar dashboard: `sticky top-0 h-screen` (di Stitch berhenti di tengah halaman).
- Navbar publik: tombol "Pasang Lowongan" mengarah ke `/register?role=recruiter`.

## 5. Penerapan Modul 1-7 (checklist demo)

| Modul | Wajib ada |
|---|---|
| 1 | Layout `@extends/@section/@yield` (`layouts/app`, `layouts/dashboard`), `@include` untuk navbar/footer/sidebar, Blade component dengan `@props`, `$slot`, `x-slot:nama` (`x-job-card`, `x-badge`, `x-status-badge`, `x-stat-card`, `x-avatar`), named route + route group + prefix, data controller -> view, middleware didaftarkan di `bootstrap/app.php`, Vite (`app.js`, `spa.js`) |
| 2 | Migration sesuai urutan, `$fillable`, `casts()`, Factory + state (`active()`, `closed()`, `featured()`), Seeder, local scope (`active()`, `search()`), relasi `hasOne/hasMany/belongsTo/belongsToMany`, `toggle()` pada saved_jobs, `with()`/`withCount()`, `Model::preventLazyLoading()`, Query Builder untuk agregasi dashboard |
| 3 | Resource Controller + Form Request Store/Update (Update mewarisi Store, `Rule::unique()->ignore()`) untuk lowongan, kategori, perusahaan, pengguna, profil. `messages()` + `attributes()` bahasa Indonesia, `prepareForValidation()`, `$request->validated()` (bukan `all()`), `when()` untuk filter, `paginate()->withQueryString()`, `preventSilentlyDiscardingAttributes` |
| 4 | API `/api/v1` (lihat Bagian 6), `ForceJsonResponse`, API Resource (`whenLoaded`, `whenCounted`), status 200/201/204/401/403/404/422, `esc()` + `textContent` di klien, `apiRequest()` terpusat (penanganan status 0/401/403/404/422/5xx), koleksi Postman di `docs/` |
| 5 | Breeze Blade, guard `web` + session, hashing, Spatie (alias `role`/`permission`), `@role/@can`, 3 dashboard, skenario uji 403 |
| 6 | CSRF (`@csrf`, `X-CSRF-TOKEN` untuk fetch), `{{ }}` bukan `{!! !!}` untuk input pengguna, query binding + whitelist kolom `sort`, validasi skema URL (http/https saja) untuk `website` dan `portfolio_url`, Policy + Gate + `can:`, upload tervalidasi (mimes + max + nama acak), CV hanya diunduh lewat controller berotorisasi (bukan URL publik), `throttle`, `APP_DEBUG=false` di production, API juga diproteksi Policy |
| 7 | Inertia + Vue untuk workspace Job Seeker (`HandleInertiaRequests`, `resources/js/Pages/*.vue`, `<Link>`, `Inertia::render`), `/lowongan` sebagai SPA Fetch tanpa reload, `api/index.php`, `vercel.json`, `forceScheme('https')`, env production, Supabase pooler, GitHub Actions, deploy otomatis dari GitHub ke Vercel |

Catatan Inertia: Breeze (Blade) dan Inertia berjalan berdampingan. Pasang Inertia secara manual seperti Modul 7 §1.5, dan terapkan middleware Inertia hanya pada grup route `/app/*`, supaya halaman Blade lain tidak terpengaruh. Root template Inertia terpisah (`resources/views/inertia.blade.php`), jangan menimpa layout Blade yang ada.

## 6. API v1 (prefix `/api/v1`, nama route berawalan `v1.`)

| Method | URI | Akses | Keterangan |
|---|---|---|---|
| POST | `login` | publik, `throttle:5,1` | mengembalikan Bearer token (Postman) |
| GET | `kategori` | publik | daftar kategori + jumlah lowongan aktif |
| GET | `lowongan` | publik | filter: `q`, `lokasi`, `kategori`, `tipe`, `sistem`, `gaji_min`, `gaji_max`, `posting` (24h/7d/30d), `sort` (terbaru/relevan), `page`. Hanya status `active` dan belum lewat deadline. Respons berisi `data`, `links`, `meta` |
| GET | `lowongan/{slug}` | publik | detail (draft/closed hanya terlihat pemilik/admin) |
| GET | `perusahaan` , `perusahaan/{slug}` | publik | hanya `verified` |
| GET | `me`, POST `logout` | auth | |
| POST | `lowongan` | recruiter terverifikasi | Policy `publish` |
| PUT/PATCH/DELETE | `lowongan/{id}` | pemilik / admin | Policy, 403 bila bukan pemilik |
| POST | `lowongan/{slug}/lamar` | job_seeker | multipart: `cv`, `document?`, `portfolio_url?`, `cover_letter?`, `contact_email`, `contact_phone`. 201; 403 bila Gate `apply-job` gagal; 422 validasi; 409 bila sudah melamar |
| POST | `lowongan/{slug}/simpan` | job_seeker | toggle, mengembalikan `{saved: bool}` |

Validasi `sort` dan `kolom` memakai whitelist (bukan input mentah ke `orderBy`).

## 7. SPA Fetch `/lowongan`

`resources/js/spa.js` + `resources/js/lib/api.js` (`apiRequest()` terpusat: header `Accept`, `X-CSRF-TOKEN`/cookie Sanctum, status 0 = jaringan, 204 tanpa body, `ApiError` dengan `errors` untuk 422). Interaksi tanpa reload: ketik/ubah filter -> fetch (debounce) -> render kartu + jumlah hasil + pagination; URL diperbarui lewat History API (`history.pushState`, dan `popstate` untuk tombol Back) agar hasil bisa dibagikan; simpan lowongan (toggle); kirim lamaran dari modal (multipart) dengan error per field. Semua teks dari server melewati `esc()`.
Kalau JS mati, halaman tetap menampilkan hasil dari server (render awal oleh Blade) agar SEO dan fallback aman.

## 8. Upload dan proteksi file

- Service `FileStorageService`: validasi mime sebenarnya (bukan hanya ekstensi), nama acak (UUID), simpan ke disk sesuai `.env` (`FILESYSTEM_PRIVATE_DISK`, `FILESYSTEM_PUBLIC_DISK`).
- CV dan dokumen: disk privat, diunduh lewat route `GET /applications/{application}/cv` dengan `Gate::authorize('downloadCv', $application)`; respons `Content-Disposition: attachment`. Tidak ada URL langsung ke berkas CV.
- Hapus berkas lama saat diganti atau saat rekaman dihapus.

## 9. Data dummy (Seeder + Factory)

- >= 10 perusahaan FIKTIF dengan nama masuk akal (mis. PT Nusantara Digital Finansial, PT Kirim Cepat Logistik), campuran status verifikasi (verified/pending/rejected).
- >= 8 kategori: Teknologi Informasi, Desain & Kreatif, Pemasaran, Keuangan & Perbankan, Administrasi & HR, Logistik & Rantai Pasok, Layanan Kesehatan, Makanan & Minuman.
- >= 20 lowongan (campuran status, `is_featured`, work_system, tipe, rentang gaji realistis dalam rupiah), >= 15 lamaran dengan riwayat status.
- Akun demo (password dari `.env`/seeder, jangan dibahas di publik): admin, 2 recruiter (satu `verified`, satu `pending`), 3 job seeker. Daftarkan di README bagian Akun Demo. Seeder harus idempotent (`firstOrCreate`).

## 10. Pengujian (tests/Feature)

Minimal: `AuthTest` (register hanya dua role, login, nonaktif ditolak), `RbacTest` (tiap role ke rute role lain = 403, belum login = redirect), `JobCrudTest`, `CategoryCrudTest`, `ApplyTest` (unique, deadline, status non-aktif, upload tipe/ukuran salah), `IdorTest` (recruiter A tidak bisa edit/hapus lowongan B, tidak bisa unduh CV pelamar B, job seeker tidak bisa melihat lamaran orang lain), `ApiTest` (status code, 401/403/422, token), `XssTest` (judul `<script>` tampil sebagai teks), `FilterTest` (kombinasi filter + sort + pagination). Semuanya wajib hijau di GitHub Actions.

## 11. Fase kerja

1. **Fondasi + skeleton deploy.** Laravel 13, Breeze, Tailwind dengan token, Plus Jakarta Sans, Material Symbols, layout + komponen dasar (`x-avatar`, `x-badge`, `x-status-badge`, `x-stat-card`, `x-job-card`). Deploy halaman kosong ke Vercel + Supabase untuk memastikan jalur deploy (versi PHP, build Vite, `forceScheme`, pooler) sebelum fitur dibangun. Lalu migration, model, relasi, factory, seeder.
2. **Auth + RBAC + Policy.** Register/login sesuai desain, Spatie, middleware, `EnsureUserIsActive`, Policy dan Gate, tes RBAC/IDOR.
3. **Fitur publik + API.** Landing, `/lowongan` (SPA Fetch), detail, modal Lamar, daftar dan profil perusahaan, API v1 + koleksi Postman.
4. **Panel Recruiter.** Dashboard (Chart.js), CRUD lowongan, pelamar (ubah status, catatan, jadwal wawancara, unduh CV), profil perusahaan + dokumen verifikasi.
5. **Workspace Job Seeker (Inertia + Vue).** Dashboard, Lamaran Saya (tracker), Tersimpan, Profil.
6. **Panel Admin.** Dashboard + grafik, CRUD pengguna/kategori/lowongan/lamaran, verifikasi perusahaan, log aktivitas.
7. **Hardening + CI/CD + README.** Semua tes hijau, `APP_DEBUG=false`, `.github/workflows/ci.yml`, `vercel.json`, README 20 butir (lihat brief), isi link GitHub dan hosting asli setelah berhasil.

Setiap fase diakhiri: tes hijau, `npm run build` sukses, tidak ada tombol mati, lalu commit (`feat:`, `fix:`, `docs:`) ke branch fitur dan PR ke `main`.

## 12. Definisi selesai

Semua modul 1-7 dapat didemokan dari checklist Bagian 5; tiga role berfungsi dengan dashboard berbeda; semua tombol bekerja; tes hijau; situs ter-deploy di Vercel dengan Supabase; README lengkap dengan link asli.
