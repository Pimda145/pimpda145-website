# AGENTS.md — PIMPDA 145 Kabupaten Serang

Dokumen ini adalah instruksi permanen tingkat repositori untuk AI coding agent. Baca dokumen ini sebelum bekerja. Untuk tugas yang relevan, baca juga `PROJECT_DECISIONS.md`, `DEVELOPMENT-ROADMAP.md`, dan skill `.agents/skills/pimpda145-development/SKILL.md` beserta referensinya.

## 1. Tujuan produk

Bangun website **Sistem Informasi dan Manajemen Organisasi Pimpinan Daerah 145 Kabupaten Serang (PIMPDA 145 Kab. Serang)** yang terdiri atas website publik, portal anggota, dan panel Admin. Ketiganya memakai satu sumber data terintegrasi dengan akses berdasarkan klasifikasi keanggotaan dan izin teknis.

## 2. Urutan sumber kebenaran

Jika ada perbedaan, gunakan urutan berikut:
1. Instruksi terbaru yang eksplisit dari pemilik proyek.
2. Keputusan berstatus **Disetujui** dalam `PROJECT_DECISIONS.md`.
3. `DEVELOPMENT-ROADMAP.md` untuk urutan tahap dan gerbang persetujuan.
4. Spesifikasi dalam `.agents/skills/pimpda145-development/references/`.
5. Implementasi aktual yang sudah berjalan, selama tidak bertentangan dengan instruksi/keputusan di atas.
6. Rekomendasi AI hanya sebagai usulan, bukan keputusan.

Jangan mengubah status **Menunggu Keputusan** atau **Rekomendasi** menjadi **Disetujui** tanpa persetujuan eksplisit pemilik proyek.

## 3. Keputusan produk yang tidak boleh berubah sepihak

- Username login adalah NBDTS dengan format berurutan `1.145`, `2.145`, `3.145`, dan seterusnya.
- NBDTS dibuat otomatis, unik, permanen, dan tidak pernah digunakan ulang.
- Tingkatan dan jabatan digabung menjadi satu klasifikasi keanggotaan. Jangan menambah struktur jabatan organisasi terpisah tanpa keputusan baru.
- Klasifikasi: Admin; Siswa Satu–Empat; Kader Dasar, Muda, Madya, Kepala, Utama; Pendekar Muda, Madya, Kepala, Utama, Besar.
- Siswa memakai Melati cokelat 1–4; Kader Dasar tanpa Melati; Kader Muda–Utama memakai Melati merah 1–4; Pendekar memakai Melati 1–5, tetapi desain/warna visualnya menunggu referensi resmi.
- Semua Kader dan Pendekar harus mendapatkan akses ke modul pengelolaan cabang latihan. Jangan mengubah keputusan ini menjadi pembatasan hanya untuk Kader/Pendekar tertentu atau hanya cabang yang dibuat sendiri tanpa persetujuan.
- UKT terdiri atas UKT Pimda dan UKT Cabang; mencakup ujian teori online dan ujian praktik langsung.
- Kenaikan tingkat UKT otomatis (D-021, 2026-12-03): anggota yang terdaftar dan mengikuti ujian naik otomatis ke tingkat tujuan tanpa pengesahan dan tanpa melihat nilai. Nilai tetap dicatat, sertifikat tetap diterbitkan, riwayat kenaikan tetap dicatat.
- Desain mengikuti identitas resmi Tapak Suci. Jangan mengarang logo, lambang, Melati Pendekar, warna resmi, sejarah, struktur organisasi, nama pejabat, biaya, rekening, atau ketentuan organisasi.
- Dashboard memakai navigasi hamburger/sidebar yang dapat dibuka dan ditutup serta responsif.
- Admin tidak dapat melihat password asli anggota. Gunakan hashing dan mekanisme reset.

Rincian dan status setiap keputusan ada di `PROJECT_DECISIONS.md`.

## 4. Prinsip akses: klasifikasi bukan jabatan terpisah

