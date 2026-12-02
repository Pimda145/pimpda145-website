# Matriks Breakpoint / Responsivitas — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 03 — UI/UX, Design System, dan Wireframe (Bagian B)
Status dokumen: Draft Tahap 03 — Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020), Blade server-rendered + API JSON internal

Sumber: `docs/product/SITEMAP.md` (69 halaman/modul), `docs/product/USER-FLOWS.md`
(F-01 s.d. F-18), `docs/architecture/SYSTEM-ARCHITECTURE.md` (§1–§3, Blade
server-rendered, shell dashboard D-015),
`docs/design/COMPONENT-INVENTORY.md` (Bagian B — komponen B-01 s.d. B-32,
K-01 s.d. K-11), `PROJECT_DECISIONS.md` (D-015),
`prompts/PHASE-03-UIUX.md` (deliverable: matriks breakpoint/responsivitas).

Dokumen pendamping: `DESIGN-TOKENS.md` (Bagian A — nilai breakpoint sebagai
token; dokumen ini menetapkan perilaku per breakpoint, bukan nilai token),
`WIREFRAMES.md` (Bagian B).

> **Bukan keputusan produk baru.** Dokumen ini menetapkan perilaku responsif
> dari kebutuhan Tahap 01 dan arsitektur Tahap 02. Tidak ada perubahan sitemap,
> menu, atau alur; tidak ada logo/warna resmi yang dikarang.

---

## 1. Breakpoint (kanonik — ditetapkan Tahap 04, 2026-12-02)

Satu sistem breakpoint untuk seluruh aplikasi (publik, portal anggota, panel
Admin). Nilai breakpoint adalah token di `DESIGN-TOKENS.md` §6.2; nama dan rentang
di bawah adalah kontrak perilaku yang mengikat.

> **Rekonsiliasi Tahap 03 → Tahap 04.** Set kanonik: **batas band** adalah
> 640 / 1024 / 1440 (`--breakpoint-sm` / `-lg` / `-2xl`). Token 768
> (`--breakpoint-md`) dan 1280 (`--breakpoint-xl`) adalah **titik
> penyesuaian intra-band** untuk penataan komponen di dalam satu band (mis.
> tabel berubah di 768, kepadatan grid berubah di 1280) — bukan batas band
> dan bukan perilaku baru. Lihat `DESIGN-TOKENS.md` §6.2.

| Nama | Rentang lebar viewport | Perangkat acuan |
|---|---|---|
| **Mobile** | `< 640 px` | Ponsel (potret; sebagian besar ponsel lanskap kecil juga masuk di sini bila lebarnya < 640 px) |
| **Tablet** | `640 – 1023 px` | Tablet, ponsel lanskap lebar, laptop kecil |
| **Desktop** | `1024 – 1439 px` | Laptop / monitor standar |
| **Wide** | `≥ 1440 px` | Monitor besar / desktop lebar |

Aturan:

1. **Mobile-first.** Gaya dasar ditulis untuk mobile; breakpoint yang lebih
   besar menambah/mengubah lewat `min-width`. Tidak ada gaya yang hanya
   ditulis untuk desktop lalu "diperkecil" ke mobile.
2. **Satu breakpoint, satu perilaku.** Perilaku pada §3 berlaku konsisten di
   semua halaman pada breakpoint yang sama. Pengecualian hanya untuk halaman
   ujian teori (§3.8) dan wizard UKT (§3.6) yang didokumentasikan secara
   eksplisit — bukan pengecualian diam-diam per halaman.
3. **Tidak ada breakpoint tambahan** tanpa revisi dokumen ini. Bila satu
   komponen membutuhkan titik perubahan di dalam rentang (mis. tabel yang
   berubah di 768 px), titik itu dicatat sebagai perilaku komponen di
   `COMPONENT-INVENTORY.md`, bukan sebagai breakpoint baru.
4. **Lebar konten maksimum.** Pada Wide, konten utama dibatasi lebar
   maksimumnya (nilai token di `DESIGN-TOKENS.md`) dan dipusatkan — baris
   teks tidak memanjang tanpa batas. Sidebar dan header mengikuti batas yang
   sama.

---

## 2. Prinsip responsif

1. **Satu URL, satu HTML, satu alur.** Tidak ada versi `m.` terpisah, tidak
   ada halaman mobile yang berbeda. Responsivitas dicapai dengan CSS
   (grid/flex, breakpoint) dan — bila perlu — penyederhanaan tampilan
   komponen yang sama, bukan duplikasi halaman.
