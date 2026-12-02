# Spesifikasi Fitur — PIMPDA 145 Kabupaten Serang

Dokumen ini menjabarkan ruang lingkup produk. Status kebutuhan:
- **Disepakati:** keputusan yang telah diberikan pemilik proyek.
- **Rekomendasi:** fitur pendukung yang disarankan; persetujuan diperlukan bila membawa dampak kebijakan, biaya, atau privasi.
- **Menunggu Keputusan:** jangan mengaktifkan aturan bisnis sampai pemilik proyek menetapkannya.

## 1. Bentuk produk

Satu aplikasi dengan tiga area yang menggunakan sumber data terpusat:
1. Website publik.
2. Portal anggota (Siswa, Kader, Pendekar).
3. Panel Admin.

Satu identitas anggota menghubungkan profil, cabang, prestasi, sertifikat, UKT, pembayaran, ujian, dan riwayat tingkatan. Jangan membuat profil anggota duplikat untuk modul yang berbeda.

## 2. Website publik

### Halaman utama
- Beranda.
- Profil.
- Sejarah.
- Kegiatan.
- Galeri.
- Login.

### Fungsi yang disarankan
- Profil organisasi, visi/misi, struktur organisasi dari data yang disetujui, sejarah, direktori cabang, kegiatan publik, pengumuman, galeri foto/video, kontak, dan statistik publik.
- Statistik publik harus berupa agregat dan tidak membocorkan data pribadi anggota.
- Konten memiliki status dan tanggal publikasi; konten draft/arsip tidak tampil ke umum.
- Informasi kontak cabang/anggota hanya tampil bila disetujui sebagai informasi publik.
- Foto dan video dioptimalkan serta memiliki teks alternatif.

## 3. Login dan siklus akun

### Ketentuan disepakati
- Username adalah NBDTS dengan format `nomor_urut.145`, misalnya `1.145`.
- Admin membuat akun; sistem menyediakan nomor berikutnya secara otomatis.
- NBDTS unik, permanen, dan tidak digunakan kembali meskipun akun dinonaktifkan.

### Pengamanan yang direkomendasikan
- Alokasi nomor memakai transaksi/locking/counter atomik sesuai database dan unique constraint untuk mengatasi request bersamaan.
- Status akun dapat mencakup menunggu aktivasi, aktif, ditangguhkan, nonaktif/diarsipkan, dan terkunci.
- Password disimpan menggunakan algoritma adaptive hashing yang disediakan framework/runtime tepercaya.
- Password sementara wajib diganti saat login pertama bila mekanisme tersebut digunakan.
- Reset password menggunakan token satu kali pakai dan kedaluwarsa atau proses reset Admin; password lama tidak pernah ditampilkan.
- Batasi percobaan login/reset, amankan sesi, rotasi session ID setelah login, invalidasi sesi saat logout, dan aktifkan perlindungan CSRF sesuai arsitektur.
- Kontak pemulihan akun harus diverifikasi sebelum dapat digunakan.
- Perubahan status akun dan reset oleh Admin dicatat.

### Data profil yang dapat dipertimbangkan
- NBDTS, nama lengkap, foto, tempat/tanggal lahir, sekolah/pendidikan, alamat, nomor telepon, email opsional, tingkatan, cabang, pelatih, tanggal bergabung, status anggota, dan kontak darurat.
- Nama/kontak wali dan persetujuan untuk anggota di bawah umur mungkin diperlukan, tetapi kebijakannya menunggu keputusan organisasi.
- Terapkan minimisasi data: kumpulkan hanya data yang diperlukan organisasi.
- Batasi akses ke kolom pribadi/sensitif.

## 4. Klasifikasi anggota dan permission

### Klasifikasi yang disepakati
- Admin.
- Siswa Satu, Siswa Dua, Siswa Tiga, Siswa Empat.
- Kader Dasar, Kader Muda, Kader Madya, Kader Kepala, Kader Utama.
- Pendekar Muda, Pendekar Madya, Pendekar Kepala, Pendekar Utama, Pendekar Besar.

### Identitas visual
- Siswa: Melati 1–4, warna cokelat.
- Kader Dasar: tanpa Melati.
- Kader Muda–Utama: Melati 1–4, warna merah.
- Pendekar: Melati 1–5; bentuk/warna menunggu referensi resmi.
- Jangan menggunakan gambar improvisasi seolah-olah lambang resmi.

