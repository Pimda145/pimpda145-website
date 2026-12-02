# Design Brief — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 03 — UI/UX, Design System, dan Wireframe (Bagian A)
Status dokumen: Draf — Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DEVELOPMENT-ROADMAP.md` Tahap 03 (`prompts/PHASE-03-UIUX.md`).
3. `docs/product/PRODUCT-REQUIREMENTS.md`, `SITEMAP.md` (69 halaman/modul), `USER-FLOWS.md`, `PERMISSION-MATRIX.md`, `OPEN-DECISIONS.md`.
4. `docs/architecture/SYSTEM-ARCHITECTURE.md` (Laravel monolith; Blade server-rendered sebagai default, API JSON internal).
5. `.agents/skills/pimpda145-development/references/feature-spec.md` §4–§5 (identitas visual, pola dashboard).

Dokumen pendamping Tahap 03 Bagian A: `DESIGN-TOKENS.md` (satu sumber kebenaran token).
Dokumen Tahap 03 berikutnya (bukan bagian dari tugas ini): `COMPONENT-INVENTORY.md`, `WIREFRAMES.md` + matriks breakpoint/responsivitas.

> **Batas dokumen ini:** dokumen ini menetapkan arah desain dan aturan placeholder. Dokumen ini **bukan** keputusan produk baru, **bukan** perubahan sitemap/menu, dan **bukan** kode. Semua aset identitas resmi yang belum diberikan dicatat sebagai **BELUM DIBERIKAN** — tidak ada logo, warna resmi, lambang Melati, sejarah, struktur organisasi, nama pejabat, biaya, atau rekening yang dikarang di sini (D-014, U-001, U-002, U-011; `AGENTS.md` §3).

---

## 1. Tujuan desain

### 1.1 Apa yang harus dicapai desain ini

1. **Satu sistem visual yang konsisten** untuk tiga area dalam satu aplikasi (D-017): website publik (10 halaman, P-01 s.d. P-10), portal anggota (26 halaman: M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03), dan panel Admin (27 halaman, A-01 s.d. A-27), plus 6 halaman sistem/pendukung (S-01 s.d. S-06). Total 69 halaman/modul menurut `SITEMAP.md` §8.
2. **Anggota dapat menyelesaikan tugasnya dengan cepat dan tanpa ragu**, terutama tugas yang berulang dan berisiko salah: mendaftar UKT, mengunggah bukti pembayaran, mengikuti ujian teori, mencatat absensi cabang, dan memeriksa status hasil.
3. **Desain tidak pernah menyesatkan tentang status.** Status akun, pendaftaran UKT, pembayaran, hasil ujian, dan verifikasi prestasi/sertifikat harus selalu ditampilkan dengan label teks yang jelas — warna saja tidak pernah menjadi satu-satunya penanda (lihat `DESIGN-TOKENS.md` §9).
4. **Desain siap menerima identitas resmi kapan pun datang.** Seluruh warna, logo, dan lambang resmi yang belum diberikan diisolasi sebagai token/placeholder, sehingga penggantian aset resmi tidak mengubah struktur halaman, komponen, atau alur (lihat §7).
5. **Aman secara visual.** Desain tidak mengekspos data pribadi yang tidak perlu di layar awal (feature-spec §6: "Jangan menumpuk seluruh data pribadi di halaman awal"), tidak menampilkan password/token, dan tidak menyamarkan menu sebagai keamanan — otorisasi tetap diperiksa di backend (`AGENTS.md` §4; `PERMISSION-MATRIX.md` §1).

### 1.2 Apa yang bukan tujuan desain ini

- Bukan rebranding organisasi dan bukan pembuatan identitas visual resmi Tapak Suci/PIMPDA.
- Bukan perubahan struktur menu, halaman, atau permission yang sudah disepakati di Tahap 01–02.
- Bukan keputusan atas hal yang masih menunggu keputusan pemilik proyek (U-001 s.d. U-020, N-001 s.d. N-005).
- Bukan finalisasi teknologi frontend: Livewire vs Inertia vs Blade murni masih opsi yang diputuskan pada Tahap 03/04 (`SYSTEM-ARCHITECTURE.md` §1, §13). Design system ini dirancang agnostik terhadap opsi tersebut — token dan komponen didefinisikan secara visual, bukan terikat pada satu framework frontend.

---

## 2. Audiens dan persona per klasifikasi

Sumber: `PRODUCT-REQUIREMENTS.md` §2; `PERMISSION-MATRIX.md`; feature-spec §4–§9. Klasifikasi sesuai D-005 (15 klasifikasi). Persona di bawah adalah **persona penggunaan sistem** — gambaran kebutuhan, konteks pemakaian, dan tugas utama di dalam aplikasi — bukan profil pribadi atau jabatan organisasi baru. Permission teknis bukan jabatan (`AGENTS.md` §4).

### 2.1 Pengunjung publik (belum login)

| Aspek | Isi |
|---|---|
| Siapa | Masyarakat umum, calon anggota, orang tua/wali, pihak eksternal. |
| Konteks pemakaian | Perangkat apa saja; kunjungan singkat; sering pertama kali mengenal organisasi lewat situs ini. |
| Tugas utama | Membaca profil/sejarah organisasi; melihat kegiatan dan galeri publik; menemukan cabang latihan terdekat (direktori publik); menghubungi organisasi; masuk ke portal anggota (login NBDTS). |
| Kebutuhan desain | Beranda yang langsung menjawab "ini organisasi apa, di mana, kegiatannya apa"; navigasi publik yang sederhana dan tidak menuntut login; kontak yang mudah ditemukan; tidak ada data anggota yang terlihat. |
| Batasan | Tidak melihat data anggota, materi internal, atau konten draft/arsip (`PERMISSION-MATRIX.md` §3.1). |

### 2.2 Siswa Satu–Empat

| Aspek | Isi |
|---|---|
| Siapa | Anggota tingkat dasar pembinaan; Melati cokelat 1–4 (D-006). |
| Konteks pemakaian | **Sering memakai ponsel** — di lapangan, di sela latihan, atau dari rumah; koneksi tidak selalu stabil; sebagian masih di bawah umur sehingga pendampingan orang tua/wali mungkin terlibat (kebijakan menunggu U-016). |
| Tugas utama | Melihat dashboard identitas (NBDTS, tingkatan/Melati, cabang, pelatih); membaca materi sesuai tingkatan; melihat info kegiatan; menginput/mengedit prestasi diri dan mengunggah sertifikat; mendaftar UKT (Pimda/Cabang), mengunggah bukti pembayaran, mengikuti ujian teori, melihat jadwal praktik, memantau hasil setelah dipublikasikan; melihat/mengedit profil sendiri (field yang diizinkan); mengganti password. |
| Kebutuhan desain | Bahasa yang sederhana dan langkah yang eksplisit (mis. "1 Daftar → 2 Bayar → 3 Unggah bukti → 4 Tunggu verifikasi"); status pendaftaran/pembayaran/hasil selalu terlihat tanpa harus membuka banyak halaman; ujian teori harus tahan terhadap gangguan (autosave, submit yang jelas, peringatan waktu); tombol dan target sentuh cukup besar untuk ponsel. |
| Batasan | Tidak mengelola cabang; tidak menyetujui data sendiri; tidak mengubah NBDTS, tingkatan resmi, hasil UKT final, atau status pembayaran (`PRODUCT-REQUIREMENTS.md` §2.2). |

### 2.3 Kader Dasar, Muda, Madya, Kepala, Utama

| Aspek | Isi |
|---|---|
| Siapa | Anggota kader; Kader Dasar tanpa Melati, Kader Muda–Utama Melati merah 1–4 (D-007). |
| Konteks pemakaian | Ponsel **dan** desktop/laptop; banyak tugas dilakukan di lapangan (absensi sesi latihan, evaluasi siswa) dan sebagian di meja (jurnal, laporan cabang). |
| Tugas utama | Semua tugas Siswa, **ditambah** mengelola cabang latihan (daftar, profil, roster, jadwal/sesi, absensi, evaluasi siswa, laporan cabang) dan mengelola jurnal/penelitian (tulis, ajukan, revisi, arsip). |
| Kebutuhan desain | Alur absensi yang cepat per sesi (daftar anggota, status hadir, simpan — tanpa langkah berlebih); formulir evaluasi yang ringkas tetapi mencatat penilai, tanggal, tindak lanjut, dan tingkat kerahasiaan; roster dengan pencarian/filter tingkatan/status; daftar cabang yang jelas membedakan cabang yang menjadi tanggung jawabnya. |
| Batasan | Cakupan record cabang yang dapat dilihat/diubah mengikuti kebijakan yang disetujui (U-004) — desain **tidak** mempersempit akses modul (D-009) dan **tidak** memperluas paparan data pribadi sebelum keputusan; delegasi pembuatan UKT Cabang belum diaktifkan tanpa keputusan (U-005); evaluasi sensitif hanya untuk pihak berwenang. |

### 2.4 Pendekar Muda, Madya, Kepala, Utama, Besar

| Aspek | Isi |
|---|---|
| Siapa | Anggota pendekar; Melati 1–5, desain/warna resmi menunggu referensi (D-008, U-002). |
| Konteks pemakaian | Ponsel dan desktop/laptop; tugas pembinaan dan peninjauan dilakukan berkala, bukan setiap hari; sering meninjau data yang dibuat orang lain. |
| Tugas utama | Semua tugas Siswa dan Kader, **ditambah** Data Pembinaan: melihat laporan perkembangan cabang/anggota sesuai akses; meninjau evaluasi siswa/Kader sesuai permission; mencatat pembinaan dan tindak lanjut; melihat tren kegiatan cabang dan keanggotaan; berperan sebagai penguji/reviewer/pejabat UKT **hanya bila permission teknis yang relevan diberikan** (bukan jabatan organisasi baru). |
| Kebutuhan desain | Laporan dan tren yang mudah dibaca sekilas (ringkasan dulu, detail bila diminta); daftar antrean peninjauan (evaluasi, nilai, pengesahan) yang menunjukkan apa yang menunggu tindakan dan apa batas waktunya; pemisahan visual yang tegas antara "melihat" dan "memutuskan" (mis. tombol pengesahan selalu disertai konfirmasi dan alasan). |
| Batasan | Sama seperti Kader, ditambah pembatasan permission teknis per tugas UKT: penguji ≠ penanggung jawab ≠ pejabat pengesah pada satu hasil yang sama (default sementara, menunggu N-003). |

### 2.5 Admin

| Aspek | Isi |
|---|---|
| Siapa | Pengelola sistem yang diberi permission Admin (bukan klasifikasi tingkatan bela diri; satu-satunya klasifikasi non-tingkatan, D-005). |
| Konteks pemakaian | Terutama desktop/laptop; sesi kerja panjang; banyak antrean (verifikasi prestasi/sertifikat, pembayaran menunggu, pendaftaran UKT, audit log); sering bekerja dengan tabel besar dan ekspor. |
| Tugas utama | Mengelola akun anggota (buat, cari, ubah, arsip, suspend, aktifkan kembali) dengan NBDTS otomatis; mengelola klasifikasi dan permission teknis; mengelola cabang, konten (materi, kegiatan, pengumuman, galeri), prestasi/sertifikat (review), UKT end-to-end (buat event, kelola peserta/pembayaran, bank soal, sesi ujian, review dan pengesahan hasil, terbitkan sertifikat), laporan dan ekspor, notifikasi, pengaturan organisasi, backup/restore, dan audit log. |
| Kebutuhan desain | Tabel dengan pencarian/filter/sort/pagination yang konsisten; antrean kerja yang menunjukkan prioritas dan usia antrean; formulir panjang yang dibagi menjadi langkah/bagian yang jelas; setiap tindakan sensitif (arsip, suspend, pengesahan, ekspor sensitif) meminta konfirmasi dan tercatat di audit log; preview *effective permission* sebelum perubahan disimpan (REQ-OPS-02, A-06). |
| Batasan | Tidak dapat melihat password asli anggota (D-016); tidak dapat menyetujui prestasi/sertifikat sendiri bila ia juga anggota; tidak mengaktifkan kebijakan yang belum disetujui; perubahan sensitif diaudit. |

### 2.6 Peran fungsional UKT (bukan klasifikasi baru)

Penguji, penanggung jawab UKT, pejabat pengesah, dan petugas verifikasi pembayaran adalah **peran fungsional via permission teknis per event**, bukan klasifikasi baru (PRODUCT-REQUIREMENTS §2.6). Siapa yang memegang peran ini (nama/jabatan organisasi) menunggu U-011 — sistem memakai istilah generik "pejabat berwenang" sampai ada data resmi. Desain memperlakukan keempat peran ini sebagai **konteks tugas** di dalam halaman UKT yang sama (mis. tab/area "Penilaian" PD-03 dan "Pengesahan & Hasil" A-20), bukan sebagai dashboard terpisah. Setiap peran hanya melihat dan dapat melakukan tindakan yang permission-nya ia pegang; tampilan yang sama untuk dua peran yang berbeda harus menunjukkan dengan jelas tindakan mana yang aktif dan mana yang dinonaktifkan beserta alasannya.

### 2.7 Ringkasan kebutuhan lintas persona

| Kebutuhan | Persona yang paling terdampak |
|---|---|
| Mobile-first, target sentuh besar, tahan koneksi tidak stabil | Siswa; Kader (absensi di lapangan) |
| Langkah eksplisit dan status yang selalu terlihat | Siswa (UKT, pembayaran); Pengunjung (login) |
| Alur cepat per sesi, sedikit langkah | Kader (absensi, evaluasi) |
| Ringkasan dulu, detail bila diminta; antrean yang jelas | Pendekar (pembinaan); Admin (semua antrean) |
| Tabel besar, filter, pagination, ekspor konsisten | Admin; Pendekar (laporan) |
| Konfirmasi sebelum tindakan sensitif + jejak audit | Admin; Pendekar (pengesahan); petugas verifikasi |

---

## 3. Prinsip desain

Prinsip-prinsip ini mengikat seluruh halaman (69 halaman/modul) dan menjadi kriteria penilaian wireframe pada Tahap 03. Bila dua prinsip bertabrakan, urutan di bawah adalah urutan prioritasnya.

### P-1. Jelas dulu, indah kemudian

- Setiap halaman menjawab dalam 5 detik: "Saya di mana, apa yang bisa saya lakukan di sini, dan apa status saya?"
- Judul halaman memakai bahasa tugas pengguna ("Daftar UKT", "Unggah Bukti Pembayaran"), bukan istilah sistem internal.
- Satu tindakan utama per halaman/layar, ditandai jelas; tindakan sekunder tidak bersaing secara visual.
- Tidak ada teks yang hanya dapat dipahami bila pengguna sudah tahu istilah internal organisasi — istilah yang belum umum dijelaskan singkat di tempatnya (mis. "NBDTS adalah nomor anggota Anda, format `1.145`").

### P-2. Konsisten di semua area

- Satu shell dashboard untuk seluruh portal anggota dan panel Admin: hamburger/sidebar yang dapat dibuka-tutup, header (judul halaman, notifikasi, menu akun), breadcrumb bila membantu (D-015; feature-spec §5; `SITEMAP.md` §3).
- Komponen yang sama dipakai untuk fungsi yang sama di semua area: satu gaya tabel, satu gaya formulir, satu gaya kartu, satu gaya badge status, satu gaya halaman kosong/loading/error (dirinci di `COMPONENT-INVENTORY.md`).
- Menu tampil sesuai *effective permission* akun; menu yang tidak diizinkan tidak ditampilkan — tetapi backend tetap menolak akses langsung via URL/API (bukan keamanan dari menyembunyikan menu) (`SITEMAP.md` §9; `AGENTS.md` §4).
- Tidak ada perbedaan visual yang tidak beralasan antar klasifikasi: Siswa, Kader, Pendekar, dan Admin memakai sistem visual yang sama; yang berbeda adalah **menu dan tindakan yang tersedia**, bukan tampilan dasarnya.

### P-3. Aman secara visual

- Data pribadi tidak ditumpuk di halaman awal; detail berada pada halaman profil/detail (feature-spec §6).
- Field yang tidak dapat diubah sendiri (NBDTS, tingkatan resmi, hasil UKT final, status pembayaran) ditampilkan sebagai teks baca-saja yang jelas terkunci, bukan sebagai input yang dinonaktifkan tanpa penjelasan.
- Status sensitif (hasil ujian sebelum publikasi, evaluasi sensitif, bukti pembayaran) tidak pernah terlihat oleh pihak yang tidak berwenang — dan tampilan tidak membocorkan keberadaannya lewat pesan error yang berbeda-beda.
- Pesan error login/reset tidak membocorkan keberadaan akun (REQ-AUTH-01).
- Tindakan sensitif (arsip, suspend, pengesahan, ekspor sensitif, hapus) selalu meminta konfirmasi yang menyebutkan apa yang akan terjadi, dan hasilnya tercatat di audit log.

### P-4. Mobile-first untuk anggota di lapangan

- Desain dimulai dari layar ponsel (lebar kecil), lalu diperluas ke tablet dan desktop — bukan sebaliknya. Anggota yang paling sering memakai ponsel (Siswa; Kader saat absensi) adalah pengguna yang paling banyak.
- Target sentuh minimum mengikuti token (`DESIGN-TOKENS.md` §8): tombol dan item menu mudah diketuk tanpa zoom.
- Sidebar di ponsel menjadi drawer yang dibuka lewat hamburger dan dapat ditutup; konten utama tidak pernah tertutup sidebar secara permanen (D-015).
- Tabel besar di ponsel berubah menjadi kartu/tumpukan yang tetap menampilkan informasi kunci dan tindakan — bukan tabel yang mengharuskan geser horizontal tanpa petunjuk.
- Formulir panjang (pendaftaran UKT, tambah anggota, evaluasi) dibagi menjadi bagian/ langkah dengan penyimpanan yang jelas; pengguna diperingatkan sebelum meninggalkan formulir yang belum disimpan (feature-spec §5).
- Ujian teori dirancang untuk gangguan: autosave terlihat, submit bersifat idempotent, dan pengguna selalu tahu apakah jawabannya sudah tersimpan.

### P-5. Status selalu memakai teks, bukan hanya warna

- Setiap status (akun, konten, pendaftaran, pembayaran, hasil UKT, prestasi, sertifikat, jurnal) ditampilkan sebagai **badge berlabel teks** (mis. "Menunggu Verifikasi", "Disahkan", "Ditolak — lihat alasan"), bukan hanya titik atau warna.
- Warna status adalah penguat, bukan satu-satunya pembeda: pengguna yang tidak dapat membedakan warna tetap dapat membaca status dari teks dan, bila perlu, ikon yang berbeda bentuknya.
- Alasan penolakan/perbaikan selalu dapat dijangkau dari tempat status itu ditampilkan — pengguna tidak perlu menebak mengapa sesuatu ditolak.

### P-6. Aksesibilitas dasar sejak awal

- Kontras teks memenuhi rasio minimum (lihat `DESIGN-TOKENS.md` §2.4): teks utama dan teks sekunder terhadap latarnya harus lolos pemeriksaan kontras sebelum disetujui.
- Semua interaksi dapat dilakukan dengan keyboard: urutan tab yang logis, fokus yang terlihat, menu dan modal yang dapat ditutup dengan keyboard.
- Setiap input formulir memiliki label yang terlihat (bukan hanya placeholder); pesan error dikaitkan dengan field-nya dan ditulis dalam Bahasa Indonesia yang jelas.
- Gambar bermakna memakai alt text; gambar dekoratif ditandai sebagai dekoratif (feature-spec §2, §11).
- Tidak ada informasi yang disampaikan **hanya** lewat gerakan/animasi; animasi dipakai secukupnya dan tidak menghalangi pembacaan.

### P-7. Bahasa Indonesia, istilah yang disepakati

- Seluruh UI, notifikasi, laporan, dan dokumen memakai Bahasa Indonesia (`PRODUCT-REQUIREMENTS.md` §7).
- Istilah mengikuti dokumen yang disepakati: NBDTS, UKT (Pimda/Cabang), Melati, cabang latihan, prestasi, sertifikat, pengesahan. Istilah baru tidak diperkenalkan lewat UI tanpa dicatat sebagai keputusan.
- Zona waktu tampilan: Asia/Jakarta untuk jadwal ujian, jadwal latihan, dan tenggat (`PRODUCT-REQUIREMENTS.md` §7).

### P-8. Placeholder netral, bukan karangan

- Bila data atau aset resmi belum ada, tampilkan placeholder netral yang **jujur tentang kekosongannya** (mis. "Logo resmi belum tersedia", "Sejarah organisasi akan ditampilkan setelah data resmi diberikan") — bukan teks, gambar, atau angka karangan.
- Aturan ini berlaku untuk: logo, warna resmi, lambang Melati, sejarah, struktur organisasi, nama pejabat, biaya, rekening, dan kebijakan yang belum diputuskan (lihat §5 dan §6).

---

## 4. Arah visual SEMENTARA (netral)

Arah visual di bawah ini adalah **arah sementara yang netral**, dipakai sampai aset resmi diterima (U-001/U-002). Ia **bukan** identitas resmi Tapak Suci dan **bukan** identitas final PIMPDA 145. Nilai pastinya ada di `DESIGN-TOKENS.md`; bagian ini menjelaskan niatnya.

### 4.1 Karakter visual

- **Tenang dan administratif, bukan dekoratif.** Sistem ini adalah alat kerja organisasi: anggota mengurus pendaftaran, pembayaran, ujian, dan pembinaan. Visualnya harus terasa rapi, dapat dipercaya, dan tidak mengganggu — bukan seperti situs promosi.
- **Netral dan terang.** Latar terang dengan permukaan putih/abu-abu muda, teks abu-abu gelap, dan satu aksen netral sementara. Tidak ada gradien mencolok, tidak ada pola latar yang mengganggu keterbacaan, dan tidak ada warna yang mengklaim identitas organisasi.
- **Hierarki lewat tipografi dan ruang, bukan lewat warna.** Judul, ukuran teks, dan jarak (spacing) yang membedakan pentingnya informasi; warna dipakai hemat, terutama untuk status dan tindakan utama.

### 4.2 Yang sengaja TIDAK dilakukan pada arah sementara ini

- Tidak memakai warna yang menyerupai atau mengklaim sebagai warna resmi Tapak Suci/PIMPDA.
- Tidak menggambar atau meniru logo, lambang, atau Melati resmi dalam bentuk apa pun.
- Tidak memakai foto/gambar stok yang berpura-pura menjadi foto kegiatan, pengurus, atau sejarah organisasi.
- Tidak memakai font berlisensi/berbayar dan tidak mengunci pilihan pada satu font bermerek — font sementara adalah font stack sistem (lihat `DESIGN-TOKENS.md` §3).

### 4.3 Struktur halaman (mengikat untuk wireframe)

- **Website publik:** header atas (navigasi publik + tombol Login), konten utama, footer. Halaman publik tidak memakai shell dashboard.
- **Portal anggota & panel Admin:** satu shell dashboard bersama — hamburger/sidebar yang dapat dibuka-tutup (D-015), header (judul halaman, lonceng notifikasi dengan jumlah belum dibaca, menu akun), area konten utama, breadcrumb bila membantu. Sidebar di desktop dapat diciutkan; di ponsel menjadi drawer.
- **Identitas anggota di dashboard:** kartu identitas menampilkan nama, NBDTS, klasifikasi, cabang, dan Melati sebagai **teks + jumlah** (lihat §5.4 dan `DESIGN-TOKENS.md` §10) — bukan sebagai gambar lambang.
- **Antrean dan tabel:** pola yang sama di semua area — bilah filter/pencarian di atas, tabel/kartu di tengah, pagination di bawah; antrean menampilkan status dan usia antrean.

---

## 5. Inventarisasi aset visual

Inventarisasi ini adalah hasil pemeriksaan terhadap seluruh dokumen proyek (keputusan D-001 s.d. D-020, U-001 s.d. U-020, feature-spec, dan dokumen Tahap 01–02) pada 2026-12-02. **Tidak ada satu pun aset visual resmi yang ditemukan di dalam repositori atau dokumen proyek.** Semua baris di bawah berstatus **BELUM DIBERIKAN**.

### 5.1 Tabel inventarisasi

| # | Aset | Status | Sumber keputusan | File yang ditunggu dari pemilik | Perlakuan sementara |
|---|---|---|---|---|---|
| A-01 | Logo Tapak Suci (resmi) | **BELUM DIBERIKAN** (U-001) | D-014, U-001 | File logo resmi (format vektor bila ada, mis. SVG; dan/atau PNG resolusi tinggi dengan latar transparan), plus ketentuan pemakaian (ukuran minimum, ruang aman, latar yang diizinkan) | Placeholder netral: kotak berlabel teks "Logo" — lihat §6.1 |
| A-02 | Logo / identitas PIMPDA 145 Kab. Serang | **BELUM DIBERIKAN** (U-001) | D-014, U-001 | File logo/identitas PIMPDA 145 bila ada yang terpisah dari logo Tapak Suci; bila tidak ada, konfirmasi tertulis bahwa yang dipakai hanya logo Tapak Suci + nama organisasi sebagai teks | Nama organisasi sebagai teks ("PIMPDA 145 Kabupaten Serang") — bukan logo buatan |
| A-03 | Warna resmi organisasi | **BELUM DIBERIKAN** (U-001) | D-014, U-001 | Daftar warna resmi dengan nilai pasti (HEX/RGB/CMYK bila relevan) dan peran tiap warna (primer, sekunder, aksen), plus contoh pemakaian yang benar | Palet netral sementara di `DESIGN-TOKENS.md` §2 — **bukan** warna resmi |
| A-04 | Font resmi / font organisasi | **BELUM DIBERIKAN** (U-001) | D-014, U-001 | Nama font resmi + file lisensi/izin pemakaian web (bila font berlisensi) atau konfirmasi bahwa tidak ada font resmi dan font sistem boleh dipakai | Font stack sistem sementara (`DESIGN-TOKENS.md` §3) — bukan font bermerek |
| A-05 | Lambang Melati — Siswa (cokelat, 1–4) | **BELUM DIBERIKAN** (U-001/U-002) | D-006, U-002 | File lambang Melati Siswa (bentuk dan warna cokelat resmi per tingkat 1–4) atau konfirmasi bahwa lambang digambarkan hanya sebagai jumlah + label teks | Jumlah + label teks: "Melati 1" s.d. "Melati 4" (`DESIGN-TOKENS.md` §10) |
| A-06 | Lambang Melati — Kader (merah, 1–4; Kader Dasar tanpa Melati) | **BELUM DIBERIKAN** (U-001/U-002) | D-007, U-002 | File lambang Melati Kader (bentuk dan warna merah resmi per tingkat 1–4) | Jumlah + label teks: "Tanpa Melati" (Kader Dasar), "Melati 1" s.d. "Melati 4" (Kader Muda–Utama) |
| A-07 | Lambang Melati — Pendekar (1–5) | **BELUM DIBERIKAN** (U-001/U-002) | D-008, U-002 | File lambang Melati Pendekar (bentuk dan warna resmi per tingkat 1–5) — **seluruh desain/warna menunggu referensi** | Jumlah + label teks: "Melati 1" s.d. "Melati 5"; **tanpa warna sementara apa pun yang menyerupai warna resmi** |
| A-08 | Ikon resmi / set ikon organisasi | **BELUM DIBERIKAN** (U-001) | D-014 | Bila organisasi memiliki set ikon/gaya ikon resmi: file dan panduannya; bila tidak ada, konfirmasi bahwa ikon netral boleh dipakai | Ikon netral sementara sesuai aturan `DESIGN-TOKENS.md` §8 (tanpa emoji sebagai ikon) |
| A-09 | Foto/gambar resmi (pengurus, kegiatan, sejarah, cabang) | **BELUM DIBERIKAN** | D-014; `SITEMAP.md` P-03, P-05, P-07 | Foto kegiatan/galeri yang disetujui publik beserta keterangan dan izin tampil; foto/data sejarah; data kontak resmi | Placeholder netral (kotak abu-abu + label), bukan foto stok yang berpura-pura menjadi foto organisasi |
| A-10 | Sejarah organisasi (teks resmi) | **BELUM DIBERIKAN** | `SITEMAP.md` P-03 | Teks sejarah resmi dari pemilik proyek | Halaman Sejarah menampilkan placeholder netral ("Sejarah organisasi akan ditampilkan setelah data resmi diberikan"), bukan karangan |
| A-11 | Struktur organisasi & data kontak resmi | **BELUM DIBERIKAN** | `SITEMAP.md` P-02, P-07; U-011 | Struktur organisasi yang disetujui; nama/jabatan/kontak resmi yang boleh tampil publik | Halaman Profil/Kontak menampilkan placeholder netral; nama pejabat **tidak** dikarang (U-011) |
| A-12 | Panduan visual / brand guideline organisasi | **BELUM DIBERIKAN** (U-001) | D-014 | Dokumen panduan visual resmi bila ada (logo, warna, tipografi, tata letak, contoh benar/salah) | Dokumen ini + `DESIGN-TOKENS.md` sebagai panduan sementara; digantikan/disesuaikan saat panduan resmi diterima |

### 5.2 Yang sudah disepakati dan TIDAK menunggu aset

Hal-hal berikut sudah diputuskan dan menjadi dasar desain — bukan aset yang ditunggu:

- **Klasifikasi 15** (D-005) dan **jumlah Melati per klasifikasi** (D-006, D-007, D-008): Siswa 1–4; Kader Dasar 0, Kader Muda–Utama 1–4; Pendekar 1–5. Yang menunggu hanyalah **file/bentuk/warna visual resmi** lambangnya, bukan jumlahnya.
- **Nama warna keluarga Melati** yang tercatat dalam keputusan: Siswa "cokelat" (D-006), Kader "merah" (D-007). Ini adalah nama keluarga warna dalam keputusan, **bukan** nilai warna pasti (tidak ada HEX/RGB) dan **bukan** file lambang. Token Melati sementara memakai jumlah + label teks; bila suatu tempat membutuhkan penanda warna sementara, ia harus diberi label "placeholder — bukan warna resmi" dan diganti saat file resmi diterima (lihat `DESIGN-TOKENS.md` §10).
- **Navigasi hamburger/sidebar** (D-015), **login NBDTS `n.145`** (D-002), dan **stack PHP 8.2 + Laravel + MySQL** (D-020).

### 5.3 Di mana aset resmi harus disimpan saat diterima

Saat pemilik proyek menyerahkan aset resmi, file disimpan di lokasi terpisah dari dokumen desain ini dan dicatat di sini (lokasi pasti ditetapkan pada Tahap 04 bersama implementasi; jangan menaruh file aset resmi di dalam `docs/`):

- Logo dan lambang: direktori aset aplikasi (mis. `public/images/brand/` — nama pasti ditetapkan Tahap 04), dengan nama file yang jelas membedakan aset resmi dari placeholder.
- Warna/font resmi: dituangkan menjadi token di `DESIGN-TOKENS.md` (lihat §7) — bukan di-hard-code di komponen.
- Foto/galeri: storage publik sesuai `SYSTEM-ARCHITECTURE.md` §5 (disk `public`, dioptimalkan + alt text); foto privat tetap di storage privat.

Aset placeholder **tidak boleh** tertinggal berdampingan dengan aset resmi tanpa label: setiap placeholder yang digantikan harus dihapus dari pemakaian dan dicatat penggantiannya di §7.3.

---

## 6. Aturan placeholder netral

Aturan ini berlaku untuk semua halaman sampai aset resmi diterima dan digantikan sesuai §7. Pelanggaran aturan ini (mis. menggambar lambang yang menyerupai lambang resmi) adalah pelanggaran terhadap D-014 dan `AGENTS.md` §3.

### 6.1 Logo

- Logo ditampilkan sebagai **kotak placeholder netral** berukuran sama dengan slot logo final, berisi teks "Logo" atau "Logo Tapak Suci" (bila konteksnya jelas) — tanpa gambar, tanpa monogram buatan, tanpa inisial bergaya.
- Di samping/bawah logo, nama organisasi selalu ditulis sebagai teks: "PIMPDA 145 Kabupaten Serang".
- Placeholder logo memakai token permukaan netral (`--color-surface-muted`) dan teks sekunder — bukan warna aksen — agar tidak terlihat seperti logo final.
- Placeholder logo **tidak boleh** dipakai di dokumen yang dikirim ke pihak luar seolah-olah itu logo resmi (mis. sertifikat, surat, materi publikasi). Sertifikat dan dokumen resmi menunggu aset + keputusan terkait (U-017).

### 6.2 Warna

- Semua warna yang dipakai saat ini adalah **palet netral sementara** (`DESIGN-TOKENS.md` §2): abu-abu netral + satu aksen netral sementara.
- Aksen sementara **ditandai bukan warna resmi** di dokumen token dan harus mudah diganti (satu token aksen, bukan warna yang tersebar di banyak tempat).
- Tidak ada warna lain yang diperkenalkan per halaman atau per modul. Bila suatu halaman "butuh" warna baru, yang diubah adalah token — bukan halaman itu sendiri.

### 6.3 Tipografi

- Hanya font stack sistem (`DESIGN-TOKENS.md` §3). Tidak ada font web eksternal, tidak ada font berlisensi, dan tidak ada klaim bahwa font sementara adalah font resmi.
- Tidak ada gaya huruf dekoratif (mis. huruf bersambung/serif hias) untuk judul — judul memakai bobot dan ukuran, bukan gaya huruf yang meniru identitas resmi.

### 6.4 Lambang Melati

- Melati **hanya** ditampilkan sebagai **jumlah + label teks**: "Melati 1", "Melati 2", …, "Melati 5", atau "Tanpa Melati" (Kader Dasar).
- Tidak ada gambar bunga, bintang, bentuk, atau simbol apa pun yang digambar untuk menyerupai lambang Melati — baik sebagai ikon, ilustrasi, maupun dekorasi.
- Tidak ada warna Melati resmi yang dipakai: penanda jumlah Melati memakai token netral (teks + angka). Pengecualian: nama keluarga warna "cokelat" (Siswa) dan "merah" (Kader) boleh disebut sebagai **teks** (mis. "Melati 2 (cokelat)") karena itu adalah isi keputusan D-006/D-007 — tetapi **tanpa** nilai warna pasti dan tanpa bentuk visual yang mengklaim sebagai lambang resmi.
- Di halaman Admin "Tingkatan & Hak Akses" (A-06), metadata Melati dikelola sebagai data (jumlah + label), bukan sebagai gambar.

### 6.5 Foto, sejarah, dan konten yang menunggu data resmi

- Halaman Sejarah (P-03) dan Kontak (P-07): tampilkan placeholder netral berupa teks yang jujur ("Konten ini akan ditampilkan setelah data resmi diberikan") — bukan teks karangan, bukan lorem ipsum yang menyerupai sejarah.
- Galeri (P-05) tanpa foto resmi: tampilkan keadaan kosong yang jujur ("Belum ada album yang diterbitkan"), bukan foto stok.
- Statistik publik (P-01) hanya menampilkan agregat yang benar-benar ada di database; angka nol atau tidak ada ditampilkan apa adanya, bukan angka contoh.
- Biaya, rekening, dan tenggat pembayaran (U-009): tidak ada angka contoh di UI; field biaya menampilkan nilai konfigurasi yang diisi Admin setelah keputusan, atau keadaan kosong yang jelas bila belum diisi.

### 6.6 Ikon

- Ikon memakai gaya netral yang konsisten (aturan di `DESIGN-TOKENS.md` §8): garis sederhana, satu ketebalan, ukuran baku.
- **Emoji tidak dipakai sebagai ikon** — emoji bukan pengganti ikon dan tidak konsisten antar perangkat.
- Ikon yang bermakna (mis. peringatan, sukses, error) selalu disertai label teks; ikon saja tidak pernah menjadi satu-satunya penanda makna.

---

## 7. Saat aset resmi diterima — prosedur penggantian

Prosedur ini memastikan identitas resmi dapat masuk **tanpa mengubah struktur** halaman, komponen, atau alur.

### 7.1 Prinsip: swap token, bukan rombak struktur

1. **Warna resmi → ganti nilai token.** Warna resmi dituangkan ke dalam token yang sudah disiapkan (`--color-brand-*` di `DESIGN-TOKENS.md` §2.5). Komponen tidak memakai nilai warna langsung, sehingga mengganti nilai token otomatis mengubah seluruh aplikasi. Struktur HTML/Blade, layout, dan alur tidak berubah.
2. **Logo resmi → ganti file di slot logo.** Slot logo (header publik, header dashboard, halaman login, footer) sudah berukuran dan berposisi tetap; file placeholder diganti file resmi. Tidak ada perubahan layout hanya karena logo masuk — bila logo resmi membutuhkan ukuran/posisi berbeda, perubahan itu dicatat sebagai penyesuaian desain dan disetujui pemilik proyek, bukan dilakukan diam-diam.
3. **Font resmi → ganti font stack token.** Token `--font-family-sans` diganti dengan font resmi beserta mekanisme pemuatan dan lisensinya. Skala tipografi (ukuran, bobot, tinggi baris) tetap sama kecuali diputuskan lain.
4. **Lambang Melati resmi → ganti komponen Melati.** Komponen penanda Melati (jumlah + label teks) diganti dengan komponen yang memakai file lambang resmi per tingkat. Data yang mendasarinya (jumlah Melati per klasifikasi) **tidak berubah** — yang berubah hanya representasi visualnya. Token Melati placeholder (`DESIGN-TOKENS.md` §10) dicatat sebagai digantikan dan dihapus dari pemakaian.
5. **Foto/sejarah/kontak resmi → isi konten.** Halaman Sejarah, Profil, Kontak, dan Galeri diisi dari data resmi melalui mekanisme konten yang sudah ada (Admin mengelola konten; status draft/terbit berlaku). Tidak ada perubahan struktur halaman.

### 7.2 Yang harus diperiksa ulang saat aset resmi masuk

- **Kontras:** warna resmi harus diperiksa ulang terhadap rasio kontras minimum (`DESIGN-TOKENS.md` §2.4). Bila warna resmi tidak lolos sebagai warna teks, ia hanya dipakai sebagai aksen/dekorasi dan teks tetap memakai token teks netral — keputusan ini dicatat dan disetujui pemilik proyek.
- **Keterbacaan Melati resmi:** lambang resmi harus tetap dapat dibedakan pada ukuran kecil (mis. di kartu identitas dashboard dan di tabel). Bila tidak, sediakan varian ukuran yang disetujui pemilik proyek.
- **Konsistensi status:** warna status (sukses/peringatan/error/info) **tidak** diganti mengikuti warna resmi organisasi — token status berbasis makna (`DESIGN-TOKENS.md` §9), bukan identitas organisasi, agar "disahkan" dan "ditolak" tetap dapat dibedakan di semua konteks.
- **Dokumen resmi:** sertifikat dan dokumen yang memakai logo/lambang resmi diperiksa ulang sebelum dipakai (terkait U-017).

### 7.3 Pencatatan penggantian

Setiap penggantian aset dicatat di bagian ini (tabel di bawah) dengan tanggal, file yang diterima, token/komponen yang diganti, dan persetujuan pemilik proyek. Placeholder yang sudah digantikan **tidak boleh** dipakai lagi di halaman mana pun.

| Tanggal | Aset resmi yang diterima | Token/komponen yang diganti | Disetujui oleh | Catatan |
|---|---|---|---|---|
| — | (belum ada) | — | — | Semua aset masih BELUM DIBERIKAN (lihat §5.1) |

---

## 8. Jejak ke sumber

- Tujuan produk & area: `AGENTS.md` §1; `PRODUCT-REQUIREMENTS.md` §1; `SITEMAP.md` §1, §8.
- Klasifikasi & Melati: `PROJECT_DECISIONS.md` D-005 s.d. D-008; feature-spec §4.
- Persona & tugas: `PRODUCT-REQUIREMENTS.md` §2; feature-spec §6–§9; `PERMISSION-MATRIX.md` §3.
- Pola dashboard: feature-spec §5; `SITEMAP.md` §3, §9; D-015.
- Desain mengikuti identitas resmi: D-014; U-001, U-002; `AGENTS.md` §3.
- Kebutuhan non-fungsional (aksesibilitas, bahasa, zona waktu): `PRODUCT-REQUIREMENTS.md` §7.
- Arsitektur (monolith, Blade default, storage): `SYSTEM-ARCHITECTURE.md` §1, §3, §5.
- Prompt Tahap 03: `prompts/PHASE-03-UIUX.md` poin 1–2 (inventarisasi aset; placeholder netral).

## 9. Keputusan yang masih menunggu (dampak pada desain)

| ID | Topik | Dampak pada desain |
|---|---|---|
| U-001 | Logo resmi dan aset identitas visual | Seluruh identitas visual memakai placeholder netral (§5–§6) sampai referensi diterima |
| U-002 | Warna, bentuk, dan file Melati Pendekar | Melati Pendekar hanya jumlah + label teks; tanpa warna/bentuk sementara yang menyerupai resmi |
| U-011 | Nama pejabat, jabatan, dan struktur pengesah | Istilah generik "pejabat berwenang" di UI; tidak ada nama pejabat di desain |
| U-004 | Cakupan data cabang per Kader/Pendekar | Desain tidak mempersempit akses modul (D-009); tampilan roster mengikuti cakupan record setelah diputuskan |
| U-009 | Biaya, rekening, tenggat, refund | Tidak ada angka contoh di UI; field biaya menampilkan konfigurasi atau keadaan kosong |
| U-013 | Kanal notifikasi eksternal | Notifikasi dirancang sebagai in-app; tidak ada tampilan email/WhatsApp/SMS sampai diputuskan |
| U-016, U-020 | Data di bawah umur/wali; kebijakan privasi/retensi | Halaman profil memakai minimisasi data; halaman Kebijakan Privasi (S-06) menunggu dokumen kebijakan |
| N-001 s.d. N-005 | Ambiguitas Tahap 01 (direktori internal, edit cabang, rangkap peran UKT, hasil tidak lulus, batas UKT Cabang) | Desain memakai default sementara yang aman dari `PERMISSION-MATRIX.md` §6; tidak ada tampilan yang mengunci salah satu jawaban sebelum keputusan |

---

*Dokumen ini adalah Bagian A Tahap 03. Bagian berikutnya (Component Inventory, Wireframes, matriks breakpoint/responsivitas) memakai brief dan token di sini sebagai acuan dan tidak mengubah keputusan yang tercatat di `PROJECT_DECISIONS.md`.*
