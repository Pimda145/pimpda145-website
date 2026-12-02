# Design Tokens — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 03 — UI/UX, Design System, dan Wireframe (Bagian A)
Status dokumen: Draf — Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020)

Sumber kebenaran (urutan sesuai `AGENTS.md` §2):
1. `PROJECT_DECISIONS.md` (D-001 s.d. D-020 disetujui; U-001 s.d. U-020 belum diputuskan, kecuali U-003 yang kini D-020).
2. `DESIGN-BRIEF.md` (arah desain, prinsip P-1 s.d. P-8, inventarisasi aset, aturan placeholder netral).
3. `docs/product/PRODUCT-REQUIREMENTS.md` §7 (kebutuhan non-fungsional), `SITEMAP.md` (69 halaman/modul), `PERMISSION-MATRIX.md`.
4. `docs/architecture/SYSTEM-ARCHITECTURE.md` (Laravel monolith; Blade server-rendered sebagai default).
5. `.agents/skills/pimpda145-development/references/feature-spec.md` §4–§5.

> **Status token-token di dokumen ini:** semua nilai di bawah adalah **token sementara yang netral**. Tidak satu pun nilai warna, font, atau bentuk di sini yang mengklaim sebagai warna/font/lambang resmi Tapak Suci atau PIMPDA 145 (D-014, U-001, U-002). Bila aset resmi diterima, nilai token diganti sesuai prosedur di `DESIGN-BRIEF.md` §7 — struktur dan komponen tidak berubah.

> **Konvensi penamaan:** token memakai nama CSS custom property (`--nama-token`) agar dapat langsung dipakai di stylesheet. Nama token menggambarkan **peran** (mis. `--color-surface`, `--color-text-muted`), bukan nilai tampilannya (tidak ada token bernama `--color-light-gray-3` yang mengikat pada satu nilai). Nilai tercantum sebagai nilai awal sementara.

---

## 1. Aturan "satu sumber kebenaran token"

Aturan ini mengikat semua pekerjaan UI pada Tahap 03 dan seterusnya.

1. **Dokumen ini adalah satu-satunya sumber nilai token.** Nilai warna, ukuran tipografi, spacing, radius, shadow, grid, dan breakpoint hanya didefinisikan di sini. Komponen, halaman, dan wireframe **merujuk nama token**, bukan menulis nilai mentah.
2. **Komponen tidak memakai nilai mentah.** Di stylesheet, komponen memakai `var(--color-surface)`, `var(--space-4)`, `var(--radius-md)`, dan seterusnya. Nilai mentah (mis. `#FFFFFF`, `16px`, `8px`) hanya muncul di definisi token — tidak di aturan komponen. Satu-satunya pengecualian adalah nilai yang memang bukan token (mis. `transparent`, `none`) dan nilai yang dihitung dari token (`calc()`).
3. **Satu token, satu peran.** Bila dua elemen tampak sama tetapi perannya berbeda (mis. latar kartu vs latar halaman), keduanya memakai token yang berbeda. Bila suatu hari salah satunya perlu berubah, perubahan itu tidak merembet ke elemen lain tanpa sengaja.
4. **Perubahan token dicatat.** Setiap perubahan nilai token dicatat di §11 (riwayat perubahan) dengan tanggal, alasan, dan persetujuan. Perubahan token warna aksen atau font karena aset resmi masuk dicatat juga di `DESIGN-BRIEF.md` §7.3.
5. **Token baru memerlukan alasan.** Token baru hanya ditambahkan bila ada peran baru yang tidak dapat diwakili token yang ada. Bila suatu halaman "butuh" warna/ukuran baru, yang pertama diperiksa adalah apakah token yang ada sudah cukup — menambah token adalah pilihan terakhir, bukan pertama.
6. **Token status tidak mengikuti warna organisasi.** Token status (§9) berbasis makna (sukses/peringatan/error/info) dan tidak diganti mengikuti warna resmi organisasi saat aset resmi masuk — lihat `DESIGN-BRIEF.md` §7.2.
7. **Token Melati adalah placeholder.** Token Melati (§10) hanya menyimpan jumlah + label teks dan penanda netral; ia **bukan** representasi lambang resmi dan digantikan seluruhnya saat file resmi diterima.

