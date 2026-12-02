# Matriks Akses (Permission Matrix) — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 01 — Finalisasi Kebutuhan Produk dan Sitemap
Status dokumen: Menunggu Review pemilik proyek — **matriks sementara** (sesuai prompt Tahap 01 poin 5)
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber: feature-spec §4–§9, §12–§13; data-model.md §2; `AGENTS.md` §4; `PROJECT_DECISIONS.md` (D-005, D-009, D-012, D-016); `SECURITY-PRIVACY.md` §3; `TEST-STRATEGY.md` §4.

## 1. Prinsip

1. **Klasifikasi bukan jabatan.** Klasifikasi keanggotaan (D-004, D-005) adalah data organisasi yang disepakati. Permission teknis adalah mekanisme perangkat lunak untuk mengamankan tindakan (lihat, tambah, ubah, hapus/arsip, verifikasi, sahkan). Permission teknis **bukan** field jabatan organisasi baru.
2. **Deny by default.** Tanpa permission, akses ditolak. Semua otorisasi diperiksa di backend pada setiap halaman, API, unduhan, ekspor, dan tindakan tulis. Menyembunyikan menu frontend bukan keamanan.
3. **Satu klasifikasi aktif per akun.** Setiap akun memiliki satu klasifikasi aktif sesuai model bisnis. Pengecualian per akun (grant/revoke dengan alasan, diaudit) dimungkinkan bila disetujui — dicatat di `account_permissions` (data-model §2).
4. **Semua Kader dan Pendekar mendapat akses modul pengelolaan cabang** (D-009). Matriks ini tidak mempersempit akses modul tersebut. Yang belum diputuskan adalah **cakupan record** (cabang mana yang dapat dilihat/diubah) — U-004.
5. **Pemisahan tugas UKT.** Penguji, penanggung jawab, dan pejabat pengesah adalah peran fungsional via permission teknis, bukan klasifikasi baru. Pengirim tidak dapat menyetujui datanya sendiri (prestasi, sertifikat, hasil UKT).
6. **Admin tidak dapat melihat password asli anggota** (D-016).
7. Matriks ini **sementara** dan akan difinalisasi di Tahap 02 (arsitektur/permission) dan Tahap 04 (implementasi + tes). Perubahan memerlukan persetujuan pemilik proyek bila menyentuh keputusan organisasi.

## 2. Legenda

| Simbol | Arti |
|---|---|
| ● | Diizinkan |
| ○ | Diizinkan dengan batasan (lihat catatan) |
| — | Tidak diizinkan |
| P | Permission teknis khusus diperlukan (bukan otomatis dari klasifikasi) |

Kolom klasifikasi: **ADM** = Admin; **S1–S4** = Siswa Satu–Empat; **KD** = Kader Dasar; **KM** = Kader Muda; **KMa** = Kader Madya; **KK** = Kader Kepala; **KU** = Kader Utama; **PM** = Pendekar Muda; **PMa** = Pendekar Madya; **PK** = Pendekar Kepala; **PU** = Pendekar Utama; **PB** = Pendekar Besar.

Kader Muda–Utama dan seluruh Pendekar berbagi kolom yang sama dalam matriks ini kecuali dinyatakan lain; perbedaan antar sub-klasifikasi (mis. siapa boleh menjadi penguji) diatur via permission teknis per akun/event, bukan via klasifikasi.

## 3. Matriks akses per modul

### 3.1 Publik dan autentikasi

| Tindakan | Publik | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|---|
| Melihat konten publik terbit (beranda, profil, sejarah, kegiatan, galeri, direktori cabang) | ● | ● | ● | ● | ● |
| Login NBDTS | ● | ● | ● | ● | ● |
| Reset password mandiri (token) | ● | ● | ● | ● | ● |
| Verifikasi sertifikat publik (QR) | ● | ● | ● | ● | ● |
| Melihat konten draft/arsip | — | — | — | — | ● |

Catatan: verifikasi sertifikat publik adalah rekomendasi (U-017), bukan rilis awal.

### 3.2 Profil dan keanggotaan

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Melihat profil sendiri | ● | ● | ● | ● |
| Mengedit field profil sendiri yang diizinkan | ● | ● | ● | ● |
| Mengubah NBDTS / tingkatan resmi / hasil UKT final / status pembayaran sendiri | — | — | — | — |
| Melihat riwayat tingkatan sendiri | ● | ● | ● | ● |
| Membuat akun anggota + alokasi NBDTS | — | — | — | ● |
| Melihat daftar anggota (semua) | — | ○¹ | ○¹ | ● |
| Mengedit data anggota lain | — | — | — | ● |
| Arsip / suspend / aktifkan kembali akun | — | — | — | ● |
| Import / export anggota | — | — | — | ○² |

