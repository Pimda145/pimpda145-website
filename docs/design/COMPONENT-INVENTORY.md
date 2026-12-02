# Inventaris Komponen — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 03 — UI/UX, Design System, dan Wireframe (Bagian B)
Status dokumen: Draft Tahap 03 — Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020), Blade server-rendered + API JSON internal

Sumber: `docs/product/SITEMAP.md` (69 halaman/modul), `docs/product/USER-FLOWS.md`
(F-01 s.d. F-18, §19), `docs/product/PERMISSION-MATRIX.md`,
`docs/architecture/SYSTEM-ARCHITECTURE.md` (§1–§2, Blade server-rendered),
`docs/architecture/API-CONTRACTS.md` (§1–§3, web routes Blade + API JSON internal),
`PROJECT_DECISIONS.md` (D-001 s.d. D-020), `prompts/PHASE-03-UIUX.md` poin 4 dan 8.

Dokumen pendamping Tahap 03: `DESIGN-BRIEF.md`, `DESIGN-TOKENS.md` (Bagian A —
token warna, tipografi, spacing, radius, shadow, grid, breakpoint),
`WIREFRAMES.md` dan `RESPONSIVE-MATRIX.md` (Bagian B, dokumen pendamping file ini).

> **Bukan keputusan produk baru.** Dokumen ini menginventarisasi komponen UI dari
> kebutuhan Tahap 01 dan arsitektur Tahap 02. Tidak ada logo, warna resmi, lambang
> Melati Pendekar, biaya, rekening, nama pejabat, bobot/ambang UKT, atau angka
> kebijakan lain yang dikarang. Semua yang belum diputuskan pemilik proyek
> (U-001, U-002, U-006 s.d. U-011) tampil sebagai **placeholder netral /
> konfigurasi kosong** dan ditandai demikian di komponen terkait.

---

## 1. Cara membaca dokumen ini

### 1.1 Konvensi penamaan

- Komponen Blade diberi nama dalam bentuk `x-<nama>` (mis. `x-app-table`) sebagai
  **usulan teknis**; nama final ditetapkan pada Tahap 04 saat implementasi.
  Penamaan tidak mengubah sitemap, route, atau menu yang sudah disetujui.
- Setiap komponen dicantumkan dengan: **nama, tujuan, varian, state, props/data
  yang ditampilkan, aturan aksesibilitas, dan halaman pemakaian** (merujuk ID
  sitemap dari `SITEMAP.md`).
- Bahasa UI: Bahasa Indonesia (`SYSTEM-ARCHITECTURE.md` §10). Semua label,
  pesan error, dan pesan validasi memakai Bahasa Indonesia.

### 1.2 State yang berlaku untuk semua komponen

Kecuali dinyatakan lain pada komponen tertentu, setiap komponen interaktif
mendukung state berikut:

| State | Arti |
|---|---|
| `default` | Tampilan normal, belum berinteraksi |
| `hover` | Penunjuk di atas komponen (hanya pointer; tidak boleh menjadi satu-satunya penanda) |
| `focus` | Fokus keyboard aktif — **selalu terlihat** (focus ring dari token; lihat §2.3) |
| `disabled` | Tidak dapat diinteraksi; tidak menerima fokus keyboard; alasan penonaktifan dijelaskan di dekatnya bila tidak jelas |
| `loading` | Proses berjalan; komponen tidak menerima input ganda; lihat B-28 |
| `error` | Input/aksi gagal; pesan error ditampilkan dan dikaitkan dengan field/aksi terkait |
| `empty` | Tidak ada data; lihat B-27 (bukan halaman kosong tanpa penjelasan) |

### 1.3 Aturan aksesibilitas global (berlaku untuk semua komponen)

1. **Label selalu ada.** Setiap input form punya `<label>` yang terasosiasi
   (`for`/`id`) atau `aria-label`/`aria-labelledby` bila label visual tidak
   dimungkinkan. Placeholder **bukan** pengganti label.
2. **Focus visible.** Fokus keyboard selalu terlihat (outline/ring dari token).
   Jangan menghilangkan outline tanpa pengganti yang setara atau lebih jelas.
3. **Navigasi keyboard penuh.** Semua aksi yang dapat diklik dapat dicapai dan
   diaktifkan dengan keyboard (`Tab`, `Shift+Tab`, `Enter`/`Space`).
   Urutan tab mengikuti urutan visual dan logis halaman; tidak ada jebakan
   fokus (focus trap) kecuali di dalam modal — dan modal harus dapat ditutup
   dengan `Esc` serta mengembalikan fokus ke pemicu.
4. **Peran ARIA sesuai semantik.** Pakai elemen HTML semantik dulu
   (`<button>`, `<a>`, `<nav>`, `<table>`, `<input>`); ARIA hanya untuk yang
   tidak dapat diungkapkan elemen semantik (`role="dialog"`, `role="tablist"`,
   `aria-expanded`, `aria-current`, `aria-live`, `aria-invalid`,
   `aria-describedby` untuk pesan error).
5. **Kontras dan ukuran sentuh.** Teks memenuhi kontras minimum yang ditetapkan
   di `DESIGN-TOKENS.md`; target sentuh minimum **44 × 44 px** (lihat
   `RESPONSIVE-MATRIX.md` §6).
6. **Tidak mengandalkan warna saja.** Status (lulus/gagal, terverifikasi/ditolak,
   aktif/nonaktif) selalu disertai teks dan/atau ikon, bukan hanya warna.
7. **Pesan dinamis diumumkan.** Perubahan status penting (autosave, submit,
   error validasi, notifikasi baru) memakai `aria-live="polite"` (atau
   `assertive` untuk error yang memblokir aksi); jangan memakai `alert()`
   browser.
8. **Gambar dan media.** Setiap gambar bermakna punya `alt` deskriptif;
   gambar dekoratif memakai `alt=""`. Galeri memakai alt text (SITEMAP P-05).

### 1.4 Aturan permission state (tampilan vs keamanan)

- Komponen yang memerlukan permission yang tidak dimiliki akun **tidak
  ditampilkan** (menu, tombol aksi, tab) — tetapi ini murni UX.
- Otorisasi tetap diperiksa di backend pada setiap halaman, API, unduhan,
  ekspor, dan tindakan tulis (`AGENTS.md` §4; `PERMISSION-MATRIX.md` §1).
  Komponen **tidak boleh** menjadi satu-satunya penjaga akses.
- Bila pengguna mengakses URL/API langsung tanpa permission, sistem
  menampilkan halaman S-03 (403) — bukan komponen yang "rusak" atau kosong.
- Aksi yang ditolak karena pemisahan tugas (mis. pengirim tidak dapat
  menyetujui datanya sendiri; satu akun tidak merangkap penguji + penanggung
  jawab + pengesah pada hasil yang sama — N-003) menampilkan pesan yang
  menjelaskan alasan penolakan, bukan tombol yang diam-diam hilang tanpa
  konteks bila pengguna sudah berada di halaman terkait.

### 1.5 Larangan perbedaan visual tanpa alasan

1. **Satu komponen, satu tampilan.** Komponen yang sama (mis. tombol utama,
   badge status, tabel) tampil identik di semua area (publik, portal anggota,
   panel Admin) selama fungsinya sama. Perbedaan hanya diizinkan bila ada
   alasan fungsional yang didokumentasikan pada komponen terkait
   (mis. header publik vs header dashboard — B-01 vs B-03 — karena audiens
   dan konteksnya berbeda).
2. **Jangan membuat varian baru untuk satu halaman.** Bila satu halaman
   membutuhkan tampilan yang berbeda, periksa dulu apakah varian yang ada
   sudah cukup; bila tidak, tambahkan varian ke komponen bersama dan catat
   alasannya di sini (revisi dokumen ini), bukan membuat komponen sekali pakai
   yang duplikatif.
3. **Token adalah sumber kebenaran visual.** Warna, tipografi, spacing, radius,
   dan shadow hanya berasal dari `DESIGN-TOKENS.md`. Tidak ada nilai
   hard-code per halaman.
4. **Placeholder netral ditandai.** Logo resmi (U-001) dan Melati Pendekar
   (U-002) belum diberikan: komponen yang menyentuh keduanya memakai
   placeholder netral dan **tidak menggambar/mengarang** lambang resmi.
   Lihat K-01 dan §4.

---

## 2. Komponen BERSAMA (dipakai lintas area)

Komponen di §2 dipakai di dua area atau lebih (publik / portal anggota /
panel Admin). Total: **32 komponen bersama (B-01 s.d. B-32).**

### B-01 — Header Publik (`x-public-header`)

| Aspek | Isi |
|---|---|
| Tujuan | Navigasi utama area publik: identitas organisasi (placeholder logo, U-001), menu publik, tautan login |
| Varian | `default` (desktop, menu horizontal); `mobile` (menu lipat/hamburger publik — berbeda dari sidebar dashboard B-04, lihat §5) |
| State | default; menu mobile terbuka/tertutup; tautan aktif (`aria-current="page"`); sticky/non-sticky mengikuti breakpoint (lihat `RESPONSIVE-MATRIX.md` §3.3) |
| Props/data | Logo placeholder (teks "PIMPDA 145 Kabupaten Serang" + kotak placeholder logo, bukan logo karangan); daftar tautan: Beranda, Profil, Sejarah, Kegiatan, Galeri, Direktori Cabang, Kontak; tombol/ tautan Login; status login (bila sudah login, tampilkan tautan ke Dashboard, bukan tombol Login) |
| Aksesibilitas | `<header>` + `<nav aria-label="Navigasi utama">`; tombol menu mobile memakai `aria-expanded` dan `aria-controls`; tautan aktif memakai `aria-current="page"`; fokus terlihat; menu mobile dapat dibuka/ditutup dengan keyboard dan `Esc` |
| Dipakai di | P-01 s.d. P-07, P-10 (semua halaman publik); P-08, P-09, S-02 (form auth, versi ringkas tanpa menu penuh bila diperlukan — varian yang sama, bukan komponen baru) |

