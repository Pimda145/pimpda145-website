# User Flows — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 01 — Finalisasi Kebutuhan Produk dan Sitemap
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber: feature-spec §3, §6–§9, §12–§13; workflows-and-acceptance.md §1–§13; data-model.md; `SITEMAP.md`; `PERMISSION-MATRIX.md`.
Konvensi: setiap alur memakai format **Aktor → Prasyarat → Langkah → Hasil → Jalur gagal/alternatif → Audit**. Zona waktu tampilan: Asia/Jakarta. Semua transisi status divalidasi di backend.

## 1. F-01 Login dengan NBDTS

**Aktor:** Semua akun (Admin, Siswa, Kader, Pendekar).
**Prasyarat:** Akun berstatus aktif; pengguna mengetahui NBDTS (`n.145`) dan password.
**Halaman:** P-08 (`/login`).

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Pengguna | Membuka `/login`, memasukkan NBDTS dan password |
| 2 | Sistem | Memvalidasi format; memeriksa kredensial terhadap password hash; rate limit percobaan gagal |
| 3 | Sistem | Bila akun berstatus menunggu aktivasi → arahkan ke alur aktivasi (F-02); bila password sementara → wajib ganti password (F-02 langkah 4) |
| 4 | Sistem | Rotasi session ID; catat `last_login_at`; redirect ke dashboard sesuai klasifikasi |

**Hasil:** Pengguna masuk ke dashboard sesuai klasifikasi; menu sesuai permission efektif.
**Jalur gagal:**
- Kredensial salah → pesan generik (tidak membocorkan apakah NBDTS terdaftar); hitung percobaan gagal; setelah ambang (konfigurasi, nilai ambang menunggu keputusan — lihat `OPEN-DECISIONS.md` N-006) akun terkunci sementara.
- Akun ditangguhkan/nonaktif/terkunci → pesan penolakan + arahan menghubungi Admin; tidak dapat memakai halaman terlindungi.
- Sesi kedaluwarsa → redirect ke login.
**Audit:** login berhasil/gagal (tanpa mencatat password), penguncian akun.

## 2. F-02 Aktivasi akun dan ganti password pertama

**Aktor:** Anggota baru; Admin (penerbit aktivasi).
**Prasyarat:** Admin telah membuat akun (F-03); akun berstatus menunggu aktivasi.
**Halaman:** P-08, S-01, S-02.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Membuat akun (F-03); sistem menerbitkan kredensial aktivasi/password sementara melalui kanal yang aman (mekanisme penyampaian menunggu keputusan — `OPEN-DECISIONS.md` N-007) |
| 2 | Anggota | Login pertama dengan NBDTS + password sementara |
| 3 | Sistem | Mendeteksi password sementara → memaksa ganti password sebelum dapat memakai portal |
| 4 | Anggota | Memasukkan password baru (memenuhi kebijakan kekuatan password — kebijakan menunggu keputusan, N-008); konfirmasi |
| 5 | Sistem | Menyimpan password hash baru; menandai `password_changed_at`; mengubah status akun menjadi aktif |

**Hasil:** Akun aktif; anggota dapat memakai portal.
**Jalur gagal:** Password baru tidak memenuhi kebijakan → pesan validasi; token/kredensial aktivasi kedaluwarsa → Admin menerbitkan ulang.
**Audit:** aktivasi akun, penggantian password pertama.

## 3. F-03 Reset password

**Aktor:** Anggota (lupa password); Admin (reset paksa).
**Prasyarat:** Akun ada; kontak pemulihan terverifikasi (bila memakai kanal reset mandiri).
**Halaman:** P-09, S-02.

### 3a. Reset mandiri oleh anggota

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Anggota | Membuka `/lupa-password`, memasukkan NBDTS/kontak pemulihan |
| 2 | Sistem | Bila kontak terverifikasi: menerbitkan token acak satu kali pakai + kedaluwarsa; mengirim tautan reset (kanal mengikuti U-013 bila eksternal; in-app bila belum ada kanal) |
| 3 | Anggota | Membuka tautan, memasukkan password baru |
| 4 | Sistem | Memvalidasi token (belum dipakai, belum kedaluwarsa); menyimpan hash baru; menginvalidasi token dan sesi lama |

