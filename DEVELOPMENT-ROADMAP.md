# DEVELOPMENT ROADMAP — PIMPDA 145 Kabupaten Serang

Versi: 2.0  
Status: Rencana induk; pelaksanaan tiap tahap memerlukan gerbang pemeriksaan.  
Tujuan: menjadi urutan kerja resmi agar pengembangan tidak melompat, mengulang tanpa alasan, atau mengubah fitur yang sudah disetujui.

## Cara membaca roadmap

- **Tahap**: kelompok pekerjaan yang harus diselesaikan dalam urutan dependensi.
- **Deliverable**: artefak atau hasil yang wajib tersedia.
- **Exit criteria**: syarat objektif agar tahap dinyatakan selesai.
- **Gate**: pemeriksaan dan persetujuan sebelum tahap berikutnya dimulai.
- **Owner approval**: keputusan yang membutuhkan persetujuan pemilik proyek, bukan keputusan sepihak AI.

Status awal seluruh tahap adalah **Belum Dimulai**. Status harus dicatat di `PROJECT-STATUS.md` berdasarkan bukti pekerjaan yang sudah dilakukan.

## Aturan gerbang lintas tahap

1. AI boleh menyelesaikan analisis dalam satu tahap tanpa menunggu persetujuan, selama tidak mengubah kebijakan yang belum ditentukan.
2. AI tidak boleh menganggap sebuah tahap disetujui hanya karena dokumen sudah dibuat.
3. Setiap tahap menghasilkan laporan memakai `templates/PHASE-REPORT.md`.
4. Perubahan kode hanya boleh dilakukan pada tahap yang memang mengizinkannya.
5. Tahap yang menyentuh data produksi, pembayaran nyata, keamanan, atau deployment memerlukan persetujuan eksplisit dan prosedur pemulihan.
6. Jika ditemukan konflik keputusan, hentikan bagian yang terdampak, jelaskan konflik, dan ajukan opsi. Jangan menebak.
7. Jika pemilik proyek menyetujui hasil suatu tahap, persetujuan itu hanya berlaku untuk deliverable dan scope tahap tersebut.
8. Tahap dapat diulang secara terbatas jika pengujian menemukan masalah. Catat alasan, dampak, dan bagian yang diulang.

---

## Tahap 00 — Audit Awal dan Pemeriksaan Lingkungan

**Tujuan:** mengetahui kondisi nyata repositori dan komputer pengembangan sebelum merancang atau mengubah apa pun.

**Aktivitas:**
- Periksa apakah repositori baru atau sudah berisi aplikasi.
- Inventarisasi folder, file, framework, bahasa, runtime, package manager, database, route, autentikasi, dan pola UI.
- Periksa versi PHP/Node/npm/MySQL atau stack lain yang benar-benar digunakan.
- Periksa file konfigurasi, `.env.example`, dependency lockfile, migrasi, seeder, test, dan dokumentasi.
- Periksa status Git, branch, commit terakhir, file yang berubah, dan file yang belum terlacak.
- Identifikasi secret yang tidak sengaja masuk repo tanpa menyalin nilainya ke laporan.
- Jalankan pemeriksaan read-only yang aman; jangan memodifikasi database atau konfigurasi.
- Catat kemampuan hosting/deployment hanya jika datanya tersedia.

**Larangan:** jangan coding fitur, jangan menginstal dependency, jangan menjalankan migrasi, jangan mengubah schema, jangan menimpa file, jangan melakukan cleanup destruktif.

**Deliverable:**
- `docs/audit/REPOSITORY-AUDIT.md`
- `docs/audit/ENVIRONMENT-AUDIT.md`
- `docs/audit/GIT-BASELINE.md`
- daftar risiko awal dan rekomendasi tanpa perubahan kode.

**Exit criteria:** teknologi dan kondisi repo diketahui; status Git dan perubahan pengguna tercatat; kekurangan akses/data dijelaskan; tidak ada file aplikasi atau data yang berubah akibat audit.

**Gate:** pemilik proyek menyetujui arah audit dan daftar pekerjaan berikutnya.

## Tahap 01 — Finalisasi Kebutuhan Produk dan Sitemap

**Tujuan:** memastikan semua peran, halaman, fitur, dan batasan dipahami secara konsisten.

