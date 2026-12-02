# Alur Pengguna dan Kriteria Penerimaan — PIMPDA 145

Gunakan daftar ini sebagai kriteria minimum. Sesuaikan nama perintah dan framework dengan repository aktual. Jangan menyatakan tugas selesai jika tes yang relevan belum dijalankan atau keterbatasannya belum dijelaskan.

## 1. Alokasi NBDTS dan pembuatan anggota

**Alur:** Admin membuka Tambah Anggota → mengisi identitas dan klasifikasi → sistem memeriksa kemungkinan duplikasi → transaksi mengalokasikan NBDTS berikutnya → record akun/anggota tersimpan → proses aktivasi/password sementara diterbitkan dengan aman → anggota dapat login.

**Penerimaan:**
- Format pertama `1.145`, berikutnya `2.145`, dst.
- Unique constraint NBDTS aktif di database.
- Pembuatan paralel tidak menghasilkan nomor sama.
- Kegagalan proses tidak meninggalkan akun/anggota setengah jadi.
- Nomor tidak digunakan ulang; NBDTS tidak berubah saat level/cabang berubah atau akun dinonaktifkan.
- Peringatan duplikasi tampil untuk identitas yang berpotensi sama.
- Password tidak pernah tampil di UI, database plaintext, log, atau export.

## 2. Autentikasi dan permission

**Penerimaan:**
- Login menerima NBDTS dan password.
- Kesalahan login tidak membocorkan apakah akun terdaftar.
- Percobaan login/recovery dibatasi.
- Akun suspend/nonaktif/locked tidak dapat memakai halaman terlindungi.
- Menu sesuai permission efektif.
- Permintaan langsung ke API/URL tanpa izin ditolak server-side.
- Semua Kader dan Pendekar memiliki akses modul pengelolaan cabang.
- Perubahan permission diaudit.
- Reset Admin tidak membuka password yang sedang dipakai.

## 3. Operasional cabang

**Alur:** Kader/Pendekar mengakses modul cabang → mengelola profil/jadwal → menautkan anggota yang sudah terdaftar → mencatat kehadiran → mengisi evaluasi → Admin dapat melihat laporan sesuai kewenangan.

**Penerimaan:**
- Semua Kader/Pendekar dapat membuka modul cabang.
- Identitas anggota ditautkan ke record yang ada, bukan diduplikasi.
- Afiliasi lama tetap tercatat setelah perpindahan.
- Absensi ganda ditolak atau diperbaiki melalui alur revisi yang tercatat.
- Evaluasi sensitif hanya terlihat pihak yang berwenang.
- Arsip cabang tidak menghapus histori anggota.

## 4. Pengajuan prestasi

**Alur:** Anggota menambah prestasi → upload bukti → status menunggu → Admin review → disetujui/perlu perbaikan/ditolak → anggota mendapat notifikasi.

**Penerimaan:**
- `Prestasi` dan `Pemasalan` merupakan nilai berbeda.
- Hasil/kelas/umur/kategori dapat dicari dan direkap.
- Penginput tidak dapat menyetujui rekamannya sendiri.
- Penolakan/perbaikan disertai alasan.
- Data terverifikasi memiliki reviewer dan timestamp.
- Bukti privat kecuali kebijakan publik mengizinkan.

## 5. Pembuatan UKT dan pendaftaran

**Alur:** Admin membuat event → mengatur jenis, syarat, jadwal, biaya, kuota (jika dipakai) → mempublikasikan → anggota yang memenuhi syarat mendaftar → sistem membuat registration → anggota mengunggah bukti → Admin memeriksa transaksi sebenarnya → pendaftaran dikonfirmasi.

**Penerimaan:**
- UKT Pimda dan UKT Cabang dibedakan sebagai tipe event.
- Event draft/unpublished tidak menerima pendaftaran.
- Pendaftaran di luar periode ditolak backend.
- Anggota tidak memenuhi syarat tidak dapat mendaftar.
- Pendaftaran ganda aktif dicegah kecuali aturan event mengizinkan.
- Kuota tidak terlampaui pada request bersamaan bila kuota aktif.
- Upload bukti tidak otomatis mengubah status menjadi terverifikasi.
- Reviewer, status, waktu, dan alasan tercatat.
- Biaya disimpan sebagai snapshot historis.

## 6. Ujian teori online