**Hasil:** Password baru aktif; sesi lama diinvalidasi.
**Jalur gagal:** Token dipakai/kedaluwarsa → minta reset baru; kontak belum terverifikasi → arahkan ke Admin.

### 3b. Reset oleh Admin

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Membuka detail anggota (A-04) → aksi "Reset Password" |
| 2 | Sistem | Menerbitkan password sementara/token reset; mencatat aksi + alasan |
| 3 | Anggota | Login dengan kredensial baru → wajib ganti password (F-02 langkah 3–5) |

**Hasil:** Anggota dapat login kembali; password lama tidak pernah ditampilkan kepada Admin (D-016).
**Audit:** setiap reset (aktor Admin, target, waktu, alasan).

## 4. F-04 Pembuatan anggota baru (Admin)

**Aktor:** Admin.
**Prasyarat:** Admin login; data identitas calon anggota tersedia.
**Halaman:** A-03 (`/admin/anggota/baru`).

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Membuka Tambah Anggota; mengisi identitas (nama, tempat/tanggal lahir, sekolah/pendidikan, alamat, telepon, email opsional, klasifikasi awal, cabang, pelatih, tanggal bergabung, kontak darurat) |
| 2 | Sistem | Memeriksa kemungkinan duplikasi (nama + tanggal lahir / telepon); menampilkan peringatan bila ada calon duplikat |
| 3 | Admin | Mengonfirmasi bukan duplikat (atau membatalkan) |
| 4 | Sistem | Dalam satu transaksi: mengalokasikan NBDTS berikutnya secara atomik (unique constraint), menyimpan record akun + anggota; status awal menunggu aktivasi |
| 5 | Sistem | Menerbitkan kredensial aktivasi/password sementara secara aman (lihat F-02) |

**Hasil:** Akun anggota baru dengan NBDTS `n.145` berikutnya; anggota dapat aktivasi (F-02).
**Jalur gagal:** Duplikat terdeteksi → Admin meninjau, tidak membuat ganda; kegagalan transaksi → tidak ada akun/anggota setengah jadi; NBDTS tidak dipakai ulang.
**Audit:** pembuatan akun, NBDTS yang dialokasikan, pembuat.
**Catatan:** Detail data wajib profil final menunggu U-019; data wali/anggota di bawah umur menunggu U-016.

## 5. F-05 Perubahan data profil dan tingkatan

### 5a. Anggota mengubah profil sendiri

**Aktor:** Anggota. **Halaman:** M-12 (`/profil-saya`).

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Anggota | Membuka Profile; mengedit field yang diizinkan (mis. alamat, telepon, email, foto, sekolah) |
| 2 | Sistem | Memvalidasi input; menolak perubahan pada field terkunci: NBDTS, tingkatan resmi, hasil UKT final, status pembayaran, data tervalidasi |
| 3 | Sistem | Menyimpan perubahan; mencatat riwayat perubahan data |

**Hasil:** Profil diperbarui pada field yang diizinkan.

### 5b. Admin mengubah data anggota

**Aktor:** Admin. **Halaman:** A-04.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Membuka detail anggota; mengubah data/klasifikasi/status akun (arsip, suspend, aktifkan kembali) |
| 2 | Sistem | Memvalidasi; NBDTS tidak pernah berubah; perubahan status akun dan klasifikasi diaudit |

### 5c. Perubahan tingkatan (hanya via pengesahan UKT)

**Aktor:** Sistem (otomatis setelah pengesahan) — bukan edit manual.
**Prasyarat:** Hasil UKT disahkan pejabat berwenang (F-14).

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Sistem | Setelah pengesahan final: dalam satu transaksi, memperbarui level aktif anggota dan menambahkan record `rank_histories` (level lama/baru, event UKT, referensi approval, tanggal efektif, pejabat pengesah, alasan) |
| 2 | Sistem | Menerbitkan sertifikat hasil bila berlaku; memberi notifikasi kepada anggota |

**Hasil:** Tingkatan aktif baru berlaku; histori lengkap.
**Jalur gagal:** Koreksi setelah pengesahan memerlukan permission khusus + alasan; audit awal tetap ada (tidak dihapus).
**Larangan:** Admin/anggota tidak mengubah tingkatan secara manual di luar alur ini (D-013).

## 6. F-06 Perpindahan cabang (afiliasi anggota)