2. **Konten yang sama, penyajian yang menyesuaikan.** Semua informasi dan
   aksi yang tersedia di desktop tersedia juga di mobile, kecuali yang
   secara eksplisit ditandai sebagai penyederhanaan tampilan di §3
   (mis. kolom tabel sekunder disembunyikan di mobile — datanya tetap dapat
   diakses lewat detail/card list, bukan dihapus).
3. **Hierarki konten tidak berubah** (lihat §7). Urutan baca dan urutan aksi
   utama sama di semua breakpoint.
4. **Sentuh dulu, pointer kemudian.** Target sentuh dan jarak antar kontrol
   dirancang untuk sentuhan (§6); hover tidak pernah menjadi satu-satunya
   cara mengakses aksi atau informasi.
5. **Tanpa scroll horizontal halaman.** Halaman tidak boleh memerlukan scroll
   horizontal pada breakpoint apa pun. Scroll horizontal hanya diizinkan di
   dalam wadah tabel (B-08) yang secara eksplisit memakai pola scroll —
   dan pola itu harus tetap dapat dioperasikan keyboard.

---

## 3. Perilaku per breakpoint (per area komponen)

### 3.1 Layout grid

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Kolom konten utama | 1 kolom, lebar penuh dengan padding sisi (token) | 1–2 kolom | 2 kolom (konten + panel samping bila ada) atau grid 12 kolom | Sama seperti desktop; konten dibatasi lebar maksimum dan dipusatkan |
| Grid kartu (kegiatan, galeri, cabang, materi) | 1 kolom | 2 kolom | 3 kolom | 3–4 kolom (maksimal 4; tidak lebih, agar kartu tidak terlalu sempit) |
| Grid widget dashboard (B-07) | 1 kolom (tumpuk vertikal) | 2 kolom | 3–4 kolom | 4 kolom |
| Jarak antar section | Mengikuti token spacing mobile (lebih rapat) | Token tablet | Token desktop | Sama seperti desktop |
| Panel samping (detail + aksi) | Menjadi section di bawah konten utama (bukan kolom samping) | Menjadi section di bawah konten utama | Kolom samping kanan | Kolom samping kanan |

### 3.2 Sidebar / Hamburger (B-04, D-015)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Keadaan awal | Tertutup | Tertutup | Terbuka (preferensi pengguna dapat menutupnya) | Terbuka |
| Pola saat terbuka | **Overlay** menutupi konten + backdrop gelap; konten di belakang tidak dapat di-scroll/difokuskan | **Overlay** menutupi konten + backdrop (sama seperti mobile) | **Mendorong konten** (sidebar menempati kolom grid; konten menyempit) | Sama seperti desktop |
| Tombol hamburger | Selalu terlihat di header (B-03) | Selalu terlihat | Terlihat (untuk membuka/menutup) | Terlihat |
| Menutup | Tombol tutup di sidebar, `Esc`, ketuk backdrop, atau tombol hamburger | Sama seperti mobile | Tombol hamburger | Sama seperti desktop |
| Submenu/grup | Dilipat secara default; dibuka dengan `aria-expanded` | Sama seperti mobile | Grup utama terlihat; submenu dilipat kecuali grup aktif | Sama seperti desktop |
| Fokus | Saat dibuka via keyboard, fokus masuk ke sidebar; saat ditutup, fokus kembali ke tombol hamburger (lihat `COMPONENT-INVENTORY.md` B-04) | Sama seperti mobile | Fokus tidak dipindahkan paksa saat dibuka/ditutup (sidebar bagian dari layout) | Sama seperti desktop |
| Badge antrean | Tetap tampil pada item menu | Tetap tampil | Tetap tampil | Tetap tampil |

### 3.3 Header

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Header publik (B-01) | Logo placeholder + tombol menu; menu menjadi panel lipat vertikal di bawah header | Menu horizontal bila cukup, bila tidak panel lipat | Menu horizontal penuh | Menu horizontal penuh |
| Header dashboard (B-03) | Hamburger + judul halaman singkat + lonceng + avatar (menu akun). Judul halaman dapat disingkat (tetap `<h1>` yang sama maknanya) | Hamburger + judul + lonceng + nama + avatar | Sama seperti tablet; nama akun tampil lengkap | Sama seperti desktop |
| Sticky | Header menempel di atas saat scroll (publik dan dashboard) | Menempel | Menempel | Menempel |
| Lonceng + panel notifikasi (B-24) | Panel menjadi lembar bawah (bottom sheet) atau panel penuh yang dapat ditutup `Esc` | Panel dropdown di bawah lonceng | Panel dropdown | Panel dropdown |