### B-02 — Footer Publik (`x-public-footer`)

| Aspek | Isi |
|---|---|
| Tujuan | Informasi penutup area publik: identitas, tautan navigasi, kontak resmi (bila sudah ada data resmi; bila belum, placeholder netral — P-07), tautan kebijakan privasi (S-06, isi menunggu U-020) |
| Varian | `default` (multi-kolom desktop); `stacked` (satu kolom, mobile) |
| State | default; tautan hover/focus |
| Props/data | Nama organisasi; tautan menu publik; kontak resmi (hanya data resmi yang diberikan — jangan mengarang); tautan S-06; tahun berjalan |
| Aksesibilitas | `<footer>`; landmark terpisah dari konten utama; tautan memakai teks yang jelas (bukan "klik di sini") |
| Dipakai di | P-01 s.d. P-07, P-10; P-08, P-09 (versi ringkas) |

### B-03 — Header Dashboard (`x-dashboard-header`)

| Aspek | Isi |
|---|---|
| Tujuan | Bilah atas shell dashboard: tombol hamburger (membuka/menutup sidebar B-04), judul halaman, lonceng notifikasi (B-24), menu akun (B-25) |
| Varian | `member` (portal anggota); `admin` (panel Admin) — perbedaan hanya pada konteks/label area, bukan gaya visual dasar |
| State | default; sidebar terbuka/tertutup (sinkron dengan B-04); notifikasi belum dibaca (badge jumlah); menu akun terbuka/tertutup |
| Props/data | Judul halaman aktif; nama + klasifikasi akun login; jumlah notifikasi belum dibaca; avatar (B-26); tombol hamburger |
| Aksesibilitas | `<header>`; tombol hamburger memakai `aria-expanded` + `aria-controls` (mengarah ke sidebar) dan `aria-label="Buka/tutup menu navigasi"`; judul halaman memakai `<h1>` yang sama dengan judul konten; lonceng memakai `aria-label` dengan jumlah belum dibaca |
| Dipakai di | M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03, A-01 s.d. A-27, S-01 (semua halaman terotentikasi) |

### B-04 — Sidebar / Hamburger (`x-dashboard-sidebar`)

| Aspek | Isi |
|---|---|
| Tujuan | Navigasi utama dashboard yang dapat dibuka dan ditutup (D-015); menu tampil sesuai permission efektif akun |
| Varian | `expanded` (label + ikon, desktop); `collapsed` (ikon saja, desktop — bila dipakai); `overlay` (menutupi konten, mobile/tablet); `hidden` (tertutup) |
| State | terbuka/tertutup; item aktif (`aria-current="page"`); grup menu dapat dilipat (submenu, `aria-expanded`); item nonaktif tidak ditampilkan (bukan disabled — lihat §1.4) |
| Props/data | Daftar grup menu per klasifikasi (Siswa: §3 SITEMAP; Kader: §3+§4; Pendekar: §3+§4+§5; Admin: §6); item aktif; preferensi buka/tutup pengguna (disimpan per sesi/perangkat — bukan data organisasi); badge jumlah antrean pada item Admin yang relevan (mis. verifikasi menunggu) |
| Aksesibilitas | `<nav aria-label="Navigasi dashboard">`; tombol tutup di mode overlay; `Esc` menutup overlay dan mengembalikan fokus ke tombol hamburger; fokus tidak terjebak di luar overlay saat terbuka (fokus masuk ke sidebar saat dibuka via keyboard); saat overlay tertutup, konten di belakangnya tidak dapat difokuskan; di desktop, tombol hamburger tetap dapat dioperasikan keyboard |
| Perilaku responsif | Mobile/tablet: overlay di atas konten + backdrop; desktop: dorong konten (sidebar menempati kolom grid) atau overlay — dipilih satu perilaku dan konsisten (lihat `RESPONSIVE-MATRIX.md` §3.2); lebar sidebar mengikuti token, bukan nilai per halaman |
| Dipakai di | M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03, A-01 s.d. A-27, S-01 |

### B-05 — Breadcrumb (`x-breadcrumb`)

| Aspek | Isi |
|---|---|
| Tujuan | Menunjukkan posisi halaman dalam hierarki dan jalan kembali ke daftar induk (SITEMAP §9) |
| Varian | `default` (lengkap); `compact` (hanya induk + halaman aktif, mobile) |
| State | default; item terakhir adalah halaman aktif (bukan tautan) |
| Props/data | Daftar segmen: label + URL (kecuali segmen terakhir); segmen induk selalu mengarah ke daftar induknya (mis. detail anggota → A-02) |
| Aksesibilitas | `<nav aria-label="Breadcrumb">` + `<ol>`; halaman aktif memakai `aria-current="page"`; pemisah (`/`) disembunyikan dari screen reader (`aria-hidden="true"`) |
| Dipakai di | Semua halaman detail dan form: M-03, M-05, M-09 s.d. M-11, K-02 s.d. K-10, PD-03, A-03, A-04, A-07, A-13, A-15, A-16, A-18 s.d. A-20, dan halaman detail konten lainnya |

### B-06 — Card (`x-card`)

| Aspek | Isi |
|---|---|
| Tujuan | Wadah konten generik: ringkasan, detail, daftar pendek, form section |
| Varian | `default`; `clickable` (seluruh kartu tautan — mis. kartu kegiatan); `with-header` (judul + aksi di header kartu); `with-footer` |
| State | default; hover (hanya varian clickable); focus (varian clickable — fokus terlihat pada kartu); loading (skeleton, lihat B-28); empty (lihat B-27) |
| Props/data | Judul (opsional); isi (slot); aksi header/footer (opsional); tautan (varian clickable) |
| Aksesibilitas | Varian clickable memakai satu `<a>` yang membungkus judul sebagai tautan utama (bukan banyak tautan bersarang); heading di dalam kartu mengikuti hierarki halaman (`<h2>`/`<h3>` sesuai konteks); kartu bukan pengganti `<button>` |
| Dipakai di | P-01 (pengumuman/kegiatan mendatang), P-04 (kartu kegiatan), P-06 (kartu cabang), M-01, M-02, M-04, M-06, M-07, M-08, K-01, K-08, A-01 (widget ringkasan — lihat B-07), A-08 s.d. A-11, dan hampir semua halaman dashboard sebagai wadah section |

### B-07 — Stat Card / Widget Dashboard (`x-stat-card`)

| Aspek | Isi |
|---|---|
| Tujuan | Angka ringkasan dashboard: jumlah anggota per klasifikasi/status, cabang, kegiatan/UKT mendatang, antrean menunggu (A-01); ringkasan personal anggota (M-01) |
| Varian | `count` (angka + label); `count-with-link` (angka dapat diklik menuju daftar terkait); `trend` (hanya bila ada data pembanding yang sah — jangan mengarang tren) |
| State | default; loading (skeleton angka); empty (angka 0 dengan label yang jelas, bukan kartu kosong); error (gagal memuat agregat — lihat B-29) |
| Props/data | Label; nilai agregat (dari query sumber yang sama dengan daftar terkait — F-15: total cocok dengan query sumber); tautan tujuan (opsional); konteks (mis. "menunggu verifikasi") |
| Aksesibilitas | Nilai memakai teks biasa (bukan hanya gambar); bila dapat diklik, memakai `<a>` dengan label lengkap ("Lihat 12 pendaftaran menunggu verifikasi"); perubahan angka saat refresh diumumkan secukupnya (`aria-live="off"` secara default — angka dashboard tidak diumumkan otomatis) |
| Dipakai di | M-01 (ringkasan personal), A-01 (statistik + antrean), K-07, PD-01, A-21 (ringkasan laporan) |

### B-08 — Tabel Data (`x-data-table`)

| Aspek | Isi |
|---|---|
| Tujuan | Daftar data terstruktur dengan sort, filter, dan pagination (anggota, cabang, prestasi, UKT, pembayaran, audit log, dsb.) |
| Varian | `default` (desktop penuh); `compact` (baris padat, Admin); `selectable` (checkbox per baris untuk aksi massal — hanya bila alur membutuhkannya) |
| State | default; loading (skeleton baris); empty (B-27 di dalam tabel); error (B-29); sorting aktif (indikator arah sort); baris terpilih |
| Props/data | Definisi kolom (label, kunci sort, penyelarasan); baris data (hanya kolom yang diizinkan permission pengguna — kolom sensitif disembunyikan server-side, bukan di CSS); total baris; sort aktif; filter aktif; pagination (B-09); aksi per baris (tautan/tombol — memakai B-12/B-25) |
| Aksesibilitas | `<table>` semantik dengan `<th scope="col">` dan `<caption>` (atau `aria-label`); header sort memakai `<button>` di dalam `<th>` dengan `aria-sort` pada kolom aktif; checkbox "pilih semua" memakai `aria-label`; baris tidak memakai `onclick` pada `<tr>` — aksi lewat tombol/tautan di dalam baris yang dapat difokuskan; di mobile, tabel berubah menjadi scroll horizontal atau card list (lihat `RESPONSIVE-MATRIX.md` §3.4) — pilih satu pola per tabel dan konsisten |
| Perilaku | Sort dan filter memakai query string (`?sort=`, `?filter[...]`, `?page=`) sesuai `API-CONTRACTS.md` §3.4 agar URL dapat dibagikan dan tombol kembali browser bekerja; pagination server-side; `per_page` mengikuti konfigurasi (bukan hard-code per halaman) |
| Dipakai di | A-02, A-04 (riwayat), A-06, A-07, A-12, A-13, A-14, A-16 s.d. A-20, A-21, A-22, A-26, K-03, K-05, K-08, M-06, M-07, M-08, M-13, PD-02, dan semua halaman daftar lainnya |