**Aktor:** Kader/Pendekar/Admin (sesuai permission); anggota mengajukan bila diizinkan (keputusan menunggu — N-009).
**Prasyarat:** Anggota sudah terdaftar; cabang tujuan aktif.
**Halaman:** K-03 (`/cabang/{id}/anggota`).

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Pengelola cabang | Memilih anggota pada roster; memilih aksi pindah cabang; memilih cabang tujuan dan tanggal efektif |
| 2 | Sistem | Menutup afiliasi lama (`end_date` terisi, status berakhir) dan membuka afiliasi baru (`start_date`, status aktif) dalam satu transaksi |
| 3 | Sistem | NBDTS dan profil anggota tidak berubah; histori afiliasi dipertahankan |

**Hasil:** Anggota tercatat di cabang baru; riwayat cabang lama tetap ada.
**Jalur gagal:** Cabang tujuan nonaktif/arsip → ditolak; afiliasi ganda aktif sekaligus mengikuti U-012 (belum diputuskan — default sementara: satu afiliasi aktif, dicatat sebagai pertanyaan terbuka; lihat `OPEN-DECISIONS.md`).
**Audit:** perpindahan afiliasi (anggota, cabang lama/baru, pencatat, tanggal).

## 7. F-07 Pengajuan dan review prestasi

**Aktor:** Anggota (pengaju); Admin (reviewer).
**Prasyarat:** Anggota login; bukti prestasi tersedia (file).
**Halaman:** M-06, A-12.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Anggota | Menambah prestasi: nama event, penyelenggara, tanggal, tingkat/wilayah, jenis partisipasi (`Prestasi`/`Pemasalan`), cabang/kategori, kelas, kelompok umur, hasil, deskripsi, bukti |
| 2 | Sistem | Menyimpan sebagai draft atau langsung menunggu verifikasi (status awal menunggu keputusan — N-010; default rancangan: draft → anggota mengirim → menunggu verifikasi) |
| 3 | Anggota | Mengedit prestasi miliknya selama belum disetujui |
| 4 | Admin | Membuka antrean review; memeriksa data dan bukti |
| 5 | Admin | Memutuskan: disetujui / perlu perbaikan (alasan) / ditolak (alasan) |
| 6 | Sistem | Menyimpan reviewer, waktu, alasan; memberi notifikasi kepada anggota; bila perlu perbaikan, anggota dapat memperbaiki dan mengirim ulang |

**Hasil:** Prestasi terverifikasi tampil pada profil/riwayat dan laporan; yang ditolak/perlu perbaikan tercatat alasannya.
**Jalur gagal:** Pengirim tidak dapat menyetujui datanya sendiri; data terverifikasi tidak berubah diam-diam (perubahan memerlukan jejak/audit).
**Audit:** pengajuan, setiap keputusan review, perubahan data terverifikasi.

## 8. F-08 Sertifikat (unggah, verifikasi, penerbitan)

**Aktor:** Anggota; Admin.
**Halaman:** M-07, A-13.

### 8a. Anggota mengunggah sertifikat sendiri

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Anggota | Mengunggah sertifikat: jenis, judul, penerbit, tanggal terbit, nomor bila ada, file |
| 2 | Sistem | Menyimpan file di storage privat; status menunggu verifikasi |
| 3 | Admin | Memverifikasi (terverifikasi / perlu perbaikan / ditolak + alasan); menyimpan verifier dan waktu |

### 8b. Admin menerbitkan sertifikat UKT/kegiatan

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Setelah hasil UKT disahkan (F-14) atau kegiatan selesai, menerbitkan sertifikat atas nama anggota sesuai kewenangan |
| 2 | Sistem | Menyimpan sertifikat terkait anggota (jenis/penerbit/tanggal/nomor bila ada/file); status terverifikasi |

**Hasil:** Sertifikat tercatat pada profil anggota; file hanya dapat diunduh pihak berotorisasi.
**Catatan:** Nomor/format sertifikat dan tanda tangan digital menunggu U-017; QR/URL verifikasi publik adalah rekomendasi yang menunggu persetujuan (P-10).

## 9. F-09 Kegiatan (publikasi, pendaftaran, kehadiran)