### 3.4 Tabel (B-08)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Pola utama | **Card list**: setiap baris menjadi kartu dengan label field + nilai; kolom kunci (nama/NBDTS/judul + status + aksi utama) selalu tampil; kolom sekunder dapat diakses lewat kartu/detail | **Scroll horizontal** di dalam wadah tabel **atau** card list — pilih satu pola per tabel dan konsisten (lihat catatan) | Tabel penuh, semua kolom | Tabel penuh; kolom tidak bertambah hanya karena layar lebar |
| Scroll horizontal | Tidak dipakai sebagai pola utama mobile (card list lebih mudah dipakai sentuh) | Bila memakai scroll: wadah tabel dapat di-scroll dengan keyboard (fokus ke wadah, panah kiri/kanan) dan indikator scroll terlihat | Tidak diperlukan | Tidak diperlukan |
| Sort/filter | Sort memakai select "Urutkan" di atas card list (bukan header kolom yang tidak terlihat); filter memakai panel lipat (B-11) | Header kolom dapat di-sort; filter inline atau lipat | Header kolom sort + filter inline | Sama seperti desktop |
| Aksi per baris | Tombol/ tautan aksi utama tampil langsung di kartu; aksi sekunder dalam dropdown (B-25) | Aksi di kolom terakhir; dropdown bila banyak | Kolom aksi; dropdown bila banyak | Sama seperti desktop |
| Pagination (B-09) | Varian `compact` (Sebelumnya/Berikutnya + "Halaman x dari y") | Varian `compact` atau `default` | Varian `default` (nomor halaman) | Varian `default` |

**Catatan pola tablet:** satu tabel memakai satu pola di tablet — scroll
horizontal **atau** card list — dan pola itu sama di semua halaman yang
memakai tabel tersebut. Pola dipilih saat implementasi (Tahap 04) berdasarkan
jumlah kolom; keputusan dicatat di `COMPONENT-INVENTORY.md` B-08, bukan
diubah per halaman.

### 3.5 Form (B-12 s.d. B-18)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Lebar form | Lebar penuh (1 kolom); semua field tumpuk vertikal | Lebar penuh hingga batas token; field berpasangan (2 kolom) hanya bila kedua field pendek dan berhubungan (mis. tanggal mulai/selesai) | Lebar maksimum form (token) — form tidak melebar penuh; field berpasangan 2 kolom bila berhubungan | Sama seperti desktop; lebar form tidak bertambah |
| Label | Selalu di atas field (bukan di samping) | Di atas field | Di atas field (konsisten — tidak berubah ke label samping di desktop) | Sama seperti desktop |
| Input tanggal (B-16) | Native date input (memakai pemilih tanggal perangkat) | Native date input | Native date input | Sama seperti desktop |
| Upload file (B-18) | Tombol pilih file besar + area dropzone yang tetap dapat diketuk; pratinjau di bawah field | Sama seperti mobile | Dropzone + tombol pilih file | Sama seperti desktop |
| Tombol aksi form | Lebar penuh, tumpuk vertikal: aksi utama di atas, "Batal" di bawah (urutan aksi utama tidak berubah — §7) | Lebar penuh atau sejajar — bila sejajar, aksi utama tetap paling kanan/pertama sesuai urutan yang sama | Sejajar di bawah form: "Batal" lalu aksi utama (urutan visual konsisten) | Sama seperti desktop |
| Error validasi | Ringkasan error di atas form + pesan per field; fokus dipindahkan ke ringkasan error saat submit gagal | Sama seperti mobile | Sama seperti mobile | Sama seperti mobile |

### 3.6 Dashboard widget (B-06, B-07, K-11)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Stat card (B-07) | 1 kolom, tumpuk; angka besar tetap terbaca | 2 kolom | 3–4 kolom | 4 kolom |
| Grafik laporan (K-11) | Grafik disederhanakan (sumbu lebih sedikit, label diputar/disembunyikan sebagian) **dan** tabel data yang sama tampil di bawah grafik | Grafik penuh; tabel data di bawah | Grafik penuh + tabel data | Sama seperti desktop |
| Antrean/daftar ringkas di dashboard | Menjadi card list (seperti §3.4 mobile) | Tabel ringkas atau card list | Tabel ringkas | Sama seperti desktop |
| Widget yang gagal dimuat | Error inline per widget (B-29 varian `inline`); widget lain tetap tampil | Sama seperti mobile | Sama seperti mobile | Sama seperti mobile |