---

## 2. Warna (color)

### 2.1 Prinsip palet sementara

- Palet sementara adalah **abu-abu netral** (skala abu-abu dari hampir putih sampai hampir hitam) ditambah **satu aksen netral sementara**.
- Aksen sementara dipilih netral (biru keabu-abuan yang tenang) **bukan** karena ia warna organisasi, melainkan karena ia cukup kontras, tenang, dan mudah dikenali sebagai "tindakan utama" tanpa mengklaim identitas apa pun. Ia **DITANDAI BUKAN WARNA RESMI** dan diganti dengan satu perubahan nilai token saat warna resmi diterima.
- Tidak ada warna lain di luar palet ini. Warna status (§9) adalah satu-satunya pengecualian — dan warnanya dipilih berdasarkan makna yang umum dipahami, bukan berdasarkan identitas organisasi.
- Semua pasangan teks/latar yang dipakai harus lolos rasio kontras minimum (§2.4).

### 2.2 Palet netral sementara

| Token | Nilai | Penggunaan |
|---|---|---|
| `--color-surface-page` | `#F5F5F4` | Latar halaman (area di luar kartu) |
| `--color-surface` | `#FFFFFF` | Latar kartu, panel, modal, dan permukaan utama |
| `--color-surface-muted` | `#EDEDEC` | Latar sekunder: placeholder logo, area kosong, baris tabel bergaris (zebra), latar badge netral |
| `--color-surface-hover` | `#E4E4E2` | Latar saat hover pada baris/menu yang dapat diklik |
| `--color-surface-active` | `#D9D9D7` | Latar saat item menu/baris dalam keadaan aktif/ditekan |
| `--color-border` | `#D4D4D2` | Garis pembatas utama (kartu, tabel, pembagi) |
| `--color-border-strong` | `#A8A8A4` | Garis pembatas yang perlu lebih tegas (input saat fokus, pemisah bagian) |
| `--color-text` | `#1C1C1A` | Teks utama |
| `--color-text-muted` | `#575753` | Teks sekunder (keterangan, metadata, placeholder teks) |
| `--color-text-disabled` | `#9C9C99` | Teks pada elemen yang dinonaktifkan |
| `--color-text-inverse` | `#FFFFFF` | Teks di atas latar aksen gelap / tombol utama |
| `--color-overlay` | `rgba(28, 28, 26, 0.5)` | Lapisan gelap di balik modal/drawer |

### 2.3 Aksen netral sementara — BUKAN warna resmi

| Token | Nilai | Penggunaan |
|---|---|---|
| `--color-accent` | `#33566B` | **Satu-satunya aksen sementara.** Tindakan utama (tombol primer), tautan, menu aktif, indikator fokus, elemen yang perlu menonjol. **BUKAN warna resmi Tapak Suci/PIMPDA 145.** Mudah diganti: ganti nilai token ini (dan turunannya) saat warna resmi diterima. |
| `--color-accent-hover` | `#26414F` | Keadaan hover tombol primer / tautan |
| `--color-accent-active` | `#1D323D` | Keadaan aktif/ditekan tombol primer |
| `--color-accent-surface` | `#E8EEF1` | Latar lembut untuk penanda aksen (badge info netral, sorotan, latar ikon aktif) |
| `--color-accent-text` | `#26414F` | Teks di atas `--color-accent-surface` (memenuhi kontras, lihat §2.4) |

> **Catatan penggantian:** saat warna resmi diterima, yang diganti adalah nilai kelima token `--color-accent*` di atas (dan hanya itu). Komponen tidak menyimpan warna aksen di tempat lain, sehingga satu perubahan nilai mengubah seluruh aplikasi. Prosedur lengkap ada di `DESIGN-BRIEF.md` §7.

### 2.4 Kontras minimum (mengikat)

