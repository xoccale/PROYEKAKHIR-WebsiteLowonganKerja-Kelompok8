# Laporan Audit dan Implementasi PloyeeHub

Tanggal: 1 Desember 2026
Status: Batch A–E selesai pada branch lokal; deployment production belum diverifikasi.
Branch Batch E: `feat/batch-e-release-readiness`.

## 1. Audit awal

Audit baca-saja sebelum implementasi menemukan 80 route web, 49 tes lulus dengan 297 assertions, dan build Vite berhasil. Fondasi Laravel/Breeze, role enum, panel Admin/Recruiter/Seeker, migration inti, serta sebagian policy dan download controller telah ada. API v1, halaman publik yang dirancang di Stitch, Fetch SPA, Inertia workspace, CI, dan dokumentasi Postman belum tersedia.

Risiko paling penting saat audit adalah upload lokal tidak cocok dengan filesystem read-only Vercel, belum adanya adapter S3, CV profil tersimpan pada disk publik, guard lamaran tidak menegakkan status/deadline, cache rate limit memakai `array`, serta limit upload tidak sesuai spesifikasi. Temuan dengan bukti file/baris dan cakupan modul ada di [AUDIT.md](./AUDIT.md).

## 2. Temuan, prioritas, dan status

| ID audit | Prioritas | Temuan awal | Status setelah batch |
|---|---|---|---|
| A-01 | Critical | Storage tidak configurable dan adapter S3 belum ada. | **Diselesaikan:** service storage terpusat, disk privat/publik berbasis env, adapter S3. |
| A-02 | High | CV profil berada di storage publik. | **Diselesaikan:** CV dan dokumen privat, unduhan melalui controller. |
| A-03 | High | Detail/lamaran dapat melewati pemeriksaan status dan deadline. | **Diselesaikan:** guard/Gate apply dan validasi akses diperkuat. |
| A-04 | High | Rate limiting memakai cache array pada Vercel. | **Diselesaikan pada konfigurasi:** cache dan sesi production memakai database; belum diverifikasi lintas invocation Vercel. |
| A-05 | High | Batas upload tidak cocok spesifikasi/body limit. | **Diselesaikan:** batas upload dan validasi UI/server disamakan sesuai audit. |
| A-06 | High | Cover letter tervalidasi lebih panjang daripada kolom database. | **Diselesaikan:** validasi disesuaikan dengan batas skema 500 karakter. |
| A-07 | High | API v1 tidak tersedia. | **Diselesaikan:** 13 route API v1, Sanctum, Resource, policy dan koleksi Postman. |
| A-08 | High | Spatie tidak tersedia, role hanya enum. | **Diselesaikan:** Spatie disinkronkan dengan enum yang dipertahankan. |
| A-09 | High | URL portfolio menerima skema yang tidak dibatasi. | **Diselesaikan pada endpoint yang diaudit:** skema URL HTTP/HTTPS divalidasi. |
| A-10 | Medium | Akun nonaktif masih dapat mengakses sebagian route auth. | **Diselesaikan:** middleware akun aktif diberlakukan pada jalur terautentikasi. |
| A-11 | Medium | Tautan profil perusahaan tidak berfungsi. | **Diselesaikan:** route profil/direktori perusahaan publik ditambahkan. |
| A-12 | Medium | Workspace Seeker tidak responsif. | **Sebagian diselesaikan:** layout mobile/desktop tersedia; ukuran CSS presisi belum dapat dipastikan dari skala browser harness. |
| A-13 | Medium | Material Symbols memakai Google Fonts CDN. | **Diselesaikan:** font dibundel lokal lewat Vite. |
| A-14 | Medium | CV contoh Seeder tidak memiliki file fisik. | **Diselesaikan untuk demo lokal:** file PDF demo dibuat melalui Seeder/storage service. |
| A-15 | Medium | Halaman publik, API, dan CI tidak ada. | **Diselesaikan:** halaman publik, API, dan workflow CI ditambahkan. |
| A-16 | Medium | Perbedaan pencarian case-insensitive MySQL/PostgreSQL dan verifikasi portabilitas. | **Sebagian diselesaikan:** binding dan pencarian `LOWER(...) LIKE ?` dipakai di jalur pencarian yang dibangun; database MySQL/PostgreSQL belum tersedia untuk validasi nyata. |
| A-17 | Low | Material Symbols Outlined sekitar 4 MB. | **Belum diselesaikan:** tetap 4,025,760 byte (~3.84 MiB). Subsetting berisiko menghilangkan glyph karena Admin menerima nama ikon dinamis. |
| A-18 | Low | Ukuran aset Vite. | **Diperiksa ulang:** halaman Inertia dipisah menjadi chunk; font ikon tetap bottleneck. |
| A-19 | Low | PDF di `modul/` tidak dapat dibaca sebagai PDF. | **Belum diselesaikan:** penilaian modul tetap berdasarkan checklist proyek; perlu PDF valid untuk verifikasi isi. |
| A-20 | Low | `storage/app` belum terlindungi dari commit. | **Diselesaikan:** runtime storage diabaikan; placeholder `.gitignore` tetap terlacak. |
| A-21 | Low | Production, logging, dan koneksi belum diverifikasi. | **Konfigurasi tersedia, verifikasi belum:** `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, HTTPS, cache/session database dan PostgreSQL dikonfigurasi; deployment belum dilakukan. |

## 3. Rencana dan keputusan

Urutan implementasi mengikuti [PLAN.md](./PLAN.md): Batch A storage/RBAC/runtime; Batch B API; Batch C halaman publik dan Fetch SPA; Batch D Inertia/Vue; Batch E CI, dokumentasi dan final checks. Risiko utama adalah perubahan storage serta role yang menyentuh banyak controller, autentikasi cookie/CSRF, penggunaan Supabase pooler, dan kebutuhan akses deployment eksternal.

Keputusan pengguna yang diterapkan:

- Spatie Permission ditambahkan sebagai lapisan RBAC; enum/kolom role dipertahankan dan disinkronkan.
- Storage production ditargetkan ke Supabase Storage S3-compatible dengan bucket privat dan publik terpisah.
- Jooble tetap pekerjaan terpisah di masa depan; integrasi dan `JOOBLE_API_KEY` tidak ditambahkan pada batch A–E.

## 4. Perubahan kode dan database

- **Batch A:** `FileStorageService`, disk dari environment, adapter S3, validasi/limit upload, unduhan privat berotorisasi, Gate/policy/middleware aktif, konfigurasi production dan `.gitignore`.
- **Batch B:** API `/api/v1`, Sanctum, `ForceJsonResponse`, API Resources/Form Requests, policy, klien `apiRequest()`, koleksi Postman.
- **Batch C:** landing database-driven, `/lowongan` Fetch SPA, detail/modal lamaran, direktori/profil perusahaan, Tentang Kami, halaman error dan browser flow pencarian/simpan/lamar.
- **Batch D:** middleware/root view Inertia terpisah, Vue workspace `/app`, tracker riwayat, simpanan, profil, upload CV/foto, tes props/otorisasi, dan redirect Job Seeker.
- **Batch E:** workflow GitHub Actions, README/environment docs, penambahan `AWS_URL` kosong pada `.env.example`, serta penggantian password literal tes/factory dengan nilai acak runtime.
- **CI follow-up:** langkah Vitest diberi `LARAVEL_BYPASS_ENV_CHECK=1` hanya pada step tes. Test harness PHP memanggil `withoutVite()` agar Feature tests tidak membaca manifest Vite yang dapat sedang ditulis saat build; build tetap divalidasi terpisah sebagai step wajib. README melengkapi variabel AWS/session dan detail bucket/migrasi Supabase.
- **Database:** migration baru untuk permission tables dan backfill role Spatie, serta personal access tokens Sanctum. Batch C–E tidak mengubah skema; migration lama tidak diedit pada batch implementasi ini.
- **Artefak/dokumentasi:** [README.md](../README.md), [AUDIT.md](./AUDIT.md), [PLAN.md](./PLAN.md), dan koleksi [Postman API v1](./postman/PloyeeHub-API-v1.postman_collection.json).

## 5. Hasil pengujian

| Perintah/pemeriksaan | Hasil nyata |
|---|---|
| `php artisan test` | **85 tes lulus, 561 assertions.** |
| `npm test` | **1 test file, 1 tes lulus** melalui Vitest. |
| `npm run build` | **Sukses**, Vite 8.3.8; 592 modul ditransformasi. Font Material Symbols Outlined yang dihasilkan: **4,025.76 kB**. |
| `composer validate --strict --no-check-publish` | **Valid.** |
| Laravel Pint `--test` pada berkas PHP yang diubah | **Lulus.** Tidak diklaim sebagai lint seluruh repository. |
| Parsing `.github/workflows/ci.yml` | **YAML valid**; trigger/job utama terdeteksi. Workflow belum dijalankan oleh GitHub Actions. |
| `git diff --check` | **Lulus.** |
| `php artisan route:list --except-vendor` | **105 route**, termasuk **13 route API v1**. |
| Tes/browser lokal | Pencarian publik Fetch/history, toggle simpan, lamaran multipart, workspace Inertia, tracker, edit profil dan upload CV diverifikasi. Pengukuran viewport harness terpengaruh skala browser, sehingga ukuran CSS tepat 375/768/1280 px belum dapat dipastikan. |
| Secrets/tracked-path review | `.env`, `vendor`, `node_modules`, dan berkas runtime `storage/app` tidak terlacak. Tes/factory memakai password acak, bukan credential tetap. |
| CI simulation lokal, PHP 8.4 / Node 24, `CI=true` | `composer validate --strict --no-check-publish`: lulus; `composer install --prefer-dist --no-interaction --no-progress`: lulus; key Laravel ditulis hanya ke `.env.ci` sementara; `npm ci`: lulus (158 packages, 0 vulnerabilities); `npm test` dengan bypass scoped: lulus (1/1); `npm run build` tanpa bypass: lulus; `php artisan test`: lulus (85/85, 561 assertions). Versi lokal: PHP 8.4.27, Node 24.21.0, npm 12.2.2, Composer 2.10.3. |

Sebelum implementasi, hasil baseline adalah 49 tes/297 assertions; hitungan batch bertambah seiring fitur dan tes baru. Migration dan seeding telah dijalankan pada SQLite. Tidak ada uji migration pada MySQL/MariaDB atau PostgreSQL.

Pemeriksaan determinisme: `php artisan test` juga lulus saat direktori `public/build` dipindahkan sementara, sehingga tes PHP tidak lagi bergantung pada manifest hasil build. Suite lulus lagi dengan `--order-by=random` (85/85); pencarian test/source tidak menemukan request HTTP keluar atau lookup DNS. Satu run lama yang menjalankan build dan tes paralel memang gagal dengan manifest Vite hilang; kini runner menonaktifkan Vite injection pada Feature tests dan workflow tetap menjalankan npm build secara terpisah serta berurutan.

Catatan lingkungan: PHP 8.4 lokal tersedia, tetapi distribusi Laragon-nya tidak mengaktifkan `pdo_sqlite`; tes pertama gagal dengan `could not find driver`. DLL SQLite yang sudah terpasang diaktifkan melalui scan directory INI sementara (tidak mengubah konfigurasi PHP permanen). Simulasi pertama juga mengekspor `APP_ENV=ci`, yang membuat middleware CSRF aktif dan menghasilkan 419; simulasi diulang dengan `APP_ENV=testing` seperti konfigurasi PHPUnit CI dan lulus. `.env` asli tidak diubah; file `.env.ci`/`.env.testing` dan konfigurasi extension tersebut hanya sementara dan dibersihkan sesudah tes.

## 6. Masalah tersisa dan hal yang belum dapat diuji

- **Belum production-ready:** belum ada deployment atau verifikasi end-to-end pada Vercel/Supabase.
- Migrasi, query, koneksi SSL, sesi, cache rate limit, serta prepared statements belum diuji pada MySQL/MariaDB maupun PostgreSQL/Supabase sesungguhnya.
- Supabase Storage (bucket/credential S3), upload saat runtime serverless, unduhan privat, dan pemulihan file belum diuji pada production.
- Workflow CI lokal lulus disimulasikan; run GitHub Actions sebenarnya tetap belum tersedia.
- Font Material Symbols berukuran sekitar 3.84 MiB masih menjadi bottleneck aset. Mengurangi glyph perlu keputusan katalog ikon agar tidak merusak ikon kategori dinamis.
- PDF pada `modul/` tidak terbaca, jadi kesesuaian praktikum hanya dinilai dari checklist `CLAUDE.md`.
- Pengujian browser bukan pengganti tes visual manual pada perangkat/viewport CSS tepat; tidak semua tautan/aksi dapat diklaim telah diuji manual satu per satu.
- Jooble sengaja belum diintegrasikan.

## 7. Kesimpulan kesiapan

Fitur dan quality gates lokal untuk Batch A–E telah selesai; suite Laravel, tes frontend, build, format PHP yang diubah, dan struktur workflow lulus. Risiko Critical pada penyimpanan dan beberapa risiko High yang ditemukan audit telah ditangani dalam kode. Namun, karena database production, storage S3, Vercel, dan workflow cloud belum diuji, aplikasi **belum boleh disebut production-ready**. Lanjutkan deployment hanya setelah daftar verifikasi di bawah lulus.

## 8. Langkah deploy yang dilakukan pemilik

1. Pastikan PDF modul yang valid tersedia bila penilaian praktikum memerlukannya. Tinjau branch dan buka PR ke `main`; tidak ada push yang dilakukan oleh proses ini.
2. Jalankan workflow GitHub Actions pada PR dan perbaiki kegagalan sebelum merge.
3. Buat project Supabase dan bucket Storage terpisah: privat untuk CV/NIB/dokumen, publik untuk foto/logo. Simpan S3 access key, secret, endpoint dan bucket hanya di dashboard Environment Variables.
4. Jalankan migration dari lingkungan terkontrol menggunakan Session pooler Supabase port `5432`; uji query dan migration tanpa menjalankan Seeder demo pada database production.
5. Hubungkan repository ke Vercel. Atur Transaction pooler port `6543`, `DB_SSLMODE=require`, `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `APP_URL`, `APP_KEY`, `FILESYSTEM_PRIVATE_DISK=s3_private`, `FILESYSTEM_PUBLIC_DISK=s3_public`, dan environment S3 lainnya.
6. Tambahkan domain Vercel pada `SANCTUM_STATEFUL_DOMAINS` untuk login cookie. Jika pooler menolak prepared statement, set `DB_EMULATE_PREPARES=true`.
7. Pastikan build Vercel menjalankan `npm ci` dan `npm run build`, lalu jalankan `php artisan migrate --force` terhadap database target.
8. Setelah deploy, verifikasi register/login/logout, throttle, akun nonaktif, larangan antar-role, alur seeker melamar → recruiter mengubah status → tracker seeker, upload/unduh privat, serta error 403/404/419/500. Catat URL hanya setelah deploy benar-benar berhasil.