### 3.7 Galeri (K-08, P-05, A-11)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Grid album/media | 1 kolom (album) / 2 kolom (item media kecil) | 2 kolom / 3 kolom | 3 kolom / 4 kolom | 4 kolom |
| Lightbox/pratinjau | Layar penuh; tombol tutup besar; geser (swipe) + tombol Sebelumnya/Berikutnya | Layar hampir penuh | Modal terpusat | Modal terpusat (tidak membesar tanpa batas) |
| Filter album/kegiatan | Panel lipat (B-11) | Inline atau lipat | Inline | Inline |

### 3.8 Halaman ujian teori (M-10; K-03, K-04)

Halaman ujian memiliki aturan tambahan yang **mengalahkan** aturan umum bila
bertentangan — karena fokus dan integritas ujian lebih penting daripada
kepadatan informasi.

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Timer (K-03) | Bilah sticky di atas, selalu terlihat; timer ringkas (mm:ss) + status autosave; tombol Submit tetap terlihat di bilah | Bilah sticky; timer + autosave + Submit | Bilah sticky; timer + autosave + jumlah dijawab + Submit | Sama seperti desktop |
| Layout soal | 1 kolom; satu soal tampil penuh; navigasi nomor soal menjadi panel lipat (tombol "Daftar soal") | 1 kolom soal + navigasi nomor soal sebagai panel samping yang dapat dilipat | 2 kolom: soal (lebar) + navigasi nomor soal (sempit, sticky) | Sama seperti desktop; lebar soal dibatasi |
| Navigasi nomor soal | Panel lipat (overlay); tombol nomor ≥ 44 px | Panel lipat atau kolom samping | Kolom samping sticky | Kolom samping sticky |
| Distraksi | **Tanpa distraksi di semua breakpoint:** tidak ada sidebar dashboard, tidak ada lonceng notifikasi, tidak ada widget lain; hanya header ujian minimal (judul ujian + timer + Submit). Sidebar dashboard (B-04) tidak tampil pada halaman ujian | Sama seperti mobile | Sama seperti mobile | Sama seperti mobile |
| Autosave | Indikator autosave selalu terlihat di bilah timer; status gagal menyimpan menampilkan tombol "Simpan ulang" yang besar dan jelas | Sama seperti mobile | Sama seperti mobile | Sama seperti mobile |
| Submit | Tombol Submit selalu terlihat (di bilah timer); konfirmasi submit memakai modal (B-19) yang menyebut jumlah soal belum dijawab | Sama seperti mobile | Sama seperti mobile | Sama seperti mobile |

### 3.9 Navigasi (umum)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Navigasi publik | Menu lipat (B-01) | Menu lipat atau horizontal | Horizontal | Horizontal |
| Navigasi dashboard | Sidebar overlay (B-04) | Sidebar overlay | Sidebar dorong konten | Sidebar dorong konten |
| Breadcrumb (B-05) | Varian `compact` (induk + halaman aktif) | Varian `compact` atau lengkap | Lengkap | Lengkap |
| Tabs (B-20) | Tabs dapat di-scroll horizontal (dengan indikator) atau menjadi select — pilih satu pola dan konsisten | Tabs horizontal | Tabs horizontal | Tabs horizontal |
| Pagination | Varian `compact` | `compact`/`default` | `default` | `default` |
| Kembali ke daftar | Tautan "← Kembali" selalu tampil di atas konten detail/form (semua breakpoint) | Sama | Sama | Sama |

### 3.10 Stepper / Wizard pendaftaran UKT (K-02, M-09)

| Perilaku | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| Stepper | Vertikal ringkas: langkah aktif + "Langkah x dari y" + langkah selesai sebelumnya (dapat diklik kembali) | Horizontal ringkas (label singkat) | Horizontal lengkap | Horizontal lengkap |
| Tombol langkah | Lebar penuh, tumpuk: "Lanjutkan" di atas, "Sebelumnya" di bawah | Sejajar | Sejajar | Sejajar |
| Ringkasan konfirmasi | 1 kolom | 1–2 kolom | 2 kolom | 2 kolom |

---

## 4. Matriks halaman × breakpoint

Perilaku ringkas per halaman utama sitemap. "→" berarti perilaku mengikuti
§3 pada komponen terkait. Halaman yang tidak tercantum memakai perilaku
default §3 untuk komponen yang dipakainya.

