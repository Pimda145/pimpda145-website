# Backlog Prioritas — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 01 — Finalisasi Kebutuhan Produk dan Sitemap
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber: `PRODUCT-REQUIREMENTS.md` §3; `DEVELOPMENT-ROADMAP.md` Tahap 04–11; `PROJECT_DECISIONS.md` §C (rekomendasi); `OPEN-DECISIONS.md`.
Aturan: tidak ada kebutuhan utama yang dihapus — yang tidak masuk rilis awal dipindahkan ke backlog tahap lanjutan, bukan dibuang.

## 1. Cara membaca

- **Rilis Awal (MVP):** scope minimum agar sistem dapat dipakai operasional oleh organisasi: akun + profil + cabang + materi/kegiatan + prestasi/sertifikat + UKT end-to-end + pembayaran manual + laporan dasar + notifikasi in-app. Disusun mengikuti urutan dependensi roadmap (Tahap 04 → 09).
- **Backlog Tahap Lanjutan:** kebutuhan yang tetap wajib/rekomendasi tetapi dapat ditunda ke rilis berikutnya tanpa menghalangi operasional awal, atau yang menunggu keputusan pemilik proyek.
- **Tidak masuk rilis awal** bukan berarti dibatalkan. Setiap item backlog tetap terlacak dengan alasan penundaan dan tahap/gerbang yang membutuhkannya.
- Prioritas: **P0** = wajib rilis awal; **P1** = penting, rilis berikutnya; **P2** = lanjutan/opsional, menunggu keputusan atau kapasitas.

## 2. Scope Rilis Awal (MVP) — P0

Rilis awal mencakup seluruh kebutuhan berstatus **Wajib** pada `PRODUCT-REQUIREMENTS.md` §3, dilaksanakan bertahap sesuai roadmap. Ringkasan per tahap roadmap:

### Tahap 04 — Fondasi, Database, Autentikasi, Otorisasi (P0)

| Item | Kebutuhan | Bukti selesai |
|---|---|---|
| Setup Laravel + MySQL sesuai D-020; `.env.example` tanpa kredensial nyata | D-020 | Aplikasi jalan lokal |
| Migration tabel inti: accounts, members, member_levels, rank_histories, permissions, level_permissions, account_permissions | data-model §1–2 | Migration berjalan di database test kosong |
| Login NBDTS, alokasi NBDTS atomik, status akun, logout, reset password, rate limit, session protection | REQ-AUTH-01 s.d. 06, 08 | Tes concurrency NBDTS; tes reset |
| Otorisasi backend + audit log dasar | AGENTS.md §4 | Direct request tanpa izin ditolak |
| Tes dasar akses/penolakan | TEST-STRATEGY §4 | Laporan tes |

### Tahap 05 — Profil, Keanggotaan, Dashboard per Tingkatan (P0)

| Item | Kebutuhan | Bukti selesai |
|---|---|---|
| Siklus hidup anggota (buat/cari/ubah/arsip/suspend/aktifkan) + deteksi duplikasi | REQ-MEMBER-01, 05 | CRUD + peringatan duplikasi |
| Profil anggota + field yang boleh diedit sendiri; riwayat tingkatan | REQ-MEMBER-02 s.d. 04 | Profil + histori |
| Dashboard Siswa/Kader/Pendekar/Admin + shell hamburger/sidebar responsif | REQ-DASH-01 s.d. 04 | Semua klasifikasi terdeteksi benar |
| Kelola klasifikasi + metadata Melati (placeholder Pendekar) + permission dasar | REQ-OPS-02 | Preview effective permission |

### Tahap 06 — Cabang Latihan, Pembinaan, Materi, Kegiatan, Galeri (P0)

| Item | Kebutuhan | Bukti selesai |
|---|---|---|
| Modul cabang: CRUD/arsip, profil, roster (tautkan anggota), jadwal/sesi, absensi, evaluasi, laporan | REQ-BRANCH-01 s.d. 06 | Akses Kader/Pendekar teruji |
| Materi (kategori, lampiran, audience, publikasi) | REQ-CONTENT-01 | Materi tampil sesuai tingkatan |
| Kegiatan (info, periode, target, pendaftaran opsional) + galeri + pengumuman | REQ-CONTENT-02 s.d. 04 | Draft tidak tampil publik |
| Data Pembinaan Pendekar (laporan perkembangan, tinjau evaluasi, tindak lanjut) | feature-spec §8 | Laporan pembinaan tampil |