**Aktivitas:**
- Konfirmasi sitemap public, Siswa, Kader, Pendekar, dan Admin.
- Buat user persona dan kebutuhan tiap jenis pengguna.
- Buat alur login, aktivasi, reset password, anggota baru, perubahan tingkatan, perpindahan cabang, prestasi, sertifikat, kegiatan, UKT, pembayaran, ujian, pengesahan, dan laporan.
- Bedakan keputusan disetujui, rekomendasi, dan belum diputuskan.
- Buat matriks akses awal tanpa mengubah keputusan organisasi.
- Identifikasi data pribadi dan siapa yang benar-benar perlu mengaksesnya.
- Definisikan status/status-transition setiap modul.
- Prioritaskan fitur wajib, penting, dan lanjutan.

**Deliverable:**
- `docs/product/PRODUCT-REQUIREMENTS.md`
- `docs/product/SITEMAP.md`
- `docs/product/USER-FLOWS.md`
- `docs/product/PERMISSION-MATRIX.md`
- `docs/product/OPEN-DECISIONS.md`
- backlog prioritas.

**Exit criteria:** setiap menu utama memiliki fungsi dan pengguna yang jelas; tidak ada konflik antara keputusan dan sitemap; pertanyaan penting dicatat; pemilik proyek menyetujui kebutuhan produk.

**Gate:** persetujuan sitemap, user flow, dan cakupan rilis awal.

## Tahap 02 — Arsitektur Teknis, Data Model, dan Kontrak API

**Tujuan:** menerjemahkan kebutuhan produk menjadi rancangan teknis sebelum coding fitur.

**Aktivitas:**
- Tentukan arsitektur berdasarkan hasil audit, bukan asumsi.
- Definisikan batas modul dan tanggung jawab backend/frontend.
- Rancang ERD, tabel, primary key, foreign key, unique constraint, index, relasi, dan lifecycle data.
- Rancang allocator NBDTS yang aman terhadap request bersamaan dan tidak memakai ulang nomor.
- Rancang klasifikasi keanggotaan dan permission teknis tanpa membuat jabatan organisasi terpisah.
- Definisikan pemisahan data publik dan privat serta file storage.
- Rancang state machine untuk akun, konten, prestasi, pembayaran, kegiatan UKT, ujian, hasil, dan pengesahan.
- Rancang transaksi untuk alur kritis.
- Rancang API/route contract dan format error/response sesuai stack.
- Rancang strategi backup, audit, logging, dan environment.

**Deliverable:**
- `docs/architecture/SYSTEM-ARCHITECTURE.md`
- `docs/architecture/ERD.md` atau file diagram yang dapat dirender.
- `docs/architecture/DATABASE-DICTIONARY.md`
- `docs/architecture/API-CONTRACTS.md`
- `docs/architecture/SECURITY-BOUNDARIES.md`
- daftar migration dan urutan implementasi.

**Exit criteria:** relasi data dan alur kritis tidak ambigu; NBDTS concurrency-safe; izin backend terdefinisi; data privat memiliki aturan akses; belum ada nilai kebijakan yang di-hard-code tanpa persetujuan.

**Gate:** pemilik proyek menyetujui arsitektur dan model data sebelum schema aplikasi dibuat.

## Tahap 03 — Identitas Visual, Design System, dan Wireframe

**Tujuan:** membuat bahasa desain konsisten sebelum membangun seluruh halaman.

**Aktivitas:**
- Inventarisasi logo, warna, tipografi, ikon dan Melati dari referensi resmi yang diberikan.
- Bila aset belum tersedia, buat design token netral/placeholder yang mudah diganti, jangan membuat lambang resmi palsu.
- Tentukan grid, spacing, ukuran teks, warna status, radius, elevasi, tabel, form, modal, sidebar, header, dan navigasi.
- Buat wireframe desktop dan mobile untuk public, Siswa, Kader, Pendekar, Admin.
- Rancang komponen bersama serta variasi yang benar-benar diperlukan.
- Periksa aksesibilitas: kontras, label, keyboard, fokus, dan ukuran target sentuh.
- Tetapkan keadaan normal, kosong, loading, error, sukses, disabled, dan unauthorized.

**Deliverable:**
- `docs/design/DESIGN-BRIEF.md`
- `docs/design/DESIGN-TOKENS.md`
- `docs/design/COMPONENT-INVENTORY.md`
- wireframe seluruh area utama.
- peta halaman dan daftar komponen reusable.

**Exit criteria:** navigasi dan struktur halaman konsisten; pengguna dapat menyelesaikan tugas utama pada wireframe; tampilan desktop/mobile dipertimbangkan; aset yang belum ada ditandai.

