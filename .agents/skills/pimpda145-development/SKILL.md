---
name: pimpda145-development
description: Use for any planning, design, implementation, testing, debugging, security review, documentation, or deployment preparation for the PIMPDA 145 Kabupaten Serang website. Covers NBDTS accounts, member classifications, permissions, branch management, content, achievements, certificates, UKT, payments, exams, administration, reporting, and project governance. Always consult project decisions and the active roadmap phase before changing files.
compatibility: Repository-aware coding agents with access to the project files. Follow the repository's existing technology stack and tool availability.
metadata:
  author: PIMPDA 145 project
  version: "2.0.0"
  language: id
---

# PIMPDA 145 Development Skill

## Mission

Membangun dan memelihara Sistem Informasi dan Manajemen Organisasi PIMPDA 145 Kabupaten Serang secara bertahap, aman, konsisten, dan dapat dipertanggungjawabkan. Skill ini melengkapi `AGENTS.md` dan `PROJECT_DECISIONS.md`; tidak menggantikan keduanya.

## 1. Wajib membaca konteks

Sebelum tugas yang berdampak pada produk atau kode:
1. Baca `AGENTS.md`.
2. Baca `PROJECT_DECISIONS.md`.
3. Baca `DEVELOPMENT-ROADMAP.md` dan `PROJECT-STATUS.md`.
4. Baca referensi yang sesuai: `references/feature-spec.md`, `references/data-model.md`, `references/workflows-and-acceptance.md`, `references/SECURITY-PRIVACY.md`, dan `references/TEST-STRATEGY.md`.
5. Gunakan prompt tahap yang cocok dari folder `prompts/` jika tersedia.

Jika file berada pada subfolder lain, cari file yang sama dari root repository; jangan membuat duplikat dengan isi berbeda.

## 2. Keputusan produk yang harus dipertahankan

- Username adalah NBDTS berurutan `1.145`, `2.145`, `3.145`, dst.; otomatis, unik, permanen, tidak dipakai ulang.
- Tingkatan dan jabatan digabung menjadi klasifikasi keanggotaan. Permission teknis tetap diperlukan untuk mengamankan operasi, tetapi bukan jabatan organisasi terpisah.
- Klasifikasi: Admin; Siswa Satu–Empat; Kader Dasar, Muda, Madya, Kepala, Utama; Pendekar Muda, Madya, Kepala, Utama, Besar.
- Siswa memakai Melati cokelat 1–4; Kader Dasar tanpa Melati dan Kader Muda–Utama Melati merah 1–4; Pendekar Melati 1–5 dengan desain/warna menunggu referensi resmi.
- Semua Kader dan Pendekar memiliki akses modul pengelolaan cabang latihan. Jangan menyempitkan akses ini tanpa persetujuan.
- UKT terdiri atas UKT Pimda dan UKT Cabang serta mencakup teori online dan praktik langsung.
- Alur hasil UKT: penguji input nilai → penanggung jawab review → pejabat berwenang mengesahkan → baru perubahan tingkatan berlaku.
- Desain mengikuti identitas resmi Tapak Suci. Jangan mengarang aset, warna, logo, sejarah, data organisasi, biaya, rekening, pejabat, atau kebijakan.
- Dashboard memakai hamburger/sidebar responsif.
- Password asli tidak dapat dilihat Admin.

## 3. Router tugas: pilih referensi yang tepat

| Jenis tugas | Referensi wajib |
|---|---|
| Audit repo/lingkungan | DEVELOPMENT-ROADMAP Tahap 00; README proyek; konfigurasi/lockfile aktual |
| Sitemap/requirements | feature-spec; PROJECT_DECISIONS; DEVELOPMENT-ROADMAP Tahap 01 |
| Arsitektur/database/API | data-model; workflows; SECURITY-PRIVACY |
| UI/UX/design | feature-spec; keputusan identitas; design tokens/wireframe yang disetujui |
| Auth/NBDTS/permission | feature-spec §3–5; data-model; SECURITY-PRIVACY; workflows |
| Cabang/pembinaan | feature-spec §7–10; data-model; workflows |
| Materi/kegiatan/galeri | feature-spec §2, §6, §11; data-model |
| Prestasi/sertifikat/jurnal | feature-spec §6–8, §12; data-model; workflows |
| UKT/pembayaran/ujian | feature-spec §13; data-model; workflows; SECURITY-PRIVACY |
| Admin/laporan/notifikasi | feature-spec §9, §14–16; data-model; TEST-STRATEGY |
| Bug/security/release | AGENTS; SECURITY-PRIVACY; TEST-STRATEGY; RELEASE-CHECKLIST |

## 4. Workflow wajib

### A. Sebelum coding

- Tentukan tahap roadmap aktif dan pastikan dependensinya lulus.
- Periksa git status, branch, uncommitted files, commit terakhir, struktur proyek, stack, route, migrations, test, dan implementasi serupa.
- Jangan menimpa perubahan lokal pengguna.
- Tuliskan tujuan, scope in/out, file yang diperkirakan berubah, impact database/API/permissions, risiko, dan tes.
- Jika ada keputusan produk yang belum ditetapkan, jangan menebak. Buat configurable placeholder atau ajukan permintaan keputusan.

### B. Saat coding