| Pasangan | Rasio minimum | Keterangan |
|---|---|---|
| Teks utama (`--color-text`) di atas `--color-surface` / `--color-surface-page` | 4.5:1 | Teks ukuran normal |
| Teks sekunder (`--color-text-muted`) di atas `--color-surface` / `--color-surface-page` | 4.5:1 | Teks ukuran normal |
| Teks besar (≥ 18pt / ≥ 24px, atau ≥ 14pt tebal) | 3:1 | Judul dan teks besar |
| Teks di atas aksen (`--color-text-inverse` di atas `--color-accent`) | 4.5:1 | Tombol primer |
| Teks status di atas latar statusnya (§9) | 4.5:1 | Badge status |
| Elemen non-teks yang bermakna (ikon status, garis fokus, batas input) | 3:1 | Terhadap latar di sekitarnya |

Nilai-nilai di §2.2–§2.3 dipilih agar pasangan di atas lolos: `--color-text` (`#1C1C1A`) di atas `#FFFFFF` ≈ 16.7:1; `--color-text-muted` (`#575753`) di atas `#FFFFFF` ≈ 7.0:1; `--color-text-inverse` (`#FFFFFF`) di atas `--color-accent` (`#33566B`) ≈ 7.2:1; `--color-accent-text` (`#26414F`) di atas `--color-accent-surface` (`#E8EEF1`) ≈ 8.0:1. **Setiap perubahan nilai token warna wajib diuji ulang terhadap tabel ini sebelum disetujui** — termasuk warna resmi yang masuk kemudian (`DESIGN-BRIEF.md` §7.2).

### 2.5 Token merek (brand) — KOSONG sampai aset resmi diterima

| Token | Nilai | Penggunaan |
|---|---|---|
| `--color-brand-primary` | *(belum diisi)* | Warna primer resmi organisasi — **hanya diisi setelah U-001 dijawab** |
| `--color-brand-secondary` | *(belum diisi)* | Warna sekunder resmi organisasi — **hanya diisi setelah U-001 dijawab** |
| `--color-brand-accent` | *(belum diisi)* | Aksen resmi organisasi — **hanya diisi setelah U-001 dijawab** |

Token-token ini **sengaja dibiarkan kosong**. Komponen tidak boleh memakai token brand sampai nilainya diisi dari data resmi. Sampai saat itu, seluruh tampilan memakai palet netral §2.2 dan aksen sementara §2.3.

---

## 3. Tipografi (typography)

### 3.1 Font sementara — font stack sistem

Font sementara adalah **font stack sistem** — font yang sudah terpasang di perangkat pengguna. Tidak ada font web eksternal, tidak ada font berlisensi, dan tidak ada klaim bahwa font ini adalah font resmi organisasi (U-001).

| Token | Nilai | Penggunaan |
|---|---|---|
| `--font-family-sans` | `-apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif` | Seluruh UI: teks, judul, tombol, formulir, tabel |
| `--font-family-mono` | `ui-monospace, "SF Mono", "Cascadia Mono", Consolas, "Roboto Mono", monospace` | NBDTS, kode, nomor referensi, dan nilai yang harus dibaca karakter per karakter |

Aturan:
- Satu keluarga font untuk seluruh UI (`--font-family-sans`). Tidak ada font kedua untuk judul atau dekorasi pada arah sementara ini.
- Font mono hanya untuk nilai teknis yang rawan salah baca (NBDTS `n.145`, token/QR, nomor referensi transaksi) — bukan untuk teks biasa.
- Bila font resmi diterima, yang diganti adalah nilai `--font-family-sans` (dan mekanisme pemuatannya) — skala di §3.2 tidak berubah kecuali diputuskan lain (`DESIGN-BRIEF.md` §7.1).

### 3.2 Skala tipografi

Skala memakai rasio yang konsisten. `line-height` dinyatakan sebagai pengali ukuran font (bukan px) agar tetap proporsional bila ukuran berubah.