### Permission teknis
- Tingkatan dan jabatan digabung sebagai klasifikasi keanggotaan. Jangan menambah hierarki jabatan organisasi terpisah.
- Permission teknis tetap diperlukan untuk mengatur akses perangkat lunak; permission bukan jabatan organisasi.
- Permission dasar dipetakan ke klasifikasi dan dapat dikonfigurasi oleh Admin yang berwenang.
- Pengecualian per akun dapat memberikan/mencabut permission jika disetujui, dicatat alasannya, dan diaudit.
- Semua Kader dan Pendekar mendapatkan akses modul pengelolaan cabang latihan.
- Cakupan data cabang yang dapat dilihat/diubah belum sepenuhnya dirinci. Jangan mempersempit akses modul yang disepakati, tetapi tetap lindungi data pribadi dan minta keputusan cakupan record sebelum produksi.
- Semua akses wajib diperiksa di backend, termasuk API, file, export, dan record.

## 5. Pola umum dashboard anggota

- Tombol hamburger dan sidebar yang dapat dibuka/tutup.
- Header berisi judul halaman, notifikasi, dan menu akun.
- Area konten utama dengan breadcrumb bila membantu.
- Tampilan desktop/tablet/ponsel responsif.
- Penanda menu aktif dan status yang jelas.
- Pencarian/filter/sort/pagination bila datanya banyak.
- Keadaan loading, kosong, error, sukses, disabled, dan unauthorized.
- Peringatan sebelum pengguna meninggalkan formulir yang belum disimpan.

Menu masing-masing klasifikasi dijelaskan di bawah.

## 6. Dashboard Siswa

Menu utama:
1. Dashboard.
2. Materi.
3. Info Kegiatan.
4. Prestasi Diri.
5. UKT.
6. Profile.

### Dashboard
- Identitas anggota, NBDTS, tingkatan/Melati, cabang, pelatih, dan status keanggotaan.
- Ringkasan prestasi terkini, kegiatan mendatang, status/riwayat UKT, dan pembaruan materi.
- Jangan menumpuk seluruh data pribadi di halaman awal; detail berada pada Profile.

### Materi
- Kategori, daftar dan detail materi.
- PDF, video, gambar, tanggal publikasi, dan pencarian.
- Target tingkatan/audience.
- Penanda wajib/opsional bila digunakan.
- Status sudah dibuka/dipelajari dapat ditambahkan bila benar-benar berguna; jangan menyamakan membuka file dengan menguasai materi.
- Admin mengatur publikasi dan tingkatan yang dapat mengakses materi.

### Info Kegiatan
- Kegiatan mendatang, berlangsung, dan selesai.
- Detail: judul, deskripsi, poster, penyelenggara, tanggal/jam, tempat, target peserta, syarat, kontak, periode pendaftaran, kuota opsional, dan status pendaftaran jika diaktifkan.
- Pendaftaran online untuk kegiatan non-UKT bersifat opsi per kegiatan, bukan kewajiban otomatis.
- Perubahan/pembatalan kegiatan dapat memicu notifikasi.

### Prestasi Diri
Memiliki dua bagian: Prestasi dan Sertifikat.

**Prestasi:**
- Nama kejuaraan, penyelenggara, tanggal, tingkat/wilayah, jenis keikutsertaan (`Prestasi` atau `Pemasalan`), olahraga/cabang, kategori, kelas, kelompok umur, hasil/juara, deskripsi, dan bukti.
- Contoh: `Juara 1 — Kelas B Pra Remaja (Prestasi); Serang Menyala 2026; Tingkat Kota Serang`.
- Simpan kelas, umur, hasil, kategori, jenis partisipasi sebagai field terstruktur bila memungkinkan agar dapat difilter.
- Anggota dapat menambah dan mengedit prestasi miliknya.
- Status: draft, menunggu verifikasi, disetujui, perlu perbaikan, ditolak/diarsipkan.
- Simpan riwayat perubahan dan review.

**Sertifikat:**
- Jenis, judul, penerbit, tanggal terbit, nomor sertifikat bila ada, file, dan status verifikasi.
- Termasuk sertifikat UKT, kegiatan PIMPDA, pelatihan/pendidikan, dan jenis lain yang disetujui.
- Anggota dapat mengunggah sertifikat sendiri; Admin dapat menambah dan memverifikasi.