¹ Batasan U-004/N-001: apakah Kader/Pendekar/Siswa boleh melihat daftar anggota (dan anggota cabang mana) masih menunggu keputusan. Default sementara yang aman: anggota hanya melihat profil sendiri; Kader/Pendekar melihat roster cabang yang mereka kelola (cakupan record mengikuti U-004). Siswa tidak melihat daftar anggota lain.
² Import/export adalah rekomendasi; export membatasi kolom sensitif dan diaudit.

### 3.3 Dashboard

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Dashboard anggota (identitas, ringkasan prestasi, kegiatan, status UKT, materi) | ● | ● | ● | —³ |
| Dashboard Admin (statistik, antrean, aktivitas) | — | — | — | ● |

³ Admin memakai dashboard Admin; bila akun Admin juga anggota, portal anggota diakses sesuai klasifikasi anggotanya secara terpisah.

### 3.4 Materi, kegiatan, galeri

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Membaca materi sesuai tingkatan/audience | ● | ● | ● | ● |
| Membuat / mengedit / memublikasikan materi | — | — | — | ● |
| Melihat info kegiatan | ● | ● | ● | ● |
| Mendaftar kegiatan (bila pendaftaran diaktifkan per kegiatan) | ● | ● | ● | ● |
| Membuat / mengelola kegiatan | — | — | — | ● |
| Melihat galeri publik | ● | ● | ● | ● |
| Mengelola galeri | — | — | — | ● |

### 3.5 Cabang latihan dan pembinaan

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Mengakses modul pengelolaan cabang | — | ●⁴ | ●⁴ | ● |
| Membuat cabang baru | — | ● | ● | ● |
| Mengedit profil cabang | — | ○⁵ | ○⁵ | ● |
| Melihat roster cabang | — | ○⁵ | ○⁵ | ● |
| Menautkan anggota ke roster (tanpa profil duplikat) | — | ● | ● | ● |
| Membuat sesi / mencatat absensi | — | ● | ● | ● |
| Mengisi evaluasi siswa | — | ● | ● | ● |
| Melihat evaluasi sensitif | — | ○⁶ | ○⁶ | ● |
| Melihat laporan cabang | — | ● | ● | ● |
| Melihat Data Pembinaan (laporan perkembangan, tren) | — | — | ● | ● |
| Meninjau evaluasi siswa/Kader | — | — | ● | ● |
| Mengarsipkan cabang | — | — | — | ● |
| Mengatur visibilitas publik cabang | — | — | — | ● |

⁴ D-009: semua Kader dan Pendekar mendapat akses modul pengelolaan cabang. Tidak dipersempit.
⁵ Cakupan record menunggu U-004: default sementara — Kader/Pendekar mengelola cabang yang menjadi tanggung jawabnya; pengeditan cabang di luar tanggung jawabnya menunggu keputusan (N-002). Jangan memperluas paparan data pribadi sebelum keputusan.
⁶ Evaluasi sensitif hanya untuk pihak berwenang (penilai, pengelola cabang terkait, Admin, Pendekar dengan permission).

### 3.6 Prestasi dan sertifikat

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Menambah / mengedit prestasi sendiri | ● | ● | ● | ●⁷ |
| Menambah / mengedit prestasi anggota lain | — | — | — | ○⁸ |
| Menyetujui / meminta perbaikan / menolak prestasi | — | — | — | ● |
| Menyetujui prestasi sendiri | — | — | — | — |
| Mengunggah sertifikat sendiri | ● | ● | ● | ●⁷ |
| Memverifikasi sertifikat anggota | — | — | — | ● |
| Menerbitkan sertifikat UKT / kegiatan | — | — | — | ● |
| Mengunduh file bukti/sertifikat privat | ○⁹ | ○⁹ | ○⁹ | ● |

⁷ Admin yang juga anggota mengikuti aturan anggota untuk datanya sendiri.
⁸ Admin dapat menambahkan catatan atas nama anggota sesuai kewenangan (feature-spec §9) — bukan mengubah hasil terverifikasi diam-diam.
⁹ File privat hanya untuk pemilik, reviewer berwenang, dan Admin; tidak via URL publik yang mudah ditebak.

### 3.7 Jurnal/penelitian

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Menulis / mengajukan jurnal | — | ● | ● | ● |
| Meninjau jurnal (disetujui / perlu revisi) | — | P¹⁰ | P¹⁰ | ● |
| Membaca jurnal yang disetujui (sesuai audience) | ● | ● | ● | ● |

¹⁰ Reviewer jurnal ditunjuk via permission teknis; daftar reviewer menunggu keputusan organisasi (terkait U-011).