### 4.1 Publik (P-01 s.d. P-10)

| Halaman | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| P-01 Beranda | 1 kolom; hero ringkas; pengumuman/kegiatan tumpuk; header lipat | 2 kolom kartu; hero sedang | 3 kolom kartu; hero penuh | Konten dibatasi lebar maksimum, dipusatkan |
| P-02 Profil Organisasi | 1 kolom; teks + struktur organisasi tumpuk | 1–2 kolom | 2 kolom (teks + panel info) | Sama seperti desktop |
| P-03 Sejarah | 1 kolom; teks mengalir | 1 kolom | 1 kolom (lebar baca dibatasi) | Sama seperti desktop |
| P-04 Kegiatan | 1 kolom kartu; filter lipat; pencarian penuh | 2 kolom kartu | 3 kolom kartu; filter inline | 3–4 kolom kartu |
| P-05 Galeri | Grid 1–2 kolom; lightbox layar penuh (§3.7) | Grid 2–3 kolom | Grid 3–4 kolom | Grid 4 kolom |
| P-06 Direktori Cabang | 1 kolom kartu cabang; pencarian + filter wilayah lipat | 2 kolom kartu | 3 kolom kartu | 3–4 kolom kartu |
| P-07 Kontak | 1 kolom; info kontak tumpuk | 1–2 kolom | 2 kolom | Sama seperti desktop |
| P-08 Login | Form lebar penuh, 1 kolom; tombol lebar penuh | Form dibatasi lebar maksimum, terpusat | Sama seperti tablet | Sama seperti tablet |
| P-09 Lupa Password | Sama seperti P-08 | Sama seperti P-08 | Sama seperti P-08 | Sama seperti P-08 |
| P-10 Verifikasi Sertifikat (rekomendasi) | Form token 1 kolom; hasil tampil sebagai kartu status | Sama seperti mobile, form terpusat | Sama seperti tablet | Sama seperti tablet |

### 4.2 Portal anggota — bersama (M-01 s.d. M-13)

| Halaman | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| M-01 Dashboard | Kartu anggota (K-01) + stat card 1 kolom; sidebar overlay | Stat card 2 kolom | Stat card 3–4 kolom; sidebar dorong konten | 4 kolom; lebar dibatasi |
| M-02 Materi — Daftar | 1 kolom kartu; pencarian + filter lipat | 2 kolom kartu | 3 kolom kartu; filter inline | 3–4 kolom |
| M-03 Materi — Detail | 1 kolom; lampiran sebagai daftar unduhan | 1 kolom | 2 kolom (konten + panel lampiran) | Sama seperti desktop |
| M-04 Info Kegiatan — Daftar | 1 kolom kartu; filter status lipat | 2 kolom kartu | 3 kolom kartu | 3–4 kolom |
| M-05 Kegiatan — Detail & Pendaftaran | 1 kolom; detail lalu form pendaftaran; accordion syarat | 1 kolom | 2 kolom (detail + panel pendaftaran) | Sama seperti desktop |
| M-06 Prestasi Diri | Card list prestasi; tombol "Tambah" lebar penuh; form 1 kolom | Tabel/card list; form 1–2 kolom | Tabel penuh; form 2 kolom | Sama seperti desktop |
| M-07 Sertifikat | Sama seperti M-06 | Sama seperti M-06 | Sama seperti M-06 | Sama seperti M-06 |
| M-08 UKT — Daftar | Tabs Pimda/Cabang dapat di-scroll; card list event 1 kolom | Tabs horizontal; card list 2 kolom | Tabs horizontal; tabel/card list | Sama seperti desktop |
| M-09 UKT — Detail & Pendaftaran | Wizard vertikal ringkas (§3.10); upload bukti lebar penuh | Wizard horizontal ringkas | Wizard horizontal lengkap; 2 kolom | Sama seperti desktop |
| M-10 UKT — Ujian Teori | §3.8 (timer sticky, tanpa distraksi, 1 kolom) | §3.8 | §3.8 | §3.8 |
| M-11 UKT — Praktik | 1 kolom; jadwal + petunjuk tumpuk | 1 kolom | 2 kolom (jadwal + hasil) | Sama seperti desktop |
| M-12 Profile | Kartu anggota + form 1 kolom; timeline riwayat (K-10) vertikal | Form 1–2 kolom | Form 2 kolom; timeline vertikal | Sama seperti desktop |
| M-13 Notifikasi | Daftar notifikasi 1 kolom; aksi "tandai dibaca" per item | 1 kolom | 1 kolom (lebar dibatasi) | Sama seperti desktop |