**Aktor:** Admin (kelola); Anggota (lihat/daftar).
**Halaman:** A-09, M-04/M-05.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Membuat kegiatan: judul, deskripsi, poster, penyelenggara, tanggal/jam, tempat, target peserta, syarat, kontak, periode pendaftaran, kuota opsional; status draft |
| 2 | Admin | Mempublikasikan (status terbit) atau menjadwalkan publikasi; kegiatan terbit tampil di publik (P-04) dan portal anggota (M-04) |
| 3 | Anggota | Melihat detail; mendaftar bila pendaftaran online diaktifkan per kegiatan (U-018) |
| 4 | Sistem | Mencatat pendaftaran; kuota (bila aktif) tidak terlampaui; perubahan/pembatalan kegiatan memicu notifikasi |
| 5 | Admin | Mencatat kehadiran peserta bila diaktifkan; mengarsipkan kegiatan setelah selesai |

**Hasil:** Kegiatan terlaksana dengan peserta tercatat; konten draft tidak tampil publik.
**Jalur gagal:** Pendaftaran di luar periode/kuota penuh → ditolak; kegiatan arsip tidak menerima pendaftaran.

## 10. F-10 Pembuatan event UKT

**Aktor:** Admin.
**Prasyarat:** Kebijakan biaya/kuota/syarat tersedia sebagai konfigurasi (nilai menunggu U-006, U-009, U-010 — jangan hard-code).
**Halaman:** A-14/A-15.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Admin | Membuat event: jenis (UKT Pimda / UKT Cabang), judul, penyelenggara/referensi cabang, deskripsi, lokasi, jadwal, periode pendaftaran, eligibility (tingkatan yang memenuhi syarat), biaya, kuota, dokumen syarat |
| 2 | Sistem | Menyimpan sebagai draft |
| 3 | Admin | Mempublikasikan event (status: pendaftaran dibuka) |
| 4 | Sistem | Event terbit tampil pada daftar UKT anggota yang memenuhi syarat (M-08) |

**Hasil:** Event UKT siap menerima pendaftaran.
**Jalur gagal:** Event draft/unpublished tidak menerima pendaftaran; perubahan event setelah dimulai harus berversi/diaudit dengan alasan.
**Catatan:** Delegasi pembuatan/publikasi UKT Cabang ke Kader/Pendekar menunggu U-005 — rancangan awal hanya Admin.

## 11. F-11 Pendaftaran UKT dan pembayaran

**Aktor:** Anggota (pendaftar); Petugas verifikasi pembayaran (Admin atau yang diberi permission `payment.verify`).
**Prasyarat:** Event terbit dan masih membuka pendaftaran; anggota memenuhi eligibility.
**Halaman:** M-08/M-09, A-16.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Anggota | Membuka detail event UKT; memeriksa tanggal, lokasi, syarat tingkatan, biaya, batas pendaftaran, kuota, syarat, petunjuk pembayaran |
| 2 | Anggota | Mendaftar; sistem memeriksa eligibility dan periode, mencegah pendaftaran ganda aktif |
| 3 | Sistem | Membuat registration + snapshot biaya dan eligibility saat mendaftar; status: menunggu pembayaran |
| 4 | Anggota | Melakukan transfer bank/e-wallet manual sesuai petunjuk; mengunggah bukti pembayaran (nominal, metode, nama pengirim, tanggal, referensi transaksi) |
| 5 | Sistem | Status pembayaran: menunggu verifikasi (unggah bukti **tidak** mengubah status menjadi terverifikasi) |
| 6 | Petugas | Memeriksa transaksi aktual; memverifikasi (catat referensi transaksi terverifikasi, reviewer, waktu) atau menolak dengan alasan |
| 7 | Sistem | Bila terverifikasi → pendaftaran terkonfirmasi; anggota mendapat notifikasi dan akses ujian saat waktunya dibuka |

**Hasil:** Pendaftaran terkonfirmasi; peserta berhak mengikuti ujian.
**Jalur gagal:** Di luar periode/tidak memenuhi syarat/kuota penuh/pendaftaran ganda → ditolak backend; pembayaran ditolak → anggota dapat mengunggah bukti baru/perbaiki (alasan tercatat); pembayaran kedaluwarsa mengikuti tenggat (U-009).
**Audit:** pendaftaran, setiap unggahan bukti, setiap keputusan verifikasi pembayaran.

## 12. F-12 Ujian teori online