### UKT
- Halaman terpisah UKT Pimda dan UKT Cabang.
- Hanya event yang dipublikasikan dan masih membuka pendaftaran muncul sebagai kesempatan mendaftar.
- Tampilkan tanggal, lokasi, tingkatan yang memenuhi syarat, biaya, batas pendaftaran, kuota, syarat, petunjuk pembayaran, penyelenggara/kontak.
- Anggota mendaftar, memeriksa data, mengunggah bukti pembayaran, dan memantau status pembayaran/pendaftaran.
- Akses ujian hanya diberikan setelah pendaftaran terkonfirmasi dan waktu ujian dibuka.
- Petunjuk dan jadwal praktik langsung harus jelas.
- Hasil hanya terlihat setelah dipublikasikan oleh pihak berwenang.

### Profile
- Anggota melihat dan mengedit field yang diizinkan.
- NBDTS, tingkatan resmi, hasil UKT final, status pembayaran dan data tervalidasi tidak dapat diubah sendiri.
- Sediakan penggantian password, kontak pemulihan bila ada, riwayat keanggotaan dan tingkatan.

## 7. Dashboard Kader

Mencakup fitur Siswa, ditambah:
- Cabang Latihan.
- Jurnal/Penelitian.

### Cabang Latihan
- Daftar, tambah, edit, dan detail cabang.
- Profil: nama, alamat, lokasi, kontak, jadwal, status, dokumentasi, pelatih/penanggung jawab.
- Daftar siswa dengan pencarian/filter tingkatan/status dan histori.
- Data pelatih; gunakan identitas anggota yang sama bila pelatih sudah terdaftar sebagai anggota.
- Jadwal/sesi latihan dan absensi.
- Evaluasi/perkembangan siswa dengan tanggal, penilai, catatan, tindak lanjut, dan tingkat kerahasiaan.
- Ringkasan aktivitas dan laporan cabang.
- Semua Kader mendapat akses ke modul pengelolaan cabang. Jangan membatasi diam-diam ke cabang yang dibuat sendiri.
- Cakupan record dan akses ke data sensitif tetap mengikuti kebijakan yang disetujui.

### Jurnal/Penelitian
- Judul, penulis, kategori, abstrak, deskripsi/dokumen, tanggal publikasi, referensi, lampiran, dan status tinjauan/publikasi.
- Status dapat berupa draft, diajukan, disetujui, perlu revisi, dan arsip.
- Lindungi dokumen privat/hak cipta.

## 8. Dashboard Pendekar

Mencakup fitur Siswa dan Kader, ditambah Data Pembinaan:
- Melihat laporan perkembangan cabang/anggota sesuai akses.
- Meninjau evaluasi siswa/Kader sesuai permission.
- Mencatat pembinaan dan tindak lanjut.
- Melihat tren kegiatan cabang dan keanggotaan.
- Berperan sebagai penguji/reviewer/pejabat UKT hanya bila permission teknis yang relevan diberikan.
- Jangan menciptakan field jabatan organisasi terpisah untuk tugas tersebut.

Semua Pendekar mendapat akses modul pengelolaan cabang berdasarkan keputusan yang disepakati.

## 9. Panel Admin

### Dashboard
- Jumlah anggota per klasifikasi dan status.
- Jumlah cabang dan distribusi anggota.
- Kegiatan/UKT mendatang.
- Pendaftaran/pembayaran menunggu.
- Antrean verifikasi prestasi/sertifikat.
- Aktivitas administrasi terbaru.

### Manajemen anggota
- Buat, lihat, edit, arsip, suspend, dan aktifkan kembali akun.
- Pembuatan NBDTS otomatis.
- Pencarian NBDTS/nama/cabang/tingkatan/status.
- Deteksi kemungkinan duplikasi dan peringatan sebelum membuat data.
- Import/export dengan preview, validasi, laporan kesalahan, dan proses aman.
- Detail anggota: profil, cabang, prestasi, sertifikat, UKT, pembayaran, dan histori tingkatan sesuai permission.
- Hindari penghapusan permanen atas data sejarah.

### Tingkatan dan hak akses
- Kelola nama/kode klasifikasi dan metadata Melati.
- Set permission dasar per klasifikasi.
- Set pengecualian akun bila diizinkan.
- Preview effective permission sebelum disimpan.
- Catat siapa mengubah permission dan alasannya.
- Cegah penguncian seluruh akun Admin tanpa jalur pemulihan.