### B-09 — Pagination (`x-pagination`)

| Aspek | Isi |
|---|---|
| Tujuan | Navigasi halaman pada daftar berpaginasi (server-side) |
| Varian | `default` (nomor + Sebelumnya/Berikutnya); `compact` (hanya Sebelumnya/Berikutnya + "Halaman x dari y", mobile) |
| State | default; halaman aktif (`aria-current="page"`); tombol Sebelumnya/Berikutnya disabled di ujung; loading (saat pindah halaman via AJAX — bila dipakai) |
| Props/data | Halaman aktif; total halaman; total baris; `per_page`; URL dasar (query string dipertahankan: pencarian/filter/sort tidak hilang saat pindah halaman) |
| Aksesibilitas | `<nav aria-label="Pagination">`; tautan halaman memakai `aria-label="Halaman 2"`; halaman aktif `aria-current="page"`; tombol disabled memakai `aria-disabled="true"` dan tidak dapat difokuskan |
| Dipakai di | Semua halaman yang memakai B-08 dan daftar publik: P-04, P-05, P-06, M-02, M-04, M-06 s.d. M-08, K-01, K-03, K-08, A-02, A-07, A-12, A-14, A-21, A-26, M-13 |

### B-10 — Pencarian (`x-search`)

| Aspek | Isi |
|---|---|
| Tujuan | Pencarian teks pada daftar (nama, NBDTS, judul, dsb.) |
| Varian | `inline` (di toolbar daftar); `global-header` (bila dipakai di header — tidak wajib; jangan menambah pencarian global tanpa keputusan) |
| State | default; focus; berisi teks (tombol hapus teks tampil); loading (indikator kecil saat mencari via AJAX); empty result (pesan "tidak ditemukan" + saran, lihat B-27) |
| Props/data | Nilai query `q`; placeholder yang menjelaskan cakupan pencarian ("Cari nama atau NBDTS…"); hasil memakai query string agar dapat dibagikan |
| Aksesibilitas | `<label>` untuk input (boleh visually-hidden bila ada ikon + `aria-label` yang jelas); `role="search"` pada form pencarian; tombol hapus memakai `aria-label="Hapus pencarian"`; hasil pencarian via AJAX diumumkan dengan `aria-live="polite"` (jumlah hasil) |
| Batasan keamanan | Pencarian NBDTS tidak membocorkan data anggota kepada yang tidak berwenang (`PERMISSION-MATRIX.md` §4); hasil pencarian selalu ter-scope permission pengguna |
| Dipakai di | A-02, A-07, K-03, M-02, M-04, M-06 s.d. M-08, K-08, A-12, A-14, A-26, P-04, P-06 |

### B-11 — Filter Bar (`x-filter-bar`)

| Aspek | Isi |
|---|---|
| Tujuan | Filter daftar berdasarkan status, kategori, tanggal, cabang, tingkatan, event (F-15: filter laporan; SITEMAP: filter tanggal/status/wilayah) |
| Varian | `inline` (deretan select/chip di atas tabel, desktop); `collapsible` (panel filter yang dapat dilipat, mobile); `chips` (filter aktif sebagai chip yang dapat dihapus) |
| State | default; filter aktif (chip tampil + tombol "Reset filter"); expanded/collapsed (mobile) |
| Props/data | Definisi filter (field, opsi, nilai aktif); jumlah filter aktif; URL query string (`filter[...]`) dipertahankan bersama pencarian/sort/pagination |
| Aksesibilitas | Setiap kontrol filter punya label (B-13/B-14); grup filter memakai `<fieldset>` + `<legend>` bila berkelompok; tombol "Reset filter" jelas; perubahan filter via AJAX mengumumkan jumlah hasil (`aria-live="polite"`); panel filter mobile memakai `aria-expanded` |
| Dipakai di | P-04, P-05, P-06, M-02, M-04, M-06 s.d. M-08, K-03, K-07, PD-01, PD-02, A-02, A-07, A-12, A-14, A-16, A-21, A-26 |

### B-12 — Tombol (`x-button`)

| Aspek | Isi |
|---|---|
| Tujuan | Aksi utama dan sekunder di semua halaman |
| Varian | `primary` (aksi utama, satu per kelompok aksi); `secondary` (aksi pendukung); `danger` (hapus/arsip/tolak — selalu didampingi konfirmasi B-19); `ghost` / `link` (aksi ringan); `icon` (hanya ikon + `aria-label` — dipakai hemat) |
| State | default; hover; focus (ring terlihat); disabled (alasan dijelaskan di dekatnya bila tidak jelas); loading (spinner + teks "Memproses…" + `aria-disabled="true"`, mencegah klik ganda/submit ganda); ukuran mengikuti token (target sentuh ≥ 44 px) |
| Props/data | Label aksi (kata kerja yang jelas: "Simpan", "Kirim", "Verifikasi", bukan "OK" semata); jenis (`button`/`submit`); URL/form target; ikon opsional (ikon tidak menggantikan label teks kecuali varian `icon`) |
| Aksesibilitas | Selalu `<button>` atau `<a>` yang benar (bukan `<div onclick>`); aksi destruktif memakai varian `danger` + konfirmasi; tombol loading memakai `aria-busy` bila relevan; tombol disabled tidak menerima fokus |
| Aturan | **Satu aksi utama per kelompok.** Urutan aksi utama konsisten antar breakpoint dan antar halaman (lihat `RESPONSIVE-MATRIX.md` §7); tombol "Batal" selalu tersedia pada form/modal dan mengembalikan pengguna tanpa menyimpan |
| Dipakai di | Semua halaman (publik, portal, Admin) |

### B-13 — Input Teks (`x-text-input`)

| Aspek | Isi |
|---|---|
| Tujuan | Input teks satu baris: nama, NBDTS, judul, nomor referensi, dsb. |
| Varian | `text`; `password` (dengan tombol tampil/sembunyikan + `aria-label`); `nbdts` (format `n.145` — validasi format, contoh placeholder "contoh: 1.145"); `number`; `email`; `tel` |
| State | default; focus; disabled; readonly (field terkunci — mis. NBDTS pada M-12/A-04, lihat B-13 catatan); error (`aria-invalid="true"` + pesan error, lihat B-21/§3.1); valid (indikator sukses hanya bila membantu, bukan wajib) |
| Props/data | Label; nilai; placeholder (contoh format, bukan pengganti label); petunjuk (`hint` — mis. format NBDTS); pesan error; atribut `autocomplete` yang tepat; `inputmode` yang tepat (mis. `numeric` untuk NBDTS) |
| Aksesibilitas | `<label for>` wajib; error dikaitkan via `aria-describedby`; pesan error memakai `role="alert"` atau `aria-live` pada pengiriman; field readonly tetap dapat difokuskan dan dibaca screen reader; field terkunci (NBDTS, tingkatan resmi, hasil UKT final, status pembayaran — F-05) ditampilkan sebagai readonly/disabled **dan** ditolak backend bila diubah |
| Dipakai di | P-08 (NBDTS + password), P-09, S-01, S-02, A-03, A-04, M-12, semua form CRUD (A-08 s.d. A-11, A-15, K-02, K-09, M-06, M-07) |

### B-14 — Select (`x-select`)

| Aspek | Isi |
|---|---|
| Tujuan | Pilihan dari daftar terbatas: klasifikasi, status, kategori, cabang, tingkatan, jenis partisipasi (`Prestasi`/`Pemasalan`), jenis sertifikat |
| Varian | `default` (native `<select>` — pilihan utama); `with-search` (bila opsi sangat banyak, mis. daftar anggota pada K-03 — tetap berbasis `<select>`/combobox yang dapat diakses keyboard; bukan widget kustom tanpa dukungan keyboard) |
| State | default; focus; disabled; error; empty (tidak ada opsi — pesan jelas, bukan select kosong) |
| Props/data | Label; daftar opsi (nilai + label); nilai terpilih; opsi placeholder ("Pilih…" — bukan nilai valid yang dapat dikirim); pesan error |
| Aksesibilitas | `<label for>` wajib; native `<select>` diutamakan karena dukungan keyboard/screen reader bawaan; bila memakai combobox kustom, wajib mengikuti pola ARIA combobox (`aria-expanded`, `aria-activedescendant`, navigasi panah) dan diuji keyboard |
| Dipakai di | A-03 (klasifikasi awal), A-06, A-15 (jenis UKT, eligibility), M-06 (jenis partisipasi, tingkat), M-07 (jenis sertifikat), K-03, semua filter (B-11) |

### B-15 — Textarea (`x-textarea`)

| Aspek | Isi |
|---|---|
| Tujuan | Input teks panjang: deskripsi, alasan penolakan/perbaikan, catatan evaluasi, abstrak jurnal, jawaban esai (lihat K-04 untuk konteks ujian) |
| Varian | `default`; `with-counter` (batas karakter — bila ada batas, tampilkan sisa karakter dan umumkan saat mendekati batas) |
| State | default; focus; disabled; readonly; error; (counter mendekati batas) |
| Props/data | Label; nilai; jumlah baris awal; batas karakter (bila ada); pesan error |
| Aksesibilitas | `<label for>` wajib; counter memakai `aria-describedby`; batas karakter tidak memotong diam-diam — pengguna diberi tahu sebelum batas tercapai |
| Dipakai di | M-06 (deskripsi prestasi), M-07, K-06 (catatan evaluasi), K-09 (abstrak/deskripsi jurnal), A-12/A-13/A-16 (alasan review), A-20 (alasan pengesahan), PD-02 (catatan tindak lanjut), K-04 (jawaban esai) |