**Aktor:** Peserta terkonfirmasi; Sistem (penilaian objektif); Reviewer esai (permission `ukt.score.essay`).
**Prasyarat:** Pendaftaran terkonfirmasi; waktu ujian dibuka (Asia/Jakarta).
**Halaman:** M-10, A-18.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Peserta | Membuka halaman ujian pada jadwal yang ditentukan |
| 2 | Sistem | Memeriksa: peserta sah, pendaftaran terkonfirmasi, waktu dalam jadwal, attempt masih tersedia |
| 3 | Sistem | Menampilkan soal dari snapshot soal attempt (versi soal terkunci agar perubahan bank soal tidak memengaruhi ujian berjalan); urutan acak bila diaktifkan |
| 4 | Peserta | Menjawab; jawaban tersimpan otomatis (autosave) — tahan terhadap reload/gangguan jaringan |
| 5 | Peserta | Submit (atau waktu habis → submit otomatis); submit berulang bersifat idempotent (tidak menggandakan hasil) |
| 6 | Sistem | Menilai soal objektif secara otomatis dan deterministik; esai masuk antrean penilaian manual |
| 7 | Reviewer | Menilai esai sesuai rubrik/pedoman (rubrik menunggu U-008 untuk praktik; pedoman esai mengikuti bank soal — lihat N-011) |

**Hasil:** Nilai teori tersimpan terpisah dari nilai praktik; status attempt: diserahkan/dinilai.
**Jalur gagal:** Bukan peserta sah / di luar jadwal / attempt habis → akses ditolak; gangguan jaringan → autosave dan submit ulang aman.
**Audit:** akses ujian, submit, penilaian.
**Catatan:** Sistem tidak mengklaim bebas kecurangan; kontrol yang diterapkan didokumentasikan apa adanya (SECURITY-PRIVACY §6).

## 13. F-13 Ujian praktik langsung

**Aktor:** Peserta; Penguji (permission `ukt.score.practical`).
**Prasyarat:** Pendaftaran terkonfirmasi; jadwal praktik ditentukan.
**Halaman:** M-11, A-19.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Peserta | Mengikuti ujian praktik langsung sesuai jadwal/lokasi yang diumumkan |
| 2 | Penguji | Menginput nilai praktik per peserta memakai rubrik yang dapat dikonfigurasi (kategori penilaian, skala, catatan, bukti bila dibutuhkan) |
| 3 | Sistem | Menyimpan nilai praktik terpisah dari nilai teori; mencatat penguji, waktu, versi rubrik |

**Hasil:** Nilai praktik tersimpan; siap diperiksa penanggung jawab.
**Catatan:** Bobot teori/praktik dan ambang lulus adalah konfigurasi (U-006) — tidak ada angka yang di-hard-code; rubrik dan skala menunggu U-008.

## 14. F-14 Pengesahan hasil UKT dan kenaikan tingkat

**Aktor:** Penguji → Penanggung jawab UKT → Pejabat organisasi berwenang → Sistem.
**Prasyarat:** Nilai teori dan praktik lengkap untuk peserta.
**Halaman:** A-19/A-20, PD-03.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Penguji | Menginput nilai (F-12/F-13 selesai) |
| 2 | Penanggung jawab UKT | Memeriksa kelengkapan/konsistensi nilai; menandai siap disahkan atau mengembalikan untuk koreksi (dengan alasan) |
| 3 | Pejabat berwenang | Mengesahkan atau menolak hasil (dengan alasan); identitas pejabat mengikuti U-011 (istilah generik sampai ada keputusan) |
| 4 | Sistem | Bila disahkan: dalam satu transaksi, memperbarui level aktif anggota + menambah `rank_histories` + menerbitkan sertifikat hasil bila berlaku + mempublikasikan hasil |
| 5 | Sistem | Memberi notifikasi kepada anggota tentang hasil yang dipublikasikan |

**Hasil:** Hasil disahkan dan diterbitkan; tingkatan baru berlaku; sertifikat diterbitkan.
**Jalur gagal:** Hasil ditolak pada tahap 2/3 → kembali untuk koreksi dengan alasan; hasil tidak dapat dipublikasikan sebelum pengesahan; level tidak berubah sebelum pengesahan final (D-013).
**Audit:** setiap tahap (penguji, reviewer, approver, waktu, alasan); koreksi setelah pengesahan memerlukan izin khusus + alasan, jejak awal tetap ada.
**Keputusan terbuka:** apakah satu orang boleh merangkap ketiga peran pada hasil yang sama (N-003); hasil tidak lulus — apakah dicatat pada riwayat tingkatan (N-004).