### Administrasi cabang
- Melihat dan mengelola daftar cabang, profil, roster, pelatih, jadwal, absensi, evaluasi dan ringkasan.
- Mengarsipkan cabang atau mengatasi data ganda melalui proses terkendali.
- Mengelola status dan visibilitas cabang pada direktori publik.

### Konten
- CRUD dan publikasi materi, kegiatan, pengumuman, galeri, dan video.
- Jadwal publikasi/masa berlaku bila diperlukan.
- Atur audience dan status.
- Validasi unggahan serta histori penggantian file.

### Prestasi/sertifikat
- Review, minta perbaikan, setujui/tolak dengan alasan.
- Menambahkan catatan atas nama anggota sesuai kewenangan.
- Ekspor laporan yang diizinkan.
- Simpan riwayat nilai asli/hasil review agar tidak berubah diam-diam.

### UKT
- Buat UKT Pimda/UKT Cabang.
- Konfigurasi jadwal, lokasi, periode pendaftaran, eligibility, biaya, kuota, dokumen, dan status publikasi.
- Kelola peserta dan pembayaran.
- Review bukti dan transaksi aktual.
- Atur sesi ujian, bank soal, durasi, attempt dan scoring config.
- Tetapkan penguji/reviewer/approver melalui permission teknis.
- Monitor ujian teori dan input nilai praktik.
- Review, koreksi, sahkan hasil, update histori tingkatan, dan terbitkan sertifikat.
- Ekspor daftar hadir, pembayaran, nilai, dan hasil.
- Perubahan event setelah dimulai harus versioned/audited dengan alasan.

### Laporan
- Anggota per tingkatan/cabang/status.
- Roster/kehadiran/evaluasi cabang.
- Prestasi berdasarkan periode, tingkat, kategori, hasil.
- Sertifikat per jenis.
- Pendaftaran UKT, pembayaran, kehadiran, nilai teori/praktik, keputusan hasil, perubahan tingkat.
- Ekspor CSV/XLSX/PDF jika didukung stack. Filter dan total harus sama dengan tampilan.

### Pengaturan
- Profil/identitas organisasi berdasarkan data resmi.
- Informasi pembayaran yang diberikan organisasi.
- Template notifikasi.
- Pengaturan akun/password.
- Backup/restore oleh Admin berwenang.
- Audit log dan kesehatan sistem jika tersedia.

## 10. Aturan data cabang

- Setiap cabang memiliki ID stabil, kode unik, dan status aktif/nonaktif/arsip.
- Afiliasi anggota memiliki tanggal mulai/akhir serta status.
- Riwayat cabang tidak hilang saat anggota berpindah.
- Pelatih/penanggung jawab menggunakan identitas yang konsisten untuk menghindari duplikasi orang.
- Absensi mencatat anggota, sesi, status hadir, pencatat, waktu dan catatan.
- Evaluasi mencatat anggota, penilai, tanggal, catatan/rubrik, tindak lanjut, dan visibilitas.
- Aturan beberapa cabang aktif sekaligus menunggu keputusan organisasi.

## 11. Materi, kegiatan, dan galeri

- Materi/kegiatan memiliki kategori, status publikasi, audience, tanggal, lampiran, pembuat/pengubah, dan timestamp.
- Kegiatan dapat mengaktifkan pendaftaran, kuota, absensi dan ekspor peserta bila disetujui.
- Album dapat ditautkan ke satu atau beberapa kegiatan.
- Status konten: draft, terjadwal, terbit, kedaluwarsa, arsip sesuai kebutuhan.
- Validasi ukuran/tipe/isi file; buat nama file aman; jangan percaya MIME dari browser.

## 12. Verifikasi prestasi dan sertifikat

- Data dari anggota tidak langsung dianggap sah.
- Reviewer dapat menyetujui, meminta revisi, atau menolak dengan alasan.
- Simpan riwayat kirim dan review; jangan mengubah data terverifikasi tanpa jejak.
- QR/URL verifikasi publik adalah rekomendasi opsional; perlu persetujuan dan tinjauan privasi.
- Jika digunakan, token harus acak dan hanya mengungkap metadata minimum.

## 13. Domain UKT dan pembayaran