| Token | Ukuran / Bobot / Tinggi baris | Penggunaan |
|---|---|---|
| `--text-display` | 32px / 700 / 1.25 | Judul besar halaman publik (beranda) — jarang dipakai |
| `--text-h1` | 28px / 700 / 1.3 | Judul halaman (portal/Admin) |
| `--text-h2` | 22px / 700 / 1.35 | Judul bagian di dalam halaman |
| `--text-h3` | 18px / 600 / 1.4 | Sub-judul, judul kartu |
| `--text-body-lg` | 16px / 400 / 1.6 | Teks isi utama |
| `--text-body` | 15px / 400 / 1.6 | Teks isi standar (default) |
| `--text-body-sm` | 14px / 400 / 1.55 | Teks sekunder, keterangan tabel |
| `--text-caption` | 12px / 400 / 1.5 | Keterangan kecil, metadata, label bantu |
| `--text-button` | 15px / 600 / 1.4 | Label tombol |
| `--text-label` | 14px / 600 / 1.5 | Label formulir |

Bobot yang diizinkan: 400 (normal), 600 (semi-tebal), 700 (tebal). Tidak ada bobot lain. Huruf miring (italic) hanya untuk penekanan sesekali di dalam teks isi, bukan untuk judul atau label.

### 3.3 Aturan tipografi

- Panjang baris teks isi dibatasi agar nyaman dibaca: maksimum ±75 karakter per baris pada desktop (diatur lewat lebar konten, §6).
- Judul tidak memakai huruf kapital seluruhnya (ALL CAPS) sebagai gaya — penekanan memakai bobot dan ukuran.
- NBDTS dan nilai teknis memakai `--font-family-mono` dengan ukuran `--text-body` atau `--text-body-sm`, agar `1.145` tidak tertukar dengan `1,145` atau `I.145`.
- Bahasa: seluruh teks UI memakai Bahasa Indonesia (`DESIGN-BRIEF.md` P-7).

---

## 4. Spacing — skala 4/8pt

Semua jarak (margin, padding, gap) memakai kelipatan 4px. Nilai 4px adalah unit dasar; nilai yang paling sering dipakai adalah kelipatan 8px.

| Token | Nilai | Penggunaan |
|---|---|---|
| `--space-1` | 4px | Jarak sangat kecil (antara ikon dan label, antar badge) |
| `--space-2` | 8px | Jarak kecil (padding dalam badge, gap antar elemen sebaris) |
| `--space-3` | 12px | Padding tombol kecil, gap antar field yang berdekatan |
| `--space-4` | 16px | Padding kartu standar, gap antar bagian kecil, padding sel tabel |
| `--space-5` | 20px | Gap antar kartu dalam satu kelompok |
| `--space-6` | 24px | Padding konten halaman (ponsel), gap antar bagian |
| `--space-8` | 32px | Padding konten halaman (desktop), gap antar bagian besar |
| `--space-10` | 40px | Jarak antar kelompok besar di halaman publik |
| `--space-12` | 48px | Jarak bagian besar halaman publik |
| `--space-16` | 64px | Jarak antar bagian utama halaman publik |

Aturan:
- Jangan memakai nilai spacing di luar tabel ini (mis. 10px, 18px, 26px). Bila jarak yang dibutuhkan tidak ada di tabel, pakai token terdekat — jangan menambah token baru tanpa alasan (§1.5).
- Padding dalam kartu: `--space-4` (ponsel) sampai `--space-6` (desktop).
- Gap vertikal antar field formulir: `--space-4`; antar kelompok field: `--space-6`.

---

## 5. Radius dan shadow (elevasi)

### 5.1 Radius

| Token | Nilai | Penggunaan |
|---|---|---|
| `--radius-none` | 0 | Elemen yang memang bersudut tajam (jarang; mis. bilah pemisah) |
| `--radius-sm` | 4px | Badge, chip, tag, input kecil |
| `--radius-md` | 8px | Tombol, input, kartu, tabel |
| `--radius-lg` | 12px | Modal, panel besar, kartu sorotan |
| `--radius-full` | 999px | Avatar, lencana jumlah (notifikasi), tombol pil bila dipakai |

Aturan: satu komponen memakai satu radius di semua tempat. Kartu selalu `--radius-md`; modal selalu `--radius-lg`.

### 5.2 Shadow / elevasi

Shadow dipakai hemat — hanya untuk menandakan lapisan (kartu di atas halaman, modal di atas konten, menu dropdown). Tidak ada shadow dekoratif pada teks atau tombol datar.