### 4.3 Portal anggota — Kader (K-01 s.d. K-10) dan Pendekar (PD-01 s.d. PD-03)

| Halaman | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| K-01 Cabang — Daftar | Card list 1 kolom; tombol "Tambah cabang" lebar penuh | Card list 2 kolom | Tabel/card list | Sama seperti desktop |
| K-02 Cabang — Detail & Profil | 1 kolom; section tumpuk (profil, jadwal, dokumentasi) | 1 kolom | 2 kolom | Sama seperti desktop |
| K-03 Cabang — Roster | Card list anggota; pencarian + filter tingkatan lipat | Tabel scroll/card list | Tabel penuh | Sama seperti desktop |
| K-04 Cabang — Jadwal & Sesi | Daftar sesi 1 kolom; form sesi 1 kolom | Daftar 1 kolom | 2 kolom (daftar + form) | Sama seperti desktop |
| K-05 Cabang — Absensi | Grid absensi menjadi card list per anggota (radio status berlabel) | Tabel scroll atau card list | Tabel absensi penuh (K-09) | Sama seperti desktop |
| K-06 Cabang — Evaluasi | Form evaluasi 1 kolom | Form 1–2 kolom | Form 2 kolom | Sama seperti desktop |
| K-07 Cabang — Laporan | Stat card 1 kolom; grafik + tabel (§3.6) | Stat card 2 kolom | Stat card 3–4 kolom | Sama seperti desktop |
| K-08 Jurnal — Daftar | Card list 1 kolom | Card list 2 kolom | Tabel/card list | Sama seperti desktop |
| K-09 Jurnal — Tulis/Edit | Form 1 kolom; upload dokumen lebar penuh | Form 1–2 kolom | Form 2 kolom | Sama seperti desktop |
| K-10 Jurnal — Detail | 1 kolom; dokumen sebagai daftar unduhan | 1 kolom | 2 kolom | Sama seperti desktop |
| PD-01 Data Pembinaan — Laporan | Stat card 1 kolom; grafik + tabel (§3.6) | Stat card 2 kolom | Stat card 3–4 kolom; grafik penuh | Sama seperti desktop |
| PD-02 Pembinaan — Tinjau Evaluasi | Card list evaluasi; filter lipat | Tabel/card list | Tabel penuh | Sama seperti desktop |
| PD-03 UKT — Penilaian | Form rubrik (K-05) 1 kolom; daftar peserta card list | Form 1–2 kolom | Form 2 kolom; tabel peserta | Sama seperti desktop |

### 4.4 Panel Admin (A-01 s.d. A-27)

