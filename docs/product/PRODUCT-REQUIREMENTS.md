# Kebutuhan Produk — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 01 — Finalisasi Kebutuhan Produk dan Sitemap
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020, disetujui 2026-12-02)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DEVELOPMENT-ROADMAP.md` Tahap 01.
3. `.agents/skills/pimpda145-development/references/feature-spec.md`, `data-model.md`, `workflows-and-acceptance.md`, `SECURITY-PRIVACY.md`, `TEST-STRATEGY.md`.

Dokumen pendamping Tahap 01: `SITEMAP.md`, `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`, `PRIORITIZED-BACKLOG.md`.

## 1. Ringkasan produk

Sistem Informasi dan Manajemen Organisasi **Pimpinan Daerah 145 Kabupaten Serang (PIMPDA 145 Kab. Serang)** (D-001), terdiri atas tiga area dalam satu aplikasi dengan satu database utama (D-017):

1. **Website publik** — profil organisasi, kegiatan, galeri, direktori cabang, login.
2. **Portal anggota** — untuk Siswa, Kader, dan Pendekar, dengan menu sesuai klasifikasi.
3. **Panel Admin** — pengelolaan anggota, cabang, konten, prestasi, sertifikat, UKT, pembayaran, ujian, laporan, dan pengaturan.

Satu identitas anggota menghubungkan profil, NBDTS, cabang, prestasi, sertifikat, UKT, pembayaran, ujian, dan riwayat tingkatan (feature-spec §1). Tidak dibuat profil anggota duplikat antar modul.

### 1.1 Prinsip yang mengikat

- Login memakai NBDTS format urut `1.145`, `2.145`, dst.; dibuat otomatis, unik, permanen, tidak pernah dipakai ulang (D-002, D-003).
- Tingkatan dan jabatan digabung menjadi satu klasifikasi keanggotaan (D-004); 15 klasifikasi (D-005): Admin; Siswa Satu–Empat; Kader Dasar, Muda, Madya, Kepala, Utama; Pendekar Muda, Madya, Kepala, Utama, Besar.
- Melati: Siswa cokelat 1–4 (D-006); Kader Dasar tanpa Melati, Kader Muda–Utama merah 1–4 (D-007); Pendekar 1–5, desain/warna resmi menunggu referensi (D-008, U-002).
- Semua Kader dan Pendekar mendapat akses modul pengelolaan cabang latihan (D-009). Cakupan record/data yang dapat dilihat/diubah tiap Kader/Pendekar belum dirinci (U-004) — akses modul tidak dipersempit diam-diam.
- UKT terdiri atas UKT Pimda dan UKT Cabang; teori online + praktik langsung (D-010, D-011). Alur pengesahan: penguji input nilai → penanggung jawab memeriksa → pejabat organisasi berwenang mengesahkan; tingkatan baru berlaku setelah pengesahan final (D-012, D-013).
- Desain mengikuti identitas resmi Tapak Suci; logo/warna/aset final menunggu referensi resmi (D-014, U-001).
- Dashboard memakai hamburger/sidebar yang dapat dibuka dan ditutup, responsif (D-015).
- Admin tidak dapat melihat password asli anggota; tersedia mekanisme reset yang aman (D-016).
- Otorisasi diperiksa di backend pada setiap halaman, API, unduhan, ekspor, dan tindakan tulis; menyembunyikan menu bukan keamanan (`AGENTS.md` §4).
- Semua angka/kebijakan yang belum diputuskan (biaya, bobot, ambang lulus, kuota, dsb.) adalah **konfigurasi/placeholder**, bukan nilai hard-code; dicatat di `OPEN-DECISIONS.md`.

### 1.2 Yang TIDAK termasuk dalam kebutuhan ini

- Coding aplikasi, migrasi database, instalasi dependency (larangan Tahap 01).
- Pembelian hosting/domain, deployment produksi (U-015).
- Integrasi payment gateway (U-014) dan kanal notifikasi eksternal email/WhatsApp/SMS (U-013) — rancangan awal memakai verifikasi manual dan notifikasi in-app.
- Logo, warna resmi, Melati Pendekar, nama pejabat, biaya, rekening, atau aturan organisasi yang dikarang — semua menunggu referensi/keputusan pemilik proyek.

## 2. Persona dan tugas utama per klasifikasi

Sumber: feature-spec §4–§9; klasifikasi sesuai D-005. "Tugas utama" adalah tugas yang didukung sistem, bukan jabatan organisasi (permission teknis bukan jabatan — `AGENTS.md` §4).

### 2.1 Pengunjung publik (belum login)

- **Siapa:** masyarakat umum, calon anggota, orang tua/wali, pihak eksternal.
- **Tugas utama:** membaca profil/sejarah organisasi; melihat kegiatan dan galeri publik; menemukan cabang latihan terdekat (direktori publik); menghubungi organisasi; masuk ke portal anggota (login NBDTS).
- **Batasan:** tidak melihat data anggota, materi internal, atau konten draft/arsip.

### 2.2 Siswa Satu–Empat

- **Siapa:** anggota tingkat dasar pembinaan; memakai Melati cokelat 1–4 (D-006).
- **Tugas utama:** melihat dashboard identitas (NBDTS, tingkatan/Melati, cabang, pelatih); membaca materi sesuai tingkatan; melihat info kegiatan; menginput/mengedit prestasi diri dan mengunggah sertifikat; mendaftar UKT (Pimda/Cabang), mengunggah bukti pembayaran, mengikuti ujian teori, melihat jadwal praktik, memantau hasil setelah dipublikasikan; melihat/mengedit profil sendiri (field yang diizinkan) dan mengganti password.
- **Batasan:** tidak mengelola cabang; tidak menyetujui data sendiri; tidak mengubah NBDTS, tingkatan resmi, hasil UKT final, atau status pembayaran.

### 2.3 Kader Dasar, Muda, Madya, Kepala, Utama

- **Siapa:** anggota kader; Kader Dasar tanpa Melati, Kader Muda–Utama Melati merah 1–4 (D-007).
- **Tugas utama:** semua tugas Siswa, **ditambah** mengelola cabang latihan (daftar, profil, roster, jadwal/sesi, absensi, evaluasi siswa, laporan cabang); mengelola jurnal/penelitian (tulis, ajukan, revisi, arsip).
- **Batasan:** cakupan record cabang yang dapat dilihat/diubah mengikuti kebijakan yang disetujui (U-004); delegasi pembuatan UKT Cabang belum diaktifkan tanpa keputusan (U-005); evaluasi sensitif hanya untuk pihak berwenang.

### 2.4 Pendekar Muda, Madya, Kepala, Utama, Besar

- **Siapa:** anggota pendekar; Melati 1–5, desain/warna menunggu referensi (D-008, U-002).
- **Tugas utama:** semua tugas Siswa dan Kader, **ditambah** Data Pembinaan: melihat laporan perkembangan cabang/anggota sesuai akses; meninjau evaluasi siswa/Kader sesuai permission; mencatat pembinaan dan tindak lanjut; melihat tren kegiatan cabang dan keanggotaan; berperan sebagai penguji/reviewer/pejabat UKT **hanya bila permission teknis yang relevan diberikan** (bukan jabatan organisasi baru).
- **Batasan:** sama seperti Kader, ditambah pembatasan permission teknis per tugas UKT (penguji ≠ penanggung jawab ≠ pejabat pengesah pada satu hasil yang sama, kecuali diputuskan lain — lihat `OPEN-DECISIONS.md` N-003).

### 2.5 Admin

- **Siapa:** pengelola sistem yang diberi permission Admin (bukan klasifikasi tingkatan bela diri; satu-satunya klasifikasi non-tingkatan, D-005).
- **Tugas utama:** mengelola akun anggota (buat, cari, ubah, arsip, suspend, aktifkan kembali) dengan NBDTS otomatis; mengelola klasifikasi dan permission teknis; mengelola cabang, konten (materi, kegiatan, pengumuman, galeri), prestasi/sertifikat (review), UKT end-to-end (buat event, kelola peserta/pembayaran, bank soal, sesi ujian, review dan pengesahan hasil, terbitkan sertifikat), laporan dan ekspor, notifikasi, pengaturan organisasi, backup/restore, dan audit log.
- **Batasan:** tidak dapat melihat password asli anggota (D-016); tidak dapat menyetujui prestasi/sertifikat sendiri bila ia juga anggota (pemisahan pengirim–reviewer); tidak mengaktifkan kebijakan yang belum disetujui; perubahan sensitif diaudit.

### 2.6 Peran fungsional UKT (bukan klasifikasi baru)

Peran ini diberikan melalui permission teknis kepada akun yang memenuhi syarat (feature-spec §13; workflows §7):

| Peran fungsional | Tugas | Syarat |
|---|---|---|
| Penguji | Menginput nilai praktik (dan menilai esai bila ditugaskan) | Permission `ukt.score.practical` / `ukt.score.essay`; ditunjuk per event |
| Penanggung jawab UKT | Memeriksa kelengkapan/konsistensi nilai sebelum pengesahan | Permission `ukt.review`; ditunjuk per event |
| Pejabat pengesah | Mengesahkan/menolak hasil UKT; pengesahan memicu perubahan tingkatan | Permission `ukt.approve`; nama/jabatan pejabat menunggu U-011 |
| Petugas verifikasi pembayaran | Memeriksa transaksi aktual dan memverifikasi/menolak pembayaran | Permission `payment.verify` |

Siapa yang memegang peran ini (nama/jabatan organisasi) menunggu U-011. Sistem tidak mengarang nama pejabat.

## 3. Kebutuhan fungsional per modul

Format: ID kebutuhan — deskripsi — aktor — status kebutuhan (**Wajib** / **Rekomendasi** / **Menunggu Keputusan**). Acceptance criteria rinci ada di `workflows-and-acceptance.md` §1–§13. Entitas data merujuk `data-model.md`.

### 3.1 Autentikasi dan akun (REQ-AUTH)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-AUTH-01 | Login dengan NBDTS (`n.145`) + password; pesan error tidak membocorkan keberadaan akun | Semua akun | Wajib |
| REQ-AUTH-02 | Alokasi NBDTS otomatis, unik, permanen, tidak dipakai ulang; concurrency-safe (unique constraint + transaksi/counter atomik) | Admin (pembuatan akun) | Wajib |
| REQ-AUTH-03 | Status akun: menunggu aktivasi, aktif, ditangguhkan, nonaktif/diarsipkan, terkunci | Admin | Wajib |
| REQ-AUTH-04 | Password sementara wajib diganti saat login pertama (bila mekanisme ini dipakai) | Anggota baru | Wajib |
| REQ-AUTH-05 | Reset password: token satu kali pakai + kedaluwarsa, atau reset oleh Admin; password lama tidak pernah ditampilkan | Anggota / Admin | Wajib |
| REQ-AUTH-06 | Rate limit login/reset; rotasi session ID setelah login; invalidasi sesi saat logout; perlindungan CSRF sesuai arsitektur Laravel | Sistem | Wajib |
| REQ-AUTH-07 | Kontak pemulihan akun terverifikasi sebelum dapat digunakan | Anggota | Rekomendasi |
| REQ-AUTH-08 | Audit perubahan status akun dan reset oleh Admin | Sistem | Wajib |

### 3.2 Profil dan keanggotaan (REQ-MEMBER)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-MEMBER-01 | Admin membuat/mencari/mengubah/mengarsipkan/menangguhkan/mengaktifkan akun anggota | Admin | Wajib |
| REQ-MEMBER-02 | Profil anggota: NBDTS, nama, foto, tempat/tanggal lahir, sekolah/pendidikan, alamat, telepon, email opsional, tingkatan, cabang, pelatih, tanggal bergabung, status, kontak darurat | Admin / Anggota (field yang diizinkan) | Wajib |
| REQ-MEMBER-03 | Anggota mengedit field profil yang diizinkan; NBDTS, tingkatan resmi, hasil UKT final, status pembayaran, data tervalidasi tidak dapat diubah sendiri | Anggota | Wajib |
| REQ-MEMBER-04 | Riwayat tingkatan (`rank_histories`): level lama/baru, event UKT, referensi approval, tanggal efektif, pejabat pengesah, alasan | Sistem/Admin | Wajib |
| REQ-MEMBER-05 | Deteksi kemungkinan duplikasi sebelum pembuatan akun; peringatan ditampilkan | Admin | Wajib |
| REQ-MEMBER-06 | Import/export anggota dengan preview, validasi, laporan kesalahan, proses aman | Admin | Rekomendasi |
| REQ-MEMBER-07 | Data wali/persetujuan orang tua untuk anggota di bawah umur | Admin | Menunggu Keputusan (U-016) |
| REQ-MEMBER-08 | Detail data wajib profil dan dokumen anggota — validasi final | Pemilik proyek | Menunggu Keputusan (U-019) |

### 3.3 Dashboard (REQ-DASH)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-DASH-01 | Dashboard per klasifikasi dengan identitas, ringkasan prestasi, kegiatan mendatang, status/riwayat UKT, pembaruan materi | Siswa/Kader/Pendekar | Wajib |
| REQ-DASH-02 | Dashboard Admin: jumlah anggota per klasifikasi/status, cabang, kegiatan/UKT mendatang, antrean verifikasi, aktivitas terbaru | Admin | Wajib |
| REQ-DASH-03 | Navigasi hamburger/sidebar dapat dibuka-tutup, responsif desktop/tablet/ponsel (D-015) | Semua akun | Wajib |
| REQ-DASH-04 | Menu tampil sesuai permission efektif; backend tetap otoritas akses | Semua akun | Wajib |
| REQ-DASH-05 | Statistik publik berupa agregat tanpa data pribadi | Pengunjung | Wajib |

### 3.4 Cabang latihan dan pembinaan (REQ-BRANCH)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-BRANCH-01 | CRUD dan arsip cabang: nama, alamat, lokasi, kontak, jadwal, status, dokumentasi, pelatih/penanggung jawab | Kader/Pendekar/Admin | Wajib |
| REQ-BRANCH-02 | Semua Kader dan Pendekar mendapat akses modul pengelolaan cabang (D-009) | Kader/Pendekar | Wajib |
| REQ-BRANCH-03 | Roster: tautkan anggota yang sudah terdaftar (tanpa profil duplikat); pencarian/filter tingkatan/status; histori afiliasi dipertahankan | Kader/Pendekar/Admin | Wajib |
| REQ-BRANCH-04 | Jadwal/sesi latihan dan absensi (tanpa duplikasi absensi per anggota/sesi kecuali revisi tercatat) | Kader/Pendekar/Admin | Wajib |
| REQ-BRANCH-05 | Evaluasi/perkembangan siswa: tanggal, penilai, catatan, tindak lanjut, tingkat kerahasiaan; hanya pihak berwenang | Kader/Pendekar/Admin | Wajib |
| REQ-BRANCH-06 | Laporan/ringkasan cabang dan Data Pembinaan (Pendekar) | Kader/Pendekar/Admin | Wajib |
| REQ-BRANCH-07 | Cakupan record cabang per Kader/Pendekar (siapa melihat/mengubah cabang mana) | Pemilik proyek | Menunggu Keputusan (U-004) |
| REQ-BRANCH-08 | Aturan keanggotaan di beberapa cabang bersamaan | Pemilik proyek | Menunggu Keputusan (U-012) |

### 3.5 Materi, kegiatan, galeri (REQ-CONTENT)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-CONTENT-01 | Materi: kategori, daftar/detail, lampiran (PDF/video/gambar), tanggal publikasi, pencarian, target tingkatan/audience, status publikasi | Admin (kelola); Anggota (baca) | Wajib |
| REQ-CONTENT-02 | Kegiatan: informasi, periode, target peserta, pendaftaran opsional per kegiatan, kuota opsional, status pendaftaran | Admin (kelola); Anggota (lihat/daftar) | Wajib |
| REQ-CONTENT-03 | Galeri foto/video dengan album, tautan ke kegiatan, status publikasi, alt text | Admin (kelola); Publik (lihat yang terbit) | Wajib |
| REQ-CONTENT-04 | Konten draft/terjadwal/terbit/kedaluwarsa/arsip; draft tidak tampil publik | Admin/Sistem | Wajib |
| REQ-CONTENT-05 | Pendaftaran online untuk kegiatan non-UKT sebagai opsi per kegiatan | Pemilik proyek | Menunggu Keputusan (U-018) |
| REQ-CONTENT-06 | Penanda materi sudah dibuka/dipelajari | Anggota | Rekomendasi |

### 3.6 Prestasi dan sertifikat (REQ-ACH)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-ACH-01 | Anggota menambah/mengedit prestasi sendiri: nama event, penyelenggara, tanggal, tingkat/wilayah, jenis partisipasi `Prestasi`/`Pemasalan`, cabang/kategori, kelas, kelompok umur, hasil, deskripsi, bukti | Anggota | Wajib |
| REQ-ACH-02 | Review Admin: menunggu → disetujui / perlu perbaikan / ditolak, dengan alasan; pengirim tidak menyetujui data sendiri | Admin | Wajib |
| REQ-ACH-03 | Sertifikat pribadi: jenis, judul, penerbit, tanggal terbit, nomor bila ada, file, status verifikasi (mencakup sertifikat UKT, kegiatan PIMPDA, dan jenis lain — D-019) | Anggota/Admin | Wajib |
| REQ-ACH-04 | Admin menerbitkan/menambahkan sertifikat UKT dan kegiatan sesuai kewenangan | Admin | Wajib |
| REQ-ACH-05 | QR/URL verifikasi publik sertifikat (token acak, metadata minimum) | Pemilik proyek | Rekomendasi — menunggu persetujuan (U-017) |
| REQ-ACH-06 | Nomor/format sertifikat dan tanda tangan digital | Pemilik proyek | Menunggu Keputusan (U-017) |

### 3.7 Jurnal/penelitian (REQ-JOURNAL)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-JOURNAL-01 | Jurnal/penelitian: judul, penulis, kategori, abstrak, dokumen, tanggal publikasi, referensi, status tinjauan/publikasi (draft, diajukan, disetujui, perlu revisi, arsip) | Kader/Pendekar | Wajib |
| REQ-JOURNAL-02 | Perlindungan dokumen privat/hak cipta | Sistem | Wajib |

### 3.8 UKT (REQ-UKT)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-UKT-01 | Admin membuat UKT Pimda / UKT Cabang: jadwal, lokasi, periode pendaftaran, eligibility, biaya, kuota, dokumen syarat, status publikasi | Admin | Wajib |
| REQ-UKT-02 | Pendaftaran anggota yang memenuhi syarat; cegah pendaftaran ganda aktif; snapshot biaya dan eligibility | Anggota/Sistem | Wajib |
| REQ-UKT-03 | Ujian teori online: bank soal kategori Keislaman dan Ketapaksucian; pilihan tunggal dan esai; snapshot soal per attempt; durasi; attempt limit; autosave; submit aman/idempotent | Anggota/Sistem | Wajib |
| REQ-UKT-04 | Ujian praktik langsung: rubrik yang dapat dikonfigurasi, kategori penilaian, skala, penguji, waktu, catatan, bukti bila dibutuhkan | Penguji | Wajib |
| REQ-UKT-05 | Alur pengesahan tiga tahap (penguji → penanggung jawab → pejabat berwenang); hasil hanya dipublikasikan setelah disahkan; tingkatan berubah hanya setelah pengesahan final (D-012, D-013) | Penguji/Penanggung jawab/Pejabat | Wajib |
| REQ-UKT-06 | Bobot teori/praktik, ambang lulus, remedial, aturan mengulang — sebagai konfigurasi per kegiatan | Pemilik proyek | Menunggu Keputusan (U-006) |
| REQ-UKT-07 | Jenis/jumlah/durasi/urutan/batas percobaan soal — pengaturan bank soal per sesi | Pemilik proyek | Menunggu Keputusan (U-007) |
| REQ-UKT-08 | Rubrik dan skala nilai praktik — struktur konfigurasi; isi resmi menunggu | Pemilik proyek | Menunggu Keputusan (U-008) |
| REQ-UKT-09 | Kuota, daftar tunggu, dokumen syarat UKT — parameter per kegiatan | Pemilik proyek | Menunggu Keputusan (U-010) |
| REQ-UKT-10 | Siapa boleh membuat/mempublikasikan UKT Cabang (delegasi ke Kader/Pendekar) | Pemilik proyek | Menunggu Keputusan (U-005) |

### 3.9 Pembayaran (REQ-PAY)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-PAY-01 | Pembayaran manual transfer bank/e-wallet (fase awal); simpan nominal, metode, nama pengirim, tanggal, referensi transaksi, bukti, status, reviewer, waktu keputusan, alasan penolakan | Anggota/Admin | Wajib |
| REQ-PAY-02 | Unggah bukti **bukan** verifikasi; verifikasi oleh petugas berwenang setelah memeriksa transaksi aktual | Petugas verifikasi | Wajib |
| REQ-PAY-03 | Biaya, rekening bank, e-wallet, tenggat, refund — dikelola Admin; tanpa nominal/rekening palsu | Pemilik proyek | Menunggu Keputusan (U-009) |
| REQ-PAY-04 | Payment gateway | Pemilik proyek | Menunggu Keputusan (U-014) |

### 3.10 Laporan, notifikasi, bantuan (REQ-REPORT)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-REPORT-01 | Laporan anggota per tingkatan/cabang/status; roster/kehadiran/evaluasi cabang; prestasi per periode/tingkat/kategori/hasil; sertifikat per jenis; UKT (pendaftaran, pembayaran, kehadiran, nilai, keputusan, perubahan tingkat) | Admin/Kader/Pendekar (sesuai izin) | Wajib |
| REQ-REPORT-02 | Ekspor CSV/XLSX/PDF sesuai permission; filter sama dengan tampilan; kolom sensitif dibatasi; ekspor sensitif diaudit | Admin | Wajib |
| REQ-REPORT-03 | Notifikasi in-app: materi/kegiatan baru, jadwal UKT, status pembayaran, jadwal ujian, hasil, verifikasi | Sistem → Anggota/Admin | Wajib |
| REQ-REPORT-04 | Kanal notifikasi eksternal (email/WhatsApp/SMS) | Pemilik proyek | Menunggu Keputusan (U-013) |
| REQ-REPORT-05 | Pusat bantuan/tiket untuk kendala akun, data, pembayaran, teknis | Pemilik proyek | Rekomendasi |

### 3.11 Pengaturan dan operasi (REQ-OPS)

| ID | Kebutuhan | Aktor | Status |
|---|---|---|---|
| REQ-OPS-01 | Pengaturan organisasi, identitas website, template notifikasi, informasi pembayaran resmi (setelah diputuskan) | Admin | Wajib |
| REQ-OPS-02 | Kelola klasifikasi dan metadata Melati; permission dasar per klasifikasi; pengecualian per akun (dengan alasan, diaudit); preview effective permission | Admin | Wajib |
| REQ-OPS-03 | Backup/restore oleh Admin berwenang; audit log; kesehatan sistem dasar | Admin | Wajib |
| REQ-OPS-04 | Domain, hosting, backup produksi, jadwal pemulihan | Pemilik proyek | Menunggu Keputusan (U-015) |
| REQ-OPS-05 | Kebijakan privasi, retensi, dan permintaan penghapusan data | Pemilik proyek | Menunggu Keputusan (U-020) |

## 4. Klasifikasi data dan akses

Sumber: `SECURITY-PRIVACY.md` §1; rincian per field di `PERMISSION-MATRIX.md` §4.

| Kategori | Contoh | Akses default |
|---|---|---|
| Publik | Profil organisasi, kegiatan yang dipublikasikan, galeri yang disetujui, direktori cabang (bila disetujui) | Semua pengunjung |
| Internal | Materi internal, laporan umum cabang, agenda internal | Anggota/level yang diizinkan |
| Pribadi | Alamat, tanggal lahir, nomor HP, data sekolah, kontak darurat | Anggota terkait dan petugas berwenang |
| Sangat terbatas | Dokumen identitas, bukti pembayaran, catatan evaluasi khusus, jawaban/hasil ujian sebelum publikasi | Hanya pihak yang membutuhkan dan diberi izin khusus |
| Rahasia sistem | Password hash, reset token, API key, secret, kredensial database | Tidak ditampilkan; akses operasional sangat terbatas |

Aturan: data pribadi diminimalkan (hanya yang diperlukan organisasi); file privat tidak dapat diakses melalui URL publik yang mudah ditebak; ekspor membatasi kolom sensitif; akses audit log dibatasi.

## 5. State/status dan transisi (ringkas)

Definisi lengkap dan diagram transisi ada di `USER-FLOWS.md` §9 dan dirinci teknis di Tahap 02 (state machine). Ringkasan:

| Entitas | Status | Transisi kunci |
|---|---|---|
| Akun | menunggu aktivasi → aktif → ditangguhkan → aktif; aktif → nonaktif/diarsipkan; aktif → terkunci → aktif | Aktivasi, suspend, arsip, lock otomatis (gagal login), unlock |
| Konten (materi/kegiatan/galeri/pengumuman) | draft → terjadwal → terbit → kedaluwarsa → arsip | Publikasi, jadwal, kedaluwarsa, arsip |
| Cabang | aktif → nonaktif → aktif; aktif/nonaktif → arsip | Arsip tidak menghapus histori anggota |
| Afiliasi cabang | aktif → berakhir (pindah/keluar); histori dipertahankan | Pindah cabang menutup afiliasi lama, membuka yang baru |
| Prestasi | draft → menunggu verifikasi → disetujui / perlu perbaikan / ditolak → (perbaikan) menunggu verifikasi; disetujui → arsip | Review Admin; pengirim tidak menyetujui sendiri |
| Sertifikat | draft → menunggu verifikasi → terverifikasi / perlu perbaikan / ditolak; dicabut (bila berlaku) | Verifikasi Admin; pencabutan tercermin pada verifikasi publik bila QR dipakai |
| Jurnal | draft → diajukan → disetujui / perlu revisi → arsip | Tinjauan sesuai permission |
| UKT event | draft → dipublikasikan/pendaftaran dibuka → pendaftaran ditutup → pembayaran/review → siap ujian → teori/praktik berlangsung → review nilai → disahkan → hasil diterbitkan → arsip | Transisi divalidasi backend; perubahan setelah dimulai berversi/diaudit |
| Pendaftaran UKT | terdaftar → menunggu pembayaran → pembayaran terverifikasi → terkonfirmasi → mengikuti ujian → selesai / tidak lulus / batal | Verifikasi pembayaran memisahkan status |
| Pembayaran | menunggu verifikasi → terverifikasi / ditolak (alasan) | Bukti unggah tidak mengubah status |
| Sesi ujian teori | terjadwal → dibuka → berlangsung → diserahkan (submit/waktu habis) → dinilai | Hanya peserta terkonfirmasi; submit idempotent |
| Hasil UKT | nilai masuk → diperiksa penanggung jawab → disahkan/ditolak pejabat → diterbitkan | Tingkatan berubah hanya setelah disahkan |
| Notifikasi | belum dibaca → dibaca | — |
| Tiket bantuan (bila disetujui) | baru → ditangani → selesai | — |

## 6. Pemisahan wajib / rekomendasi / menunggu keputusan

- **Wajib (rilis awal):** semua REQ berstatus Wajib di §3 — lihat `PRIORITIZED-BACKLOG.md` untuk urutan rilis. Wajib berarti harus ada pada rilis awal agar sistem dapat dipakai operasional (atau pada tahap roadmap yang bersangkutan), kecuali pemilik proyek memindahkan ke backlog.
- **Rekomendasi:** fitur pendukung dari `PROJECT_DECISIONS.md` §C (QR verifikasi sertifikat, pusat bantuan/tiket, notifikasi pengingat, import/export Excel/PDF, laporan kehadiran/evaluasi pembinaan, backup otomatis, pendaftaran online kegiatan tertentu). Rekomendasi tidak diaktifkan bila membawa dampak kebijakan, biaya, atau privasi tanpa persetujuan.
- **Menunggu Keputusan:** U-001, U-002, U-004 s.d. U-020 (U-003 sudah diputuskan menjadi D-020) — rincian, opsi, dan dampak ada di `OPEN-DECISIONS.md`. Selama belum diputuskan, gunakan konfigurasi/placeholder dan jangan hard-code.

## 7. Kebutuhan non-fungsional

| Aspek | Kebutuhan |
|---|---|
| Keamanan | Hash password adaptif (Laravel bawaan); CSRF; validasi backend; otorisasi backend di semua route/API/file/ekspor; anti-IDOR; rate limit login/reset; audit log tindakan sensitif; file privat di luar web root publik; secret hanya di environment (`.env.example` tanpa kredensial nyata) |
| Privasi | Minimisasi data; akses berbasis kebutuhan; kebijakan privasi/retensi/penghapusan dan data di bawah umur menunggu keputusan (U-016, U-020) |
| Kinerja | Pagination daftar besar; ekspor besar via pagination/queue bila perlu; query daftar anggota/cabang/UKT terindeks |
| Aksesibilitas | Kontras, label form, navigasi keyboard, ukuran target sentuh; hamburger/sidebar responsif |
| Zona waktu | Simpan timestamp konsisten; tampilkan Asia/Jakarta (ujian, jadwal, tenggat) |
| Bahasa | Bahasa Indonesia (UI, notifikasi, laporan, dokumen) |
| Backup | Database + file privat; restore diuji berkala (RPO/RTO menunggu keputusan pemilik — jangan mengarang target) |
| Audit | Perubahan NBDTS/status akun, tingkatan, izin, cabang, pembayaran, nilai, pengesahan UKT, sertifikat, ekspor sensitif |

## 8. Konflik dan ambiguitas yang teridentifikasi

Tidak ada konflik langsung antara keputusan yang disetujui (D-001 s.d. D-020) dan sitemap/alur pada Tahap 01. Ambiguitas yang ditemukan dicatat sebagai decision request baru di `OPEN-DECISIONS.md` (N-001 s.d. N-005) dan tidak menghentikan analisis lain:

- N-001: Apakah Siswa boleh melihat daftar anggota cabang lain (direktori internal) atau hanya cabang sendiri?
- N-002: Apakah Kader/Pendekar boleh mengedit profil cabang yang bukan cabang mereka (terkait U-004)?
- N-003: Apakah satu orang boleh merangkap penguji + penanggung jawab + pejabat pengesah pada hasil UKT yang sama?
- N-004: Apakah hasil UKT yang tidak lulus tetap mengubah/mencatat sesuatu pada riwayat tingkatan?
- N-005: Apakah pendaftaran UKT Cabang dibatasi untuk anggota cabang penyelenggara saja?

## 9. Jejak ke sumber

- Modul dan menu: feature-spec §2–§16.
- Entitas dan relasi: data-model.md §1–§8 (accounts, members, member_levels, rank_histories, permissions, branches, branch_memberships, training_sessions, attendance_records, member_evaluations, materials, activities, gallery, achievements, certificates, journals, ukt_events, ukt_registrations, payments, question_banks, exam_sessions, exam_attempts, practical_assessments, exam_scores/ukt_results, notifications, audit_logs, support_tickets, system_settings).
- Alur dan acceptance: workflows-and-acceptance.md §1–§13.
- Keamanan/privasi: SECURITY-PRIVACY.md §1–§9.
- Strategi pengujian: TEST-STRATEGY.md §2–§6 (matriks minimum 15 klasifikasi).
