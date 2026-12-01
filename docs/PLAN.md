# Rencana Perbaikan PloyeeHub

Status: rencana awal setelah Tahap 1 (audit) dan Tahap 2 (laporan audit).  
Branch kerja saat ini: `docs/audit-plan`.  
Implementasi kode belum dimulai dan menunggu keputusan pengguna pada bagian akhir dokumen.

## Prinsip pelaksanaan

1. Pertahankan Laravel dan fitur yang sudah berjalan. Perubahan skema selalu melalui migration baru; jangan mengedit migration lama yang mungkin sudah dijalankan.
2. Selesaikan dan validasi satu batch sebelum memulai batch berikutnya. Setiap batch menjalankan `php artisan test` dan `npm run build`; jika merah, hentikan perpindahan batch.
3. Jangan melakukan deploy/push atau mengisi secret di repository. Semua environment variable hanya didokumentasikan dengan nilai kosong di `.env.example`.
4. Buat tes regresi yang menegaskan perilaku existing dan tes fitur baru sebelum mengklaim selesai.
5. Catat hal yang memerlukan akses eksternal (MySQL/PostgreSQL/Supabase/Vercel/Jooble) sebagai belum diverifikasi sampai benar-benar dijalankan.

## Keputusan pengguna yang menjadi gerbang

| Topik | Pilihan yang perlu diputuskan | Rekomendasi awal | Risiko/konsekuensi |
|---|---|---|---|
| RBAC Modul 5 | (1) Tambahkan Spatie Permission di atas `UserRole`/kolom `role` yang ada dan sinkronkan keduanya; (2) Pertahankan enum saja dan dokumentasikan penyimpangan. | **(1)** agar checklist praktikum `role`/`permission` terpenuhi tanpa membongkar behavior enum/tanggap tes yang sudah berjalan. | Pilihan (1) menambah tabel/migration dan risiko role drift; semua registrasi, update admin, seeder, dan backfill harus sinkron/transaksional. Pilihan (2) lebih sederhana dan minim risiko regresi, tetapi Modul 5 tidak terpenuhi. Nilai role `seeker` vs `job_seeker` juga perlu pemetaan yang konsisten. |
| File production | Supabase Storage S3-compatible vs object storage lain S3-compatible. | **Supabase Storage via S3**, sesuai spesifikasi dan satu provider dengan database. | Butuh bucket privat untuk CV/NIB/dokumen, bucket/akses publik terpisah untuk logo/foto (atau proxy public yang memang dirancang), endpoint S3, access key/secret, region, konfigurasi disk dan adapter `league/flysystem-aws-s3-v3`. Jangan kirim secret di chat. |
| Jooble | Integrasikan atau tidak; bila ya, hasil ditampilkan menyatu dengan lowongan PloyeeHub atau pada bagian terpisah. API key hanya melalui `.env` `JOOBLE_API_KEY`. | **Tunda integrasi sampai akses dan kebutuhan produk dipastikan**; jangan meminta key dalam chat. | Integrasi menambah dependensi layanan luar, latensi, kegagalan/quotas, deduplikasi, pelabelan sumber, serta aturan cache dan pengujian. Hasil Jooble perlu dipisahkan jelas dari data lowongan database agar angka internal tidak menyesatkan. |

## Urutan batch dan pekerjaan

### Batch A — Critical: storage aman, otorisasi, dan runtime production

**Tujuan:** hilangkan jalur upload yang gagal di Vercel, tutup akses bisnis yang keliru, dan siapkan konfigurasi production aman sebelum API atau halaman baru.

**Perubahan yang direncanakan**