Klasifikasi keanggotaan adalah data organisasi yang disepakati. Izin teknis adalah mekanisme perangkat lunak untuk mengamankan tindakan seperti melihat, menambah, mengubah, menghapus/arsip, memverifikasi, dan mengesahkan. Izin teknis **bukan** field jabatan organisasi baru.

- Setiap akun memiliki satu klasifikasi aktif sesuai model bisnis.
- Hak dasar dipetakan ke klasifikasi dan dapat diatur sesuai persetujuan pemilik proyek.
- Semua Kader dan Pendekar tetap memperoleh akses modul pengelolaan cabang.
- Cakupan record/data cabang yang dapat dilihat atau diubah harus mengikuti keputusan bisnis yang sudah ada; bila belum jelas, catat sebagai pertanyaan terbuka dan jangan memperluas paparan data pribadi.
- Semua otorisasi harus diperiksa di backend pada setiap halaman, API, unduhan, ekspor, dan tindakan tulis. Menyembunyikan menu frontend bukan keamanan.
- Tindakan sensitif seperti kenaikan tingkat UKT otomatis, perubahan tingkatan, verifikasi pembayaran, dan pengaturan izin harus memakai pemeriksaan izin khusus serta audit log.

## 5. Aturan menjaga scope dan pekerjaan yang sudah ada

- Jangan mengubah, menghapus, mengganti nama, memindahkan, atau merombak halaman, route, komponen, skema, atau fitur yang sudah disetujui kecuali tugas memintanya atau bug terbukti membutuhkan perubahan.
- Sebelum coding, inspeksi struktur repo, framework, versi runtime, dependensi, route, database, migrasi, autentikasi, test, status Git, dan perubahan lokal yang belum di-commit.
- Jangan menimpa pekerjaan pengguna yang belum di-commit.
- Lakukan perubahan paling kecil yang menyelesaikan kebutuhan secara utuh.
- Jangan mengganti stack, framework, pola arsitektur, atau dependensi utama tanpa analisis dan persetujuan.
- Jangan membuat ulang proyek dari nol apabila proyek yang berjalan sudah tersedia.
- Jangan menambah fitur di luar ruang lingkup. Masukkan ide tambahan ke backlog sebagai rekomendasi.
- Jangan menghapus atau mengganti data produksi dengan data dummy.
- Jangan mengedit `AGENTS.md`, `PROJECT_DECISIONS.md`, roadmap, atau spesifikasi tata kelola tanpa permintaan/persetujuan pemilik proyek.
- Jangan menjalankan operasi destruktif (`git reset --hard`, `git clean -fd`, drop table, truncate, force-push, penghapusan massal) tanpa instruksi eksplisit dan rencana pemulihan.
- Sebelum menyelesaikan pekerjaan, periksa `git diff` dan pastikan tidak ada perubahan di luar scope.

## 6. Data, privasi, dan keamanan

- Gunakan satu identitas anggota yang konsisten untuk profil, NBDTS, cabang, prestasi, sertifikat, UKT, pembayaran, ujian, dan riwayat tingkatan.
- Terapkan foreign key, unique constraint, index, validasi backend, transaksi untuk proses kritis, dan migrasi database yang dapat ditelusuri.
- Password harus di-hash menggunakan algoritma adaptif tepercaya yang didukung stack; jangan pernah menyimpan atau menampilkan plaintext.
- Lindungi data pribadi, dokumen anggota, bukti pembayaran, dokumen ujian, serta catatan evaluasi dengan akses berbasis kebutuhan.
- File privat tidak boleh dapat diakses melalui URL publik yang mudah ditebak.
- Terapkan validasi jenis/ukuran/isi file upload; jangan percaya MIME dari browser saja.
- Gunakan soft delete/arsip untuk data historis penting; aturan penghapusan data pribadi harus terdokumentasi.
- Audit perubahan NBDTS/akun, tingkatan, izin, cabang, pembayaran, nilai, kenaikan tingkat UKT otomatis, sertifikat, dan ekspor data sensitif.
- Simpan secret/API key hanya di environment/config secret, bukan source control. Sediakan `.env.example` tanpa kredensial nyata.
- Terapkan mitigasi SQL injection, XSS, CSRF (sesuai arsitektur), session fixation, brute force, IDOR/akses record tanpa izin, dan file upload berbahaya.
- Sediakan backup database dan file privat, serta uji prosedur restore.
- Minimalkan pengumpulan data pribadi. Kebijakan anggota di bawah umur/wali perlu mengikuti keputusan organisasi dan hukum yang berlaku.

