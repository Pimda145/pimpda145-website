# Sitemap — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 01 — Finalisasi Kebutuhan Produk dan Sitemap
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber: feature-spec §2–§9; `PROJECT_DECISIONS.md` (D-001 s.d. D-020); `PRODUCT-REQUIREMENTS.md` §3.
Konvensi: setiap halaman/modul dicantumkan dengan **fungsi, aktor, input, output, dan status** (sesuai prompt Tahap 01 poin 2). Route URL di bawah adalah **usulan teknis** yang akan difinalisasi di Tahap 02 (kontrak API/route); bukan keputusan final. Semua halaman terlindungi memeriksa permission di backend (`AGENTS.md` §4).

## 1. Peta area

```text
PIMPDA 145
├── Publik (tanpa login)
│   ├── Beranda
│   ├── Profil Organisasi
│   ├── Sejarah
│   ├── Kegiatan (publik)
│   ├── Galeri
│   ├── Direktori Cabang (publik)
│   ├── Kontak
│   └── Login
├── Portal Anggota (login NBDTS)
│   ├── Dashboard (per klasifikasi)
│   ├── Materi
│   ├── Info Kegiatan
│   ├── Prestasi Diri (Prestasi + Sertifikat)
│   ├── UKT (Pimda / Cabang)
│   ├── Profile
│   ├── Cabang Latihan (Kader + Pendekar)
│   ├── Jurnal/Penelitian (Kader + Pendekar)
│   ├── Data Pembinaan (Pendekar)
│   └── Notifikasi
└── Panel Admin
    ├── Dashboard Admin
    ├── Anggota
    ├── Tingkatan & Hak Akses
    ├── Cabang
    ├── Konten (Materi, Kegiatan, Pengumuman, Galeri)
    ├── Prestasi & Sertifikat (review)
    ├── UKT & Pembayaran & Ujian
    ├── Laporan & Ekspor
    ├── Notifikasi & Bantuan
    └── Pengaturan & Audit
```

## 2. Area Publik (tanpa login)

| # | Halaman | Fungsi | Aktor | Input | Output | Status |
|---|---|---|---|---|---|---|
| P-01 | Beranda (`/`) | Gambaran organisasi, pengumuman terbaru, kegiatan mendatang, statistik agregat (jumlah cabang/anggota tanpa data pribadi), tautan ke profil/kegiatan/galeri/login | Pengunjung | — | Konten terbit | Publik |
| P-02 | Profil Organisasi (`/profil`) | Profil, visi/misi, struktur organisasi dari data yang disetujui | Pengunjung | — | Konten terbit | Publik |
| P-03 | Sejarah (`/sejarah`) | Sejarah organisasi dari data resmi yang diberikan | Pengunjung | — | Konten terbit | Publik — isi menunggu data resmi; jangan mengarang sejarah |
| P-04 | Kegiatan (`/kegiatan`) | Daftar kegiatan publik (mendatang, berlangsung, selesai) + detail: judul, deskripsi, poster, penyelenggara, tanggal/jam, tempat, target peserta, syarat, kontak | Pengunjung | Filter tanggal/status | Daftar + detail kegiatan terbit | Publik |
| P-05 | Galeri (`/galeri`) | Album foto/video yang disetujui publik, ditautkan ke kegiatan bila sesuai; alt text | Pengunjung | Filter album/kegiatan | Album + item media | Publik |
| P-06 | Direktori Cabang (`/cabang`) | Daftar cabang dengan profil publik (nama, alamat, jadwal, kontak) yang disetujui tampil publik | Pengunjung | Pencarian/filter wilayah | Daftar + detail cabang publik | Publik — kontak hanya bila disetujui sebagai informasi publik |
| P-07 | Kontak (`/kontak`) | Informasi kontak organisasi resmi | Pengunjung | — | Kontak resmi | Publik — isi menunggu data resmi |
| P-08 | Login (`/login`) | Form login NBDTS + password; tautan reset password; pesan error tidak membocorkan keberadaan akun | Pengunjung | NBDTS, password | Sesi login → redirect dashboard sesuai klasifikasi | Publik (form) |
| P-09 | Lupa Password (`/lupa-password`) | Minta tautan reset (token satu kali pakai + kedaluwarsa) ke kontak pemulihan terverifikasi | Pengunjung | NBDTS / kontak pemulihan | Tautan reset terkirim (bila kontak terverifikasi) | Publik (form) — mekanisme kontak menunggu U-013 bila memakai kanal eksternal |
| P-10 | Verifikasi Sertifikat (`/verifikasi-sertifikat`) | Cek keaslian sertifikat via token/QR: hanya metadata minimum | Pengunjung | Token/QR | Status sertifikat (valid/dicabut/tidak ditemukan) + metadata minimum | **Rekomendasi** — menunggu persetujuan (U-017); bukan rilis awal |