### Siklus event
Draft → dipublikasikan/pendaftaran dibuka → pendaftaran ditutup → pembayaran/review → siap ujian → teori/praktik berlangsung → review nilai → disahkan → hasil diterbitkan → arsip.

Transisi status divalidasi di backend. Pendaftaran hanya sah jika syarat dan periode dipenuhi.

### Pendaftaran/pembayaran
- Cegah pendaftaran aktif ganda kecuali aturan event mengizinkan.
- Simpan snapshot biaya dan syarat saat mendaftar agar perubahan event tidak mengubah catatan historis.
- Metode awal: transfer bank/e-wallet manual.
- Simpan nominal, metode, nama pengirim, tanggal, referensi transaksi, path bukti, status, reviewer, waktu keputusan, dan alasan penolakan.
- Bukti unggah tidak otomatis mengubah pembayaran menjadi terverifikasi.
- Jangan menyimpan password bank, data kartu, atau kredensial pembayaran.
- Payment gateway belum menjadi keputusan.

### Ujian teori
- Bank soal mendukung kategori Keislaman dan Ketapaksucian.
- Tipe awal yang dapat disediakan: pilihan tunggal dan esai; tipe lain perlu desain/tes dan persetujuan.
- Versi/snapshot soal pada setiap attempt agar perubahan bank soal tidak mengubah ujian yang sudah dikerjakan.
- Catat jadwal mulai/selesai, durasi, batas attempt, urutan acak bila diaktifkan, autosave, status dan submit.
- Tangani gangguan jaringan serta submit berulang.
- Auto-grade hanya soal objektif; esai dinilai manual.
- Jangan menjanjikan sistem anti-kecurangan sempurna. Dokumentasikan kontrol yang benar-benar diterapkan.

### Ujian praktik
- Sediakan rubrik, kategori penilaian, skala, penguji, waktu, catatan, dan bukti bila dibutuhkan.
- Bobot dan ambang lulus configurable; belum ada nilai resmi yang diberikan.

### Approval dan kenaikan tingkat
1. Penguji memasukkan nilai.
2. Penanggung jawab UKT memeriksa kelengkapan/konsistensi.
3. Pejabat organisasi berwenang mengesahkan.
4. Hasil dipublikasikan setelah disahkan.
5. Level aktif diperbarui dan histori baru ditambahkan dalam transaksi yang konsisten.
6. Histori menyimpan level lama/baru, UKT event, referensi approval, tanggal efektif, pejabat pengesah, dan alasan.
7. Koreksi setelah pengesahan perlu permission khusus dan alasan; jangan menghapus jejak asli.

## 14. Notifikasi dan pusat bantuan

- In-app notification untuk materi/kegiatan baru, jadwal UKT, status pembayaran, jadwal ujian, hasil, dan verifikasi.
- Simpan penerima, tipe, judul/pesan, relasi, waktu dibuat dan dibaca.
- Email/WhatsApp/SMS menunggu keputusan dan provider.
- Form pusat bantuan/tiket dapat dipertimbangkan untuk kendala akun, data, pembayaran, dan teknis; perlu persetujuan scope.

## 15. Laporan dan ekspor

- Filter berdasarkan tanggal, cabang, tingkatan, status, event, kategori.
- Ekspor mengikuti filter tampilan.
- Kolom sensitif hanya untuk pengguna dengan izin.
- Ekspor besar perlu pagination/queue sesuai kemampuan stack.
- Aktivitas ekspor dataset sensitif dicatat.

## 16. Keamanan, privasi, dan operasi

- Hash password; reset aman; jangan pernah tampilkan password asli.
- Otorisasi backend untuk halaman, API, unduhan, ekspor, dan operasi record.
- Perlindungan SQL injection, XSS, CSRF, brute force, session, IDOR, dan file upload sesuai stack.
- Dokumen pribadi, bukti pembayaran, dan artefak ujian disimpan privat.
- Minimalkan data pribadi dan batasi akses berdasarkan tujuan.
- Audit tindakan keamanan dan perubahan penting.
- Backup meliputi database dan file privat; restore harus diuji.
- Pisahkan konfigurasi development, test, staging, production.
- Error log tidak boleh mengekspos password, token, data pribadi lengkap, atau bukti transaksi.
- Aturan privasi, retensi, penghapusan, dan anggota di bawah umur harus disetujui sebelum launch.