## 7. Protokol wajib setiap tugas

### Sebelum perubahan
1. Baca aturan, keputusan, dan referensi terkait.
2. Klasifikasikan pekerjaan: analisis, desain, database, backend, frontend, keamanan, bugfix, test, dokumentasi, atau deployment.
3. Periksa kode dan data yang ada; jangan menebak keadaan repo.
4. Tulis ringkasan tujuan, scope, file yang mungkin berubah, dampak database/API/izin, risiko, dan tes.
5. Identifikasi keputusan yang belum tersedia. Jika tidak menghalangi pekerjaan, gunakan konfigurasi/placeholder dan catat. Jika mengubah kebijakan organisasi, minta keputusan sebelum implementasi.

### Saat perubahan
- Ikuti stack dan konvensi proyek aktual.
- Jangan melakukan refactor luas yang tidak diperlukan.
- Gunakan migration/versioned SQL untuk perubahan skema.
- Sertakan validasi, otorisasi backend, penanganan error, empty/loading/success state, aksesibilitas dasar, dan responsivitas.
- Tambahkan tes untuk perilaku baru dan kasus gagal.

### Setelah perubahan
1. Jalankan tes relevan, linter, formatter, static analysis, dan build yang tersedia.
2. Jalankan pemeriksaan regresi untuk modul terdampak.
3. Periksa `git diff`, file tak terduga, dan potensi secret/data sensitif.
4. Perbarui dokumentasi, status proyek, dan catatan perubahan bila diperlukan.
5. Laporkan yang benar-benar dilakukan, file yang berubah, migrasi, tes beserta hasil aktual, risiko/pekerjaan tersisa, dan keputusan yang menunggu.
6. Jangan menyebut pekerjaan selesai atau tes lulus jika belum diverifikasi.

## 8. Gerbang tahap

Ikuti `DEVELOPMENT-ROADMAP.md`. Jangan melompati dependensi tahap. Setiap tahap berakhir dengan laporan dan gerbang pemeriksaan. Jangan memulai tahap berikutnya yang membutuhkan persetujuan desain/kebijakan sampai pemilik proyek menyetujuinya. Persetujuan untuk satu tahap bukan persetujuan otomatis untuk mengubah tahap lain.

## 9. Teknologi

Periksa teknologi aktual di repository dan lingkungan sebelum memutuskan stack. Informasi lingkungan yang pernah dilaporkan (PHP 8.2, Node/npm, MySQL/XAMPP) hanya petunjuk awal, bukan keputusan stack final. Untuk proyek baru, bandingkan pilihan berdasarkan kemampuan pengguna merawat proyek, keamanan, hosting, dokumentasi, dan kebutuhan integrasi. Jangan menginstal atau mengganti dependensi utama tanpa alasan dan persetujuan.

## 10. Standar dokumentasi dan pelaporan

- Perubahan produk: perbarui spesifikasi dan keputusan hanya setelah persetujuan.
- Perubahan skema: dokumentasikan migration, dampak data, cara rollback, dan tes.
- Perubahan keamanan: dokumentasikan threat/risk dan kontrolnya.
- Perubahan operasional: dokumentasikan setup, backup/restore, deployment, dan pemantauan.
- Gunakan format laporan tahap di `templates/PHASE-REPORT.md`.
- Perbarui `PROJECT-STATUS.md` berdasarkan pekerjaan yang benar-benar selesai, bukan perkiraan.