Catatan: halaman Sejarah (P-03) dan Kontak (P-07) hanya diisi dari data resmi yang diberikan pemilik proyek; sampai ada data resmi, tampilkan placeholder netral, bukan karangan.

## 3. Portal Anggota — menu bersama (Siswa, Kader, Pendekar)

Semua halaman portal memakai shell dashboard: hamburger/sidebar dapat dibuka-tutup, header (judul halaman, notifikasi, menu akun), breadcrumb bila membantu, responsif (D-015; feature-spec §5).

| # | Halaman | Fungsi | Aktor | Input | Output | Status |
|---|---|---|---|---|---|---|
| M-01 | Dashboard (`/dashboard`) | Identitas anggota (NBDTS, tingkatan/Melati, cabang, pelatih, status), ringkasan prestasi terkini, kegiatan mendatang, status/riwayat UKT, pembaruan materi | Siswa/Kader/Pendekar | — | Ringkasan personal | Wajib |
| M-02 | Materi — Daftar (`/materi`) | Daftar materi sesuai tingkatan/audience: kategori, judul, tanggal publikasi, pencarian | Siswa/Kader/Pendekar | Pencarian/filter kategori | Daftar materi terbit | Wajib |
| M-03 | Materi — Detail (`/materi/{id}`) | Detail + lampiran (PDF/video/gambar); penanda wajib/opsional bila dipakai | Siswa/Kader/Pendekar | — | File materi (akses terotorisasi) | Wajib |
| M-04 | Info Kegiatan — Daftar (`/kegiatan-saya`) | Kegiatan mendatang/berlangsung/selesai yang relevan; detail dan status pendaftaran (bila diaktifkan) | Siswa/Kader/Pendekar | Filter status | Daftar + detail | Wajib |
| M-05 | Info Kegiatan — Detail & Pendaftaran (`/kegiatan-saya/{id}`) | Detail kegiatan; pendaftaran online bila opsi per kegiatan diaktifkan (U-018); pembatalan bila diizinkan | Siswa/Kader/Pendekar | Form pendaftaran (bila aktif) | Status pendaftaran | Wajib (pendaftaran: opsi per kegiatan) |
| M-06 | Prestasi Diri — Prestasi (`/prestasi`) | Daftar prestasi milik sendiri + tambah/edit; field terstruktur (nama event, penyelenggara, tanggal, tingkat/wilayah, jenis `Prestasi`/`Pemasalan`, cabang/kategori, kelas, kelompok umur, hasil, deskripsi, bukti) | Siswa/Kader/Pendekar | Form prestasi + file bukti | Daftar prestasi + status review | Wajib |
| M-07 | Prestasi Diri — Sertifikat (`/sertifikat`) | Daftar sertifikat milik sendiri + unggah sertifikat (jenis, judul, penerbit, tanggal terbit, nomor bila ada, file, status verifikasi) | Siswa/Kader/Pendekar | Form sertifikat + file | Daftar sertifikat + status verifikasi | Wajib |
| M-08 | UKT — Daftar (`/ukt`) | Halaman terpisah UKT Pimda dan UKT Cabang; hanya event terbit dan masih buka pendaftaran yang tampil sebagai kesempatan mendaftar; riwayat UKT | Siswa/Kader/Pendekar | Filter jenis/status | Daftar event + riwayat | Wajib |
| M-09 | UKT — Detail & Pendaftaran (`/ukt/{id}`) | Detail event (tanggal, lokasi, syarat tingkatan, biaya, batas pendaftaran, kuota, syarat, petunjuk pembayaran, penyelenggara/kontak); pendaftaran; unggah bukti pembayaran; pantau status pembayaran/pendaftaran | Siswa/Kader/Pendekar | Form pendaftaran + bukti pembayaran | Status pendaftaran/pembayaran | Wajib |
| M-10 | UKT — Ujian Teori (`/ukt/{id}/ujian`) | Ujian teori online bila pendaftaran terkonfirmasi dan waktu dibuka: soal, autosave, submit; hasil hanya setelah dipublikasikan | Siswa/Kader/Pendekar (peserta terkonfirmasi) | Jawaban | Hasil (setelah publikasi) | Wajib |
| M-11 | UKT — Praktik (`/ukt/{id}/praktik`) | Petunjuk dan jadwal ujian praktik langsung; hasil setelah dipublikasikan | Siswa/Kader/Pendekar (peserta) | — | Jadwal + hasil | Wajib |
| M-12 | Profile (`/profil-saya`) | Lihat/edit field yang diizinkan; NBDTS, tingkatan resmi, hasil UKT final, status pembayaran tidak dapat diubah sendiri; riwayat keanggotaan/tingkatan; ganti password; kontak pemulihan bila ada | Siswa/Kader/Pendekar | Form edit profil, ganti password | Profil terbaru | Wajib |
| M-13 | Notifikasi (`/notifikasi`) | Daftar notifikasi in-app (materi/kegiatan baru, jadwal UKT, status pembayaran, jadwal ujian, hasil, verifikasi); tandai dibaca | Siswa/Kader/Pendekar | — | Daftar notifikasi | Wajib |