### Tahap 07 — Prestasi, Sertifikat, Jurnal/Penelitian (P0)

| Item | Kebutuhan | Bukti selesai |
|---|---|---|
| Prestasi diri (`Prestasi`/`Pemasalan`) + antrean review Admin | REQ-ACH-01, 02 | Pengirim tidak menyetujui sendiri |
| Sertifikat (unggah, verifikasi, terbitkan UKT/kegiatan) | REQ-ACH-03, 04 | File privat terlindungi |
| Jurnal/penelitian Kader/Pendekar (tulis, ajukan, tinjau, arsip) | REQ-JOURNAL-01, 02 | Status tinjauan tercatat |

### Tahap 08 — UKT Pimda, UKT Cabang, Pembayaran, Ujian, Kenaikan Tingkat (P0)

| Item | Kebutuhan | Bukti selesai |
|---|---|---|
| Event UKT Pimda/Cabang + pendaftaran + eligibility + snapshot biaya | REQ-UKT-01, 02 | Event draft tidak menerima pendaftaran |
| Pembayaran manual + unggah bukti + verifikasi petugas | REQ-PAY-01, 02 | Bukti ≠ terverifikasi |
| Bank soal (Keislaman, Ketapaksucian; pilihan tunggal + esai) + sesi ujian + autosave + submit idempotent | REQ-UKT-03 | Hanya peserta sah dapat ujian |
| Ujian praktik + rubrik konfigurasi | REQ-UKT-04 | Nilai teori/praktik terpisah |
| Pengesahan tiga tahap + perubahan tingkatan transaksional + sertifikat hasil | REQ-UKT-05 | Level berubah hanya setelah pengesahan |
| Semua angka kebijakan (biaya, bobot, ambang, kuota) sebagai konfigurasi | U-006–U-010 | Tidak ada angka hard-code |

### Tahap 09 — Admin Lanjutan, Notifikasi, Laporan, Bantuan, Pengaturan (P0)

| Item | Kebutuhan | Bukti selesai |
|---|---|---|
| Laporan (anggota, cabang, prestasi, UKT, pembayaran) + ekspor sesuai permission | REQ-REPORT-01, 02 | Filter layar = ekspor |
| Notifikasi in-app | REQ-REPORT-03 | Notifikasi sampai ke penerima tepat |
| Pengaturan organisasi + template notifikasi + audit viewer | REQ-OPS-01, 03 | Pengaturan sensitif diaudit |
| Backup/restore + kesehatan sistem dasar | REQ-OPS-03 | Restore diuji di lingkungan aman |

### Tahap 10–11 — QA, UAT, Deployment (P0, gerbang)

Pengujian menyeluruh (TEST-STRATEGY), UAT dengan skenario organisasi, deployment terkendali setelah U-015 diputuskan. Bukan fitur baru, tetapi syarat rilis.

## 3. Backlog Tahap Lanjutan

### P1 — Penting, rilis berikutnya (tetap dibutuhkan, dapat ditunda)

| # | Item | Kebutuhan | Alasan penundaan | Tahap/gerbang |
|---|---|---|---|---|
| B-01 | Import/export anggota (Excel) dengan preview + validasi + laporan kesalahan | REQ-MEMBER-06 | Operasional awal dapat memakai input manual; import massal berisiko duplikasi bila belum ada SOP | 05 (lanjutan) |
| B-02 | Laporan kehadiran dan evaluasi pembinaan (laporan lanjutan) | PROJECT_DECISIONS §C.5 | Laporan dasar sudah ada di rilis awal; laporan pembinaan mendalam menyusul | 09 (lanjutan) |
| B-03 | Notifikasi pengingat jadwal UKT, tenggat pembayaran, kegiatan | PROJECT_DECISIONS §C.3 | Notifikasi peristiwa sudah ada; pengingat terjadwal butuh scheduler + keputusan kanal | 09 (lanjutan) |
| B-04 | Pendaftaran online kegiatan non-UKT (bila diputuskan) | U-018 | Opsi per kegiatan; menunggu keputusan | 06 (lanjutan) |
| B-05 | Backup otomatis + uji pemulihan berkala (otomatisasi) | PROJECT_DECISIONS §C.6 | Backup manual + restore teruji sudah ada di rilis awal; otomatisasi menyusul | 09/11 |
| B-06 | Pengajuan pindah cabang oleh anggota (bila diputuskan) | N-009 | Alur pengelola sudah ada (F-06); pengajuan mandiri menambah alur persetujuan | 06 (lanjutan) |
| B-07 | Penanda materi sudah dibuka/dipelajari | REQ-CONTENT-06 | Nice-to-have; jangan disamakan dengan penguasaan materi | 06 (lanjutan) |