| Token | Nilai | Penggunaan |
|---|---|---|
| `--shadow-none` | `none` | Elemen rata (default kebanyakan komponen) |
| `--shadow-sm` | `0 1px 2px rgba(28, 28, 26, 0.08)` | Kartu, panel, baris tabel yang diangkat |
| `--shadow-md` | `0 4px 12px rgba(28, 28, 26, 0.12)` | Dropdown, menu konteks, drawer sidebar |
| `--shadow-lg` | `0 12px 32px rgba(28, 28, 26, 0.18)` | Modal, dialog konfirmasi |

Aturan: elevasi mengikuti urutan lapisan — halaman (0) → kartu (`--shadow-sm`) → dropdown/drawer (`--shadow-md`) → modal (`--shadow-lg`). Elemen dengan elevasi lebih tinggi selalu menutupi elemen dengan elevasi lebih rendah.

---

## 6. Grid dan layout

### 6.1 Grid 12 kolom

| Token | Nilai | Penggunaan |
|---|---|---|
| `--grid-columns` | 12 | Jumlah kolom grid di semua breakpoint |
| `--grid-gutter` | 16px (ponsel) / 24px (tablet & desktop) | Jarak antar kolom |
| `--grid-margin` | 16px (ponsel) / 24px (tablet) / 32px (desktop) | Jarak tepi layar ke konten |
| `--content-max-width` | 1200px | Lebar maksimum konten portal/Admin |
| `--content-max-width-public` | 1140px | Lebar maksimum konten website publik |
| `--content-max-width-form` | 720px | Lebar maksimum formulir panjang (pendaftaran UKT, tambah anggota, evaluasi) agar mudah dibaca |

Aturan:
- Layout memakai grid 12 kolom. Kartu dashboard: 1 kolom (ponsel), 2 kolom (tablet), 3–4 kolom (desktop) — sesuai kebutuhan konten, bukan sekadar mengisi ruang.
- Formulir panjang dibatasi `--content-max-width-form` (720px) dan dibagi menjadi kelompok field yang jelas; formulir tidak pernah membentang selebar layar penuh di desktop.
- Tabel memakai lebar penuh area konten; di ponsel tabel berubah menjadi kartu/tumpukan (lihat `DESIGN-BRIEF.md` P-4).

### 6.2 Breakpoints (kanonik — ditetapkan Tahap 04, 2026-12-02)

> **Rekonsiliasi Tahap 03 → Tahap 04.** Versi Tahap 03 dokumen ini memakai
> empat token `min-width` (640/768/1024/1280), sedangkan
> `RESPONSIVE-MATRIX.md` §1 memakai empat band perilaku (Mobile <640,
> Tablet 640–1023, Desktop 1024–1439, Wide ≥1440). Kedua daftar itu kini
> diselaraskan menjadi **satu set kanonik** berikut. **Batas band** perilaku
> adalah 640 / 1024 / 1440. Token 768 dan 1280 **bukan** batas band — keduanya
> adalah **titik penyesuaian intra-band** (untuk penataan komponen di dalam
> satu band, mis. tabel berubah menjadi kartu di 768 dan kepadatan grid
> berubah di 1280), dan tidak boleh dipakai untuk mengubah band, hierarki,
> atau urutan aksi. Token baru `--breakpoint-2xl` (1440) adalah batas band
> Wide. Tidak ada breakpoint lain.

| Token | Nilai | Nama | Perangkat sasaran |
|---|---|---|---|
| `--breakpoint-sm` | 640px | Ponsel besar | Batas band: Mobile → Tablet |
| `--breakpoint-md` | 768px | Tablet (titik penyesuaian intra-band) | Tablet potret; ponsel besar lanskap — penataan komponen di dalam band Tablet |
| `--breakpoint-lg` | 1024px | Desktop kecil | Batas band: Tablet → Desktop |
| `--breakpoint-xl` | 1280px | Desktop (titik penyesuaian intra-band) | Desktop/laptop standar — kepadatan grid di dalam band Desktop |
| `--breakpoint-2xl` | 1440px | Lebar | Batas band: Desktop → Wide |