- `composer.json`/`composer.lock`: tambahkan adapter S3 Flysystem sesuai disk yang dipilih; jangan menambah paket selain yang diperlukan.
- `config/filesystems.php`, `.env.example`: definisikan disk privat dan publik terpisah dari `FILESYSTEM_PRIVATE_DISK` dan `FILESYSTEM_PUBLIC_DISK`; dokumentasikan endpoint/region/bucket/credential tanpa nilai secret. Pastikan bucket privat tidak menghasilkan URL publik.
- Tambahkan `app/Services/FileStorageService.php` untuk simpan, hapus, cek ada, dan unduh melalui disk yang sesuai. Simpan dengan nama UUID; gunakan validasi tipe konten/file yang sesuai aturan Laravel dan tangani kegagalan storage secara eksplisit.
- Refactor controller upload/unduh dan tampilan terkait: `SeekerProfileController`, `SeekerApplicationController`, `RecruiterCompanyController`, `RecruiterApplicantController`, `AdminCompanyController`, `AdminApplicationController`, serta URL logo/foto pada view. Logo/foto publik, CV/NIB/dokumen privat. Unduhan privat tetap lewat controller dengan otorisasi pemilik/admin/recruiter sesuai policy.
- Upload baru tidak boleh menghapus file lama sebelum file pengganti berhasil disimpan dan record berhasil diperbarui. Berkas orphan dibersihkan bila alur gagal.
- Samakan limit server dan teks UI dengan spesifikasi: CV/dokumen <=2 MB, foto/logo <=1 MB. Batasi cover letter <=500 karakter, cocokkan Form Request/controller dengan migration yang ada.
- Tambahkan/benahi Gate apply-job: hanya seeker aktif, listing aktif, deadline belum lewat, dan belum pernah melamar. Perbaiki kondisi status di `SeekerJobController`; lindungi daftar/detail, saved-job, form dan POST apply dari listing draft/closed/expired. Tangani constraint unik untuk request paralel.
- Terapkan pemeriksaan akun aktif secara konsisten pada route terautentikasi, termasuk route profil/password, tanpa mengunci proses logout yang diperlukan.
- Tegakkan skema `http/https` untuk URL portofolio pada semua endpoint dan aman untuk tautan lama ketika dirender.
- `vercel.json`, `config/cache.php`, `config/session.php`, `config/logging.php`, `.env.example`: gunakan cache persisten agar limiter berlaku lintas invocation; database session tersedia dari migration users yang ada, atau pilih layanan persisten yang dikonfigurasi. Untuk Vercel dokumentasikan `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, pooler, `DB_SSLMODE`, dan `DB_EMULATE_PREPARES` bila diperlukan. Jangan menganggap deployment berhasil sebelum diuji.
- `.gitignore`: abaikan artefak runtime `storage/app` secara spesifik dan verifikasi tidak ada data/secret terlacak.
- Jangan menambah migration DB untuk perubahan yang hanya menyangkut disk, validasi atau runtime. Jika keputusan RBAC memerlukan Spatie, migration package/backfill ditambahkan sebagai migration baru setelah keputusan #1.

**Tes yang ditambahkan/diubah**

- Uji upload logo/foto/CV/dokumen/NIB dengan `Storage::fake()` untuk disk privat dan publik; MIME/format/ukuran tepat batas dan di atas batas; nama berkas acak; kegagalan simpan tidak memberi respons sukses dan tidak menghapus file lama.
- IDOR unduhan: seeker lain tidak bisa mengakses CV; recruiter A tidak bisa mengakses CV/dokumen/NIB milik perusahaan B; admin boleh mengunduh sesuai kebijakan; URL langsung file privat tidak tersedia.
- Apply: draft/closed/expired ditolak; active belum lewat deadline diterima; akun nonaktif ditolak; duplikat/parallel unique ditangani; cover letter 500 diterima dan 501 ditolak.
- URL website/portfolio hanya http/https; inactive user yang masih memiliki sesi ditolak dari route terproteksi dan dapat logout.
- Uji rate limit melalui beberapa request terpisah dengan cache store yang production-like.

**Risiko regresi dan mitigasi**

- Path lama berada pada disk/lokasi berbeda dan data lokal mungkin perlu dipindahkan. Jangan mengganti path secara diam-diam; buat prosedur migrasi file yang dapat diulang, validasi jumlah/checksum, dan rencanakan rollback.
- Tes sebelumnya memakai `Storage::fake('local'/'public')`; ubah fixture agar memakai disk konfigurasi yang sama dan tetap mempertahankan tes kontrak unduhan.
- Perubahan sesi/cache memengaruhi login, password reset, flash message, dan Vercel serverless. Verifikasi request berurutan dan database schema.
- Keputusan Spatie dapat mengubah middleware/seed; implementasi RBAC menunggu pilihan.

### Batch B — API v1 dan koleksi Postman

**Gerbang:** Batch A hijau; keputusan RBAC/file storage sudah diterima.

**Perubahan yang direncanakan**

- Tambah `routes/api.php` dan daftarkan di `bootstrap/app.php`; semua route bernama `v1.*` dengan prefix `/api/v1`.
- Tambah Sanctum + migration token baru yang diperlukan; konfigurasi autentikasi stateful untuk frontend first-party dan Bearer untuk Postman. Jangan simpan token di `localStorage`.
- Buat middleware `ForceJsonResponse`, API controllers, Form Requests, API Resources, serta `apiRequest()` di `resources/js/lib/api.js`. Patuhi status response 200/201/204/401/403/404/409/422 dan bentuk pagination `data/links/meta`.
- Terapkan policy/Gate server-side pada create/update/delete/apply/save/download; throttle login API; binding query dan whitelist sort/filter. API publik hanya menampilkan active + belum deadline dan perusahaan verified.
- Tambah `docs/postman/PloyeeHub-API-v1.postman_collection.json` tanpa credential atau token nyata.
- API lamaran menggunakan service storage batch A dan memetakan duplicate ke 409.
- Integrasi Jooble **tidak termasuk** sampai pengguna memilih cakupan; bila disetujui, rencanakan client/service terisolasi, timeout, cache, source label, error handling, dan filter hasil eksternal.

**Tes**

- `ApiTest`: login/token, me/logout, validasi/filter/pagination, status role, listing owner vs non-owner, verified company, apply status/duplikat/file, saved-job toggle, resource serialization.
- Uji 401 tanpa auth, 403 role/policy, 404 objek tak ada, 409 duplicate, 422 invalid payload, 201 create, 204 delete sesuai endpoint.
- Uji CSRF/stateful flow browser tanpa token localStorage; tes Bearer terpisah.

**Risiko:** middleware web/API dan Sanctum stateful dapat berbeda perilaku di Vercel; route API perlu tetap mematuhi middleware CSRF pada stateful request. Migration token dan key cookie harus diuji di Postman/browser.

### Batch C — Halaman publik, Fetch SPA, dan error page

**Gerbang:** API v1 dan batch A hijau.

**Perubahan yang direncanakan**

- Ganti placeholder `HomeController`/home view dengan landing berbasis query, logo lokal, CTA, kategori dan lowongan aktif. Angka/list berasal dari database; tidak menyalin klaim/brand yang tidak terbukti dari screenshot.
- Tambah halaman `/lowongan`, detail `/lowongan/{slug}`, modal lamar multipart, daftar/profil perusahaan terverifikasi, dan Tentang Kami berdasarkan `design/stitch/` + `DESIGN.md`.
- Tambah `resources/js/spa.js`; search/filter/debounce/pagination/saved/apply memakai API terpusat, `history.pushState`/`popstate`; render awal dari server tetap bekerja tanpa JavaScript.
- Semua teks remote di DOM menggunakan `textContent`/helper escape; jangan menyisipkan HTML dari response.
- Kartu perusahaan memakai upload logo atau avatar inisial; buang aksi dari Stitch yang tidak punya fitur/route. Tautan `href="#"` diganti fitur sungguhan atau teks.
- Atur `errors/403`, `404`, `419`, `500` yang ramah dan tidak membocorkan stack/secret.
- Gunakan Vite dan Material Symbols/font lokal; tidak menambah CDN. Optimalkan subset ikon yang benar-benar dipakai bila aman.
- Redirect/alias lama tetap berfungsi untuk `/seeker/jobs` agar fitur existing tidak diputus saat rute publik baru hadir.

**Tes**

- `FilterTest` untuk kombinasi keyword/lokasi/kategori/tipe/sistem/gaji/tanggal/sort/pagination dan state query URL.
- `XssTest` judul/perusahaan/deskripsi sebagai teks; server render dan hasil fetch.
- Feature tests halaman publik: hanya active/unexpired dan verified; detail draft tidak bocor; modal apply hanya untuk user yang memenuhi syarat.
- Tes history/back, error API 0/401/403/404/422/5xx, dan graceful fallback tanpa JS. Ukuran kartu/tombol diuji pada browser pada fase 5.

**Risiko:** perubahan route public bisa berbenturan dengan slug/numeric binding atau route lama; tetapkan route order eksplisit dan tes route binding. Data seed harus tetap fiktif.

### Batch D — Workspace seeker Inertia/Vue dan responsivitas

**Gerbang:** Batch C hijau.

**Perubahan yang direncanakan**

- Tambah `inertiajs/inertia-laravel`, Vue 3, adapter Vue, serta entrypoint Vite terpisah/terintegrasi. Buat `HandleInertiaRequests`, root `resources/views/inertia.blade.php`, dan `resources/js/Pages/*`.
- Terapkan middleware Inertia hanya pada grup `/app/*`; pertahankan Breeze/Blade untuk halaman lain.
- Sediakan `/app`, `/app/lamaran`, `/app/tersimpan`, `/app/profil` sesuai data dan relasi yang ada. Pakai `<Link>` untuk navigasi, riwayat status dari `application_status_histories`, dan endpoint yang telah diuji.
- Pertahankan URL `/seeker/*` lama sebagai alias/redirect kompatibel setelah pengguna dapat berpindah tanpa kehilangan perilaku.
- Perbaiki layout seeker dan responsivitas semua halaman; sticky sidebar desktop dan navigasi mobile sesuai Stitch. Tambah Chart.js hanya untuk grafik yang benar-benar berasal dari query.
- Pastikan profil CV tetap privat dan foto/logo tidak memakai direct URL file privat.

**Tes**

- Feature tests Inertia props, policy data per user, status history, saved toggle, profile updates/uploads.
- Vitest/browser test minimal untuk navigasi, filter, modal, dan field error bila tooling sesuai; jangan menambah tes yang hanya memeriksa markup statis.
- Verifikasi tampilan pada 375, 768, dan 1280 px.

**Risiko:** Breeze Blade dan Inertia berbagi session/CSRF/Vite; root view dan middleware tidak boleh mengubah rendering halaman publik/admin.

### Batch E — CI/CD, performa, dokumentasi, dan kesiapan rilis

**Gerbang:** fitur A–D selesai dan semua tes hijau.

**Perubahan yang direncanakan**

- Tambah `.github/workflows/ci.yml`: checkout, setup PHP/Composer, `composer install`, setup Node, `npm ci`, `npm run build`, `php artisan test`; pertimbangkan job migration portability MySQL/PostgreSQL jika runner/dependensi layanan tersedia.
- Periksa eager loading, query statistik/index dengan `EXPLAIN` di database yang tersedia; optimalkan aset Material Symbols dan ukur bundle sebelum/sesudah.
- `DatabaseSeeder`: pertahankan idempotensi, pastikan data perusahaan fiktif, roles/password environment, status history; fixture file demo harus ada hanya pada testing/local bila diperlukan.
- `.env.example`: dokumentasikan semua variable tanpa nilai secret, termasuk storage S3, DB_SSLMODE/pooler, cache/session, logging, `APP_DEBUG`, dan pilihan Jooble bila disetujui.
- Perbarui `README.md`: versi yang diverifikasi, setup lokal, migration/seed, akun demo melalui environment, uji, environment Vercel/Supabase, konfigurasi Storage, workflow deploy, troubleshooting. Cantumkan URL production hanya setelah deployment benar-benar berhasil.
- Buat `docs/REPORT.md` setelah Tahap 5–6 dengan hasil aktual, perubahan, tes, temuan tersisa, langkah deployment mandiri dan keputusan yang diambil.
- Verifikasi ignore/secrets dari file terlacak (`.env`, `storage/app`, `vendor`, `node_modules`), debug production, dan tombol/tautan tanpa aksi.

**Tes**

- CI menjalankan semua Feature/Unit tests dan build Vite dari install bersih.
- Jalankan migration fresh pada SQLite/MySQL dan PostgreSQL yang tersedia; catat versi, command dan output. Jangan klaim dukungan engine yang tidak sempat diuji.
- Jalankan semua tes minimum di `CLAUDE.md`: auth, RBAC, CRUD, apply, IDOR/BOLA, API, XSS, filter/sort/pagination.
- Manual: register/login/logout/throttle/nonaktif, role-vs-route, alur seeker apply -> recruiter update -> tracker, berkas, viewport 375/768/1280, 403/404/419/500.
- Deploy Supabase/Vercel hanya bila kredensial/environment disediakan pengguna melalui dashboard mereka; laporkan hasil nyata dan masalah tersisa.

**Risiko:** dependency/workflow baru, versi runtime GitHub/Vercel, database pooler, dan akses akun tidak tersedia untuk diuji dari repository saja. Jangan mengisi URL hosting atau menyatakan production-ready tanpa bukti deployment.

## Rencana migration data

- Migration lama tidak diubah.
- Storage disk/env dan validasi saja tidak memerlukan perubahan skema.
- Cache/session database sudah memiliki tabel bawaan pada migration users; verifikasi tabel/driver yang dipakai sebelum mengubah env.
- Sanctum memerlukan tabel token melalui migration baru jika API dipilih.
- Spatie memerlukan migration tabel roles/permissions melalui migration baru jika opsi RBAC (1) dipilih; tambahkan backfill role existing yang idempotent dan batasi perubahan `seeker`/`job_seeker` pada satu mapping yang disepakati.
- Tidak ada migration untuk fitur Jooble kecuali kebutuhan cache/audit secara eksplisit muncul; gunakan cache yang sudah ada bila memenuhi kebijakan.
- Uji migration up/down pada SQLite, MySQL/MariaDB, dan PostgreSQL sejauh environment tersedia. Data/file production tidak pernah dimigrasi oleh tes lokal.

## Risiko lintas batch dan quality gates

| Risiko | Kontrol |
|---|---|
| Memutus behavior dari 49 tes baseline | Jalankan suite penuh setelah tiap batch; tambahkan tes sebelum mengganti kontrak route/storage. |
| File lama tertinggal saat migrasi dari local/public ke S3 | Buat migrator idempotent, dry-run, checksum, jumlah objek, dan prosedur rollback; tidak menjalankan migrasi production tanpa persetujuan. |
| Dual role enum + Spatie berbeda | Satu service transaksi untuk assign role dan tes sinkronisasi; tidak membolehkan input publik mengatur role. |
| Berkas privat bocor sebagai URL publik | Bucket privat, controller authorization, `Content-Disposition: attachment`, tes non-owner, dan audit template/asset URL. |
| PostgreSQL pooler atau SQL tidak portabel | Bind parameter, sort whitelist, tes kedua database, DB_SSLMODE/prepare settings; jangan pakai SQL khusus MySQL. |
| Aset terlalu besar dan tampilan mobile buruk | Ukur output Vite dan tes browser viewport 375/768/1280 px. |
| Dependensi Jooble/credential belum ada | Jangan meminta secret via chat; integrasi optional dan nonaktif sampai environment disetel pengguna. |

## Gerbang pelaksanaan

Implementasi Batch A–E belum dimulai. Pelaksanaan dimulai setelah pengguna menjawab tiga keputusan: Spatie vs enum, storage production, serta cakupan Jooble. Jika keputusan berpengaruh ke desain migration/paket, sesuaikan rencana sebelum mengubah source.
