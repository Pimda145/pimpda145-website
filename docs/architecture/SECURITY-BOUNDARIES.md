# Batas Keamanan (Security Boundaries) — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 02 — Arsitektur Teknis, Database, dan API
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DEVELOPMENT-ROADMAP.md` Tahap 02.
3. `docs/product/PRODUCT-REQUIREMENTS.md`, `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`, `PRIORITIZED-BACKLOG.md` (Tahap 01).
4. `.agents/skills/pimpda145-development/references/` — `feature-spec.md`, `data-model.md`, `SECURITY-PRIVACY.md`, `workflows-and-acceptance.md`, `TEST-STRATEGY.md`.
5. `docs/architecture/SYSTEM-ARCHITECTURE.md` (dokumen pendamping Tahap 02).
6. `RISK-REGISTER.md` (R-001 s.d. R-015) dan `docs/audit/INITIAL-RISK-REVIEW.md` (R-001 s.d. R-019).

Dokumen ini menetapkan **di mana batas keamanan berada dan siapa yang boleh melewatinya** — per halaman, API, record, file, ekspor, dan admin action. Dokumen ini **bukan** kode dan tidak mengubah file lain.

> **Larangan yang dipatuhi dokumen ini:** tidak ada bobot/ambang UKT, biaya, rekening, kuota, nama pejabat, cakupan cabang yang belum disepakati, atau logo/warna resmi yang di-hard-code atau dikarang. Ambang/durasi keamanan yang belum diputuskan (mis. ambang penguncian akun N-006, kebijakan kekuatan password N-008) dirancang sebagai **konfigurasi** tanpa angka yang ditetapkan di sini. RPO/RTO backup dicatat sebagai pertanyaan terbuka **tanpa angka**. Tidak ada keputusan produk baru yang dibuat di sini.

## 1. Prinsip batas keamanan

1. **Deny-by-default.** Tanpa permission, akses ditolak. Tidak ada halaman, API, record, file, atau ekspor yang terbuka secara default (`PERMISSION-MATRIX.md` §1; `SECURITY-PRIVACY.md` §3).
2. **Otorisasi di backend, di setiap permukaan.** Menyembunyikan menu frontend **bukan** keamanan (`AGENTS.md` §4). Setiap halaman, API, unduhan, ekspor, dan tindakan tulis diperiksa di backend — termasuk bila pengguna mengetik URL langsung, mengubah ID di URL, atau memanggil API dari luar UI.
3. **Klasifikasi bukan jabatan.** Klasifikasi keanggotaan (D-004, D-005: 15 klasifikasi) adalah data organisasi. Permission teknis adalah mekanisme perangkat lunak (lihat, tambah, ubah, hapus/arsip, verifikasi, sahkan). Permission teknis **bukan** field jabatan organisasi baru.
4. **Satu klasifikasi aktif per akun.** Setiap akun memiliki satu klasifikasi aktif. Pengecualian per akun (grant/revoke dengan alasan, diaudit) dimungkinkan bila disetujui — dicatat di `account_permissions` (data-model §2).
5. **Least privilege & need-to-know.** Akses diberikan seminimal mungkin untuk tugasnya; data pribadi dan data sangat terbatas hanya untuk pihak yang membutuhkan dan diberi izin khusus (§3).
6. **Pemisahan tugas (separation of duties).** Pengirim tidak menyetujui datanya sendiri; penguji ≠ penanggung jawab ≠ pejabat pengesah pada satu hasil UKT yang sama (default sementara, menunggu N-003); bukti pembayaran **bukan** verifikasi pembayaran.
7. **Defense in depth.** Satu kontrol yang gagal tidak boleh membuka akses: middleware + Form Request + Policy/Gate + record scope di query + validasi di Service + constraint database + audit log saling melapisi.
8. **Auditability.** Tindakan sensitif dicatat (siapa, apa, kapan, pada record mana, alasan) — §6. Log tidak pernah berisi password, token, atau data pribadi lengkap.

## 2. Authorization boundary

Mekanisme Laravel yang dipakai: **middleware** (`auth`, status akun, `throttle`, CSRF) → **Form Request** (`authorize()` + `rules`) → **Policy/Gate** (per model dan per aksi) → **record scope** di query Eloquent → **cek ulang di Service** sebelum transaksi yang mengubah state penting → **constraint database** (unique/FK). Nama permission key final mengikuti usulan `PERMISSION-MATRIX.md` §5 dan ditetapkan final pada Tahap 02/04 (kontrak API/permission); daftar di bawah memakai kunci usulan tersebut.

### 2.1 Per halaman (web routes)

Setiap halaman di `SITEMAP.md` memiliki gerbang backend. "Menu tidak tampil" **tidak** dihitung sebagai kontrol — kontrolnya adalah penolakan server saat URL diakses langsung.

| Area / halaman | Gerbang backend | Bila ditolak |
|---|---|---|
| Publik P-01 s.d. P-07 (beranda, profil, sejarah, kegiatan, galeri, direktori cabang, kontak) | Tanpa login; hanya konten berstatus `terbit` + field cabang bertanda `public_visibility`. Draft/terjadwal/kedaluwarsa/arsip **tidak** tampil dan **tidak** dapat diakses via URL tebakan. | 404 (konten tidak ditemukan — jangan membocorkan keberadaan draft) |
| Publik P-08 Login, P-09 Lupa Password, S-02 Reset Password | Tanpa login; rate limit (throttle) login/reset; pesan error generik (tidak membocorkan keberadaan akun) — REQ-AUTH-01 | Pesan generik + hitung percobaan gagal |
| Publik P-10 Verifikasi Sertifikat | **Belum diaktifkan** — rekomendasi menunggu persetujuan (U-017). Bila kelak diaktifkan: hanya metadata minimum via token acak opaque; tanpa data pribadi lengkap. | — (endpoint belum ada) |
| Portal M-01 s.d. M-13 (dashboard, materi, kegiatan, prestasi, sertifikat, UKT, profil, notifikasi) | `auth` + status akun aktif + permission per modul. Materi hanya sesuai tingkatan/audience (`material.view`). UKT ujian (M-10) hanya untuk peserta terkonfirmasi pada jadwal yang dibuka. | 403 (S-03) bila login tetapi tidak berizin; redirect login bila belum login / sesi kedaluwarsa |
| Portal Kader K-01 s.d. K-10 | `auth` + klasifikasi Kader/Pendekar (atau permission `branch.*` / `journal.submit`) + **record scope cabang** (default sementara: cabang tanggung jawab — U-004, §2.4). | 403 |
| Portal Pendekar PD-01, PD-02 | `auth` + klasifikasi Pendekar + permission pembinaan/evaluasi. | 403 |
| Portal Pendekar PD-03 (penilaian UKT) | `auth` + permission fungsional per event (`ukt.score.practical` / `ukt.score.essay` / `ukt.review` / `ukt.approve`) — **bukan** otomatis dari klasifikasi Pendekar. | 403 |
| Panel Admin A-01 s.d. A-27 | `auth` + Gate `admin.access` + permission per aksi (mis. `member.create`, `ukt.create`, `payment.verify`, `report.export`, `audit.view`, `backup.manage`). A-24 Bantuan dan S-05 Tiket adalah rekomendasi — belum diaktifkan tanpa persetujuan scope. | 403 (S-03); akses audit log (A-26) dan backup (A-27) hanya untuk Admin berwenang |
| S-01 Ganti Password | `auth` + status akun aktif (termasuk akun dengan password sementara — justru wajib lewat sini saat login pertama, F-02). | Redirect login / 403 |
| S-06 Kebijakan Privasi | Publik (dokumen) — **isi menunggu dokumen kebijakan U-020**; sampai ada, tampilkan status menunggu, bukan karangan. | — |

**Aturan tambahan halaman:**
- Akun berstatus menunggu aktivasi / ditangguhkan / nonaktif / terkunci **tidak dapat memakai halaman terlindungi — termasuk sesi aktif yang masih berlaku** (TEST-STRATEGY §4). Middleware status akun memeriksa status pada setiap request, bukan hanya saat login.
- Dashboard Admin (A-01) dan dashboard anggota (M-01) dipisah tegas. Akun Admin yang juga anggota mengakses portal anggota sesuai klasifikasinya secara terpisah, bukan dalam satu layar campuran (Sitemap §9).
- Halaman 403 (S-03) dan 404 (S-04) tidak membocorkan apakah record ada, apakah pengguna kurang permission, atau struktur internal.

### 2.2 Per API (API JSON internal)

Rilis awal memakai **API JSON internal** (dipakai oleh Blade/fetch dari aplikasi sendiri, memakai sesi + CSRF yang sama) — bukan API publik. Tidak ada API publik tanpa autentikasi, tidak ada API key publik, dan tidak ada token bearer untuk pihak ketiga pada rilis awal.

| Permukaan API | Gerbang backend |
|---|---|
| Semua endpoint API internal | `auth` (sesi) + status akun aktif + Policy/Gate per endpoint — sama ketatnya dengan halaman web. Tidak ada endpoint yang mengandalkan "hanya dipanggil dari UI". |
| Autosave jawaban ujian (F-12) | Peserta terkonfirmasi + sesi ujian dibuka + attempt masih tersedia + jawaban milik attempt miliknya sendiri. Autosave tidak mengubah status attempt menjadi "diserahkan"; submit final terpisah dan idempotent. |
| Pencarian/filter (anggota, cabang, materi, soal) | Hasil pencarian di-scope oleh permission pengguna. **Pencarian NBDTS tidak boleh membocorkan data anggota** kepada yang tidak berwenang (`SECURITY-PRIVACY.md` §4) — pencarian oleh pengguna tanpa `member.view` hanya mengembalikan hasil miliknya sendiri (atau kosong). |
| Endpoint penulisan (semua POST/PUT/PATCH/DELETE) | Form Request (validasi + `authorize()`) **dan** Policy/Gate **dan** cek ulang di Service. Validasi frontend hanya UX. |
| Endpoint yang mengubah state penting (verifikasi pembayaran, review, pengesahan, perubahan tingkatan, perubahan permission) | Permission khusus + alasan wajib (bila berlaku) + transaksi (§9 SYSTEM-ARCHITECTURE.md) + audit log (§6). |
| Ekspor (A-22) | Permission `report.export` (+ `report.export.sensitive` untuk kolom sensitif) + filter yang sama dengan tampilan + allowlist kolom + audit log (§2.5). Ekspor besar lewat Job/queue. |
| Job/queue | Job mengulang otorisasi/validasi di dalam Job; Job tidak mempercayai parameter yang dikirim dari controller tanpa memeriksa ulang permission penerima/aktor. |

**Format respons (kontrak rinci di `API-CONTRACTS.md`, Tahap 02):** error validasi mengembalikan field yang gagal + pesan Bahasa Indonesia tanpa detail internal; error otorisasi mengembalikan 403 generik; error server mengembalikan pesan generik (detail hanya di log server). Tidak ada stack trace, query SQL, atau nama file internal yang dikirim ke klien.

### 2.3 Per record — anti-IDOR

IDOR adalah risiko tertinggi kedua setelah scope cabang (R-003). Aturannya:

1. **Mengubah ID di URL tidak boleh memberi akses ke record lain.** Setiap akses record (`/materi/{id}`, `/cabang/{id}`, `/ukt/{id}`, `/admin/anggota/{id}`, unduhan file, dsb.) memeriksa: (a) record ada dan berstatus yang mengizinkan akses, (b) pengguna memiliki permission atas **jenis** aksi itu, **dan** (c) pengguna berada dalam **cakupan record** itu (pemilik, pengelola cabang terkait, reviewer yang ditunjuk, atau Admin berwenang).
2. **Query memakai scope, bukan filter di Blade.** Contoh pola (konseptual, bukan kode): daftar prestasi hanya memuat `where member_id = pengguna` untuk anggota biasa; daftar roster cabang hanya memuat cabang dalam cakupan pengguna; daftar hasil UKT sebelum publikasi hanya untuk peran fungsional yang ditunjuk + Admin berwenang.
3. **Kepemilikan (ownership) diperiksa di Policy, bukan di controller ad-hoc.** `achievement.update` memeriksa `achievement.member_id == pengguna` **atau** Admin dengan permission; `certificate.verify` memeriksa reviewer ≠ pengirim.
4. **ID tidak boleh ditebak untuk file.** File privat memakai kunci storage acak (bukan ID berurutan atau nama file asli) — §4.
5. **Tes negatif wajib** (TEST-STRATEGY §4–§5): Siswa memanggil URL aksi cabang langsung → ditolak; anggota mengunduh dokumen anggota lain → ditolak; anggota mengubah NBDTS/nilai final/status pembayaran/tingkat resmi sendiri → ditolak; pengguna melihat hasil ujian peserta lain sebelum publikasi → ditolak.

### 2.4 Per record — cakupan cabang (U-004, default sementara yang aman)

Keputusan ini adalah yang paling sensitif dalam dokumen ini, karena D-009 memberi **akses modul** cabang kepada semua Kader/Pendekar sementara cakupan **record** belum diputuskan.

| Pertanyaan | Default sementara (berlaku sampai U-004 diputuskan) | Yang **dilarang** |
|---|---|---|
| Modul pengelolaan cabang (K-01 s.d. K-07) | Semua Kader dan Pendekar dapat membuka modul (D-009 — tidak dipersempit). | Mempersempit akses modul diam-diam menjadi "hanya cabang yang dibuat sendiri" atau "hanya Kader/Pendekar tertentu". |
| Melihat/mengedit profil cabang, roster, jadwal, absensi, evaluasi | Hanya cabang yang menjadi **tanggung jawabnya** (penunjukan penanggung jawab cabang tercatat). Cabang di luar tanggung jawabnya: tidak dapat mengedit; melihat hanya bila diberi akses eksplisit (dan dicatat). Terkait N-002 — default: tidak boleh mengedit cabang di luar tanggung jawab. | Mengizinkan edit/roster/evaluasi semua cabang tanpa penunjukan, dengan alasan "D-009 memberi akses modul". Akses modul ≠ akses semua record. |
| Data pribadi anggota cabang (alamat, tanggal lahir, nomor HP, kontak darurat) | Hanya seperlunya untuk tugas pengelolaan cabang terkait, dan hanya untuk anggota cabang tanggung jawabnya (klasifikasi Pribadi, §3). | Menampilkan daftar anggota lengkap + data pribadi semua cabang kepada semua Kader/Pendekar. |
| Evaluasi sensitif | Hanya penilai, pengelola cabang terkait, Admin, dan Pendekar dengan permission `branch.evaluation.view.sensitive`. | Menampilkan evaluasi sensitif kepada anggota lain atau Kader/Pendekar di luar cabang terkait. |
| Siswa melihat daftar anggota | **Tidak.** Siswa hanya melihat profil sendiri (N-001 default sementara). | Direktori anggota internal untuk Siswa sebelum N-001 diputuskan. |
| Data Pembinaan (PD-01, PD-02) | Pendekar + Admin, sesuai akses (cabang/periode yang menjadi tanggung jawabnya atau yang ditunjuk). | Laporan perkembangan semua cabang + semua anggota tanpa batas cakupan. |

**Keputusan final U-004 wajib sebelum produksi (Tahap 06).** Bila pemilik proyek memilih opsi yang lebih longgar (mis. semua cabang dengan pembatasan kolom — OPEN-DECISIONS U-004 opsi B), perubahan itu dicatat sebagai keputusan baru di `PROJECT_DECISIONS.md` mengikuti prosedur §D, dengan alasan yang didokumentasikan, dan kontrol (audit ketat + pembatasan kolom) diterapkan bersamaan. Sampai saat itu, default sementara di atas yang berlaku. Implementasi record scope memakai relasi penanggung jawab cabang (tabel/relasi penunjukan — dirinci di `ERD.md`/`DATABASE-DICTIONARY.md`), agar perubahan kebijakan U-004 dapat diterapkan tanpa perubahan skema.

### 2.5 Per ekspor & laporan

- Ekspor (CSV/XLSX/PDF, A-22) memakai **filter yang sama dengan tampilan** dan **permission yang sama dengan tampilan** (F-15; workflows §10). Pengguna tidak dapat mengekspor data yang tidak dapat ia lihat di layar.
- **Allowlist kolom** per permission: kolom sensitif (alamat, tanggal lahir, nomor HP, kontak darurat, bukti pembayaran, nilai sebelum publikasi) hanya disertakan bila pengguna memiliki `report.export.sensitive`; bila tidak, kolom itu dikecualikan — bukan di-mask sebagian lalu dibocorkan lewat kolom lain.
- **Ekspor dataset sensitif diaudit** (§6): siapa, kapan, filter apa, format apa, berapa baris.
- Ekspor besar memakai pagination/queue; ekspor tidak boleh membebani database produksi sampai timeout (REQ-REPORT-02).
- Import anggota (A-05) adalah rekomendasi (B-01): bila diaktifkan, memakai preview + validasi + laporan kesalahan, dan tidak pernah mengimpor password plaintext atau data pribadi tanpa pemeriksaan duplikasi (R-009).

### 2.6 Per admin action

Admin **bukan** pengguna yang kebal otorisasi. Setiap admin action memakai permission khusus + audit:

| Admin action | Permission | Batas tambahan |
|---|---|---|
| Buat akun + alokasi NBDTS (A-03) | `member.create` | NBDTS otomatis; deteksi duplikasi; transaksi (§9 SYSTEM-ARCHITECTURE.md) |
| Edit/arsip/suspend/aktifkan akun (A-04) | `member.edit` / `member.archive` / `member.suspend` | NBDTS tidak pernah berubah; perubahan status & klasifikasi diaudit; Admin tidak melihat password |
| Reset password anggota (F-03b) | `member.reset-password` (permission khusus — bukan bagian dari `member.edit` umum) | Menerbitkan password sementara/token reset + alasan; password lama tidak pernah ditampilkan (D-016); anggota wajib ganti password saat login pertama |
| Kelola klasifikasi + permission (A-06) | `permission.manage` | Preview *effective permission* sebelum disimpan; alasan wajib; diaudit; **cegah penguncian seluruh akun Admin tanpa jalur pemulihan** (PERMISSION-MATRIX §3.10 catatan 17) — sistem menolak perubahan yang menghapus akses Admin terakhir tanpa Admin lain yang tersisa |
| Kelola semua cabang, arsip cabang, visibilitas publik (A-07) | `branch.*` (Admin) | Arsip tidak menghapus histori anggota; visibilitas publik hanya untuk field yang disetujui publik |
| Review prestasi/sertifikat (A-12, A-13) | `achievement.review` / `certificate.verify` / `certificate.issue` | Reviewer ≠ pengirim; alasan wajib untuk perlu perbaikan/ditolak; jejak review tidak dihapus |
| Buat/publikasikan event UKT (A-14, A-15) | `ukt.create` / `ukt.publish` | Delegasi ke Kader/Pendekar **belum aktif** (U-005 — rancangan awal hanya Admin); perubahan event setelah dimulai berversi/diaudit |
| Verifikasi pembayaran (A-16) | `payment.verify` | Memeriksa transaksi aktual; bukti unggah ≠ terverifikasi; reviewer + waktu + referensi tercatat |
| Kelola bank soal, sesi ujian, nilai esai (A-17, A-18) | `ukt.*` sesuai tugas | Soal yang sudah dipakai attempt tidak diubah diam-diam (snapshot); esai hanya oleh reviewer berizin |
| Review nilai & pengesahan (A-19, A-20) | `ukt.review` / `ukt.approve` | Pemisahan tugas (§2.4/§1.6); pengesahan memicu perubahan tingkatan transaksional; koreksi setelah pengesahan butuh izin khusus + alasan |
| Lihat audit log (A-26) | `audit.view` | Hanya Admin berwenang; akses audit log dibatasi dan dicatat bila diperlukan |
| Backup/restore (A-27) | `backup.manage` | Hanya Admin berwenang; restore hanya di lingkungan yang disetujui + backup sebelum restore; hasil restore dicatat (§7) |
| Ubah pengaturan organisasi / informasi pembayaran resmi (A-25) | `settings.manage` | Nilai pembayaran resmi hanya diisi setelah U-009 diputuskan; secret tidak boleh dimasukkan lewat pengaturan (hanya lewat `.env`) |
| Melihat password anggota lain | **Tidak ada permission untuk ini — dilarang untuk semua peran, termasuk Admin** (D-016) | — |

## 3. Klasifikasi data & siapa boleh mengakses

Sumber: `SECURITY-PRIVACY.md` §1; `PRODUCT-REQUIREMENTS.md` §4; `PERMISSION-MATRIX.md` §4.

| Kategori | Contoh data | Yang boleh mengakses | Yang dilarang |
|---|---|---|---|
| **Publik** | Profil organisasi, visi/misi, sejarah (dari data resmi), kegiatan terbit, galeri disetujui, direktori cabang (bila disetujui tampil publik), statistik agregat (jumlah cabang/anggota tanpa data pribadi) | Semua pengunjung, tanpa login | Menampilkan data anggota, materi internal, atau konten draft/arsip sebagai "publik". Statistik publik tidak boleh memungkinkan identifikasi individu (tidak ada rincian per orang). |
| **Internal** | Materi internal, laporan umum cabang, agenda internal, jurnal yang disetujui (sesuai audience), pengumuman internal | Anggota sesuai tingkatan/audience + Admin. Materi dibatasi per tingkatan/audience (`material.view`). | Mengakses materi di luar tingkatan/audience lewat URL tebakan; menampilkan konten internal di area publik. |
| **Pribadi** | Alamat, tempat/tanggal lahir, nomor HP, data sekolah/pendidikan, kontak darurat, foto profil, email | Anggota terkait (profil sendiri) + Admin + pengelola cabang terkait **seperlunya** (mengikuti U-004). | Menampilkan data pribadi di daftar publik, direktori publik, statistik, ekspor tanpa izin, atau log. Pencarian NBDTS tidak membocorkan data ini. |
| **Sangat terbatas** | Dokumen identitas, bukti pembayaran, catatan evaluasi khusus, jawaban/hasil ujian sebelum publikasi, file bukti prestasi/sertifikat privat, dokumen jurnal privat/hak cipta, catatan pembinaan sensitif | Hanya pihak yang membutuhkan dan diberi izin khusus: pemilik, reviewer yang ditunjuk, petugas verifikasi pembayaran, penguji/penanggung jawab/pejabat pengesah (untuk hasil yang menjadi tugasnya), Admin berwenang. | Mengakses lewat URL publik yang mudah ditebak; mengunduh tanpa otorisasi; menampilkan di laporan/ekspor umum; menyalin ke audit log atau log error. |
| **Rahasia sistem** | Password hash, reset token (hash token), API key, secret, kredensial database, kunci enkripsi/backup | **Tidak ditampilkan kepada siapa pun** melalui UI/API/log/ekspor. Akses operasional sangat terbatas (pemegang environment produksi — mengikuti U-015). | Menyimpan di repo, log, laporan, export, atau pengaturan yang dapat dibaca lewat UI (`system_settings` tidak boleh menyimpan secret — data-model §7). |

**Aturan lintas kategori:**
- **Minimisasi data:** kumpulkan hanya data yang diperlukan organisasi (feature-spec §3). Field tambahan ditandai opsional sampai disepakati (U-019). Data wali/persetujuan orang tua menunggu U-016 (§8).
- **Kolom sensitif di UI:** field Pribadi/Sangat terbatas tidak ditampilkan penuh bila tidak diperlukan untuk tugas itu (mis. daftar anggota hanya menampilkan NBDTS/nama/tingkatan/cabang/status — bukan alamat/nomor HP — kecuali pengguna berwenang membuka detail).
- **Error log & audit log** tidak boleh mengekspos password, token, data pribadi lengkap, atau bukti transaksi (§6).
- **Data di bawah umur** mendapat perlindungan tambahan — §8 (U-016).

## 4. File storage: publik vs privat

### 4.1 Pembagian disk

| Disk | Isi | Lokasi (Laravel) | Akses |
|---|---|---|---|
| **Public** | Aset publik yang disetujui: foto/video galeri publik, poster kegiatan terbit, foto profil organisasi, aset placeholder netral (bukan logo resmi — U-001). Foto dioptimalkan + alt text. | `public` disk (dapat diakses web server secara langsung) | URL publik langsung. Hanya file yang **sengaja** dipublikasikan yang boleh ada di sini. |
| **Private** | Dokumen anggota, foto profil anggota, bukti pembayaran, file bukti prestasi, file sertifikat, dokumen jurnal privat, lampiran materi internal, dokumen syarat UKT, bukti ujian praktik (bila ada). | `storage/app/private` — **di luar web root** (`SECURITY-PRIVACY.md` §5; `AGENTS.md` §6). Bukan `public/`. | **Tidak ada** URL publik langsung. Akses hanya lewat endpoint terotorisasi (§4.2). |

**Tidak ada file privat yang boleh disimpan di disk public, dan tidak ada file yang dipindahkan dari private ke public tanpa keputusan publikasi yang eksplisit + otorisasi.**

### 4.2 Akses file privat — endpoint terotorisasi + signed URL singkat

1. **Endpoint terotorisasi (utama):** unduhan file privat melewati route Laravel yang memeriksa `auth` + Policy/Gate + record scope (§2.3) **sebelum** file dibaca dari disk. Controller memeriksa izin, lalu mengembalikan file lewat respons streaming Laravel (bukan redirect ke path file). Contoh yang dilindungi: bukti pembayaran (pemilik + petugas `payment.verify` + Admin), sertifikat (pemilik + verifier + Admin), lampiran materi internal (anggota sesuai audience), dokumen evaluasi (pihak berwenang saja).
2. **Signed URL singkat (opsional, bila dibutuhkan):** bila suatu alur membutuhkan tautan unduhan langsung (mis. pratinjau file besar), gunakan **Laravel temporary signed URL** dengan masa berlaku singkat dan satu tujuan file — **bukan** URL permanen yang dapat ditebak. Signed URL tetap memuat pemeriksaan: URL diterbitkan hanya setelah otorisasi, kedaluwarsa singkat (konfigurasi — nilai konkret ditetapkan di Tahap 04, bukan kebijakan produk), dan tidak dapat dipakai untuk file lain. Tidak ada signed URL permanen untuk file privat.
3. **Kunci storage acak:** file disimpan dengan kunci/nama acak (bukan ID berurutan, bukan nama file upload asli). Nama file asli disimpan sebagai metadata (untuk nama unduhan) — **bukan** sebagai path tepercaya. Metadata file (uploader, kunci storage, MIME hasil validasi, ukuran, checksum, visibility, timestamp) dicatat di tabel terkait / `file_assets` (data-model §4, §7).
4. **Tidak ada directory listing** pada storage privat; tidak ada symlink dari `public/` ke storage privat.

### 4.3 Validasi upload — jangan percaya MIME browser

| Kontrol | Aturan |
|---|---|
| Jenis file | Allowlist ekstensi + jenis yang diizinkan **per jenis upload** (mis. bukti pembayaran: gambar/PDF; sertifikat: PDF/gambar; materi: PDF/video/gambar). Daftar allowlist ditetapkan di Tahap 04 per jenis file; dokumen ini tidak menetapkan daftar final. |
| MIME | **Jangan percaya MIME dari browser saja** (`AGENTS.md` §6; feature-spec §11). Periksa MIME/isi file di server (deteksi tipe dari isi file), dan tolak bila isi tidak cocok dengan jenis yang dinyatakan. |
| Ukuran | Batas ukuran per jenis upload (konfigurasi; nilai ditetapkan Tahap 04). File terlalu besar ditolak sebelum disimpan. |
| Isi file | Validasi isi (mis. file gambar benar-benar gambar; PDF benar-benar PDF); tolak file yang berisi executable/script/arsip berbahaya. Scanning/inspection file bila tersedia di hosting (U-015) — bila tidak tersedia, hal itu dicatat sebagai keterbatasan, bukan diabaikan diam-diam. |
| Nama file | Buat nama file aman (sanitasi + kunci acak); jangan memakai nama upload sebagai path; cegah path traversal (`../`, karakter khusus). |
| Metadata | Sanitasi metadata file bila sesuai (mis. EXIF foto publik — `SECURITY-PRIVACY.md` §5); foto publik dioptimalkan. |
| Penyimpanan | File privat langsung ke disk private; jangan pernah menulis file upload ke `public/` lalu "memindahkan nanti". |
| Kuota & duplikasi | Batas jumlah/ukuran total per pengguna bila diperlukan (konfigurasi); deteksi duplikasi memakai checksum bila tersedia. |

**Penerimaan (workflows §11):** upload menolak file terlarang/terlalu besar; file privat tidak dapat dibuka lewat URL publik; unduhan dokumen anggota lain tanpa izin ditolak.

## 5. Autentikasi, sesi & serangan umum

### 5.1 Password & reset

| Kontrol | Aturan |
|---|---|
| Hash | Algoritma **adaptive hashing** via Laravel (`Hash` — bcrypt/Argon2 sesuai konfigurasi framework). Jangan membuat algoritma sendiri. Jangan menyimpan atau menampilkan plaintext (`SECURITY-PRIVACY.md` §2; D-016). |
| Kebijakan kekuatan password | **Menunggu keputusan (N-008)** — panjang minimum + kompleksitas adalah konfigurasi, bukan angka di dokumen ini. Sampai diputuskan, validasi memakai konfigurasi default framework yang wajar dan dicatat sebagai konfigurasi (bukan kebijakan organisasi final). |
| Password sementara | Wajib diganti saat login pertama (REQ-AUTH-04, F-02). Password sementara tidak boleh dikirim lewat kanal tidak aman dan tidak boleh dicatat di log (N-007). |
| Reset mandiri | Token acak, **satu kali pakai**, kedaluwarsa, disimpan dalam bentuk aman (hash token, bukan plaintext) — `SECURITY-PRIVACY.md` §2. Setelah berhasil: hash baru disimpan, token diinvalidasi, **sesi lama diinvalidasi** (F-03a). Token dipakai/kedaluwarsa → minta reset baru. |
| Reset oleh Admin | Hanya memicu reset (menerbitkan password sementara/token reset + alasan, diaudit). **Admin tidak pernah melihat password lama maupun baru anggota** (D-016; F-03b). |
| Kontak pemulihan | Hanya dapat digunakan setelah **terverifikasi** (REQ-AUTH-07). Kontak yang belum terverifikasi → arahkan ke Admin. |

### 5.2 Sesi, CSRF, fixation, brute force

| Serangan / kontrol | Mitigasi |
|---|---|
| **Session fixation** | Rotasi (regenerasi) session ID setelah login dan pada perubahan privilege (login, ganti password, reset berhasil). Jangan menerima session ID yang diberikan klien. |
| **Pembajakan sesi** | Cookie sesi `Secure` (HTTPS wajib di production), `HttpOnly` (tidak dapat dibaca JavaScript), `SameSite` sesuai arsitektur. Invalidasi sesi saat logout dan saat reset password. Sesi akun yang disuspend/dinonaktifkan/dikunci tidak berlaku lagi (§2.1). |
| **CSRF** | Perlindungan CSRF Laravel untuk semua form berbasis cookie (web routes + API JSON internal berbasis sesi). Tidak ada aksi tulis (POST/PUT/PATCH/DELETE) tanpa token CSRF yang valid. |
| **Brute force / credential stuffing** | Rate limit login dan reset per akun/IP (middleware `throttle`); pesan error generik (tidak membocorkan keberadaan akun — REQ-AUTH-01); penguncian akun setelah ambang gagal. **Ambang, durasi kunci, dan pemulihan (otomatis vs Admin) menunggu N-006** — nilai adalah konfigurasi, tidak ditetapkan di sini. Login gagal/berhasil dan penguncian diaudit (tanpa password). |
| **SQL injection** | Parameterized query / ORM Eloquent; **dilarang** merangkai SQL mentah dari input pengguna. Validasi + binding parameter untuk setiap query dinamis (filter/sort/pencarian). |
| **XSS** | Escape output sesuai konteks (Blade escaping default; jangan memakai output mentah `{!! !!}` untuk data pengguna tanpa sanitasi yang terbukti). Validasi input di server; validasi frontend hanya UX. Konten yang diunggah (nama file, deskripsi, komentar) diperlakukan sebagai data — bukan HTML. |
| **IDOR / akses record tanpa izin** | §2.3 — Policy + record scope + tes negatif. |
| **Upload berbahaya** | §4.3 — allowlist, validasi isi, kunci acak, disk private. |
| **Enumerasi akun** | Pesan error login/reset generik; pencarian NBDTS tidak membocorkan data; halaman 403/404 tidak membocorkan keberadaan record; rate limit pencarian sensitif. |
| **Ujian — klaim anti-kecurangan** | **Jangan mengklaim ujian bebas kecurangan.** Kontrol yang diterapkan didokumentasikan apa adanya (feature-spec §13; `SECURITY-PRIVACY.md` §6): hanya peserta terkonfirmasi, jadwal diperiksa backend, snapshot soal, durasi + attempt limit diperiksa backend, autosave + submit idempotent, akses + submit diaudit. Kontrol tambahan (mis. pengawasan) adalah keputusan organisasi, bukan klaim sistem. |

### 5.3 Zona waktu ujian (R-007)

Simpan timestamp konsisten (UTC di database); tampilkan Asia/Jakarta untuk jadwal ujian, jadwal, dan tenggat. Batas waktu ujian (buka/tutup, durasi, submit saat waktu habis) diperiksa **di backend** memakai waktu server yang konsisten — bukan waktu jam klien. Uji batas waktu termasuk pergantian hari dan batas attempt (TEST-STRATEGY §5).

## 6. Audit log

### 6.1 Peristiwa yang wajib diaudit

Sumber: `AGENTS.md` §6; `PRODUCT-REQUIREMENTS.md` §7; `SECURITY-PRIVACY.md` §7; `USER-FLOWS.md` (bagian Audit tiap flow); data-model §7 (`audit_logs`).

| Kategori | Peristiwa (aktor, target, waktu, alasan bila ada) |
|---|---|
| NBDTS & akun | Pembuatan akun + NBDTS yang dialokasikan + pembuat (F-04); aktivasi akun; perubahan status akun (suspend/arsip/aktifkan/lock/unlock); reset password oleh Admin; penggantian password pertama |
| Tingkatan | Perubahan tingkatan (hanya via pengesahan UKT — F-14/F-05c); koreksi setelah pengesahan (izin khusus + alasan; jejak awal tetap ada) |
| Izin | Grant/revoke permission (per klasifikasi maupun per akun), perubahan `level_permissions`/`account_permissions`, siapa mengubah + alasan (A-06) |
| Cabang | Pembuatan/pengubahan/pengarsipan cabang; perpindahan afiliasi (anggota, cabang lama/baru, pencatat, tanggal — F-06); penunjukan penanggung jawab cabang |
| Pembayaran | Setiap unggahan bukti; setiap keputusan verifikasi/penolakan pembayaran (reviewer, waktu, referensi transaksi terverifikasi, alasan) (F-11) |
| Nilai & ujian | Input nilai praktik; penilaian esai; akses ujian dan submit (F-12/F-13); perubahan nilai (termasuk koreksi) |
| Pengesahan UKT | Setiap tahap: penguji → penanggung jawab → pejabat pengesah (waktu + alasan + identitas peran) (F-14) |
| Prestasi & sertifikat | Pengajuan prestasi; setiap keputusan review (disetujui/perlu perbaikan/ditolak + alasan + reviewer); verifikasi/penerbitan/pencabutan sertifikat (F-07/F-08) |
| Ekspor | Setiap ekspor dataset sensitif (siapa, kapan, filter, format, jumlah baris) (F-15) |
| Login & keamanan | Login berhasil/gagal (tanpa password), penguncian akun, reset token diterbitkan/dipakai |
| Operasi | Backup/restore (waktu, versi, hasil); perubahan pengaturan sensitif (A-25); perubahan konten yang ditarik dari publikasi |

### 6.2 Aturan isi & akses audit log

- Simpan **before/after yang aman dan minimal** (mis. status lama → baru, level lama → baru); **jangan** menyalin seluruh dokumen rahasia, password, token, data pribadi lengkap, atau bukti transaksi ke audit log (`SECURITY-PRIVACY.md` §7).
- Audit log **tidak boleh diubah atau dihapus** oleh pengguna biasa — termasuk Admin yang menjadi subjek audit. Koreksi dilakukan lewat entri audit baru, bukan dengan mengubah entri lama (pola yang sama dengan koreksi hasil UKT setelah pengesahan).
- Akses audit log (A-26) dibatasi untuk Admin berwenang (`audit.view`); akses administratif ke audit log dicatat bila diperlukan (PERMISSION-MATRIX §3.10 catatan 18).
- Audit log memakai IP/user-agent bila diperlukan, dengan tetap memperhatikan minimisasi data.
- Retensi audit log mengikuti kebijakan retensi (U-020) — sampai kebijakan ada, audit log **tidak dihapus**.

## 7. Secret, environment & backup/restore

### 7.1 Secret — hanya di `.env`

- Secret (kredensial database, `APP_KEY`, kredensial layanan eksternal bila kelak ada, kunci backup) **hanya** di environment (`.env` / secret manager) — **tidak pernah** di repo, log, laporan, export, atau `system_settings` yang dapat dibaca lewat UI (`SECURITY-PRIVACY.md` §8; `AGENTS.md` §6).
- Sediakan `.env.example` **tanpa kredensial nyata**. Secret produksi tidak ada di source control (workflows §11).
- Rotasi secret mengikuti prosedur operasional (Tahap 11); perubahan `APP_KEY` produksi berdampak pada sesi/token terenkripsi dan harus direncanakan — bukan dilakukan diam-diam.
- Log di semua environment tidak boleh mengekspos password, token, data pribadi lengkap, atau bukti transaksi. Log yang mengandung secret karena kesalahan harus dibersihkan dan kejadiannya dicatat.

### 7.2 Backup & restore — RPO/RTO sebagai pertanyaan terbuka

| Elemen | Rancangan |
|---|---|
| Cakupan backup | Database MySQL **dan** file privat (`storage/app/private`) — keduanya harus dicadangkan bersamaan agar konsisten (restore database tanpa file privat menghasilkan record yang menunjuk file yang hilang). File publik dapat dicadangkan/dibangun ulang dari sumbernya, tetapi tetap dicakup bila memungkinkan. |
| Enkripsi & lokasi | Backup database dan file penting **terenkripsi** sesuai kemampuan layanan (hosting menunggu U-015). Lokasi backup produksi (di server yang sama vs terpisah) menunggu U-015. |
| Pencatatan | Catat waktu backup, versi, retensi, verifikasi, dan hasil restore (`SECURITY-PRIVACY.md` §8). |
| Uji restore | **Restore diuji berkala di lingkungan terisolasi** (bukan di produksi) dan hasilnya dicatat (R-014). Backup yang belum pernah diuji restore-nya dianggap belum terbukti. |
| Migration produksi | Disertai backup, review, dan rencana rollback/forward-fix (R-010). Jangan mengandalkan rollback destruktif pada data produksi. |
| **RPO / RTO** | **Pertanyaan terbuka — TIDAK ADA ANGKA yang ditetapkan di sini.** RPO (berapa banyak data yang boleh hilang) dan RTO (berapa lama pemulihan boleh berlangsung) harus diputuskan bersama pemilik proyek (U-015) dengan mempertimbangkan biaya hosting dan kebutuhan operasional. Dokumen ini sengaja tidak mengarang target (mis. "RPO 1 jam" atau "RTO 4 jam") karena angka tersebut menentukan biaya dan arsitektur backup. Backup otomatis + uji pemulihan berkala (otomatisasi) adalah backlog B-05; rilis awal memakai backup/restore oleh Admin berwenang (REQ-OPS-03, A-27) yang teruji. |

### 7.3 Go-live minimum (pengingat — `SECURITY-PRIVACY.md` §9)

Tidak boleh go-live sebelum: seluruh route/API privat memiliki otorisasi server-side; password/reset/session diuji; file privat diuji tidak dapat diakses publik; log bebas secret; backup dan restore telah dibuktikan; konfigurasi HTTPS dan secret produksi aman; UAT disetujui; **kebijakan privasi, retensi, dan kontak bantuan ditetapkan pemilik proyek (U-020)**.

## 8. Threat model ringkas (STRIDE-lite per aset utama)

Threat model ini adalah **ringkasan rancangan** (bukan hasil penetration test — belum ada aplikasi). Setiap aset dinilai terhadap STRIDE (Spoofing, Tampering, Repudiation, Information Disclosure, Denial of Service, Elevation of Privilege). Kontrol merujuk ke bagian dokumen ini; risiko R-xxx merujuk ke `RISK-REGISTER.md` / `INITIAL-RISK-REVIEW.md`.

| Aset utama | Ancaman (STRIDE-lite) | Kontrol utama | Risiko |
|---|---|---|---|
| **Identitas NBDTS + akun** (`accounts`, `members`) | **S** — penyamaran memakai NBDTS orang lain; **T** — perubahan NBDTS/tingkatan tanpa izin; **R** — pembuatan akun tanpa jejak; **I** — enumerasi anggota; **E** — eskalasi ke Admin | Hash adaptif; NBDTS unique + immutable + alokasi atomik; reset token satu kali pakai + kedaluwarsa; rate limit + pesan generik; status akun diperiksa per request; audit pembuatan/status/reset (§5, §6) | R-001, R-002, R-003, R-009 |
| **Password & sesi** | **S** — brute force / credential stuffing; **T** — session fixation / pembajakan sesi; **I** — password bocor lewat log/UI | Rotasi session ID; cookie Secure/HttpOnly/SameSite; invalidasi sesi saat logout/reset; rate limit (N-006 konfigurasi); redaksi log; Admin tidak melihat password (D-016) | R-002 |
| **Data pribadi anggota** (alamat, tanggal lahir, HP, kontak darurat, dokumen identitas) | **I** — IDOR / cakupan cabang terlalu luas / ekspor bocor / file publik; **T** — pengubahan profil orang lain | Record scope + Policy per record; cakupan cabang default sementara (§2.4); klasifikasi Pribadi/Sangat terbatas (§3); allowlist kolom ekspor + audit ekspor; file privat di luar web root (§4) | R-003, R-004, R-008, R-015 |
| **Data anggota di bawah umur** | **I** — akses data anak oleh pihak yang tidak berwenang; **R/I** — pengumpulan tanpa persetujuan wali | Minimisasi data; akses terbatas; field wali opsional sampai kebijakan ada; **kebijakan U-016 wajib sebelum pengumpulan data anggota nyata** (§9) | R-013 |
| **Pembayaran & bukti transfer** (`payments`) | **T** — bukti diunggah lalu dianggap terverifikasi; **R** — verifikasi tanpa jejak reviewer; **I** — bukti pembayaran dapat diakses publik | Bukti ≠ terverifikasi; verifikasi hanya `payment.verify` setelah memeriksa transaksi aktual; reviewer + waktu + alasan diaudit; bukti di storage privat (§4); nominal decimal/integer, bukan float | R-005 |
| **Nilai & hasil UKT** (`exam_scores`, `ukt_results`, `rank_histories`) | **T** — nilai diubah / pengesahan dilewati / tingkatan diubah manual; **R** — perubahan tanpa jejak; **I** — hasil dilihat sebelum publikasi | Pengesahan tiga tahap + pemisahan tugas; transaksi atomik pengesahan + kenaikan tingkat; snapshot soal; nilai teori/praktik terpisah; hasil hanya setelah publikasi (D-013); audit tiap tahap (§6) | R-006, R-007 |
| **Bank soal & jawaban ujian** | **I** — soal/jawaban bocor sebelum/during ujian; **T** — bank soal diubah saat ujian berjalan; **D** — submit ganda / gangguan jaringan | Snapshot soal per attempt; hanya peserta terkonfirmasi + jadwal backend; submit idempotent; autosave; akses + submit diaudit; jangan klaim anti-kecurangan (§5.2) | R-006, R-007 |
| **File privat** (dokumen, bukti, sertifikat) | **I** — URL tebakan / directory listing / MIME palsu; **T** — upload script/executable | Disk private di luar web root; kunci acak; endpoint terotorisasi / signed URL singkat; validasi jenis/ukuran/isi; jangan percaya MIME browser (§4) | R-008 |
| **Laporan & ekspor** | **I** — kolom sensitif bocor lewat ekspor; **R** — ekspor tanpa jejak | Filter layar = filter ekspor; allowlist kolom + `report.export.sensitive`; audit ekspor sensitif (§2.5) | R-015 |
| **Audit log & pengaturan** (`audit_logs`, `system_settings`) | **T** — audit log diubah/dihapus; **E** — perubahan permission mengunci Admin / memberi akses berlebih; **I** — secret lewat pengaturan | Audit log tidak dapat diubah pengguna; `audit.view` terbatas; pencegahan penguncian Admin terakhir; secret hanya di `.env`, bukan `system_settings` (§6, §7) | R-003, R-011 |
| **Backup & database** | **I** — backup berisi data pribadi jatuh ke pihak salah; **D** — backup tidak dapat dipulihkan; **T** — migration merusak data | Backup terenkripsi; restore diuji berkala di lingkungan terisolasi; migration + backup + rollback/forward-fix; RPO/RTO menunggu U-015 (§7) | R-010, R-014 |
| **Aplikasi & proses AI** (risiko proses) | **T** — AI mengubah fitur/desain di luar scope; **I** — aset/logo resmi direka AI | Patuhi `AGENTS.md`, branch, narrow diff, regression checklist, phase gate (R-011); placeholder netral sampai file resmi (R-012, U-001/U-002) | R-011, R-012 |
| **Keputusan yang belum ada** (risiko tata kelola) | **D/T** — angka sementara yang di-hard-code menjadi permanen; hosting diputuskan mendadak di akhir | Semua angka sebagai konfigurasi; jangan hard-code; keputusan lewat gerbang tahap (R-019); rencana hosting diajukan Tahap 02, tanpa membeli layanan (R-017) | R-016, R-017, R-019 |

### 8.1 Risiko data pribadi R-001 s.d. R-019 — status rancangan

Sumber: `RISK-REGISTER.md` (R-001 s.d. R-015, semua berstatus awal Terbuka/Menunggu) dan `docs/audit/INITIAL-RISK-REVIEW.md` (R-001 s.d. R-019, termasuk R-016 s.d. R-019 sebagai risiko baru dari audit Tahap 00). **Fakta:** belum ada aplikasi, database, data anggota, atau hosting — sehingga risiko di bawah ini adalah risiko **rancangan/implementasi masa depan**, bukan kerentanan yang terbukti ada. Status "Terbuka" berarti mitigasi rancangan sudah ditetapkan di dokumen ini, tetapi implementasi + pengujian (Tahap 04/10) belum berjalan.

| ID | Risiko | Mitigasi rancangan (dokumen ini) | Tahap implementasi/uji |
|---|---|---|---|
| R-001 | NBDTS ganda karena request bersamaan | Unique constraint + transaksi/counter atomik; kegagalan tidak meninggalkan record setengah jadi (§5.1 SYSTEM-ARCHITECTURE; §5.1 dokumen ini) | 02/04/10 — concurrency test |
| R-002 | Password bocor atau bisa dibaca Admin | Hash adaptif; reset aman; rate limit; redaksi log; D-016 | 04/10 |
| R-003 | Akses data anggota lintas pengguna tanpa izin (IDOR) | Server-side record authorization; Policy + record scope; negative tests (§2.3) | 04/10 |
| R-004 | Scope data cabang belum jelas | Pertahankan akses modul (D-009); default sementara cabang tanggung jawab; keputusan final sebelum produksi (§2.4) | 01/02/06 — menunggu U-004 |
| R-005 | Bukti transfer dianggap pembayaran sah | Review transaksi aktual; status terpisah; reviewer + audit (§2.6, §6) | 08/10 |
| R-006 | Nilai UKT atau kenaikan tingkat berubah tanpa izin | Approval workflow tiga tahap; transaksi atomik; audit immutable (§6; §9 SYSTEM-ARCHITECTURE) | 08/10 |
| R-007 | Jadwal/waktu ujian salah zona waktu | Simpan konsisten (UTC); tampil Asia/Jakarta; batas waktu diperiksa backend; uji batas waktu (§5.3) | 08/10 |
| R-008 | File pribadi/bukti pembayaran dapat diakses publik | Private storage; endpoint terotorisasi; signed URL singkat bila perlu (§4) | 06–10 |
| R-009 | Data anggota ganda | Duplicate detection; unique NBDTS; merge workflow terkontrol (F-04) | 04/05/10 |
| R-010 | Migrasi merusak data yang sudah ada | Backup; migration test; rollback/forward-fix plan; staging rehearsal (§7) | 02–11 |
| R-011 | AI mengubah fitur/desain di luar scope | `AGENTS.md`, branch, narrow diff, regression checklist, phase gate | Semua |
| R-012 | Aset/logo resmi direka oleh AI | Placeholder netral sampai file resmi diberikan (U-001/U-002) | 03/05 — menunggu aset |
| R-013 | Data siswa di bawah umur tidak dikelola secara tepat | Data minimization; guardian policy; permission; retention review (§9 — menunggu U-016) | 01/02/10 — menunggu kebijakan |
| R-014 | Backup ada tetapi tidak dapat dipulihkan | Restore drill berkala + catatan hasil (§7.2) | 09–11 |
| R-015 | Export/laporan membocorkan kolom sensitif | Permission; allowlist kolom; audit export (§2.5) | 09/10 |
| R-016 | Stack final belum diputuskan; lingkungan dev tidak memiliki PHP/MySQL (U-003) | **Sudah diputuskan menjadi D-020** (PHP 8.2 + Laravel + MySQL, 2026-12-02). Risiko ini tertutup sebagai keputusan; sisa risikonya adalah kesiapan lingkungan dev/test mengikuti D-020. | 02/04 |
| R-017 | Hosting/domain/backup produksi belum diputuskan (U-015) | Ajukan rencana hosting Tahap 02; jangan membeli layanan tanpa instruksi; RPO/RTO tanpa angka (§7.2) | 02/11 — menunggu U-015 |
| R-018 | Tidak ada identitas Git dan belum ada initial commit | Siapkan identitas Git + initial commit setelah persetujuan Tahap 00 (`GIT-BASELINE.md`) — di luar scope dokumen ini; dicatat agar tidak hilang. | 00 (tindak lanjut) |
| R-019 | Kebijakan UKT/keuangan seluruhnya belum ditentukan (U-006 s.d. U-010) | Semua angka sebagai konfigurasi per kegiatan; jangan hard-code; minta keputusan saat Tahap 01/02 (§5.1 SYSTEM-ARCHITECTURE) | 02/08 — menunggu U-006 s.d. U-010 |

**Catatan Tahap 02 (INITIAL-RISK-REVIEW §5.3):** lengkapi register dengan pemilik risiko, probabilitas, dampak, prioritas, dan tenggat mitigasi per risiko. Dokumen ini menetapkan mitigasi rancangan dan tahapnya; pemilik/probabilitas/tenggat adalah keputusan pemilik proyek dan dicatat di `RISK-REGISTER.md` setelah persetujuan — tidak dikarang di sini.

## 9. Pertanyaan terbuka & default sementara yang aman

Daftar ini **hanya** memuat pertanyaan yang berdampak pada keamanan/privasi dalam dokumen ini. Daftar lengkap keputusan terbuka ada di `OPEN-DECISIONS.md` (U-001 s.d. U-020 kecuali U-003; N-001 s.d. N-011). Default sementara berlaku sampai pemilik proyek memutuskan; keputusan yang sudah disetujui dicatat ke `PROJECT_DECISIONS.md` sebagai D-xxx baru mengikuti prosedur §D di file itu.

### 9.1 Empat pertanyaan yang wajib dicatat (sesuai penugasan Tahap 02)

| ID | Pertanyaan | Default sementara yang aman (berlaku sekarang) | Dampak bila belum diputuskan | Tenggat jawab |
|---|---|---|---|---|
| **U-004** | Cakupan data cabang yang dapat dilihat/diubah tiap Kader/Pendekar | **Akses modul untuk semua Kader/Pendekar (D-009) tetap; cakupan record = cabang yang menjadi tanggung jawabnya.** Edit/roster/evaluasi di luar tanggung jawabnya tidak diizinkan; data pribadi hanya seperlunya; evaluasi sensitif hanya pihak berwenang (§2.4). | Record scope final tidak dapat difinalisasi; produksi tidak boleh jalan dengan cakupan longgar tanpa keputusan. | Sebelum produksi (Tahap 06 selesai) |
| **U-011** | Nama pejabat, jabatan, dan struktur pengesah (penguji, penanggung jawab UKT, pejabat pengesah; juga reviewer jurnal) | **Istilah generik "pejabat berwenang" + permission teknis** (`ukt.score.practical`, `ukt.score.essay`, `ukt.review`, `ukt.approve`); penunjukan per event oleh Admin; **jangan mengarang nama/jabatan**. | Peran UKT tidak dapat ditunjuk untuk simulasi/UKT nyata; Tahap 08 terhambat pada penunjukan peran. | Sebelum simulasi UKT Tahap 08 |
| **U-016** | Umur anggota, data wali, persetujuan orang tua | **Minimisasi data + akses terbatas.** Field wali disiapkan sebagai **opsional** sampai ada kebijakan; data anak di bawah umur hanya diakses pemilik + Admin + pihak yang membutuhkan dan diberi izin khusus; **tidak ada pengumpulan data wali/persetujuan yang diklaim sah** sebelum kebijakan ada. Kebijakan akhir mengikuti organisasi dan hukum yang berlaku. | Kebijakan data anggota (Tahap 05) tidak final; pengumpulan data anggota nyata di bawah umur tidak boleh dimulai sebelum kebijakan ditetapkan. | Sebelum pengumpulan data anggota nyata (Tahap 05) |
| **U-020** | Kebijakan privasi, retensi, dan permintaan penghapusan data | **Kemampuan teknis disiapkan; kebijakan belum ada.** Sistem merancang soft delete/arsip, audit log, dan pembatasan akses — tetapi **tidak ada penghapusan permanen data pribadi** dan **tidak ada klaim kebijakan privasi** sampai dokumen kebijakan ditetapkan pemilik proyek. Halaman S-06 menampilkan status menunggu, bukan karangan. | Go-live **dilarang** sebelum kebijakan ditetapkan (`SECURITY-PRIVACY.md` §9). | Sebelum go-live |

### 9.2 Pertanyaan keamanan lain yang dicatat di dokumen ini

| ID | Pertanyaan | Default sementara yang aman |
|---|---|---|
| N-001 | Apakah Siswa boleh melihat daftar anggota (direktori internal)? | **Tidak.** Siswa hanya melihat profil sendiri. |
| N-002 | Apakah Kader/Pendekar boleh mengedit profil cabang di luar tanggung jawabnya? | **Tidak** (terkait U-004). Diputuskan bersama U-004. |
| N-003 | Apakah satu orang boleh merangkap penguji + penanggung jawab + pejabat pengesah pada hasil UKT yang sama? | **Tidak boleh rangkap** (pemisahan tugas). Opsi B (rangkap penguji + penanggung jawab, pengesah orang lain) hanya bila diputuskan. Opsi C (rangkap semua) tidak direkomendasikan. |
| N-004 | Apakah hasil UKT tidak lulus dicatat pada riwayat tingkatan? | Rekomendasi: **hanya pada hasil UKT**; riwayat tingkatan hanya mencatat perubahan tingkat yang sah. Menunggu keputusan. |
| N-005 | Apakah UKT Cabang hanya untuk anggota cabang penyelenggara? | Belum ada default operasional — eligibility UKT Cabang dikonfigurasi per event dan **tidak** diasumsikan terbuka/tertutup; keputusan diperlukan sebelum pendaftaran UKT Cabang nyata. |
| N-006 | Ambang penguncian akun, durasi kunci, pemulihan (otomatis vs Admin)? | **Konfigurasi, tanpa angka.** Rate limit + pesan generik tetap berjalan; ambang/durasi diisi setelah keputusan. |
| N-007 | Kanal penyampaian kredensial aktivasi? | **Kanal aman yang disepakati organisasi** (mis. penyerahan langsung oleh Admin); tidak lewat log; tidak lewat kanal tidak aman. Terkait U-013 bila memakai kanal eksternal. |
| N-008 | Kebijakan kekuatan password? | **Konfigurasi, tanpa angka.** Validasi memakai konfigurasi default framework yang wajar sampai diputuskan. |
| N-009 | Apakah anggota dapat mengajukan pindah cabang sendiri? | **Tidak untuk rilis awal** — hanya pengelola yang memindahkan (F-06). Pengajuan mandiri adalah backlog B-06. |
| N-010 | Status awal prestasi: draft dulu atau langsung menunggu verifikasi? | **Draft dulu, lalu dikirim** (default rancangan F-07). |
| N-011 | Pedoman penilaian esai ujian teori? | Menunggu keputusan organisasi; pedoman mengikuti bank soal dan terkait U-007/U-008. Esai hanya dinilai reviewer berizin (`ukt.score.essay`). |
| U-005 | Siapa boleh membuat/mempublikasikan UKT Cabang? | **Hanya Admin** untuk rilis awal; delegasi tidak diaktifkan tanpa keputusan. Permission `ukt.create` disiapkan agar delegasi dapat diaktifkan tanpa perubahan skema. |
| U-013 | Kanal eksternal notifikasi (email/WhatsApp/SMS)? | **In-app saja.** Tidak ada integrasi eksternal, provider, atau biaya yang diasumsikan. |
| U-014 | Payment gateway? | **Tidak ada integrasi.** Rilis awal: transfer bank/e-wallet manual + verifikasi Admin. |
| U-015 | Domain, hosting, backup produksi, RPO/RTO? | **Belum diputuskan; tanpa angka RPO/RTO.** Jangan membeli layanan/deployment tanpa instruksi. |
| U-017 | Nomor/format sertifikat dan tanda tangan digital; QR verifikasi publik? | Metadata fleksibel, nomor opsional; QR/URL verifikasi **rekomendasi yang menunggu persetujuan** — endpoint P-10 belum diaktifkan. Tanda tangan digital **bukan** keharusan final. |
| U-019 | Detail data wajib profil dan dokumen anggota? | Daftar field dari feature-spec §3 sebagai dasar; tambahan ditandai **opsional** sampai disepakati. |

## 10. Checklist batas keamanan (untuk Tahap 04/10)

Checklist ini adalah **kriteria penerimaan** batas keamanan, bukan bukti bahwa kontrol sudah berjalan (belum ada aplikasi):

- [ ] Setiap route/API privat menolak akses tanpa izin (direct request, bukan hanya menu tersembunyi) — TEST-STRATEGY §4.
- [ ] Setiap klasifikasi (15) diuji: menu sesuai permission efektif; endpoint memeriksa permission server-side.
- [ ] Semua Kader/Pendekar dapat membuka modul cabang; Siswa ditolak dari aksi pengelolaan cabang via URL/API langsung.
- [ ] Anggota tidak dapat mengubah NBDTS/nilai final/status pembayaran/tingkat resmi sendiri; tidak dapat mengunduh dokumen anggota lain tanpa izin.
- [ ] Akun suspend/nonaktif/locked tidak dapat memakai sesi aktif yang masih berlaku.
- [ ] File privat tidak dapat diakses lewat URL publik/tebakan; unduhan memakai endpoint terotorisasi.
- [ ] Upload menolak file terlarang/terlalu besar; MIME browser tidak dipercaya.
- [ ] Login/reset memakai pesan generik + rate limit; reset token satu kali pakai + kedaluwarsa; sesi lama diinvalidasi setelah reset.
- [ ] Tidak ada SQL injection/XSS/CSRF pada jalur yang diuji; log bebas secret/password/token.
- [ ] Ekspor memakai filter = tampilan, allowlist kolom, dan audit ekspor sensitif.
- [ ] Pengesahan UKT tidak dapat dilewati; tingkatan hanya berubah setelah pengesahan final; koreksi setelah pengesahan beralasan + diaudit.
- [ ] Backup mencakup database + file privat; restore diuji di lingkungan aman dan hasilnya dicatat.
- [ ] U-004 diputuskan sebelum produksi; U-016 dan U-020 diputuskan sebelum pengumpulan data nyata / go-live.

## 11. Jejak ke sumber

- Batas otorisasi: `PERMISSION-MATRIX.md` §1–§7; `AGENTS.md` §4, §6.
- Kebutuhan: `PRODUCT-REQUIREMENTS.md` §3 (REQ-AUTH, REQ-MEMBER, REQ-BRANCH, REQ-ACH, REQ-UKT, REQ-PAY, REQ-REPORT, REQ-OPS), §4 (klasifikasi data), §7 (non-fungsional).
- Alur & state: `USER-FLOWS.md` F-01 s.d. F-18 dan §19.
- Halaman: `SITEMAP.md` §1–§9 (69 halaman/modul).
- Entitas: `data-model.md` §1–§9.
- Keamanan: `SECURITY-PRIVACY.md` §1–§9.
- Penerimaan: `workflows-and-acceptance.md` §1–§13.
- Pengujian: `TEST-STRATEGY.md` §2–§6.
- Keputusan terbuka: `OPEN-DECISIONS.md` (U-001 s.d. U-020 kecuali U-003; N-001 s.d. N-011).
- Risiko: `RISK-REGISTER.md` R-001 s.d. R-015; `docs/audit/INITIAL-RISK-REVIEW.md` R-001 s.d. R-019.
- Arsitektur pendamping: `docs/architecture/SYSTEM-ARCHITECTURE.md` §1–§14.