Aturan:
- Breakpoint adalah **batas minimum** (mobile-first): gaya dasar ditulis untuk ponsel, lalu ditambah penyesuaian pada tiap breakpoint ke atas (`min-width`).
- **Band perilaku** (kontrak di `RESPONSIVE-MATRIX.md` §1): Mobile `< 640`, Tablet `640–1023`, Desktop `1024–1439`, Wide `≥ 1440`. Perilaku per band berlaku konsisten di semua halaman; titik 768 dan 1280 hanya mengubah penataan komponen di dalam bandnya.
- Sidebar dashboard: drawer di bawah `--breakpoint-lg` (dibuka lewat hamburger, dapat ditutup); sidebar tetap di atas `--breakpoint-lg` (dapat diciutkan, D-015).
- Perubahan layout yang terjadi tepat di breakpoint harus tercatat di matriks breakpoint/responsivitas (dokumen Tahap 03 berikutnya) — bukan hanya di kode.
- Jangan menambah breakpoint baru tanpa alasan; lima token di atas (tiga batas band + dua titik penyesuaian intra-band) mencakup seluruh halaman (69 halaman/modul).

---

## 7. Ikon (icon rules)

### 7.1 Aturan umum

- Ikon memakai **gaya garis (outline) yang konsisten**: satu ketebalan garis di seluruh set, sudut membulat, tanpa isi (fill) kecuali untuk penanda yang memang memerlukan isi (mis. titik status).
- **Emoji tidak dipakai sebagai ikon** — emoji bukan pengganti ikon, tampilannya tidak konsisten antar perangkat, dan tidak dapat diberi label aksesibilitas yang andal (`DESIGN-BRIEF.md` §6.6).
- Ikon yang berdiri sendiri (tanpa label teks) hanya boleh dipakai untuk aksi yang sudah sangat umum (mis. tutup, cari, hamburger, notifikasi) **dan** selalu disertai label aksesibilitas (aria-label) serta tooltip/teks bantu bila memungkinkan. Ikon yang bermakna (peringatan, sukses, error) selalu disertai label teks yang terlihat.
- Set ikon yang dipakai harus satu set yang sama di seluruh aplikasi (nama set ditetapkan pada Tahap 04 bersama implementasi). Tidak ada pencampuran dua gaya ikon dalam satu halaman.

### 7.2 Ukuran dan stroke

| Token | Nilai | Penggunaan |
|---|---|---|
| `--icon-size-xs` | 14px | Ikon di dalam badge/label kecil |
| `--icon-size-sm` | 16px | Ikon di dalam tombol, menu sidebar, sel tabel |
| `--icon-size-md` | 20px | Ikon di header, kartu, judul bagian |
| `--icon-size-lg` | 24px | Ikon di halaman kosong (empty state), ikon sorotan |
| `--icon-size-xl` | 32px | Ikon besar halaman kosong/error (jarang) |
| `--icon-stroke` | 1.75px | Ketebalan garis ikon (satu nilai untuk semua ukuran) |
| `--icon-gap` | 8px (`--space-2`) | Jarak antara ikon dan label teks di sebelahnya |

Aturan:
- Ikon memakai warna teks di sekitarnya (`currentColor`) secara default; ikon status memakai warna token statusnya (§9); ikon aksen memakai `--color-accent`.
- Ikon tidak diberi warna merek/organisasi — tidak ada token warna ikon selain yang tercantum di atas sampai aset resmi diterima.
- Ikon dekoratif ditandai sebagai dekoratif (aria-hidden) agar tidak dibacakan oleh pembaca layar; ikon bermakna selalu punya label.

---

## 8. Target sentuh dan fokus

| Token | Nilai | Penggunaan |
|---|---|---|
| `--target-min` | 44px × 44px | Ukuran minimum target sentuh/tombol di ponsel (tombol, item menu, ikon yang dapat diketuk) |
| `--target-min-desktop` | 32px × 32px | Ukuran minimum target klik di desktop (tetap diusahakan ≥ 40px untuk tindakan utama) |
| `--focus-ring` | `0 0 0 3px rgba(51, 86, 107, 0.35)` | Cincin fokus keyboard — memakai aksen sementara; diganti bersama token aksen bila warna resmi masuk |
| `--focus-ring-offset` | 2px | Jarak cincin fokus dari elemen |