### B-16 — Input Tanggal / Waktu (`x-date-input`)

| Aspek | Isi |
|---|---|
| Tujuan | Pemilihan tanggal (tanggal lahir, tanggal event, periode pendaftaran) dan waktu/jadwal (jadwal sesi, jadwal ujian) |
| Varian | `date` (native `<input type="date">` — pilihan utama); `datetime` (tanggal + jam); `date-range` (rentang filter laporan — dua input tanggal dengan label "Dari"/"Sampai") |
| State | default; focus; disabled; error; (tanggal di luar rentang yang diizinkan — ditolak dengan pesan) |
| Props/data | Label; nilai (format ISO di backend; tampil Asia/Jakarta — `SYSTEM-ARCHITECTURE.md` §10); min/max (bila ada, mis. tanggal lahir tidak di masa depan); pesan error |
| Aksesibilitas | `<label for>` wajib; native date input diutamakan (dukungan keyboard/screen reader bawaan per browser); format tanggal yang diharapkan ditulis sebagai hint teks ("format: dd/mm/yyyy") bila relevan; zona waktu tampilan Asia/Jakarta ditulis eksplisit pada jadwal ujian dan tenggat |
| Dipakai di | A-03 (tanggal lahir, tanggal bergabung), A-15 (jadwal event, periode pendaftaran), K-04 (jadwal sesi), A-09 (tanggal kegiatan), A-21 (filter tanggal laporan), M-09 (tanggal bukti pembayaran — lihat K-06) |

### B-17 — Pilihan: Checkbox / Radio / Switch (`x-choice`)

| Aspek | Isi |
|---|---|
| Tujuan | Pilihan biner/ganda: persetujuan syarat, pilihan jawaban ujian (lihat K-04), filter, pengaturan visibilitas publik cabang |
| Varian | `checkbox` (pilihan ganda); `radio` (pilihan tunggal dalam grup); `switch` (pengaturan on/off — mis. visibilitas publik, publikasi — hanya untuk pengaturan, bukan untuk pilihan jawaban ujian) |
| State | default; checked/selected; focus; disabled; error (grup tanpa pilihan saat wajib — pesan pada grup); indeterminate (checkbox "pilih semua" pada B-08) |
| Props/data | Label per opsi; nilai; grup (`name` sama untuk radio); deskripsi opsi (bila perlu); pesan error grup |
| Aksesibilitas | Native `<input type="checkbox|radio">` + `<label>`; grup radio/checkbox memakai `<fieldset>` + `<legend>`; switch memakai `role="switch"` + `aria-checked` bila kustom — native checkbox lebih diutamakan; status terpilih tidak hanya mengandalkan warna |
| Dipakai di | M-10 (jawaban pilihan tunggal — K-04), A-07 (visibilitas publik), A-06 (permission), B-08 (pilih semua), filter (B-11), S-01/S-02 dan form persetujuan |

### B-18 — Upload File (`x-file-upload`)

| Aspek | Isi |
|---|---|
| Tujuan | Unggah file: bukti pembayaran (F-11), dokumen prestasi/sertifikat (F-07/F-08), lampiran materi, poster kegiatan, foto galeri, dokumen jurnal, foto profil |
| Varian | `single` (satu file); `multiple` (beberapa file — bila alur membutuhkannya); `with-preview` (pratinjau gambar/dokumen); `dropzone` (seret-dan-letakkan **ditambah** tombol pilih file — drag-drop tidak boleh menjadi satu-satunya cara) |
| State | default; focus (area upload dapat difokuskan); dragging (indikator visual saat file diseret); uploading (B-31 progres + dapat dibatalkan); success (pratinjau + nama file + ukuran); error (jenis/ukuran tidak valid — pesan jelas); empty |
| Props/data | Label; jenis file yang diizinkan (allowlist ekstensi/MIME — divalidasi backend, bukan hanya browser); **batas ukuran** (nilai konfigurasi — tampilkan ke pengguna, mis. "Maks. X MB"; nilai angka mengikuti konfigurasi, bukan karangan di dokumen ini); file terpilih (nama, ukuran, pratinjau); pesan error |
| Aksesibilitas | Input file native (`<input type="file">`) tetap dapat diakses keyboard (boleh di-styling, tetapi tidak `display:none` tanpa pengganti keyboard); label jelas; pratinjau gambar memakai `alt` (nama file); tombol hapus file memakai `aria-label="Hapus file …"`; progres upload memakai `role="progressbar"` + `aria-valuenow`; error dikaitkan dengan field |
| Aturan keamanan | Validasi jenis/ukuran/isi file di backend; jangan percaya MIME dari browser (`AGENTS.md` §6); file privat disimpan di storage privat dan hanya diakses lewat endpoint terotorisasi (`SYSTEM-ARCHITECTURE.md` §5); nama file upload tidak dipakai sebagai path tepercaya |
| Dipakai di | M-09 (bukti pembayaran), M-06 (bukti prestasi), M-07 (file sertifikat), K-09 (dokumen/lampiran jurnal), A-08 (lampiran materi), A-09 (poster), A-11 (item galeri), A-13 (file sertifikat), M-12 (foto profil) |

### B-19 — Modal / Dialog Konfirmasi (`x-modal`)

| Aspek | Isi |
|---|---|
| Tujuan | Konfirmasi tindakan penting/berisiko (hapus/arsip/tolak/sahkan/terbitkan), form pendek, pratinjau bukti pembayaran (K-06) |
| Varian | `confirm` (konfirmasi dengan tombol aksi + Batal); `form` (form pendek di dalam modal — hanya bila form sangat pendek; form panjang tetap halaman sendiri); `preview` (pratinjau file/dokumen); `alert-dialog` (informasi yang wajib dibaca) |
| State | terbuka/tertutup; loading (aksi dalam modal sedang diproses — tombol aksi disabled + spinner); error (error aksi di dalam modal) |
| Props/data | Judul; isi (teks konfirmasi yang menyebut objeknya: "Arsipkan anggota …?" — bukan "Anda yakin?"); tombol aksi (label jelas, varian `danger` untuk destruktif); tombol Batal; data objek terkait |
| Aksesibilitas | `role="dialog"` + `aria-modal="true"` + `aria-labelledby` (judul); **focus trap** di dalam modal saat terbuka; `Esc` menutup (kecuali aksi sedang loading); fokus kembali ke elemen pemicu saat ditutup; latar (backdrop) tidak dapat difokuskan; tombol aksi utama menerima fokus pertama **hanya** bila aman — untuk konfirmasi destruktif, fokus awal pada tombol Batal agar tidak tertekan tanpa sengaja |
| Dipakai di | A-04 (arsip/suspend/reset password), A-07 (arsip cabang), A-12/A-13 (keputusan review), A-16 (verifikasi pembayaran), A-20 (pengesahan), K-03 (pindah cabang — F-06), A-15 (publikasi event), semua aksi hapus/arsip/tolak |

### B-20 — Tabs (`x-tabs`)

| Aspek | Isi |
|---|---|
| Tujuan | Mengelompokkan konten terkait dalam satu halaman tanpa pindah halaman: UKT Pimda vs UKT Cabang (M-08), Prestasi vs Sertifikat (M-06/M-07 — bila digabung), detail anggota per section (A-04), jenis laporan (A-21) |
| Varian | `default` (garis bawah pada tab aktif); `pills` (hanya bila ada alasan visual yang didokumentasikan) |
| State | default; tab aktif (`aria-selected="true"`); tab disabled (tidak ditampilkan bila permission tidak ada — lihat §1.4; disabled hanya untuk tab yang sementara tidak tersedia dengan alasan yang dijelaskan); loading panel (skeleton saat konten tab dimuat via AJAX) |
| Props/data | Daftar tab (label + panel); tab aktif (disinkronkan dengan URL/hash bila perlu agar dapat dibagikan — bila tidak, state tab tidak wajib dipertahankan) |
| Aksesibilitas | Pola ARIA tabs: `role="tablist"`, `role="tab"` + `aria-selected` + `aria-controls`, `role="tabpanel"` + `aria-labelledby`; navigasi keyboard panah kiri/kanan (dan Home/End); aktivasi dengan `Enter`/`Space`; panel nonaktif disembunyikan (`hidden`) dan tidak dapat difokuskan |
| Dipakai di | M-08 (UKT Pimda/Cabang), A-04 (profil/riwayat/pembayaran), A-14 (event Pimda/Cabang), A-21 (kategori laporan), M-06/M-07 (bila digabung), K-02 (profil/jadwal/roster — bila memakai tab) |

### B-21 — Alert Inline (`x-alert`)

| Aspek | Isi |
|---|---|
| Tujuan | Pesan di dalam halaman: sukses, error validasi, peringatan, informasi (mis. "Pendaftaran menunggu pembayaran", "Event belum diterbitkan") |
| Varian | `success`; `error`; `warning`; `info` |
| State | tampil/tersembunyi; dapat ditutup (bila pesan tidak wajib dibaca — tombol tutup dengan `aria-label="Tutup pemberitahuan"`) |
| Props/data | Judul singkat (opsional); isi pesan (Bahasa Indonesia, jelas, menyebut tindakan selanjutnya bila ada); tautan aksi terkait (opsional, mis. "Lengkapi pembayaran") |
| Aksesibilitas | `role="alert"` untuk error yang muncul setelah submit; `role="status"` untuk sukses/info; ikon + teks (bukan warna saja — §1.3 poin 6); pesan error validasi form dirangkum di atas form **dan** dikaitkan ke field terkait (`aria-describedby` + `aria-invalid="true"`) |
| Dipakai di | Semua form (ringkasan error validasi), M-09 (status pembayaran/pendaftaran), M-10/M-11 (status ujian), A-16 (hasil verifikasi), P-08 (error login generik — F-01: tidak membocorkan keberadaan akun) |