## 4. Portal Anggota — menu Kader (tambahan dari Siswa)

Semua menu §3 tetap tersedia. (feature-spec §7; D-009.)

| # | Halaman | Fungsi | Aktor | Input | Output | Status |
|---|---|---|---|---|---|---|
| K-01 | Cabang Latihan — Daftar (`/cabang`) | Daftar cabang; tambah cabang baru; filter status | Kader/Pendekar | Form cabang | Daftar cabang | Wajib |
| K-02 | Cabang — Detail & Profil (`/cabang/{id}`) | Profil cabang: nama, alamat, lokasi, kontak, jadwal, status, dokumentasi, pelatih/penanggung jawab; edit | Kader/Pendekar | Form edit profil | Profil cabang | Wajib |
| K-03 | Cabang — Roster (`/cabang/{id}/anggota`) | Daftar siswa/anggota cabang dengan pencarian/filter tingkatan/status; tautkan anggota yang sudah terdaftar (tanpa profil duplikat); histori afiliasi | Kader/Pendekar | Pencarian, penautan anggota | Roster + histori | Wajib |
| K-04 | Cabang — Jadwal & Sesi (`/cabang/{id}/jadwal`) | Jadwal/sesi latihan: buat, ubah, batalkan sesi | Kader/Pendekar | Form sesi | Daftar sesi | Wajib |
| K-05 | Cabang — Absensi (`/cabang/{id}/absensi`) | Catat absensi per sesi (anggota, status hadir, pencatat, waktu, catatan); koreksi duplikasi melalui revisi tercatat | Kader/Pendekar | Form absensi | Rekap kehadiran | Wajib |
| K-06 | Cabang — Evaluasi (`/cabang/{id}/evaluasi`) | Evaluasi/perkembangan siswa: tanggal, penilai, catatan/rubrik, tindak lanjut, tingkat kerahasiaan; hanya pihak berwenang | Kader/Pendekar | Form evaluasi | Daftar evaluasi | Wajib |
| K-07 | Cabang — Laporan (`/cabang/{id}/laporan`) | Ringkasan aktivitas dan laporan cabang | Kader/Pendekar | Filter periode | Laporan cabang | Wajib |
| K-08 | Jurnal/Penelitian — Daftar (`/jurnal`) | Daftar karya: judul, penulis, kategori, tanggal, status tinjauan/publikasi | Kader/Pendekar | Pencarian/filter | Daftar jurnal | Wajib |
| K-09 | Jurnal/Penelitian — Tulis/Edit (`/jurnal/baru`, `/jurnal/{id}/edit`) | Tulis/ajukan jurnal: judul, penulis, kategori, abstrak, deskripsi/dokumen, referensi, lampiran | Kader/Pendekar | Form jurnal + dokumen | Karya tersimpan (draft/diajukan) | Wajib |
| K-10 | Jurnal/Penelitian — Detail (`/jurnal/{id}`) | Detail karya + status tinjauan; dokumen privat terlindungi | Kader/Pendekar | — | Detail karya | Wajib |

