# Test Strategy — PIMPDA 145

## 1. Prinsip

- Uji perilaku yang terlihat pengguna dan aturan bisnis, bukan hanya keberadaan tombol/halaman.
- Setiap fitur dilengkapi tes jalur sukses, validasi gagal, batas akses, dan regresi.
- Test harus memakai database/environment terpisah; jangan menjalankan data fixture pada produksi.
- Test harus repeatable dan tidak bergantung pada data pribadi nyata.
- Gunakan unit, integration, feature/API, end-to-end, security, accessibility, dan manual UAT sesuai risiko.
- Jangan mengklaim coverage tertentu kecuali alat benar-benar mengukurnya.

## 2. Jenis tes dan kapan digunakan

| Jenis | Menguji | Contoh |
|---|---|---|
| Unit | Fungsi/domain kecil | NBDTS formatter, eligibility checker, status transition |
| Integration | Interaksi database/service | Transaksi alokasi NBDTS, relasi anggota-cabang |
| Feature/API | Endpoint dan authorization | Kader dapat mengakses modul cabang; Siswa ditolak dari operasi cabang |
| End-to-end | Alur lintas halaman | Daftar UKT → bayar → diverifikasi → ujian → disahkan |
| Security | Risiko akses/serangan | IDOR, XSS, CSRF, brute force, file access |
| UI/accessibility | Kemudahan penggunaan | Keyboard, kontras, label, mobile sidebar |
| Performance | Respons dan skala | Pagination, export, query daftar anggota |
| UAT | Kesesuaian operasional | Admin mengelola anggota dan UKT sesuai SOP organisasi |

## 3. Data test

- Gunakan anggota fiktif dengan NBDTS khusus test atau fixture internal; jangan menggunakan nomor/identitas anggota nyata di repo.
- Siapkan satu akun per klasifikasi yang dibutuhkan untuk permission testing.
- Siapkan cabang, event, pembayaran, dokumen, dan soal simulasi.
- Jangan memasukkan rekening, password, nomor telepon, atau bukti transfer nyata.
- Reset database test melalui migration/fixture yang aman.

## 4. Matriks minimum permission

Uji paling tidak: Admin; Siswa Satu, Dua, Tiga, Empat; Kader Dasar, Muda, Madya, Kepala, Utama; Pendekar Muda, Madya, Kepala, Utama, Besar.

- Setiap klasifikasi mendapat menu sesuai permission efektif.
- Setiap endpoint memeriksa permission server-side.
- Semua Kader dan Pendekar memiliki akses modul pengelolaan cabang sesuai keputusan.
- Siswa tidak dapat mengakses aksi pengelolaan cabang melalui URL/API langsung kecuali ada izin eksplisit baru.
- Anggota tidak dapat mengubah NBDTS, nilai final, status pembayaran, atau tingkat resmi sendiri.
- Pengguna tidak dapat mengunduh dokumen anggota lain tanpa izin.
- Akun suspend/nonaktif/locked tidak dapat menggunakan sesi aktif yang masih berlaku.

## 5. Test kritis per domain

### NBDTS dan akun
- Urutan format `1.145`, `2.145`, dst.
- Alokasi paralel tidak menghasilkan duplicate.
- NBDTS tidak berubah saat level/cabang berubah.
- Nomor akun nonaktif tidak digunakan ulang.
- Password tidak ada di plaintext storage/log/UI.
- Reset token single-use dan kedaluwarsa.

### Cabang
- Kader dan Pendekar punya akses modul.
- Satu member record dapat ditautkan ke cabang; jangan membuat profil duplikat.
- Riwayat afiliasi tidak hilang saat pindah.
- Absensi duplikat ditolak atau dikoreksi melalui alur tercatat.

### Prestasi/sertifikat
- `Prestasi` dan `Pemasalan` terpisah.
- Status review dan alasan keputusan tersimpan.
- Pengirim tidak dapat menyetujui data sendiri.
- File privat tidak dapat dibuka melalui URL publik.

### UKT dan pembayaran
- Event draft tidak tersedia untuk pendaftaran.
- Pendaftaran di luar waktu/eligibility ditolak di backend.
- Kuota tidak terlampaui akibat request bersamaan bila kuota diaktifkan.
- Upload bukti pembayaran tidak mengubah status menjadi terverifikasi.
- Hanya peserta terdaftar/terverifikasi yang memenuhi syarat dapat masuk ujian.
- Autosave dan submit ujian konsisten saat refresh/network retry.
- Submit berulang tidak menggandakan hasil.
- Hasil praktik dan teori tersimpan terpisah.
- Approval tidak dapat dilewati.
- Rank change hanya setelah approval final.
- Koreksi hasil setelah approval memiliki alasan dan audit trail.

### Laporan dan ekspor
- Filter layar dan ekspor sama.
- Kolom sensitif dikecualikan untuk user yang tidak memiliki izin.
- Total cocok dengan jumlah baris hasil query.
- Ekspor sensitif diaudit.

## 6. Regresi minimum sebelum merge

- Login/logout/reset.
- Navigation/permission per klasifikasi.
- Pembuatan anggota dan NBDTS.
- Profil dan riwayat tingkatan.
- Pengelolaan cabang.
- Materi/kegiatan publikasi.
- Input/review prestasi.
- Pembayaran dan seluruh tahapan UKT jika modul terkait berubah.
- Download dokumen dan export.
- Existing routes/pages tidak rusak.
- Migration fresh install dan upgrade path jika memungkinkan.

## 7. Bukti tes

Catat untuk setiap run:
- tanggal dan environment;
- commit/branch;
- perintah tes;
- hasil (pass/fail/skipped/not run);
- alasan tes dilewati;
- bug yang ditemukan;
- bukti atau log yang aman;
- reviewer/approval UAT bila ada.

Jangan lampirkan secret, dokumen anggota, atau payment proof ke laporan.