### B-22 — Toast (`x-toast`)

| Aspek | Isi |
|---|---|
| Tujuan | Umpan balik singkat setelah aksi berhasil/gagal tanpa pindah halaman (mis. "Prestasi tersimpan", "Notifikasi terkirim") |
| Varian | `success`; `error`; `info` |
| State | tampil (otomatis hilang setelah beberapa detik — durasi mengikuti token/konfigurasi); dapat ditutup manual |
| Props/data | Pesan singkat; aksi terkait (opsional, mis. "Lihat" — bila ada, toast tidak hilang sebelum aksi dapat dipakai) |
| Aksesibilitas | Wadah toast memakai `aria-live="polite"` (bukan `role="alert"` kecuali error yang memblokir); toast tidak boleh menjadi **satu-satunya** pemberitahuan untuk hasil penting — hasil penting juga tampil sebagai alert inline (B-21) atau di halaman tujuan; toast tidak menerima fokus kecuali berisi aksi |
| Dipakai di | Semua aksi simpan/kirim/ubah status di portal dan Admin (sebagai pelengkap B-21, bukan pengganti) |

### B-23 — Badge / Status (`x-badge`)

| Aspek | Isi |
|---|---|
| Tujuan | Menampilkan status ringkas: akun, pembayaran, UKT, sertifikat, konten, cabang, prestasi, jurnal, ujian |
| Varian | Berdasarkan status (satu varian visual per status — lihat tabel di bawah); `dot` (indikator kecil, mis. belum dibaca — selalu disertai teks di dekatnya) |
| State | Hanya state tampilan (bukan interaktif); tidak ada hover/focus kecuali badge berupa tautan |
| Props/data | Label status (teks lengkap, bukan singkatan yang ambigu); status (lihat tabel) |
| Aksesibilitas | Status selalu teks + (opsional) ikon; bukan warna saja (§1.3 poin 6); bila badge berupa tautan, memakai `<a>` dengan label lengkap |
| Daftar status yang dipakai (dari `USER-FLOWS.md` §19) | Akun: menunggu aktivasi, aktif, ditangguhkan, terkunci, nonaktif/diarsipkan · Konten: draft, terjadwal, terbit, kedaluwarsa, arsip · Cabang: aktif, nonaktif, arsip · Prestasi: draft, menunggu verifikasi, disetujui, perlu perbaikan, ditolak, arsip · Sertifikat: draft, menunggu verifikasi, terverifikasi, perlu perbaikan, ditolak, dicabut · Jurnal: draft, diajukan, disetujui, perlu revisi, arsip · Event UKT: draft, dipublikasikan, pendaftaran ditutup, siap ujian, berlangsung, review nilai, disahkan, hasil diterbitkan, arsip · Pendaftaran UKT: terdaftar, menunggu pembayaran, pembayaran terverifikasi, terkonfirmasi, mengikuti ujian, selesai, batal, tidak lulus · Pembayaran: menunggu verifikasi, terverifikasi, ditolak · Ujian teori: terjadwal, dibuka, berlangsung, diserahkan, dinilai, selesai · Hasil UKT: nilai masuk, diperiksa, disahkan, ditolak, diterbitkan · Notifikasi: belum dibaca, dibaca · Tiket (bila disetujui): baru, ditangani, selesai |
| Aturan | **Satu status = satu tampilan di seluruh sistem.** Jangan membuat badge "Menunggu verifikasi" yang berbeda antara pembayaran, prestasi, dan sertifikat. Transisi status yang tidak tercantum di `USER-FLOWS.md` §19 tidak ditampilkan sebagai badge |
| Dipakai di | Semua halaman daftar/detail yang menampilkan status: M-01, M-06 s.d. M-11, K-07, K-08, A-02, A-04, A-07, A-12 s.d. A-20, A-26, M-13 |

### B-24 — Lonceng Notifikasi + Panel (`x-notification-bell`)

| Aspek | Isi |
|---|---|
| Tujuan | Melihat notifikasi in-app terbaru dan jumlah belum dibaca; jalan ke daftar lengkap (M-13) |
| Varian | `bell` (ikon + badge jumlah); `panel` (daftar dropdown/panel samping dengan notifikasi terbaru) |
| State | default; ada belum dibaca (badge jumlah — bila 0, badge disembunyikan, bukan menampilkan "0"); panel terbuka/tertutup; loading (skeleton item); empty ("Belum ada notifikasi"); error (gagal memuat) |
| Props/data | Daftar notifikasi terbaru (judul, pesan ringkas, waktu relatif, tipe, tautan entitas terkait, status dibaca); jumlah belum dibaca; tautan "Lihat semua" → M-13 |
| Aksesibilitas | Tombol lonceng memakai `aria-label="Notifikasi, N belum dibaca"` dan `aria-expanded` untuk panel; panel memakai `role="region"` + `aria-label="Notifikasi terbaru"`; `Esc` menutup panel; item notifikasi berupa tautan; aksi "Tandai dibaca" memakai tombol dengan label jelas; notifikasi baru diumumkan secukupnya (`aria-live="polite"` pada badge jumlah — tidak mengumumkan setiap notifikasi) |
| Dipakai di | B-03 (header dashboard) di semua halaman terotentikasi; daftar lengkap di M-13 dan A-23 (kelola notifikasi) |

### B-25 — Dropdown Menu (`x-dropdown`)

| Aspek | Isi |
|---|---|
| Tujuan | Menu akun (profil, ganti password, keluar) dan menu aksi per baris/kartu ("…" — lihat, edit, arsip, dsb.) |
| Varian | `account` (menu akun di header); `row-actions` (aksi per baris tabel/kartu) |
| State | tertutup/terbuka; item hover/focus; item disabled (dengan alasan — mis. aksi tidak diizinkan permission; bila permission tidak ada, item sebaiknya tidak ditampilkan — §1.4); item destruktif (varian danger, selalu konfirmasi B-19) |
| Props/data | Daftar item (label, ikon opsional, URL/aksi, varian danger); pemicu (tombol dengan label) |
| Aksesibilitas | Tombol pemicu memakai `aria-haspopup="menu"` + `aria-expanded`; menu memakai `role="menu"` + `role="menuitem"` (atau daftar tautan biasa bila semua item adalah tautan — pola daftar tautan lebih sederhana dan diutamakan bila memungkinkan); navigasi keyboard panah atas/bawah + `Esc` menutup dan mengembalikan fokus; item berupa `<a>` untuk navigasi dan `<button>` untuk aksi |
| Dipakai di | B-03 (menu akun: M-12, S-01, keluar), B-08 (aksi per baris: A-02, A-07, A-12, A-14, K-01, M-06), dan semua daftar dengan aksi per item |

### B-26 — Avatar / Foto Profil (`x-avatar`)

| Aspek | Isi |
|---|---|
| Tujuan | Foto profil anggota atau inisial bila belum ada foto |
| Varian | `photo` (foto yang diunggah); `initials` (inisial nama — fallback bila belum ada foto; bukan gambar karangan); ukuran mengikuti token (kecil di header/tabel, besar di profil) |
| State | default; loading (skeleton lingkaran); empty (inisial) |
| Props/data | URL foto (bila ada — file privat, akses terotorisasi); nama anggota (untuk `alt` dan inisial); ukuran |
| Aksesibilitas | `alt` memakai nama anggota ("Foto profil [Nama]"); avatar dekoratif di samping nama memakai `alt=""` (nama sudah tertulis sebagai teks); inisial memakai `aria-hidden="true"` bila nama sudah tertulis di dekatnya |
| Dipakai di | B-03 (header), M-01, M-12, A-02, A-04, K-03 (roster), K-05 (absensi) |

### B-27 — Empty State (`x-empty-state`)

| Aspek | Isi |
|---|---|
| Tujuan | Menjelaskan mengapa tidak ada data dan apa yang dapat dilakukan pengguna (bukan halaman kosong) |
| Varian | `no-data` (belum ada data sama sekali — mis. belum ada prestasi); `no-results` (pencarian/filter tidak menemukan hasil — tampilkan query/filter aktif + tombol reset); `no-permission-content` (konten kosong karena permission — jelaskan tanpa membocorkan data orang lain); `not-started` (alur belum dimulai — mis. belum mendaftar UKT) |
| State | Hanya state tampilan; berisi aksi bila relevan (tombol "Tambah prestasi", "Reset filter") |
| Props/data | Judul singkat; penjelasan (satu-dua kalimat); aksi utama (opsional); ilustrasi netral (opsional — bila dipakai, dekoratif, `alt=""`; **bukan** lambang resmi) |
| Aksesibilitas | Judul memakai heading sesuai hierarki; aksi memakai tombol/tautan biasa; ilustrasi dekoratif disembunyikan dari screen reader |
| Dipakai di | M-02, M-04, M-06 s.d. M-08, M-13, K-01, K-03, K-08, A-02, A-07, A-12, A-14, A-21, P-04 s.d. P-06 (tidak ada kegiatan/galeri/cabang terbit), dan semua daftar yang dapat kosong |

### B-28 — Loading State / Skeleton (`x-skeleton`)