### 3.8 UKT, pembayaran, ujian

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Melihat event UKT terbit + mendaftar (bila memenuhi syarat) | ● | ● | ● | ● |
| Membuat / memublikasikan event UKT Pimda | — | — | — | ● |
| Membuat / memublikasikan event UKT Cabang | — | ○¹¹ | ○¹¹ | ● |
| Mengunggah bukti pembayaran sendiri | ● | ● | ● | ● |
| Memverifikasi / menolak pembayaran | — | — | — | P¹² |
| Mengelola bank soal | — | — | — | ● |
| Mengikuti ujian teori (peserta terkonfirmasi, sesuai jadwal) | ● | ● | ● | —¹³ |
| Menginput nilai praktik (penguji) | — | P¹⁴ | P¹⁴ | P¹⁴ |
| Menilai esai | — | P¹⁴ | P¹⁴ | P¹⁴ |
| Memeriksa nilai (penanggung jawab UKT) | — | P¹⁴ | P¹⁴ | P¹⁴ |
| Mengesahkan hasil UKT (pejabat berwenang) | — | P¹⁴ | P¹⁴ | P¹⁴ |
| Melihat hasil sendiri (setelah dipublikasikan) | ● | ● | ● | ● |
| Melihat nilai/hasil peserta lain sebelum publikasi | — | — | — | P¹² |

¹¹ Delegasi pembuatan UKT Cabang ke Kader/Pendekar menunggu U-005 — rancangan awal hanya Admin.
¹² Petugas verifikasi pembayaran ditunjuk via permission `payment.verify`; dapat dipegang Admin atau pihak yang ditunjuk.
¹³ Admin mengikuti ujian hanya bila ia juga peserta terdaftar sebagai anggota (peran dipisah).
¹⁴ Peran fungsional UKT (penguji / penanggung jawab / pejabat pengesah) diberikan via permission teknis per event; siapa memegangnya menunggu U-011. Satu orang merangkap peran pada hasil yang sama menunggu N-003.

### 3.9 Laporan, notifikasi, bantuan

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Melihat laporan cabang sendiri | — | ● | ● | ● |
| Melihat laporan pembinaan / tren keanggotaan | — | — | ● | ● |
| Melihat laporan organisasi (anggota, UKT, pembayaran, prestasi) | — | — | — | ● |
| Mengekspor laporan (CSV/XLSX/PDF) | — | ○¹⁵ | ○¹⁵ | ● |
| Menerima notifikasi in-app | ● | ● | ● | ● |
| Mengirim notifikasi | — | — | — | ● |
| Mengajukan tiket bantuan | ● | ● | ● | ● |
| Menangani tiket bantuan | — | — | — | ●¹⁶ |

¹⁵ Ekspor Kader/Pendekar terbatas pada laporan cabang/pembinaan sesuai izin; kolom sensitif dibatasi; ekspor sensitif diaudit.
¹⁶ Pusat bantuan/tiket adalah rekomendasi yang menunggu persetujuan scope.

### 3.10 Pengaturan, audit, sistem

| Tindakan | S1–S4 | KD–KU | PM–PB | ADM |
|---|---|---|---|---|
| Mengganti password sendiri | ● | ● | ● | ● |
| Mengelola klasifikasi + permission teknis | — | — | — | ●¹⁷ |
| Melihat audit log | — | — | — | ●¹⁸ |
| Backup / restore | — | — | — | ●¹⁸ |
| Mengubah pengaturan organisasi / rekening resmi | — | — | — | ● |
| Melihat password anggota lain | — | — | — | — |

¹⁷ Termasuk pencegahan penguncian seluruh akun Admin tanpa jalur pemulihan.
¹⁸ Hanya Admin berwenang; akses audit log dibatasi dan dicatat bila diperlukan.

## 4. Klasifikasi data dan pihak yang mengakses

Sumber: `SECURITY-PRIVACY.md` §1; `PRODUCT-REQUIREMENTS.md` §4.

| Kategori | Contoh data | Yang boleh mengakses |
|---|---|---|
| Publik | Profil organisasi, kegiatan terbit, galeri disetujui, direktori cabang (bila disetujui) | Semua pengunjung |
| Internal | Materi internal, laporan umum cabang, agenda internal, jurnal disetujui | Anggota sesuai tingkatan/audience; Admin |
| Pribadi | Alamat, tanggal lahir, nomor HP, data sekolah, kontak darurat, foto profil | Anggota terkait; Admin; pengelola cabang terkait (seperlunya, mengikuti U-004) |
| Sangat terbatas | Dokumen identitas, bukti pembayaran, catatan evaluasi khusus, jawaban/hasil ujian sebelum publikasi, file prestasi/sertifikat privat | Hanya pihak yang membutuhkan dan diberi izin khusus (pemilik, reviewer, petugas verifikasi, penguji, pejabat pengesah) |
| Rahasia sistem | Password hash, reset token, API key, secret, kredensial database | Tidak ditampilkan; akses operasional sangat terbatas |