| Halaman | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| A-01 Dashboard Admin | Stat card 1 kolom; antrean card list; sidebar overlay | Stat card 2 kolom | Stat card 3–4 kolom; sidebar dorong konten | 4 kolom; lebar dibatasi |
| A-02 Anggota — Daftar | Card list; pencarian + filter lipat; pagination compact | Tabel scroll/card list | Tabel penuh + filter inline | Sama seperti desktop |
| A-03 Anggota — Tambah | Form 1 kolom; tombol lebar penuh; peringatan duplikasi sebagai alert | Form 1–2 kolom | Form 2 kolom (lebar dibatasi) | Sama seperti desktop |
| A-04 Anggota — Detail | Tabs dapat di-scroll; section tumpuk; aksi status dalam dropdown | Tabs horizontal | Tabs horizontal; 2 kolom (profil + riwayat) | Sama seperti desktop |
| A-05 Anggota — Import/Export (rekomendasi) | Upload + pratinjau 1 kolom; tabel pratinjau menjadi card list | 1–2 kolom | 2 kolom | Sama seperti desktop |
| A-06 Tingkatan & Hak Akses | Daftar klasifikasi card list; form permission 1 kolom | 1–2 kolom | Tabel + form 2 kolom | Sama seperti desktop |
| A-07 Cabang — Admin | Card list cabang; filter lipat | Tabel/card list | Tabel penuh | Sama seperti desktop |
| A-08 s.d. A-11 Konten (Materi, Kegiatan, Pengumuman, Galeri) | Card list; form CRUD 1 kolom; upload lebar penuh | Tabel/card list; form 1–2 kolom | Tabel penuh; form 2 kolom | Sama seperti desktop |
| A-12 Prestasi — Antrean Review | Item antrean (K-07) tumpuk 1 kolom | 1 kolom | 2 kolom (antrean + detail) | Sama seperti desktop |
| A-13 Sertifikat — Kelola | Sama seperti A-12 | Sama seperti A-12 | Sama seperti A-12 | Sama seperti A-12 |
| A-14 UKT — Daftar Event | Card list event; filter jenis/status lipat | Card list 2 kolom | Tabel penuh | Sama seperti desktop |
| A-15 UKT — Buat/Edit Event | Form panjang 1 kolom, section accordion | Form 1–2 kolom | Form 2 kolom (lebar dibatasi) | Sama seperti desktop |
| A-16 UKT — Peserta & Pembayaran | Card list peserta; panel verifikasi bukti (K-06) 1 kolom | Tabel/card list | Tabel + panel verifikasi 2 kolom | Sama seperti desktop |
| A-17 UKT — Bank Soal | Daftar soal card list; form soal 1 kolom | Tabel/card list | Tabel penuh; form 2 kolom | Sama seperti desktop |
| A-18 UKT — Sesi Ujian | Form sesi 1 kolom; monitor card list | Form 1–2 kolom | Tabel monitor + form | Sama seperti desktop |
| A-19 UKT — Nilai Praktik & Review | Card list peserta + nilai; form review 1 kolom | Tabel/card list | Tabel penuh | Sama seperti desktop |
| A-20 UKT — Pengesahan & Hasil | Ringkasan hasil 1 kolom; tombol pengesahan lebar penuh + konfirmasi modal | 1–2 kolom | 2 kolom (ringkasan + keputusan) | Sama seperti desktop |
| A-21 Laporan | Filter lipat; stat card 1 kolom; grafik + tabel (§3.6) | Filter inline/lipat; stat card 2 kolom | Filter inline; stat card 3–4 kolom | Sama seperti desktop |
| A-22 Laporan — Ekspor | Form filter + format 1 kolom; progres ekspor (B-31) | 1–2 kolom | 2 kolom | Sama seperti desktop |
| A-23 Notifikasi | Form kirim 1 kolom; daftar terkirim card list | Form 1–2 kolom | Form 2 kolom | Sama seperti desktop |
| A-24 Bantuan/Tiket (rekomendasi) | Antrean tiket card list; detail tumpuk | Tabel/card list | Tabel penuh | Sama seperti desktop |
| A-25 Pengaturan | Form pengaturan 1 kolom, section tumpuk | Form 1–2 kolom | Form 2 kolom (lebar dibatasi) | Sama seperti desktop |
| A-26 Audit Log | Card list log; filter tanggal/aksi lipat | Tabel scroll/card list | Tabel penuh | Sama seperti desktop |
| A-27 Backup & Kesehatan Sistem | Status sistem card list 1 kolom; tombol aksi lebar penuh | 1–2 kolom | 2 kolom | Sama seperti desktop |

### 4.5 Sistem / pendukung (S-01 s.d. S-06)

| Halaman | Mobile < 640 | Tablet 640–1023 | Desktop ≥ 1024 | Wide ≥ 1440 |
|---|---|---|---|---|
| S-01 Ganti Password | Form 1 kolom lebar penuh | Form terpusat, lebar dibatasi | Sama seperti tablet | Sama seperti tablet |
| S-02 Reset Password (token) | Sama seperti S-01 | Sama seperti S-01 | Sama seperti S-01 | Sama seperti S-01 |
| S-03 Akses Ditolak (403) | 1 kolom, terpusat | Sama | Sama | Sama |
| S-04 Tidak Ditemukan (404) | 1 kolom, terpusat | Sama | Sama | Sama |
| S-05 Bantuan — Ajukan Tiket (rekomendasi) | Form 1 kolom | Form terpusat | Sama seperti tablet | Sama seperti tablet |
| S-06 Kebijakan Privasi | 1 kolom, lebar baca dibatasi | Sama | Sama | Sama |

---

## 5. Aturan sentuh