### P2 — Lanjutan/opsional, menunggu keputusan atau kapasitas

| # | Item | Kebutuhan | Alasan penundaan | Tahap/gerbang |
|---|---|---|---|---|
| B-08 | QR/URL verifikasi publik sertifikat | REQ-ACH-05, U-017 | Rekomendasi; butuh persetujuan + tinjauan privasi | 07 (lanjutan) |
| B-09 | Pusat bantuan/tiket | REQ-REPORT-05 | Rekomendasi; butuh persetujuan scope | 09 (lanjutan) |
| B-10 | Kanal notifikasi eksternal (email/WhatsApp/SMS) | U-013 | Butuh keputusan + provider (+biaya) | 09 (lanjutan) |
| B-11 | Payment gateway | U-014 | Butuh keputusan + provider (+biaya); pembayaran manual memadai untuk awal | 08 (lanjutan) |
| B-12 | Tanda tangan digital sertifikat | U-017 | Butuh keputusan; metadata fleksibel sudah disiapkan | 07 (lanjutan) |
| B-13 | Ekspor/import lanjutan (format tambahan, antrean ekspor besar) | PROJECT_DECISIONS §C.4 | Ekspor dasar sudah ada; antrean untuk volume besar menyusul | 09 (lanjutan) |

## 4. Keputusan yang memblokir scope (bukan backlog biasa)

Item berikut bukan sekadar backlog — jawabannya menentukan apakah bagian rilis awal dapat diselesaikan final. Bila tidak dijawab sebelum tahap yang bersangkutan, tahap tersebut berstatus Terhambat pada bagian yang terdampak (bukan diisi karangan):

| Keputusan | Memblokir | Tenggat jawab |
|---|---|---|
| U-004 (cakupan data cabang) | Finalisasi record scope Tahap 02/06; produksi | Sebelum Tahap 06 selesai |
| U-006, U-007, U-008 (bobot, soal, rubrik) | Logika kelulusan + penilaian final Tahap 08 | Sebelum simulasi UKT Tahap 08 |
| U-009 (biaya/rekening) | Petunjuk pembayaran nyata Tahap 08 | Sebelum UKT nyata pertama |
| U-011 (pejabat pengesah) | Penunjukan peran UKT Tahap 08 | Sebelum simulasi UKT Tahap 08 |
| U-015 (hosting/domain) | Deployment Tahap 11 | Sebelum Tahap 11 |
| U-016 (data di bawah umur) | Kebijakan data anggota Tahap 05 | Sebelum pengumpulan data anggota nyata |
| U-020 (privasi/retensi) | Go-live | Sebelum go-live (SECURITY-PRIVACY §9) |
| U-001/U-002 (aset resmi) | Visual final Tahap 03/05 | Sebelum Tahap 03 selesai |

## 5. Prinsip prioritisasi yang dipakai

1. **Dependensi dulu:** fondasi (auth/NBDTS/permission) sebelum modul bisnis; keanggotaan sebelum cabang; cabang sebelum UKT.
2. **Risiko privasi/keamanan dulu:** kontrol akses, file privat, audit, dan verifikasi pembayaran tidak ditunda.
3. **Operasional inti dulu:** alur yang dipakai setiap hari (anggota, cabang, UKT, pembayaran) sebelum fitur pendukung (tiket, pengingat, QR).
4. **Keputusan mahal ditunda, bukan dihapus:** gateway, kanal eksternal, dan tanda tangan digital menunggu keputusan + anggaran.
5. **Tidak ada angka/kebijakan yang dikarang** untuk mempercepat rilis — konfigurasi kosong lebih baik daripada angka palsu yang menjadi permanen (R-019).