**Gate:** persetujuan visual dan wireframe sebelum implementasi UI besar.

## Tahap 04 — Fondasi Aplikasi, Database, Autentikasi, dan Otorisasi

**Tujuan:** menyiapkan fondasi teknis yang aman dan dapat diuji.

**Aktivitas:**
- Setup development environment sesuai stack yang disetujui.
- Siapkan konfigurasi dev/test/staging/production.
- Setup struktur modular, routing, database connection, migrations, seeding aman, logging, error handling.
- Implementasi tabel inti account/member/classification/permissions.
- Implementasi login menggunakan NBDTS.
- Implementasi pembuatan NBDTS secara atomik, unik, permanen, dan tak dapat dipakai ulang.
- Implementasi status akun, logout, reset password, rate limit, session protection.
- Implementasi otorisasi backend dan audit log dasar.
- Buat test untuk akses dan penolakan akses.

**Deliverable:** aplikasi dapat dijalankan lokal; migration awal; `.env.example`; autentikasi NBDTS; permission middleware/policy; test dasar; dokumentasi setup.

**Exit criteria:** login/logout/reset berjalan; NBDTS tidak duplikat dalam uji paralel; password tidak tampil di plaintext; direct request tanpa izin ditolak; migration dapat berjalan pada database test kosong.

**Gate:** persetujuan fondasi sebelum modul bisnis ditambahkan.

## Tahap 05 — Profil, Keanggotaan, dan Dashboard per Tingkatan

**Tujuan:** membangun siklus hidup anggota dan portal dasar.

**Aktivitas:**
- Admin membuat, mencari, mengubah, mengarsipkan, menonaktifkan, dan mengaktifkan akun.
- Profil anggota dan data yang boleh diedit sendiri.
- Pengelolaan tingkatan dan Melati memakai metadata; gambar resmi dapat dipasang setelah diberikan.
- Dashboard Siswa, Kader, Pendekar, Admin menggunakan shell navigasi yang konsisten.
- Menu tampil sesuai permission, tetapi backend tetap menjadi otoritas.
- Riwayat tingkatan dan histori perubahan data.
- Import anggota bila disetujui: preview, validasi, deteksi duplikasi, error report, dan rollback aman.

**Deliverable:** siklus hidup anggota; portal tiap klasifikasi; profil; riwayat; daftar anggota Admin; matriks permission aktif.

**Exit criteria:** semua klasifikasi terdeteksi dengan benar; menu benar; akses langsung diuji; data pribadi tidak bocor; NBDTS tetap sama saat tingkat/cabang berubah; tidak ada data anggota ganda melalui alur normal.

**Gate:** persetujuan modul keanggotaan sebelum modul operasional.

## Tahap 06 — Cabang Latihan, Pembinaan, Materi, Kegiatan, dan Galeri

**Tujuan:** membangun operasional pembinaan dan konten organisasi.

**Aktivitas:**
- CRUD dan arsip cabang, profil cabang, lokasi, kontak, jadwal, dan pelatih.
- Semua Kader/Pendekar mendapat akses modul pengelolaan cabang sesuai keputusan.
- Definisikan record scope setelah kebijakan pemilik proyek tersedia; lindungi data pribadi.
- Hubungkan anggota ke cabang tanpa membuat profil duplikat.
- Simpan histori perpindahan/afiliasi.
- Jadwal latihan, sesi latihan, absensi, evaluasi dan catatan pembinaan bila disetujui.
- Materi dengan kategori, target tingkatan, attachment, publish status.
- Kegiatan dengan informasi, periode, target peserta, pendaftaran opsional, kapasitas opsional.
- Galeri foto/video dan pengaturan publikasi.

**Deliverable:** modul cabang, roster, jadwal, absensi, materi, kegiatan, galeri; laporan cabang dasar.

**Exit criteria:** akses cabang tersedia untuk Kader/Pendekar; anggota yang sudah ada dapat ditautkan; histori tidak hilang; konten draft tidak tampil publik; file upload tervalidasi; menu/filter berjalan.

**Gate:** persetujuan proses cabang dan konten sebelum prestasi/UKT diintegrasikan.

## Tahap 07 — Prestasi, Sertifikat, dan Jurnal/Penelitian

**Tujuan:** mengelola pencapaian dan arsip karya anggota.