Aturan:
- Fokus keyboard **selalu terlihat** (cincin fokus di atas) — tidak pernah dihilangkan tanpa pengganti.
- Urutan tab mengikuti urutan visual/logis halaman; modal menjebak fokus di dalamnya sampai ditutup; drawer sidebar dapat ditutup dengan keyboard (Escape).

---

## 9. Token status — berbasis makna, bukan identitas organisasi

Token status menyampaikan **makna keadaan** (berhasil, perlu perhatian, gagal, informasi, netral). Warnanya dipilih berdasarkan konvensi makna yang umum dipahami, **bukan** berdasarkan warna organisasi — sehingga "disahkan" dan "ditolak" tetap dapat dibedakan apa pun warna resmi organisasi nantinya (`DESIGN-BRIEF.md` §7.2). Token status **tidak** diganti mengikuti warna resmi saat aset resmi masuk.

Setiap status selalu ditampilkan sebagai **badge berlabel teks** (prinsip P-5): warna adalah penguat, teks adalah penanda utama.

| Token | Nilai latar | Nilai teks | Penggunaan (contoh status) |
|---|---|---|---|
| `--status-success-bg` | `#E6F2E9` | `--status-success-text` `#1F5C2E` | Sukses / disetujui / terverifikasi / aktif / hasil diterbitkan |
| `--status-warning-bg` | `#FDF3D7` | `--status-warning-text` `#7A5A00` | Peringatan / menunggu verifikasi / perlu perbaikan / menunggu pembayaran |
| `--status-error-bg` | `#FBE7E5` | `--status-error-text` `#8F1D13` | Error / ditolak / gagal / ditangguhkan / terkunci |
| `--status-info-bg` | `#E8EEF1` | `--status-info-text` `#26414F` | Info / draft / terjadwal / baru |
| `--status-neutral-bg` | `#EDEDEC` | `--status-neutral-text` `#575753` | Netral / arsip / tidak berlaku / tanpa status |

Aturan:
- Satu keadaan hanya memakai satu token status. Pemetaan keadaan → token status didefinisikan per entitas di dokumen komponen/wireframe (Tahap 03 berikutnya) dan harus konsisten: mis. "Menunggu Verifikasi" selalu `--status-warning`, di semua modul (prestasi, sertifikat, pembayaran).
- Badge status memakai `--radius-sm`, padding `--space-1`/`--space-2`, dan teks `--text-caption` dengan bobot 600.
- Jangan membuat token status baru per modul. Bila suatu keadaan tidak cocok dengan lima token di atas, yang dipakai adalah `--status-neutral` — bukan warna baru.
- Rasio kontras teks status terhadap latarnya memenuhi §2.4 (semua pasangan di atas ≥ 4.5:1).

---

## 10. Token Melati — PLACEHOLDER (jumlah + label teks)

Token Melati adalah **placeholder sementara** sampai file lambang resmi diterima (U-001/U-002; D-008). Token ini **tidak** berisi bentuk, gambar, atau warna resmi lambang Melati.

### 10.1 Prinsip

- Melati direpresentasikan sebagai **data**: jumlah (0–5) + label teks ("Melati 1" … "Melati 5", atau "Tanpa Melati").
- Tidak ada gambar bunga, bintang, atau simbol apa pun yang digambar untuk menyerupai lambang Melati — baik sebagai ikon, ilustrasi, maupun dekorasi (`DESIGN-BRIEF.md` §6.4).
- Jumlah Melati per klasifikasi **sudah disepakati** dan tidak berubah (D-006, D-007, D-008). Yang menunggu hanyalah file/bentuk/warna visual resminya.

### 10.2 Tabel jumlah Melati per klasifikasi (data — bukan visual)