## 15. F-15 Pelaporan dan ekspor

**Aktor:** Admin; Kader/Pendekar (laporan cabang/pembinaan sesuai izin).
**Halaman:** A-21/A-22, K-07, PD-01.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Pengguna | Membuka laporan; memilih filter (tanggal, cabang, tingkatan, status, event, kategori) |
| 2 | Sistem | Menampilkan data sesuai permission pengguna; total dan jumlah baris cocok dengan query sumber |
| 3 | Pengguna | Mengekspor (CSV/XLSX/PDF bila didukung stack Laravel); filter ekspor sama dengan tampilan; kolom sensitif hanya bila berizin |
| 4 | Sistem | Mencatat ekspor dataset sensitif ke audit log; ekspor besar memakai pagination/queue bila perlu |

**Hasil:** Laporan dan file ekspor yang konsisten dengan tampilan dan izin pengguna.

## 16. F-16 Notifikasi in-app

**Aktor:** Sistem → Anggota/Admin.
**Halaman:** M-13, A-23.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Sistem | Membuat notifikasi saat peristiwa terjadi: materi/kegiatan baru, jadwal UKT, status pembayaran, jadwal ujian, hasil, verifikasi prestasi/sertifikat |
| 2 | Anggota/Admin | Melihat daftar notifikasi; menandai dibaca |
| 3 | Sistem | Menyimpan penerima, tipe, judul/pesan, relasi entitas, waktu dibuat/dibaca |

**Hasil:** Pengguna mendapat kabar tepat waktu di dalam aplikasi.
**Catatan:** Kanal eksternal (email/WhatsApp/SMS) menunggu U-013.

## 17. F-17 Pengelolaan cabang oleh Kader/Pendekar

**Aktor:** Kader/Pendekar (semua mendapat akses modul — D-009); Admin.
**Halaman:** K-01 s.d. K-07, A-07.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Kader/Pendekar | Membuka modul Cabang Latihan; melihat daftar cabang |
| 2 | Kader/Pendekar | Menambah/mengedit profil cabang; menautkan anggota ke roster (F-06); membuat jadwal/sesi; mencatat absensi; mengisi evaluasi |
| 3 | Admin | Melihat/mengelola semua cabang; mengarsipkan cabang; mengatasi data ganda; mengatur visibilitas publik cabang |
| 4 | Sistem | Arsip cabang tidak menghapus histori anggota; evaluasi sensitif hanya terlihat pihak berwenang |

**Hasil:** Cabang terkelola dengan roster, jadwal, absensi, dan evaluasi tercatat.
**Keputusan terbuka:** cakupan record tiap Kader/Pendekar (U-004) dan aturan multi-cabang (U-012).

## 18. F-18 Jurnal/penelitian

**Aktor:** Kader/Pendekar (penulis); reviewer (permission yang relevan).
**Halaman:** K-08 s.d. K-10.

| Langkah | Aktor | Tindakan |
|---|---|---|
| 1 | Kader/Pendekar | Menulis jurnal: judul, penulis, kategori, abstrak, deskripsi/dokumen, referensi, lampiran; simpan draft |
| 2 | Kader/Pendekar | Mengajukan karya untuk tinjauan |
| 3 | Reviewer | Meninjau: disetujui / perlu revisi (alasan) / arsip |
| 4 | Sistem | Mempublikasikan karya yang disetujui sesuai audience; melindungi dokumen privat/hak cipta |

**Hasil:** Karya tercatat dengan status tinjauan yang jelas.

## 19. State/status dan transisi (definisi Tahap 01)

Definisi ini menjadi acuan Tahap 02 untuk state machine teknis. Setiap transisi divalidasi di backend; transisi yang tidak tercantum ditolak.

### 19.1 Akun (`accounts.account_status`)