**Aktivitas:**
- Input/edit prestasi oleh anggota sendiri.
- Field terstruktur: nama event, penyelenggara, tanggal, tingkat, jenis `Prestasi`/`Pemasalan`, cabang/kategori, kelas, kelompok umur, hasil, bukti.
- Review Admin: pending, approved, needs correction, rejected dengan alasan.
- Sertifikat pribadi: judul, jenis, penerbit, tanggal, nomor bila ada, file, status.
- Admin dapat menerbitkan/menambahkan sertifikat UKT dan kegiatan sesuai kewenangan.
- Kader/Pendekar dapat mengelola karya jurnal/penelitian sesuai spesifikasi.
- Audit perubahan dan file privat.
- QR verification bersifat opsional dan menunggu persetujuan.

**Deliverable:** modul prestasi, sertifikat, jurnal/penelitian, antrean verifikasi, laporan dasar.

**Exit criteria:** anggota tidak dapat menyetujui data sendiri; status dan alasan review tersimpan; file privat terlindungi; data terverifikasi tidak berubah diam-diam; filter laporan bekerja.

**Gate:** persetujuan alur verifikasi dan format arsip.

## Tahap 08 — UKT Pimda, UKT Cabang, Pembayaran, Ujian, dan Kenaikan Tingkat

**Tujuan:** membangun proses UKT end-to-end dengan kontrol finansial dan akademik/ujian.

**Aktivitas:**
- Admin membuat event UKT Pimda/UKT Cabang, waktu, tempat, pendaftaran, eligibility, biaya, kuota, persyaratan, dan publikasi.
- Pendaftaran peserta, pencegahan duplikasi, snapshot biaya dan eligibility.
- Pembayaran transfer bank/e-wallet manual pada fase awal; unggah bukti bukan berarti lunas.
- Verifikasi pembayaran oleh petugas berwenang; catat referensi transaksi dan alasan penolakan.
- Bank soal, kategori Keislaman dan Ketapaksucian, versi soal, pilihan ganda dan esai bila diaktifkan.
- Sesi ujian, jadwal Asia/Jakarta, durasi, attempt limit, randomization opsional, autosave, submit aman.
- Nilai otomatis untuk soal objektif; esai dinilai manual.
- Ujian praktik langsung dan rubrik yang dapat dikonfigurasi.
- Penguji input nilai; penanggung jawab review; pejabat organisasi berwenang mengesahkan.
- Hanya hasil disahkan yang dapat mengubah tingkatan dan menerbitkan sertifikat.
- Transaksi atomik, audit log, histori tingkatan, laporan UKT.

**Deliverable:** alur UKT end-to-end; modul pembayaran manual; sistem teori online; input praktik; proses review/pengesahan; rank history; sertifikat hasil.

**Exit criteria:** tidak ada pendaftaran di luar syarat/periode; bukti transfer tidak otomatis diverifikasi; peserta tak berhak tidak dapat membuka ujian; jawaban tersimpan; skor teori/praktik terpisah; perubahan tingkat hanya setelah pengesahan; seluruh perubahan kritis terlacak.

**Gate:** uji skenario lengkap dengan data simulasi dan persetujuan pemilik proyek sebelum dipakai untuk UKT nyata.

## Tahap 09 — Admin Lanjutan, Notifikasi, Laporan, Bantuan, dan Pengaturan

**Tujuan:** melengkapi kemampuan operasional Admin dan pemantauan organisasi.

**Aktivitas:**
- Dashboard statistik sesuai izin dan agregasi yang tidak membocorkan data.
- Antrian verifikasi prestasi, sertifikat, pembayaran, UKT, dan cabang.
- Laporan anggota, tingkatan, cabang, kehadiran, prestasi, UKT, dan pembayaran.
- Export Excel/PDF sesuai permission, filter sama dengan tampilan, pembatasan kolom sensitif.
- Notifikasi dalam aplikasi: materi, kegiatan, UKT, pembayaran, ujian, hasil, verifikasi.
- Pusat bantuan/tiket bila disetujui.
- Pengaturan organisasi, data rekening resmi, identitas website, dan template notifikasi melalui Admin.
- Backup/restore hanya untuk Admin berwenang; log aktivitas; system health dasar.

**Deliverable:** panel Admin lengkap; laporan; notifikasi; konfigurasi; audit viewer; dokumentasi operasional.