| Aspek | Isi |
|---|---|
| Tujuan | Menunjukkan konten sedang dimuat tanpa halaman kosong atau spinner yang berkedip |
| Varian | `text` (baris teks); `card` (kerangka kartu); `table-rows` (kerangka baris tabel); `page` (kerangka halaman penuh — dipakai hemat) |
| State | loading; (selesai → digantikan konten nyata atau B-27/B-29) |
| Props/data | Jumlah baris/kartu kerangka (menyerupai konten yang akan tampil); label loading untuk screen reader |
| Aksesibilitas | Wadah skeleton memakai `aria-busy="true"` dan teks "Memuat…" yang dapat dibaca screen reader; skeleton memakai `aria-hidden="true"` untuk bentuk visualnya; jangan memakai animasi berkedip yang cepat (hormati `prefers-reduced-motion` — lihat §5) |
| Aturan | Skeleton dipakai untuk pemuatan konten (daftar, dashboard); spinner kecil dipakai untuk aksi tombol (B-12) dan upload (B-18/B-31). Jangan menampilkan skeleton lebih lama dari yang diperlukan — bila pemuatan gagal, ganti dengan B-29 |
| Dipakai di | M-01, A-01 (widget dashboard), semua halaman daftar (B-08), M-13, B-24 (panel notifikasi), M-10 (memuat soal) |

### B-29 — Error State (`x-error-state`)

| Aspek | Isi |
|---|---|
| Tujuan | Menangani kegagalan pemuatan/aksi dengan pesan yang jelas dan jalan keluar |
| Varian | `inline` (gagal memuat satu widget/section — section lain tetap tampil); `page` (gagal memuat seluruh halaman — dengan tombol "Muat ulang"); `form` (gagal submit — pesan di atas form + field terkait, lihat B-21) |
| State | error; (pulih → konten normal) |
| Props/data | Pesan error yang aman (Bahasa Indonesia, tanpa detail internal/stack trace); aksi pemulihan ("Muat ulang", "Coba lagi", "Kembali ke daftar"); kode rujukan internal (opsional, untuk laporan ke Admin — bukan detail teknis) |
| Aksesibilitas | `role="alert"` untuk error yang muncul setelah aksi; judul error memakai heading; tombol pemulihan dapat difokuskan; jangan menampilkan detail sistem (query, path file, token) kepada pengguna |
| Dipakai di | Semua halaman daftar/detail (gagal memuat data), M-10 (gagal memuat soal/autosave gagal — lihat K-03), A-27 (kesehatan sistem), S-03/S-04 (halaman error khusus — lihat §3.2) |

### B-30 — Accordion (`x-accordion`)

| Aspek | Isi |
|---|---|
| Tujuan | Menyembunyikan/menampilkan section detail yang panjang: syarat UKT, petunjuk pembayaran, detail kegiatan, FAQ |
| Varian | `default` (satu section terbuka dalam satu waktu — bila diinginkan); `multiple` (beberapa section dapat terbuka bersamaan) |
| State | terbuka/tertutup per section (`aria-expanded`) |
| Props/data | Daftar section (judul + isi); section yang terbuka secara default (bila ada — mis. petunjuk pembayaran pada M-09) |
| Aksesibilitas | Tombol header section memakai `aria-expanded` + `aria-controls`; panel memakai `role="region"` + `aria-labelledby`; konten panel yang tertutup disembunyikan (`hidden`) dan tidak dapat difokuskan; navigasi keyboard Tab normal (tidak wajib pola panah seperti tabs) |
| Dipakai di | M-09 (syarat, petunjuk pembayaran), M-05 (detail kegiatan), P-04 (detail kegiatan), A-15 (section form panjang), M-12 (section profil) |

### B-31 — Indikator Progres (`x-progress`)

| Aspek | Isi |
|---|---|
| Tujuan | Menunjukkan progres proses yang berjalan: upload file, ekspor laporan, submit ujian |
| Varian | `bar` (bilah progres dengan persen); `spinner-inline` (proses tanpa persen yang diketahui — mis. menunggu respons server) |
| State | berjalan (dengan nilai 0–100 bila diketahui); selesai; gagal (beralih ke B-21/B-29); dapat dibatalkan (tombol "Batalkan" bila proses dapat dibatalkan dengan aman) |
| Props/data | Label proses ("Mengunggah bukti pembayaran…"); nilai persen (bila diketahui); status (berjalan/selesai/gagal) |
| Aksesibilitas | `role="progressbar"` + `aria-valuenow`/`aria-valuemin`/`aria-valuemax` + `aria-label`; teks persen tersedia sebagai teks (bukan hanya visual); perubahan progres tidak diumumkan setiap persen (umumkan saat selesai/gagal) |
| Dipakai di | B-18 (upload file), A-22 (ekspor besar — F-15: ekspor besar memakai queue), M-10 (submit ujian — K-03) |

### B-32 — Tooltip (`x-tooltip`)

| Aspek | Isi |
|---|---|
| Tujuan | Penjelasan singkat tambahan untuk ikon atau istilah (mis. arti status, format NBDTS, arti Melati — teks jumlah, lihat K-01) |
| Varian | `default` (muncul saat hover/fokus) |
| State | tersembunyi/tampil |
| Props/data | Teks penjelasan singkat (satu kalimat); elemen pemicu |
| Aksesibilitas | Tooltip tampil juga saat fokus keyboard (bukan hanya hover); isi tooltip tersedia bagi screen reader (via `aria-describedby` pada pemicu atau teks yang selalu terlihat bila informasinya penting); **informasi penting tidak boleh hanya ada di tooltip** — bila penting, tampilkan sebagai teks biasa/hint; tooltip tidak berisi tautan atau tombol |
| Dipakai di | Hemat — hanya untuk penjelasan singkat: ikon status (B-23), format NBDTS (B-13), indikator Melati (K-01), singkatan klasifikasi |

---

## 3. Komponen KHUSUS (hanya satu modul/area)

Komponen di §3 hanya dipakai pada satu modul atau satu alur. Bila di kemudian
hari dibutuhkan di modul lain, komponen tersebut dipromosikan menjadi komponen
bersama (§2) lewat revisi dokumen ini — bukan dengan menduplikasi.
Total: **11 komponen khusus (K-01 s.d. K-11).**

### K-01 — Kartu Anggota / NBDTS + Indikator Melati PLACEHOLDER (`x-member-card`)

| Aspek | Isi |
|---|---|
| Tujuan | Menampilkan identitas anggota: nama, NBDTS, klasifikasi, cabang, pelatih, status akun, dan indikator Melati — sesuai D-005 s.d. D-008 |
| Varian | `dashboard` (ringkas, di M-01); `profile` (lengkap, di M-12/A-04); `roster-row` (ringkas, di K-03/A-02) |
| State | default; loading (skeleton); (status akun memakai B-23) |
| Props/data | Nama; NBDTS (`n.145` — tidak pernah dapat diubah, tampil readonly); klasifikasi; cabang aktif; pelatih/penanggung jawab; status akun (B-23); **indikator Melati: hanya teks jumlah** — mis. "Melati 2" untuk Siswa Dua, "Melati 1" untuk Kader Muda, "Tanpa Melati" untuk Kader Dasar — **tanpa lambang/gambar Melati** sampai referensi resmi diberikan (U-002). Untuk Pendekar: teks "Melati 1–5" sesuai klasifikasi, dengan penanda eksplisit "desain visual menunggu referensi resmi" bila diperlukan |
| Aksesibilitas | NBDTS dan klasifikasi sebagai teks biasa; indikator Melati sebagai teks (bukan gambar tanpa alt); bila indikator memakai bentuk visual placeholder netral (mis. lingkaran bernomor), bentuk tersebut memakai `aria-hidden="true"` dan jumlah Melati tetap tertulis sebagai teks |
| **Larangan** | Jangan menggambar lambang Melati, jangan mengarang warna/bentuk Melati Pendekar (U-002, D-008, D-014). Jangan memakai warna cokelat/merah sebagai "kode resmi" sebelum referensi diberikan — jumlah Melati disampaikan sebagai teks |
| Dipakai di | M-01 (dashboard anggota), M-12 (profil), A-02/A-04 (daftar/detail anggota), K-03 (roster cabang) |

### K-02 — Stepper / Wizard Pendaftaran UKT (`x-ukt-wizard`)

| Aspek | Isi |
|---|---|
| Tujuan | Memandu pendaftaran UKT langkah demi langkah (F-11): 1) Periksa syarat & detail event → 2) Daftar → 3) Pembayaran & unggah bukti → 4) Konfirmasi |
| Varian | `horizontal` (desktop/tablet); `vertical-compact` (mobile — langkah aktif + ringkasan, lihat `RESPONSIVE-MATRIX.md` §3.6) |
| State | Langkah: selesai / aktif / berikutnya (belum dapat diakses) / tidak dapat dilewati; langkah yang sudah selesai dapat dikunjungi kembali selama pendaftaran belum final; error pada langkah (tanda + pesan); loading saat menyimpan langkah |
| Props/data | Daftar langkah (label, nomor, status); langkah aktif; data tiap langkah (detail event, form pendaftaran, bukti pembayaran, ringkasan konfirmasi); status pendaftaran/pembayaran saat ini (B-23) |
| Aksesibilitas | Stepper memakai `<ol>` dengan `aria-current="step"` pada langkah aktif; langkah selesai memakai teks "Selesai" (bukan hanya centang visual); navigasi antar langkah memakai tombol "Sebelumnya"/"Lanjutkan" (B-12) — bukan hanya klik pada langkah; data yang sudah diisi tidak hilang saat kembali ke langkah sebelumnya; fokus dipindahkan ke judul langkah saat berpindah langkah; pesan error per langkah dikaitkan ke field terkait |
| Aturan alur | Pendaftaran ganda aktif dicegah backend (F-11); unggah bukti **tidak** mengubah status menjadi terverifikasi (hanya petugas `payment.verify` yang mengubah status — F-11 langkah 5–6); setiap langkah menyimpan progres (draft pendaftaran) agar pengguna dapat melanjutkan bila terputus |
| Dipakai di | M-09 (detail & pendaftaran UKT) — hanya modul UKT |