**Alur:** Peserta yang dikonfirmasi mendapat akses → ujian dibuka sesuai waktu lokal Jakarta → soal tampil → jawaban tersimpan otomatis → peserta submit atau waktu habis → soal objektif dinilai → esai masuk review manual.

**Penerimaan:**
- Hanya peserta sah yang bisa memulai.
- Ujian ditutup sebelum/di luar jadwal sesuai konfigurasi.
- Durasi dan batas percobaan diperiksa backend.
- Randomisasi soal/pilihan berjalan bila diaktifkan.
- Snapshot soal mencegah edit bank mengubah ujian yang telah dimulai/selesai.
- Autosave bertahan setelah reload/network interruption sesuai desain.
- Submission berulang tidak membuat nilai ganda.
- Penilaian objektif deterministik dan dites.
- Esai memerlukan reviewer berizin.
- Event akses dan submit penting tercatat.

## 7. Ujian praktik dan pengesahan UKT

**Alur:** Penguji memasukkan nilai praktik → penanggung jawab memeriksa → pejabat berwenang mengesahkan/menolak → hasil disahkan dipublikasikan → histori tingkatan ditambah dan level aktif diperbarui → sertifikat diterbitkan bila berlaku.

**Penerimaan:**
- Penilaian praktik terpisah dari teori.
- Bobot dan ambang lulus configurable, bukan hard-coded.
- Hasil tidak dapat dipublikasikan final sebelum persetujuan.
- Level tidak berubah sebelum approval final.
- Approval dan pembaruan level konsisten secara transaksional.
- Histori mencatat level lama/baru, UKT, referensi, pejabat, waktu efektif, dan alasan.
- Koreksi sesudah approval memerlukan izin khusus dan alasan; audit awal tetap ada.
- Sertifikat hanya dibuat setelah hasil disahkan.

## 8. Sertifikat dan QR verification

**Penerimaan:**
- Sertifikat terkait satu anggota dan menyimpan jenis/penerbit/tanggal.
- File privat memerlukan otorisasi.
- QR/halaman verifikasi publik opsional dan tidak membuka data pribadi lengkap.
- Status dicabut/dikoreksi tercermin pada verifikasi.

## 9. Konten publik dan galeri

**Penerimaan:**
- Hanya konten published yang tampil publik.
- Draft, scheduled, expired, dan archived sesuai status.
- Konten internal tidak bisa diakses melalui URL tebakan.
- Media dioptimalkan dan memiliki alt text yang sesuai.

## 10. Laporan dan ekspor

**Penerimaan:**
- Filter layar dan export sejalan.
- Kolom sensitif tidak disertakan tanpa izin.
- Total dan jumlah baris cocok dengan query.
- Export besar menggunakan pagination/queue bila perlu.
- Export data sensitif dicatat.

## 11. Keamanan dan operasi

**Penerimaan:**
- Backend memvalidasi setiap operasi tulis.
- Tidak ada SQL injection/XSS/akses file tanpa izin pada jalur yang diuji.
- CSRF aktif sesuai arsitektur.
- Session dan reset password diuji.
- Upload menolak file terlarang/terlalu besar.
- Log menyembunyikan secret dan data sensitif.
- Backup mencakup database dan file privat.
- Prosedur restore telah diuji pada lingkungan aman.
- Secret produksi tidak ada di source control.

## 12. Kualitas UI/UX

**Penerimaan:**
- Desktop, tablet, ponsel diperiksa.
- Hamburger/sidebar bekerja.
- Menu aktif mudah dikenali.
- Form memiliki label, error validasi, dan konfirmasi operasi berisiko.
- Tabel memiliki search/filter/sort/pagination bila relevan.
- Empty/loading/error/success states tersedia.
- Fokus keyboard dan kontras memadai.

## 13. Checklist regresi sebelum tugas dinyatakan selesai

- Login/logout tetap berjalan.
- Navigasi dan permission per klasifikasi tetap benar.
- Akses langsung tanpa izin tetap ditolak.
- Route/halaman yang sudah disetujui tetap bekerja.
- CRUD modul terkait berjalan.
- Data yang ada tetap utuh.
- Migration diuji pada database kosong dan jalur upgrade bila memungkinkan.
- Tes otomatis/manual dicatat.
- Diff tidak memuat redesign/penghapusan yang tidak terkait.