**Exit criteria:** angka laporan sesuai query sumber; ekspor tidak melewati hak akses; notifikasi menuju penerima yang tepat; pengaturan sensitif diaudit; backup/restore diuji di lingkungan aman.

**Gate:** persetujuan kesiapan operasional.

## Tahap 10 — Integrasi, QA, Keamanan, Aksesibilitas, dan UAT

**Tujuan:** membuktikan bahwa sistem bekerja konsisten lintas peran, modul, perangkat, dan kondisi gagal.

**Aktivitas:**
- Unit test, integration test, feature test, end-to-end test, dan regression test sesuai stack.
- Uji semua klasifikasi dan skenario akses langsung/API.
- Uji NBDTS concurrency, duplikasi, reset password, dan lifecycle akun.
- Uji cabang, transfer anggota, prestasi, sertifikat, UKT, pembayaran, ujian, approval, dan rank history.
- Uji upload, download privat, export, validasi, dan error handling.
- Uji SQL injection, XSS, CSRF, IDOR, rate limit, session, secret leakage, dan akses file.
- Uji responsif desktop/tablet/mobile dan navigasi keyboard.
- Uji performa dasar, query lambat, pagination, dan ukuran file.
- UAT dengan skenario organisasi dan persetujuan hasil.
- Buat daftar bug; prioritas critical/high/medium/low; perbaiki dan tes ulang.

**Deliverable:** test plan, test evidence, security checklist, UAT report, bug register, release candidate.

**Exit criteria:** tidak ada blocker/critical yang diketahui; high-risk terselesaikan atau diterima secara tertulis; alur kritis lulus; backup restore terbukti; UAT disetujui.

**Gate:** persetujuan eksplisit untuk release candidate.

## Tahap 11 — Deployment, Pelatihan, dan Pemeliharaan

**Tujuan:** meluncurkan aplikasi secara terkendali dan memastikan ada prosedur operasional.

**Aktivitas:**
- Pilih hosting/domain berdasarkan kebutuhan dan persetujuan pemilik proyek.
- Siapkan production environment, secret, HTTPS, database user minimal privilege, storage privat, backup, scheduler/queue bila digunakan.
- Jalankan migration dengan backup dan prosedur rollback.
- Buat Admin awal secara aman; jangan hard-code kredensial.
- Uji smoke test setelah deployment.
- Siapkan dokumentasi Admin dan panduan anggota.
- Latih Admin/pengelola; siapkan dukungan saat peluncuran.
- Tetapkan pemantauan error, backup, restore drill, patch, dan retensi data.

**Deliverable:** deployment runbook, konfigurasi produksi, smoke-test report, manual Admin/anggota, backup/restore record, maintenance plan.

**Exit criteria:** aplikasi dapat diakses melalui domain yang disetujui; HTTPS aktif; secret aman; database dan file backup; smoke test berhasil; Admin memahami operasi dasar; ada rencana pemeliharaan.

**Gate:** keputusan Go-Live oleh pemilik proyek. Jangan melakukan pembelian hosting/domain atau mengunggah data nyata tanpa instruksi eksplisit.

---

## Urutan dependensi

```text
00 Audit
  ↓
01 Kebutuhan & Sitemap
  ↓
02 Arsitektur & Database
  ↓
03 UI/UX & Design System
  ↓
04 Fondasi, Database, Auth, Permission
  ↓
05 Keanggotaan & Dashboard
  ↓
06 Cabang & Konten
  ↓
07 Prestasi, Sertifikat, Jurnal
  ↓
08 UKT End-to-End
  ↓
09 Admin, Laporan, Notifikasi
  ↓
10 QA, Keamanan, UAT
  ↓
11 Deployment & Pemeliharaan
```

Tahap 06 dan 07 dapat memiliki pekerjaan frontend paralel setelah fondasi dan model data disetujui, tetapi integrasi dan release tetap mengikuti urutan dependency dan gerbang.

## Definisi selesai global

Proyek tidak dinyatakan selesai hanya karena halaman terlihat. Sistem harus memenuhi seluruh hal berikut:
- fitur sesuai keputusan dan spesifikasi;
- data tersimpan dan relasinya benar;
- backend memvalidasi input dan permission;
- alur gagal dan status UI ditangani;
- tes relevan dijalankan dan hasil dilaporkan;
- tidak ada perubahan tak terkait;
- dokumentasi dan konfigurasi diperbarui;
- keamanan, backup, restore, dan prosedur operasional diperiksa;
- pemilik proyek menyetujui hasil akhir.