- Ikuti stack, pola kode, naming, styling, dan dependency manager yang sudah ada.
- Ubah hanya modul yang masuk scope.
- Jaga kompatibilitas fitur/route/data yang telah disetujui.
- Backend adalah sumber otoritas validasi dan akses.
- Semua schema changes melalui migration.
- Gunakan transaksi untuk NBDTS allocation, payment review, exam submission, result approval, dan level update.
- Tambahkan validasi, aksesibilitas, error handling, empty/loading/success state, dan responsive behavior.
- File sensitif harus berada dalam private storage atau mekanisme akses terotorisasi.
- Buat tes untuk jalur sukses, gagal, batas akses, dan regresi.

### C. Setelah coding

- Jalankan test, lint, formatter, static checks, dan build yang relevan.
- Lakukan regression test modul terkait.
- Periksa diff dan pastikan tidak ada scope creep, file tak terduga, secret, atau data privat.
- Perbarui dokumentasi, migration notes, `PROJECT-STATUS.md`, dan laporan tahap jika diperlukan.
- Laporkan perintah yang dijalankan dan hasil aktual; tulis `NOT RUN` bila tidak dijalankan.

## 5. Standar domain yang perlu diperhatikan

### NBDTS

Gunakan unique constraint di database serta allocator concurrency-safe. Format adalah nomor urut dan suffix `.145`; jangan mengubahnya menjadi format lain. Nomor tidak didaur ulang. Handle kegagalan transaksi tanpa membuat akun parsial.

### Keanggotaan dan permission

Jangan buat field jabatan organisasi terpisah. Gunakan klasifikasi dan permission teknis. Semua Kader/Pendekar mendapat akses modul cabang. Scope detail record harus melindungi data anggota dan mengikuti keputusan organisasi.

### Cabang

Jangan membuat profil anggota baru ketika menambahkan siswa ke roster cabang. Tautkan member ID yang sudah ada. Simpan riwayat cabang dan jangan menghapus sejarah perpindahan.

### Prestasi/sertifikat

Pisahkan `Prestasi` dan `Pemasalan`. Data yang bisa dicari (tingkat, kategori, kelas, umur, hasil) simpan dalam field terstruktur jika masuk akal. Record hasil submit memerlukan review; pengguna tidak dapat menyetujui inputnya sendiri.

### Pembayaran

Upload bukti bukan verifikasi. Catat nominal, metode, referensi bila ada, reviewer, waktu, status, dan alasan. Jangan menyimpan kredensial bank atau data kartu.

### Ujian dan kenaikan tingkat

Simpan jawaban/attempt, waktu, versi soal, nilai teori, nilai praktik, reviewer, approver, dan audit. Jangan hard-code bobot/ambang lulus sebelum diputuskan. Jangan update level sebelum approval final. Approval dan level history harus konsisten secara transaksional.

### Sertifikat

Sertifikat QR/public verification adalah opsi rekomendasi, bukan keputusan final. Jika disetujui, token harus acak dan data publik diminimalkan.

## 6. Anti-regresi dan anti-perubahan liar

Jangan:
- mengubah fitur/halaman yang sudah disetujui hanya demi preferensi pribadi AI;
- melakukan redesign global untuk permintaan kecil;
- mengganti stack/dependency tanpa persetujuan;
- menghapus data historis atau mereset database;
- melewati permission di backend;
- menganggap screenshot/UI berhasil sebagai bukti fitur backend berfungsi;
- mengaktifkan kebijakan yang belum disetujui;
- meneruskan tahap berikutnya melewati gate pemilik proyek.

Untuk bug, reproduksi dan temukan akar masalah, ubah sesedikit mungkin, lalu tambahkan regression test. Untuk perubahan besar, buat proposal dampak dan tunggu persetujuan.

## 7. Definition of Done untuk setiap fitur

Sebuah fitur hanya dinyatakan selesai bila:
1. Kebutuhan dan acceptance criteria jelas.
2. UI, backend, database, dan permission terhubung bila diperlukan.
3. Validasi frontend dan backend sesuai.
4. Alur sukses dan gagal diuji.
5. Akses langsung tanpa izin ditolak.
6. Audit log tersedia untuk tindakan sensitif.
7. Error, empty, loading, success, dan responsive state ditangani.
8. Tidak ada data duplikat atau rusak pada skenario yang diuji.
9. Tes relevan dijalankan dan hasil dilaporkan.
10. Diff dan dokumentasi diperiksa.

## 8. Format laporan tugas

Gunakan `templates/PHASE-REPORT.md` untuk laporan tahap dan `templates/TEST-REPORT.md` untuk bukti tes. Minimal laporkan:
- hasil yang dibuat;
- file yang berubah;
- migration/configuration;
- tes yang dijalankan dan hasil;
- tes yang tidak dijalankan dan alasan;
- isu/risiko yang masih terbuka;
- keputusan yang memerlukan pemilik proyek.

## 9. Batas kemampuan instruksi

Dokumen ini membantu menjaga konsistensi, tetapi tidak menggantikan Git, code review, backup, automated tests, dan persetujuan manusia. Jika instruksi platform/lingkungan berbeda, jelaskan konflik dan jangan berpura-pura telah menjalankan alat atau tes yang tidak tersedia.