| Klasifikasi | Jumlah Melati | Label teks sementara |
|---|---|---|
| Admin | — (tidak memakai Melati) | "Admin" (tanpa label Melati) |
| Siswa Satu | 1 | "Melati 1" |
| Siswa Dua | 2 | "Melati 2" |
| Siswa Tiga | 3 | "Melati 3" |
| Siswa Empat | 4 | "Melati 4" |
| Kader Dasar | 0 | "Tanpa Melati" |
| Kader Muda | 1 | "Melati 1" |
| Kader Madya | 2 | "Melati 2" |
| Kader Kepala | 3 | "Melati 3" |
| Kader Utama | 4 | "Melati 4" |
| Pendekar Muda | 1 | "Melati 1" |
| Pendekar Madya | 2 | "Melati 2" |
| Pendekar Kepala | 3 | "Melati 3" |
| Pendekar Utama | 4 | "Melati 4" |
| Pendekar Besar | 5 | "Melati 5" |

### 10.3 Token placeholder Melati

| Token | Nilai | Penggunaan |
|---|---|---|
| `--melati-count` | (data: 0–5) | Jumlah Melati dari klasifikasi anggota; dipakai untuk menghitung label dan jumlah penanda |
| `--melati-label` | (teks: "Melati 1" … "Melati 5" / "Tanpa Melati") | Label teks yang selalu ditampilkan bersama jumlah |
| `--melati-surface` | `#EDEDEC` (`--color-surface-muted`) | Latar badge Melati sementara — netral |
| `--melati-text` | `#575753` (`--color-text-muted`) | Teks badge Melati sementara — netral |
| `--melati-marker` | `•` (teks, bukan gambar) | Penanda jumlah sementara bila diperlukan secara visual: jumlah titik teks sama dengan jumlah Melati (mis. "•••" untuk Melati 3), selalu disertai label teks |

### 10.4 Tentang warna "cokelat" (Siswa) dan "merah" (Kader)

Keputusan D-006 dan D-007 mencatat nama keluarga warna Melati — Siswa "cokelat", Kader "merah" — tetapi **tanpa nilai warna pasti (tidak ada HEX/RGB) dan tanpa file lambang**. Karena itu:

- Nama keluarga warna tersebut boleh disebut sebagai **teks** (mis. "Melati 2 (cokelat)") karena itu isi keputusan — tetapi **tanpa** nilai warna yang diklaim sebagai warna resmi.
- **Warna apa pun yang dipakai sementara untuk membedakan Melati Siswa/Kader di token ini BUKAN warna resmi final.** Tidak ada token warna Melati di dokumen ini: badge Melati memakai token netral §10.3 sampai file resmi diterima.
- Untuk Pendekar (D-008), warna/bentuk/desain resmi **seluruhnya** menunggu referensi — tidak ada warna sementara apa pun yang dipakai untuk Melati Pendekar selain token netral §10.3.

### 10.5 Saat file resmi diterima

Komponen penanda Melati (jumlah + label teks) diganti dengan komponen yang memakai file lambang resmi per tingkat; token `--melati-surface`, `--melati-text`, dan `--melati-marker` dicatat sebagai digantikan dan **dihapus dari pemakaian**. Data jumlah Melati (§10.2) tidak berubah. Prosedur lengkap ada di `DESIGN-BRIEF.md` §7.

---

## 11. Riwayat perubahan token

| Tanggal | Perubahan | Alasan | Disetujui oleh |
|---|---|---|---|
| 2026-12-02 | Dokumen dibuat (Bagian A Tahap 03) — seluruh token adalah nilai awal sementara yang netral | Inventarisasi aset resmi: semua aset BELUM DIBERIKAN (U-001/U-002) | (menunggu review pemilik proyek) |

---

## 12. Jejak ke sumber

- Arah desain & prinsip: `DESIGN-BRIEF.md` §3–§4, §6–§7.
- Inventarisasi aset & status BELUM DIBERIKAN: `DESIGN-BRIEF.md` §5; `PROJECT_DECISIONS.md` D-006 s.d. D-008, D-014, U-001, U-002.
- Klasifikasi & Melati: `PROJECT_DECISIONS.md` D-005 s.d. D-008; feature-spec §4.
- Halaman & shell dashboard: `SITEMAP.md` §3, §9; D-015; feature-spec §5.
- Kebutuhan non-fungsional (aksesibilitas, bahasa, zona waktu): `PRODUCT-REQUIREMENTS.md` §7.
- Prompt Tahap 03: `prompts/PHASE-03-UIUX.md` poin 3 (design tokens).
