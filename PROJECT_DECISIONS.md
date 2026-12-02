# PROJECT DECISIONS — PIMPDA 145 Kabupaten Serang

Dokumen ini adalah catatan keputusan produk yang menjadi sumber kebenaran. Status **Disetujui** hanya boleh berubah melalui instruksi eksplisit pemilik proyek. Rekomendasi AI tidak otomatis menjadi kebijakan organisasi.

## A. Keputusan disetujui

| ID | Topik | Keputusan |
|---|---|---|
| D-001 | Identitas proyek | Sistem informasi dan manajemen organisasi PIMPDA 145 Kabupaten Serang. |
| D-002 | NBDTS | Username login memakai format urut `1.145`, `2.145`, `3.145`, dan seterusnya. |
| D-003 | Penomoran | Dibuat otomatis, unik, permanen, dan tidak digunakan kembali. |
| D-004 | Tingkatan/jabatan | Digabung menjadi satu klasifikasi keanggotaan; tidak membuat field jabatan organisasi terpisah sebagai rancangan awal. |
| D-005 | Klasifikasi | Admin; Siswa Satu–Empat; Kader Dasar, Muda, Madya, Kepala, Utama; Pendekar Muda, Madya, Kepala, Utama, Besar. |
| D-006 | Melati Siswa | Siswa Satu–Empat masing-masing Melati 1–4, warna cokelat. |
| D-007 | Melati Kader | Kader Dasar tanpa Melati; Kader Muda–Utama Melati 1–4, warna merah. |
| D-008 | Melati Pendekar | Pendekar Muda–Besar Melati 1–5; warna/bentuk/desain resmi menunggu referensi pemilik proyek. |
| D-009 | Cabang latihan | Semua Kader dan Pendekar memiliki akses mengelola cabang latihan. |
| D-010 | UKT | Terdiri atas UKT Pimda dan UKT Cabang. |
| D-011 | Metode UKT | Ujian teori online dan ujian praktik langsung. |
| D-012 | Pengesahan UKT | Penguji memasukkan nilai; penanggung jawab memeriksa; pejabat organisasi berwenang mengesahkan. |
| D-013 | Perubahan tingkatan | Tingkatan aktif baru berubah setelah hasil UKT disahkan sesuai prosedur. |
| D-014 | Desain | Mengikuti identitas resmi Tapak Suci; logo/warna/aset final menunggu referensi resmi. |
| D-015 | Navigasi | Dashboard menggunakan hamburger/sidebar yang dapat dibuka dan ditutup. |
| D-016 | Password | Admin tidak dapat melihat password asli anggota; tersedia mekanisme reset yang aman. |
| D-017 | Website | Memiliki area publik, portal anggota, dan panel Admin yang terhubung ke satu database utama. |
| D-018 | Prestasi | Anggota dapat menginput/mengedit prestasi sendiri; jenis partisipasi minimal mencakup Prestasi dan Pemasalan. |
| D-019 | Sertifikat | Mencakup sertifikat UKT, kegiatan PIMPDA, dan sertifikat lain yang relevan. |
| D-020 | Stack final | PHP 8.2 + Laravel + MySQL, disetujui pemilik proyek 2026-12-02 berdasarkan rekomendasi audit Phase 00 (ENVIRONMENT-AUDIT.md §4, Opsi A). |

## B. Keputusan yang belum diputuskan

| ID | Topik | Status | Perlakuan sementara |
|---|---|---|---|
| U-001 | Logo resmi dan aset identitas visual | Menunggu referensi | Gunakan placeholder; jangan membuat logo resmi sendiri. |
| U-002 | Warna, bentuk, dan file Melati Pendekar | Menunggu referensi | Gunakan placeholder netral. |
| U-003 | Stack/framework final | **Diputuskan — lihat D-020** | Stack final PHP 8.2 + Laravel + MySQL (D-020). |
| U-004 | Cakupan data cabang yang dapat dilihat/diubah tiap Kader/Pendekar | Perlu perincian | Semua Kader/Pendekar tetap mendapat akses modul pengelolaan cabang; jangan diam-diam mempersempit. Rancang kontrol akses yang dapat disesuaikan dan ajukan kebijakan cakupan data sebelum produksi. |
| U-005 | Siapa yang boleh membuat/mempublikasikan UKT Cabang | Belum dirinci | Admin dapat mengelola; delegasi ke Kader/Pendekar jangan diaktifkan tanpa keputusan. |
| U-006 | Bobot teori/praktik, ambang lulus, remedial, dan aturan mengulang | Belum ditentukan | Buat konfigurasi per kegiatan; jangan hard-code angka atau kebijakan. |
| U-007 | Jenis, jumlah, durasi, urutan, dan batas percobaan soal | Belum ditentukan | Sediakan pengaturan bank soal/per sesi. |
| U-008 | Rubrik dan skala nilai praktik | Belum ditentukan | Sediakan struktur konfigurasi rubrik; isi resmi menunggu. |
| U-009 | Biaya, rekening bank, e-wallet, tenggat, refund | Belum ditentukan | Kelola melalui Admin; jangan memasukkan nominal/rekening palsu. Tahap awal dapat memakai verifikasi manual. |
| U-010 | Kuota, daftar tunggu, dokumen syarat UKT | Belum ditentukan | Jadikan parameter per kegiatan; kebijakan final menunggu. |
| U-011 | Nama pejabat, jabatan, dan struktur pengesah | Belum diberikan | Gunakan istilah generik pejabat berwenang; jangan mengarang nama. |
| U-012 | Apakah anggota boleh aktif di beberapa cabang bersamaan | Belum ditentukan | Simpan histori afiliasi; jangan tetapkan aturan multi-cabang secara sepihak. |
| U-013 | Kanal eksternal notifikasi (email/WhatsApp/SMS) | Belum diputuskan | In-app notification sebagai rancangan dasar; integrasi eksternal menunggu persetujuan/provider. |
| U-014 | Payment gateway | Belum diputuskan | Jangan integrasikan layanan berbayar; rancangan awal transfer bank/e-wallet manual dengan verifikasi Admin. |
| U-015 | Domain, hosting, backup produksi, dan jadwal pemulihan | Belum diputuskan | Jangan membeli layanan atau melakukan deployment tanpa instruksi. Ajukan rencana teknis. |
| U-016 | Umur anggota, data wali, persetujuan orang tua | Belum diputuskan | Terapkan minimisasi data dan akses terbatas; kebijakan akhir mengikuti organisasi dan hukum yang berlaku. |
| U-017 | Nomor/format sertifikat dan tanda tangan digital | Belum diputuskan | Sediakan metadata fleksibel; jangan menganggap tanda tangan digital/QR sebagai keharusan final. |
| U-018 | Apakah pendaftaran online diperlukan untuk semua kegiatan non-UKT | Belum diputuskan | Jadikan opsi per kegiatan, bukan wajib. |
| U-019 | Detail data wajib profil dan dokumen anggota | Perlu validasi | Mulai dari kebutuhan yang disebutkan; tandai tambahan sebagai opsional sampai disepakati. |
| U-020 | Kebijakan privasi, retensi, dan permintaan penghapusan data | Perlu kebijakan | Rancang kemampuan teknis dan ajukan dokumen kebijakan sebelum peluncuran. |