## 5. Portal Anggota — menu Pendekar (tambahan dari Siswa + Kader)

Semua menu §3 dan §4 tetap tersedia. (feature-spec §8.)

| # | Halaman | Fungsi | Aktor | Input | Output | Status |
|---|---|---|---|---|---|---|
| PD-01 | Data Pembinaan — Laporan Perkembangan (`/pembinaan`) | Melihat laporan perkembangan cabang/anggota sesuai akses; tren kegiatan cabang dan keanggotaan | Pendekar | Filter cabang/periode | Laporan perkembangan | Wajib |
| PD-02 | Data Pembinaan — Tinjau Evaluasi (`/pembinaan/evaluasi`) | Meninjau evaluasi siswa/Kader sesuai permission; mencatat pembinaan dan tindak lanjut | Pendekar | Filter, catatan tindak lanjut | Daftar evaluasi + tindak lanjut | Wajib |
| PD-03 | UKT — Penilaian (peran fungsional) (`/ukt/{id}/penilaian`) | Penguji: input nilai praktik / nilai esai; penanggung jawab: periksa nilai; pejabat: sahkan hasil — masing-masing hanya bila permission teknis diberikan | Pendekar (dengan permission) / Admin | Nilai, catatan, keputusan review/pengesahan | Nilai tersimpan; status hasil | Wajib — penunjukan peran menunggu U-011 |

Catatan: PD-03 bukan menu jabatan organisasi; tampil hanya bila akun memegang permission teknis peran UKT yang relevan (`AGENTS.md` §4; feature-spec §8).

## 6. Panel Admin