Aturan tambahan:
- Pencarian NBDTS tidak boleh membocorkan data anggota kepada pengguna yang tidak berwenang.
- File privat disimpan di luar web root publik / storage privat; unduhan lewat endpoint terotorisasi atau URL sementara yang tidak dapat ditebak.
- Error log dan audit log tidak boleh mengekspos password, token, data pribadi lengkap, atau bukti transaksi.
- Evaluasi sensitif dan hasil ujian sebelum publikasi tidak terlihat oleh anggota lain.

## 5. Permission teknis (usulan kunci — finalisasi Tahap 02)

Permission teknis dihitung secara deterministik dari klasifikasi + pengecualian per akun, diperiksa di server (data-model §2). Daftar kunci di bawah adalah **usulan**; nama kunci final ditetapkan di Tahap 02 (kontrak API/permission).

| Kelompok | Permission (usulan) | Pemegang default |
|---|---|---|
| Anggota | `member.create`, `member.view`, `member.edit`, `member.archive`, `member.suspend` | Admin |
| Profil | `profile.edit.own` | Semua anggota |
| Cabang | `branch.view`, `branch.create`, `branch.edit`, `branch.archive`, `branch.roster.manage`, `branch.attendance.record`, `branch.evaluation.create`, `branch.evaluation.view.sensitive`, `branch.report.view` | Kader/Pendekar/Admin (cakupan record mengikuti U-004) |
| Materi/kegiatan | `content.create`, `content.publish`, `material.view` | Admin (kelola); anggota (baca sesuai audience) |
| Prestasi | `achievement.submit.own`, `achievement.review` | Anggota (kirim); Admin (review) |
| Sertifikat | `certificate.submit.own`, `certificate.verify`, `certificate.issue` | Anggota (unggah); Admin (verifikasi/terbit) |
| Jurnal | `journal.submit`, `journal.review` | Kader/Pendekar (tulis); reviewer ditunjuk (tinjau) |
| UKT | `ukt.create`, `ukt.publish`, `ukt.register`, `ukt.score.practical`, `ukt.score.essay`, `ukt.review`, `ukt.approve` | Admin (buat/terbit); peserta (daftar); peran fungsional ditunjuk |
| Pembayaran | `payment.verify` | Petugas verifikasi ditunjuk |
| Laporan | `report.view`, `report.export`, `report.export.sensitive` | Admin; Kader/Pendekar (laporan cabang/pembinaan) |
| Pengaturan | `settings.manage`, `permission.manage`, `audit.view`, `backup.manage` | Admin berwenang |
| Sistem | `admin.access` | Admin |

## 6. Yang masih menunggu keputusan (dampak pada matriks)

- **U-004** — Cakupan record cabang per Kader/Pendekar: matriks di atas memberi akses modul (D-009) tetapi membatasi edit/roster/evaluasi sensitif pada cabang tanggung jawab sebagai default sementara. Keputusan final sebelum produksi.
- **U-005** — Delegasi pembuatan UKT Cabang ke Kader/Pendekar: default sementara hanya Admin.
- **U-011** — Siapa memegang peran fungsional UKT (penguji, penanggung jawab, pejabat pengesah) dan reviewer jurnal: memakai istilah generik + permission teknis sampai ada keputusan.
- **N-001** — Apakah Siswa boleh melihat daftar anggota (direktori internal)? Default sementara: tidak.
- **N-002** — Apakah Kader/Pendekar boleh mengedit profil cabang di luar tanggung jawabnya? Default sementara: tidak.
- **N-003** — Apakah satu orang boleh merangkap penguji + penanggung jawab + pejabat pengesah pada hasil yang sama? Default sementara: tidak (pemisahan tugas), menunggu keputusan.
- **U-016 / U-020** — Data di bawah umur/wali dan kebijakan privasi/retensi: memengaruhi akses data pribadi; default sementara minimisasi data + akses terbatas.

## 7. Uji matriks (acuan Tahap 10)

Sesuai `TEST-STRATEGY.md` §4, uji paling tidak: Admin; Siswa Satu–Empat; Kader Dasar/Muda/Madya/Kepala/Utama; Pendekar Muda/Madya/Kepala/Utama/Besar. Setiap klasifikasi mendapat menu sesuai permission efektif; setiap endpoint memeriksa permission server-side; semua Kader/Pendekar memiliki akses modul cabang; Siswa ditolak dari aksi pengelolaan cabang via URL/API langsung; anggota tidak dapat mengubah NBDTS/nilai final/status pembayaran/tingkat resmi sendiri; pengguna tidak dapat mengunduh dokumen anggota lain tanpa izin; akun suspend/nonaktif/locked tidak dapat memakai sesi aktif yang masih berlaku.