## C. Rekomendasi yang belum menjadi keputusan

1. Sertifikat dengan QR/URL verifikasi publik yang hanya menampilkan metadata minimum.
2. Pusat bantuan/tiket untuk kendala akun, data, pembayaran, dan teknis.
3. Notifikasi pengingat jadwal UKT, tenggat pembayaran, dan kegiatan.
4. Import/export Excel/PDF dengan preview, validasi, dan pembatasan kolom sensitif.
5. Laporan kehadiran dan evaluasi pembinaan.
6. Backup otomatis dan uji pemulihan berkala.
7. Pendaftaran online untuk kegiatan tertentu.

Jangan mengaktifkan rekomendasi yang membawa dampak kebijakan, biaya layanan, atau risiko privasi tanpa persetujuan.

## D. Prosedur mengubah keputusan

Setiap usulan perubahan wajib mencatat:
- ID keputusan terkait;
- keputusan saat ini;
- usulan baru;
- alasan;
- dampak kepada pengguna, UI, backend, database, API, keamanan, dan data lama;
- rencana migrasi/rollback bila perlu;
- persetujuan eksplisit pemilik proyek;
- tanggal dan versi perubahan.

Instruksi terbaru dari pemilik proyek yang secara eksplisit mengganti keputusan lama menjadi acuan terbaru. Setelah itu, perbarui dokumen keputusan, spesifikasi, roadmap, tes, dan implementasi yang terdampak.

### D.1 Catatan perubahan — U-003 → D-020 (2026-12-02)

- **ID keputusan terkait:** U-003 (Stack/framework final).
- **Keputusan saat ini (sebelum perubahan):** Belum diputuskan; perlakuan sementara: audit proyek dan kemampuan hosting/pemeliharaan sebelum merekomendasikan; jangan mengganti stack yang sudah berjalan.
- **Usulan baru / keputusan final:** Stack final PHP 8.2 + Laravel + MySQL, dicatat sebagai **D-020** (Disetujui).
- **Alasan:** Pemilik proyek menyetujui rekomendasi audit Phase 00 (`docs/audit/ENVIRONMENT-AUDIT.md` §4, Opsi A sebagai kandidat utama): sesuai petunjuk awal paket (`AGENTS.md` §9), Laravel menyediakan auth/CSRF/validasi/migration/ORM bawaan sehingga kontrol keamanan lebih mudah ditegakkan, dan hosting shared hosting PHP+MySQL murah dan umum di Indonesia.
- **Dampak:** Pengguna — tidak langsung (belum ada aplikasi). UI/backend — Tahap 02 merancang arsitektur berdasarkan Laravel/MySQL; Tahap 04 memakai Laravel untuk fondasi, migrasi, autentikasi NBDTS, dan permission. Database — MySQL/MariaDB sebagai database utama; satu database terpusat (D-017). API — kontrak API mengikuti konvensi Laravel (dirinci Tahap 02). Keamanan — memakai guard bawaan Laravel (hash adaptif, CSRF, validasi). Data lama — tidak ada (proyek greenfield, tidak ada data untuk dimigrasi).
- **Rencana migrasi/rollback:** Tidak berlaku — belum ada kode aplikasi, database, atau data lama. Bila di kemudian hari stack perlu diganti, perubahan wajib mengikuti prosedur §D ini dengan persetujuan eksplisit pemilik proyek.
- **Persetujuan eksplisit pemilik proyek:** Disetujui 2026-12-02 (persetujuan atas hasil audit Phase 00 dan arah stack yang diusulkan).
- **Tanggal dan versi perubahan:** 2026-12-02; dicatat pada Tahap 01.