| # | Halaman | Fungsi | Aktor | Input | Output | Status |
|---|---|---|---|---|---|---|
| A-01 | Dashboard Admin (`/admin`) | Jumlah anggota per klasifikasi/status, jumlah cabang dan distribusi, kegiatan/UKT mendatang, pendaftaran/pembayaran menunggu, antrean verifikasi prestasi/sertifikat, aktivitas terbaru | Admin | — | Statistik + antrean | Wajib |
| A-02 | Anggota — Daftar (`/admin/anggota`) | Cari/filter (NBDTS/nama/cabang/tingkatan/status); pagination | Admin | Pencarian/filter | Daftar anggota | Wajib |
| A-03 | Anggota — Tambah (`/admin/anggota/baru`) | Buat akun: identitas + klasifikasi; deteksi duplikasi; NBDTS dialokasikan otomatis; aktivasi/password sementara diterbitkan aman | Admin | Form identitas | Akun baru + NBDTS | Wajib |
| A-04 | Anggota — Detail (`/admin/anggota/{id}`) | Profil lengkap: cabang, prestasi, sertifikat, UKT, pembayaran, histori tingkatan; edit, arsip, suspend, aktifkan kembali | Admin | Form edit, aksi status | Detail + histori | Wajib |
| A-05 | Anggota — Import/Export (`/admin/anggota/import`) | Import dengan preview, validasi, laporan kesalahan; export sesuai permission | Admin | File import | Laporan import; file export | Rekomendasi |
| A-06 | Tingkatan & Hak Akses (`/admin/tingkatan`) | Kelola klasifikasi + metadata Melati; permission dasar per klasifikasi; pengecualian per akun (alasan, diaudit); preview effective permission | Admin | Form klasifikasi/permission | Konfigurasi tersimpan | Wajib |
| A-07 | Cabang — Admin (`/admin/cabang`) | Lihat/kelola semua cabang, profil, roster, pelatih, jadwal, absensi, evaluasi, ringkasan; arsip cabang; atasi data ganda; atur visibilitas publik | Admin | Form/aksi cabang | Daftar + detail cabang | Wajib |
| A-08 | Konten — Materi (`/admin/materi`) | CRUD materi + publikasi, audience, jadwal publikasi, lampiran, histori penggantian file | Admin | Form materi | Daftar materi | Wajib |
| A-09 | Konten — Kegiatan (`/admin/kegiatan`) | CRUD kegiatan + publikasi, periode pendaftaran, kuota, target peserta | Admin | Form kegiatan | Daftar kegiatan | Wajib |
| A-10 | Konten — Pengumuman (`/admin/pengumuman`) | CRUD pengumuman + publikasi | Admin | Form pengumuman | Daftar pengumuman | Wajib |
| A-11 | Konten — Galeri (`/admin/galeri`) | CRUD album/item galeri, tautan kegiatan, status publikasi | Admin | Form galeri + media | Album + item | Wajib |
| A-12 | Prestasi — Antrean Review (`/admin/prestasi`) | Antrean verifikasi prestasi: setujui / perlu perbaikan / tolak dengan alasan; riwayat review | Admin | Keputusan review + alasan | Status prestasi | Wajib |
| A-13 | Sertifikat — Kelola (`/admin/sertifikat`) | Review sertifikat anggota; tambah/terbitkan sertifikat UKT dan kegiatan sesuai kewenangan | Admin | Form sertifikat, keputusan verifikasi | Sertifikat terverifikasi/terbit | Wajib |
| A-14 | UKT — Daftar Event (`/admin/ukt`) | Daftar event UKT Pimda/Cabang + status siklus | Admin | Filter | Daftar event | Wajib |
| A-15 | UKT — Buat/Edit Event (`/admin/ukt/baru`, `/admin/ukt/{id}/edit`) | Buat event: jenis, jadwal, lokasi, periode pendaftaran, eligibility, biaya, kuota, dokumen syarat, publikasi; perubahan setelah dimulai berversi/diaudit | Admin | Form event | Event tersimpan | Wajib |
| A-16 | UKT — Peserta & Pembayaran (`/admin/ukt/{id}/peserta`) | Kelola peserta; review bukti pembayaran (verifikasi/tolak + alasan); catat referensi transaksi | Admin | Keputusan verifikasi | Status peserta/pembayaran | Wajib |
| A-17 | UKT — Bank Soal (`/admin/ukt/soal`) | Bank soal kategori Keislaman/Ketapaksucian; pilihan tunggal dan esai; versi soal; pengaturan per sesi | Admin | Form soal | Bank soal | Wajib |
| A-18 | UKT — Sesi Ujian (`/admin/ukt/{id}/ujian`) | Atur sesi ujian, durasi, attempt limit; monitor ujian teori; nilai esai (reviewer berizin) | Admin | Konfigurasi sesi, nilai esai | Sesi + nilai | Wajib |
| A-19 | UKT — Nilai Praktik & Review (`/admin/ukt/{id}/nilai`) | Monitor input nilai praktik penguji; review penanggung jawab; koreksi | Admin | Keputusan review | Status nilai | Wajib |
| A-20 | UKT — Pengesahan & Hasil (`/admin/ukt/{id}/pengesahan`) | Pengesahan pejabat berwenang; publikasi hasil; perubahan tingkatan + histori; terbitkan sertifikat hasil | Admin/Pejabat (permission) | Keputusan pengesahan + alasan | Hasil disahkan/diterbitkan; sertifikat | Wajib |
| A-21 | Laporan (`/admin/laporan`) | Laporan anggota, tingkatan, cabang, kehadiran, prestasi, UKT, pembayaran; filter tanggal/cabang/tingkatan/status/event/kategori | Admin | Filter | Laporan + total | Wajib |
| A-22 | Laporan — Ekspor (`/admin/laporan/ekspor`) | Ekspor CSV/XLSX/PDF sesuai permission; filter sama dengan tampilan; kolom sensitif dibatasi; ekspor sensitif diaudit | Admin | Filter + format | File ekspor | Wajib |
| A-23 | Notifikasi (`/admin/notifikasi`) | Kirim/kelola notifikasi in-app; template notifikasi | Admin | Form notifikasi | Notifikasi terkirim | Wajib |
| A-24 | Bantuan/Tiket (`/admin/bantuan`) | Antrean tiket bantuan; tanggapi dan selesaikan | Admin | Tanggapan | Status tiket | **Rekomendasi** — menunggu persetujuan scope |
| A-25 | Pengaturan (`/admin/pengaturan`) | Profil/identitas organisasi (data resmi), informasi pembayaran resmi, template notifikasi, pengaturan akun/password | Admin | Form pengaturan | Pengaturan tersimpan | Wajib |
| A-26 | Audit Log (`/admin/audit`) | Lihat audit log perubahan sensitif (akun, tingkatan, izin, cabang, pembayaran, nilai, pengesahan, sertifikat, ekspor); akses dibatasi | Admin | Filter | Daftar audit | Wajib |
| A-27 | Backup & Kesehatan Sistem (`/admin/sistem`) | Backup/restore oleh Admin berwenang; kesehatan sistem dasar | Admin | Aksi backup/restore | Status backup | Wajib |