| Aturan | Ketentuan |
|---|---|
| Target sentuh minimum | **44 × 44 px** untuk semua kontrol interaktif: tombol, tautan, item menu, tab, nomor soal ujian, checkbox/radio, ikon tombol (B-12 varian `icon` wajib memenuhi ini — area ketuk, bukan hanya ukuran ikon) |
| Jarak antar target | Jarak antar target sentuh yang berdekatan minimum mengikuti token spacing (tidak ada dua tombol yang menempel tanpa jarak) |
| Hover bukan satu-satunya cara | Semua aksi/informasi yang tampil saat hover juga tersedia saat fokus/sentuh; tidak ada menu yang hanya terbuka saat hover |
| Gestur | Tidak ada aksi penting yang hanya dapat dilakukan dengan gestur kompleks (geser/ cubit). Semua aksi penting tersedia lewat tombol. Swipe pada lightbox galeri (K-08) selalu didampingi tombol Sebelumnya/Berikutnya |
| Input | Input memakai `inputmode`/`type` yang tepat agar keyboard perangkat yang sesuai tampil (mis. `numeric` untuk NBDTS, `email` untuk email, `tel` untuk telepon); zoom otomatis pada input di iOS dihindari dengan ukuran font input yang memadai (mengikuti token — bukan nilai yang dikarang di sini) |
| Sticky yang menutupi konten | Elemen sticky (header, bilah timer ujian) tidak boleh menutupi tombol aksi atau konten saat scroll; konten utama diberi jarak atas yang cukup |

---

## 6. Apa yang TIDAK berubah antar breakpoint

Hal-hal berikut **identik** di semua breakpoint. Perubahan pada salah satunya
adalah perubahan desain, bukan responsivitas, dan memerlukan revisi
`COMPONENT-INVENTORY.md` / `DESIGN-TOKENS.md`.

1. **Hierarki konten.** Urutan baca dan urutan section sama: judul → ringkasan/
   status → konten utama → aksi. Mobile tidak memindahkan ringkasan/status
   ke bawah aksi, dan desktop tidak memindahkan aksi ke atas judul.
2. **Urutan aksi utama.** Urutan tombol aksi sama di semua breakpoint
   (mis. form: "Batal" lalu "Simpan"; wizard: "Sebelumnya" lalu "Lanjutkan";
   konfirmasi destruktif: "Batal" lalu aksi destruktif). Yang berubah hanya
   penyusunan (tumpuk vs sejajar) dan lebar — bukan urutan.
3. **Label, teks, dan status.** Teks tombol, label field, dan teks badge
   status (B-23) sama di semua breakpoint. Tidak ada label yang disingkat
   menjadi ambigu di mobile (mis. "Verifikasi pembayaran" tidak menjadi
   "Verif." tanpa konteks yang jelas).
4. **Aturan aksesibilitas.** Focus visible, label, peran ARIA, dan navigasi
   keyboard (§1.3 `COMPONENT-INVENTORY.md`) berlaku sama di semua breakpoint.
   Sidebar overlay di mobile tetap mengikuti aturan fokus yang sama.
5. **Status dan state machine.** Status yang ditampilkan (B-23) dan transisi
   yang diizinkan (`USER-FLOWS.md` §19) tidak berubah karena ukuran layar.
6. **Data yang ditampilkan.** Mobile tidak menyembunyikan data penting
   (mis. nominal pembayaran, tenggat, status verifikasi). Kolom tabel
   sekunder yang disembunyikan di mobile tetap dapat diakses lewat card
   list/detail — bukan dihapus.
7. **Identitas visual.** Token warna, tipografi, radius, dan shadow sama di
   semua breakpoint. Placeholder netral (logo, Melati) sama di semua
   breakpoint.
8. **Keamanan dan permission.** Menu/aksi yang disembunyikan karena
   permission tetap disembunyikan di semua breakpoint; otorisasi backend
   tidak bergantung pada ukuran layar.

---

## 7. Pengujian responsivitas (acuan Tahap 03/10)

- Uji setiap halaman §4 pada keempat breakpoint (mobile, tablet, desktop,
  wide) — paling tidak pada lebar perwakilan tiap rentang (mis. 360 px,
  768 px, 1280 px, 1600 px) dan pada batas breakpoint (639/640 px,
  1023/1024 px, 1439/1440 px).
- Periksa: tidak ada scroll horizontal halaman; tidak ada konten yang
  terpotong/tertutup elemen sticky; target sentuh ≥ 44 px; sidebar dapat
  dibuka/ditutup keyboard di semua breakpoint; timer ujian (K-03) selalu
  terlihat saat scroll di semua breakpoint; urutan aksi utama sama di semua
  breakpoint (§6 poin 2).
- Uji dengan keyboard saja dan dengan pembaca layar pada paling tidak satu
  breakpoint mobile dan satu desktop untuk halaman kritis: P-08 (login),
  M-09 (pendaftaran UKT), M-10 (ujian teori), A-16 (verifikasi pembayaran),
  A-20 (pengesahan).
- Uji `prefers-reduced-motion` pada animasi skeleton/toast/modal/sidebar.