### K-03 — Timer Ujian Teori + Indikator Autosave (`x-exam-timer`)

| Aspek | Isi |
|---|---|
| Tujuan | Menampilkan sisa waktu ujian teori dan status penyimpanan otomatis jawaban (F-12) — komponen kritis ujian |
| Varian | `sticky-bar` (bilah menempel di atas halaman ujian — selalu terlihat saat scroll, lihat `RESPONSIVE-MATRIX.md` §3.8); `compact` (mobile — timer ringkas, tetap terlihat) |
| State | Timer: berjalan (sisa waktu normal); mendekati habis (peringatan — teks + ikon, bukan warna saja; ambang peringatan mengikuti konfigurasi sesi, bukan angka karangan); habis (submit otomatis); Autosave: "Menyimpan…", "Tersimpan (waktu)", "Gagal menyimpan — coba lagi" (dengan tombol simpan ulang manual) |
| Props/data | Sisa waktu (dari server — waktu tampil Asia/Jakarta; hitung mundur memakai waktu server sebagai acuan, bukan hanya jam perangkat); status autosave; tombol "Submit" (selalu terlihat, B-12); jumlah soal dijawab/belum dijawab |
| Aksesibilitas | Timer memakai `aria-live="off"` secara default (pengumuman setiap detik mengganggu screen reader) — umumkan hanya saat mendekati habis dan saat habis (`aria-live="assertive"` pada peringatan tersebut); status autosave memakai `aria-live="polite"`; tombol Submit selalu dapat dicapai keyboard (tidak terjebak di bilah sticky); saat waktu habis, submit otomatis diumumkan dengan jelas |
| Aturan | Submit berulang bersifat idempotent (tidak menggandakan hasil — F-12); autosave tahan terhadap reload/gangguan jaringan; jawaban tersimpan otomatis terpisah dari submit final; timer tidak boleh disembunyikan oleh konten lain pada breakpoint apa pun |
| Dipakai di | M-10 (ujian teori) — hanya modul ujian teori |

### K-04 — Panel Soal Ujian (`x-exam-question`)

| Aspek | Isi |
|---|---|
| Tujuan | Menampilkan satu soal ujian teori (pilihan tunggal atau esai) beserta navigasi antar soal (F-12; jenis soal mengikuti konfigurasi bank soal — U-007) |
| Varian | `multiple-choice` (pilihan tunggal — radio, B-17); `essay` (textarea, B-15, dengan penghitung karakter bila ada batas); `question-nav` (daftar nomor soal dengan status dijawab/belum/ditandai) |
| State | Soal: belum dijawab / dijawab / ditandai untuk ditinjau; jawaban tersimpan (autosave — K-03); loading soal (skeleton); error memuat soal (B-29 + tombol muat ulang) |
| Props/data | Teks soal; opsi jawaban (pilihan tunggal — urutan acak bila diaktifkan, dari snapshot soal attempt yang terkunci); jawaban peserta; nomor soal + total; kategori soal (Keislaman/Ketapaksucian — sesuai bank soal); status tiap soal pada navigasi |
| Aksesibilitas | Soal memakai heading/legenda yang jelas; opsi pilihan tunggal memakai grup radio native (`<fieldset>` + `<legend>` berisi teks soal); textarea esai memakai label; navigasi nomor soal memakai tombol dengan `aria-label="Soal 3, sudah dijawab"`; fokus dipindahkan ke soal saat berpindah nomor; soal tidak memakai gambar yang memuat teks soal (teks soal selalu teks HTML) |
| Aturan | Soal berasal dari snapshot attempt (versi soal terkunci — perubahan bank soal tidak memengaruhi ujian berjalan, F-12); hasil hanya tampil setelah dipublikasikan — komponen ini tidak menampilkan nilai |
| Dipakai di | M-10 (ujian teori) — hanya modul ujian teori |

### K-05 — Form Rubrik Penilaian Praktik (`x-practical-rubric`)

| Aspek | Isi |
|---|---|
| Tujuan | Penguji menginput nilai praktik per peserta memakai rubrik yang dapat dikonfigurasi (F-13; rubrik/skala menunggu U-008 — struktur konfigurasi, isi resmi menunggu) |
| Varian | `per-participant` (satu peserta, semua kategori rubrik); `per-category` (satu kategori, banyak peserta — bila alur membutuhkannya) |
| State | default; terisi sebagian (draft tersimpan); terkirim (tidak dapat diubah tanpa permission koreksi + alasan — F-14); error validasi (nilai di luar skala rubrik); loading |
| Props/data | Nama peserta + NBDTS; daftar kategori rubrik dari konfigurasi (nama kategori, skala, deskripsi — **tanpa angka/skala contoh sebagai nilai resmi**); nilai per kategori; catatan per kategori/peserta; bukti bila dibutuhkan (B-18); versi rubrik yang dipakai (terkunci per penilaian) |
| Aksesibilitas | Setiap kategori rubrik memakai `<fieldset>` + `<legend>`; input nilai memakai label yang menyebut kategori dan peserta; skala nilai ditulis sebagai teks (mis. rentang skala dari konfigurasi); error validasi dikaitkan ke field; nilai praktik disimpan terpisah dari nilai teori (F-13) |
| Aturan | Hanya penguji dengan permission `ukt.score.practical` yang dapat menginput; nilai dicatat beserta penguji, waktu, dan versi rubrik; koreksi setelah pengesahan memerlukan permission khusus + alasan dan jejak awal tetap ada |
| Dipakai di | PD-03 (penilaian — peran penguji), A-19 (monitor/review nilai praktik) — hanya modul UKT praktik |

### K-06 — Panel Verifikasi Bukti Pembayaran (`x-payment-proof-review`)

| Aspek | Isi |
|---|---|
| Tujuan | Petugas verifikasi memeriksa bukti pembayaran dan memutuskan terverifikasi/ditolak dengan alasan (F-11 langkah 6; permission `payment.verify`) |
| Varian | `review` (pratinjau bukti + data pembayaran + tombol keputusan) |
| State | default; pratinjau bukti dimuat/gagal dimuat (file privat — akses terotorisasi); keputusan: verifikasi / tolak (alasan wajib bila menolak — B-15); loading saat menyimpan keputusan; selesai (status berubah, B-23) |
| Props/data | Pratinjau bukti pembayaran (gambar/PDF — dari storage privat, bukan URL publik yang mudah ditebak); nominal; metode (transfer bank/e-wallet manual — tanpa rekening/nominal karangan, U-009/U-014); nama pengirim; tanggal pembayaran; referensi transaksi; status pembayaran saat ini; riwayat unggahan bukti (bila ada penolakan sebelumnya + alasan) |
| Aksesibilitas | Pratinjau file memakai `alt`/label yang menyebut jenis bukti; tombol keputusan memakai label jelas ("Verifikasi pembayaran", "Tolak dengan alasan"); alasan penolakan memakai textarea berlabel dan wajib diisi; setelah keputusan, fokus dipindahkan ke status hasil dan diumumkan (`role="status"`) |
| Aturan | Unggah bukti oleh anggota **tidak** mengubah status (hanya petugas yang mengubah — F-11); verifikasi + perubahan status pendaftaran terjadi dalam satu transaksi; penolakan dapat diikuti unggahan bukti baru oleh anggota (kembali ke menunggu verifikasi) selama periode memungkinkan |
| Dipakai di | A-16 (peserta & pembayaran) — hanya modul pembayaran UKT |

### K-07 — Item Antrean Review (`x-review-queue-item`)

| Aspek | Isi |
|---|---|
| Tujuan | Satu item dalam antrean review Admin: prestasi, sertifikat, atau jurnal — dengan ringkasan, bukti, dan keputusan (F-07, F-08, F-18) |
| Varian | `achievement` (prestasi); `certificate` (sertifikat); `journal` (jurnal) — perbedaan hanya pada field yang ditampilkan, bukan gaya dasar |
| State | default; diperluas (detail + bukti terlihat); keputusan: disetujui / perlu perbaikan / ditolak (alasan wajib untuk perbaikan/tolak); loading; selesai (status berubah) |
| Props/data | Pengaju (nama + NBDTS); judul/jenis; tanggal pengajuan; ringkasan field terstruktur; tautan bukti/file (privat, terotorisasi); status review saat ini (B-23); keputusan + alasan + reviewer + waktu (setelah diputuskan) |
| Aksesibilitas | Item memakai heading untuk judul; tombol perluas memakai `aria-expanded`; keputusan memakai tombol/radio berlabel jelas; alasan memakai textarea berlabel dan wajib bila perlu perbaikan/ditolak; pengirim tidak dapat menyetujui datanya sendiri — bila akun yang sama membuka itemnya sendiri, tombol keputusan tidak tampil dan dijelaskan alasannya |
| Dipakai di | A-12 (antrean prestasi), A-13 (sertifikat), K-08 s.d. K-10 (jurnal — sisi reviewer bila memakai antrean yang sama) — hanya modul review |

### K-08 — Grid Galeri (`x-gallery-grid`)