| Status | Dari | Ke | Pemicu | Catatan |
|---|---|---|---|---|
| menunggu aktivasi | (baru dibuat) | aktif | Aktivasi + ganti password pertama (F-02) | Akun baru Admin |
| aktif | menunggu aktivasi / ditangguhkan / terkunci | ditangguhkan | Suspend oleh Admin | Tidak dapat login |
| aktif | aktif | nonaktif/diarsipkan | Arsip oleh Admin | NBDTS tidak dipakai ulang |
| aktif | aktif | terkunci | Gagal login berulang (ambang konfigurasi) | Unlock oleh Admin / otomatis setelah jeda (keputusan N-006) |
| ditangguhkan | ditangguhkan | aktif | Aktifkan kembali oleh Admin | — |
| terkunci | terkunci | aktif | Unlock oleh Admin | — |
| nonaktif/diarsipkan | nonaktif | aktif | Aktifkan kembali oleh Admin | NBDTS tetap sama |

### 19.2 Konten (`materials`, `activities`, `gallery_albums`, pengumuman)

| Status | Transisi |
|---|---|
| draft → terjadwal → terbit → kedaluwarsa → arsip | Publikasi, jadwal publikasi, masa berlaku habis, pengarsipan manual |
| draft → terbit (langsung) | Publikasi langsung |
| terbit → draft | Tarik dari publikasi (dengan alasan, diaudit) |
| (semua) → arsip | Arsip; konten arsip tidak tampil publik |

Hanya konten `terbit` yang tampil ke publik/peserta sesuai audience.

### 19.3 Cabang (`branches.status`) dan afiliasi (`branch_memberships.status`)

- Cabang: aktif → nonaktif → aktif; aktif/nonaktif → arsip. Arsip tidak menghapus histori anggota.
- Afiliasi: aktif → berakhir (pindah/keluar, `end_date` terisi). Afiliasi lama tidak dihapus; histori dipertahankan.

### 19.4 Prestasi (`achievements.review_status`)

| Status | Dari | Ke | Pemicu |
|---|---|---|---|
| draft | (baru) | menunggu verifikasi | Anggota mengirim |
| menunggu verifikasi | draft | disetujui | Review Admin |
| menunggu verifikasi | draft | perlu perbaikan | Review Admin + alasan |
| menunggu verifikasi | draft | ditolak | Review Admin + alasan |
| perlu perbaikan | perlu perbaikan | menunggu verifikasi | Anggota memperbaiki + kirim ulang |
| disetujui | disetujui | arsip | Arsip (dengan jejak) |

### 19.5 Sertifikat (`certificates.verification_status`)

draft → menunggu verifikasi → terverifikasi / perlu perbaikan / ditolak; terverifikasi → dicabut (bila berlaku, tercermin pada verifikasi publik bila QR dipakai).

### 19.6 Jurnal (`journals.review_status`)

draft → diajukan → disetujui / perlu revisi → (revisi) diajukan; disetujui/diajukan → arsip.

### 19.7 Event UKT (`ukt_events.event_status`)

```text
draft → dipublikasikan (pendaftaran dibuka) → pendaftaran ditutup
  → pembayaran/review → siap ujian → teori/praktik berlangsung
  → review nilai → disahkan → hasil diterbitkan → arsip
```

Perubahan event setelah dimulai berversi/diaudit dengan alasan.

### 19.8 Pendaftaran UKT (`ukt_registrations.registration_status`)

terdaftar → menunggu pembayaran → pembayaran terverifikasi → terkonfirmasi → mengikuti ujian → selesai; cabang alternatif: batal (oleh anggota/Admin sesuai aturan, dengan alasan); tidak lulus (setelah hasil diterbitkan — lihat N-004).

### 19.9 Pembayaran (`payments.payment_status`)

menunggu verifikasi → terverifikasi / ditolak (alasan). Unggah bukti tidak mengubah status. Penolakan dapat diikuti unggahan bukti baru (kembali ke menunggu verifikasi) selama periode memungkinkan.

### 19.10 Ujian teori (`exam_attempts.status`)

terjadwal → dibuka → berlangsung → diserahkan (submit/waktu habis) → dinilai (objektif otomatis; esai menunggu penilaian manual) → selesai.

### 19.11 Hasil UKT (`ukt_results`)

nilai masuk → diperiksa penanggung jawab → disahkan/ditolak pejabat → diterbitkan. Hanya hasil disahkan yang mengubah tingkatan dan menerbitkan sertifikat.

### 19.12 Notifikasi

belum dibaca → dibaca.

### 19.13 Tiket bantuan (bila disetujui)

baru → ditangani → selesai.