## 7. Halaman sistem / pendukung

| # | Halaman | Fungsi | Aktor | Status |
|---|---|---|---|---|
| S-01 | Ganti Password (`/pengaturan/password`) | Ganti password sendiri; wajib ganti password sementara saat login pertama | Semua akun | Wajib |
| S-02 | Reset Password — Tautan Token (`/reset-password/{token}`) | Form password baru via token satu kali pakai + kedaluwarsa | Pengunjung | Wajib |
| S-03 | Akses Ditolak (403) | Halaman unauthorized yang jelas bila permission tidak mencukupi | Semua akun | Wajib |
| S-04 | Tidak Ditemukan (404) | Halaman not found | Semua | Wajib |
| S-05 | Bantuan — Ajukan Tiket (`/bantuan`) | Form ajukan tiket kendala akun/data/pembayaran/teknis | Anggota | **Rekomendasi** — menunggu persetujuan scope |
| S-06 | Kebijakan Privasi (`/kebijakan-privasi`) | Dokumen kebijakan privasi organisasi | Pengunjung | Menunggu Keputusan (U-020) — isi menunggu dokumen kebijakan |

## 8. Ringkasan jumlah halaman

| Area | Jumlah halaman/modul |
|---|---|
| Publik | 10 (P-01 s.d. P-10; P-10 rekomendasi) |
| Portal anggota — bersama | 13 (M-01 s.d. M-13) |
| Portal anggota — Kader | 10 (K-01 s.d. K-10) |
| Portal anggota — Pendekar | 3 (PD-01 s.d. PD-03) |
| Panel Admin | 27 (A-01 s.d. A-27; A-24 rekomendasi) |
| Sistem/pendukung | 6 (S-01 s.d. S-06; S-05 rekomendasi, S-06 menunggu U-020) |
| **Total** | **69 halaman/modul** |

## 9. Aturan navigasi

- Menu tampil sesuai permission efektif akun; menu yang tidak diizinkan tidak ditampilkan — tetapi backend tetap menolak akses langsung via URL/API (bukan keamanan dari menyembunyikan menu).
- Siswa hanya melihat menu §3; Kader melihat §3 + §4; Pendekar melihat §3 + §4 + §5; Admin melihat §6 + (bila akun Admin juga anggota, portal anggota sesuai klasifikasinya — dipisah secara tegas, bukan dicampur).
- Semua Kader dan Pendekar melihat menu Cabang Latihan (K-01 s.d. K-07) — D-009. Cakupan record di dalamnya mengikuti U-004.
- Breadcrumb dan penanda menu aktif membantu navigasi; halaman detail kembali ke daftar induknya.