| Aspek | Isi |
|---|---|
| Tujuan | Menampilkan album foto/video publik dan item media (P-05; A-11 kelola galeri) |
| Varian | `album-grid` (kartu album); `media-grid` (grid foto/video dalam album); `lightbox` (pratinjau media diperbesar — bila dipakai, harus dapat ditutup keyboard/`Esc`) |
| State | default; loading (skeleton grid); empty (belum ada album/item terbit); error memuat media; item terpilih (lightbox terbuka) |
| Props/data | Album (judul, sampul, jumlah item, kegiatan terkait bila ada); item media (gambar/video, alt text, judul, tanggal); filter album/kegiatan (B-11) |
| Aksesibilitas | Setiap media memakai `alt` deskriptif (bukan nama file); video memakai kontrol native + teks alternatif/transkrip bila tersedia; grid memakai daftar (`<ul>`) dengan item tautan; lightbox memakai pola modal (B-19: focus trap, `Esc`, fokus kembali); navigasi keyboard antar item (panah) bila lightbox dipakai |
| Dipakai di | P-05 (galeri publik), A-11 (kelola galeri) — hanya modul galeri |

### K-09 — Grid Jadwal & Absensi (`x-schedule-attendance`)

| Aspek | Isi |
|---|---|
| Tujuan | Membuat sesi latihan dan mencatat absensi per sesi (K-04, K-05; F-17) |
| Varian | `schedule-list` (daftar sesi: tanggal, jam, tempat, pelatih); `attendance-grid` (daftar anggota sesi × status hadir) |
| State | Sesi: terjadwal / berlangsung / selesai / dibatalkan; Absensi per anggota: hadir / tidak hadir / izin / sakit (status mengikuti kebutuhan organisasi — label status mengikuti data yang disetujui, bukan karangan); belum dicatat / sudah dicatat; koreksi (revisi tercatat — duplikasi dikoreksi lewat revisi, bukan hapus diam-diam, F-17/K-05) |
| Props/data | Sesi (tanggal, jam, tempat, pelatih, cabang); daftar anggota roster (nama, NBDTS, klasifikasi); status kehadiran per anggota; pencatat + waktu pencatatan; catatan per anggota/sesi |
| Aksesibilitas | Absensi memakai tabel (B-08) dengan kontrol status per baris yang berlabel ("Kehadiran [Nama]: Hadir"); status kehadiran memakai radio/select berlabel, bukan hanya klik warna; rekap kehadiran memakai teks + angka (bukan hanya grafik) |
| Dipakai di | K-04 (jadwal & sesi), K-05 (absensi) — hanya modul cabang latihan |

### K-10 — Timeline Riwayat Tingkatan (`x-rank-timeline`)

| Aspek | Isi |
|---|---|
| Tujuan | Menampilkan riwayat perubahan tingkatan anggota secara kronologis (F-05c; `rank_histories`) |
| Varian | `default` (vertikal, kronologis terbaru di atas) |
| State | default; empty (belum ada perubahan tingkatan — tampilkan tingkatan awal/aktif saja) |
| Props/data | Setiap entri: tingkatan lama → tingkatan baru; event UKT terkait; tanggal efektif; pejabat pengesah (istilah generik sampai U-011 dijawab — jangan mengarang nama); alasan (bila ada); referensi approval |
| Aksesibilitas | Timeline memakai daftar (`<ol>`) dengan heading/tanggal per entri; perubahan tingkatan ditulis sebagai teks ("Siswa Dua → Siswa Tiga") bukan hanya panah visual |
| Aturan | Riwayat hanya berubah lewat pengesahan UKT final (D-013); koreksi setelah pengesahan menambah entri baru, tidak menghapus entri lama |
| Dipakai di | M-12 (riwayat keanggotaan), A-04 (detail anggota — riwayat tingkatan) — hanya modul keanggotaan |

### K-11 — Grafik Laporan (`x-report-chart`)

| Aspek | Isi |
|---|---|
| Tujuan | Visualisasi agregat laporan: distribusi anggota per klasifikasi/cabang, tren kegiatan/keanggotaan, rekap kehadiran dan UKT (F-15; A-21, K-07, PD-01) |
| Varian | `bar` (distribusi per kategori); `line` (tren per periode — hanya bila ada data deret waktu yang sah); `donut` (komposisi — dipakai hemat) |
| State | default; loading (skeleton); empty (tidak ada data pada filter yang dipilih); error (gagal memuat agregat) |
| Props/data | Data agregat dari query sumber yang sama dengan tabel laporan (total grafik cocok dengan total tabel — F-15); label sumbu/kategori; filter yang sedang aktif (tanggal/cabang/tingkatan/status/event/kategori) |
| Aksesibilitas | **Setiap grafik selalu disertai tabel data yang sama** (atau tautan ke tabel) — grafik bukan satu-satunya penyajian data; grafik memakai `role="img"` + `aria-label` yang merangkum temuan utama ("Jumlah anggota terbanyak: Siswa Satu, N anggota" — dengan N dari data, bukan karangan); warna grafik mengikuti token dan tidak menjadi satu-satunya pembeda kategori (label teks selalu ada) |
| Aturan | Grafik tidak menampilkan data yang tidak diizinkan permission pengguna; kolom sensitif tidak tampil pada grafik/ekspor tanpa permission `report.export.sensitive`; ekspor memakai filter yang sama dengan tampilan |
| Dipakai di | A-21 (laporan), K-07 (laporan cabang), PD-01 (laporan perkembangan) — hanya modul laporan |

---

## 4. Halaman yang tidak memakai komponen baru

Halaman sistem/pendukung memakai komponen bersama yang sudah ada (§2) dan
tidak memerlukan komponen khusus:

| Halaman | Komponen yang dipakai |
|---|---|
| S-01 Ganti Password | B-12, B-13 (password), B-21, B-22 |
| S-02 Reset Password (token) | B-13 (password), B-21, B-22 |
| S-03 Akses Ditolak (403) | B-29 (varian `page`) + tautan kembali ke dashboard |
| S-04 Tidak Ditemukan (404) | B-29 (varian `page`) + tautan kembali |
| S-05 Bantuan — Ajukan Tiket (rekomendasi) | B-13, B-14, B-15, B-12, B-21 — bila disetujui |
| S-06 Kebijakan Privasi | B-06 (wadah dokumen) — isi menunggu U-020 |
| P-10 Verifikasi Sertifikat (rekomendasi) | B-13 (input token), B-12, B-21, B-23 (status valid/dicabut/tidak ditemukan + metadata minimum) — bila disetujui (U-017) |

---

## 5. Catatan lintas komponen

### 5.1 `prefers-reduced-motion`

Semua animasi/transisi (skeleton, toast, modal, sidebar, countdown) menghormati
`prefers-reduced-motion: reduce`: animasi berkedip/bergerak dimatikan atau
dipersingkat. Timer ujian (K-03) tidak memakai animasi yang mengganggu —
perubahan angka timer adalah pembaruan teks, bukan animasi.

### 5.2 Bahasa dan format

- Semua teks UI Bahasa Indonesia; format tanggal/waktu tampil Asia/Jakarta;
  NBDTS selalu format `n.145`; uang memakai format Rupiah yang konsisten
  (nilai dari konfigurasi/event — bukan karangan).
- Pesan error tidak membocorkan informasi sensitif (mis. error login generik
  — F-01; error 403 generik; detail teknis hanya di log server).

### 5.3 Jejak ke halaman (ringkasan cakupan)

- **Publik (P-01 s.d. P-10):** B-01, B-02, B-06, B-08, B-09, B-10, B-11, B-12,
  B-13, B-18, B-21, B-27, B-28, B-29, B-30, K-08; P-10 memakai B-13/B-23.
- **Portal anggota bersama (M-01 s.d. M-13):** B-03, B-04, B-05, B-06, B-07,
  B-08, B-09, B-10, B-11, B-12 s.d. B-18, B-19, B-20, B-21, B-22, B-23, B-24,
  B-25, B-26, B-27, B-28, B-29, B-30, B-31, B-32; K-01, K-02, K-03, K-04, K-10.
- **Kader (K-01 s.d. K-10):** semua komponen portal bersama + K-07, K-09
  (dan B-08/B-11/B-14 untuk roster, jadwal, absensi, evaluasi, jurnal).
- **Pendekar (PD-01 s.d. PD-03):** semua komponen portal bersama + Kader +
  K-05, K-11.
- **Admin (A-01 s.d. A-27):** B-03, B-04, B-05 s.d. B-32 (terutama B-07, B-08,
  B-09, B-11, B-19, B-23, B-25); K-05, K-06, K-07, K-11.
- **Sistem (S-01 s.d. S-06):** lihat §4.

### 5.4 Yang sengaja tidak dibuat sebagai komponen

- **Logo resmi dan lambang Melati** — menunggu referensi pemilik proyek
  (U-001, U-002); placeholder netral saja (§1.5, K-01).
- **Warna resmi Tapak Suci** — menunggu referensi (U-001, D-014); token warna
  di `DESIGN-TOKENS.md` memakai placeholder netral sampai ada referensi.
- **Komponen chat/messaging, payment gateway, peta interaktif, dan verifikasi
  QR publik** — di luar rilis awal / menunggu keputusan (U-013, U-014, U-017);
  tidak dibuat di Tahap 03.

---

## 6. Ringkasan jumlah komponen

| Kelompok | Jumlah | ID |
|---|---|---|
| Bersama (lintas area) | 32 | B-01 s.d. B-32 |
| Khusus (satu modul/area) | 11 | K-01 s.d. K-11 |
| **Total** | **43** | — |

Semua 69 halaman/modul sitemap terwakili oleh kombinasi komponen di atas
(lihat §3.3 dan §4). Tidak ada halaman yang membutuhkan komponen di luar
inventaris ini tanpa revisi dokumen ini terlebih dahulu.
