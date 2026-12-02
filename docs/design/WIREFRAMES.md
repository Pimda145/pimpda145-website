# Wireframes — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 03 — UI/UX, Design System, dan Wireframe — **Bagian C: Wireframe**
Status dokumen: Menunggu Review pemilik proyek
Stack: PHP 8.2 + Laravel + MySQL (D-020) · Blade server-rendered (default arsitektur, SYSTEM-ARCHITECTURE.md §1)
Dokumen ini: `docs/design/WIREFRAMES.md` — **satu-satunya file yang ditulis pada tugas ini**

Sumber: `docs/product/SITEMAP.md` (69 halaman/modul), `docs/product/USER-FLOWS.md` (F-01 s.d. F-18, state §19), `docs/product/PERMISSION-MATRIX.md`, `docs/architecture/SYSTEM-ARCHITECTURE.md`, `PROJECT_DECISIONS.md` (D-001 s.d. D-020; U-001 s.d. U-020), `AGENTS.md`, `prompts/PHASE-03-UIUX.md` poin 5–7.
Dokumen pendamping Tahap 03 (bukan bagian tugas ini): `DESIGN-BRIEF.md`, `DESIGN-TOKENS.md`, `COMPONENT-INVENTORY.md`.

> **Sifat dokumen ini.** Ini adalah **wireframe spesifikasi teks** — susunan zona, urutan konten, elemen, aksi, dan state per halaman. Ini **bukan kode produksi, bukan desain visual final, dan tanpa gambar hasil AI**. Tidak ada gambar, logo, warna resmi, atau lambang yang digambar di sini. Semua aset resmi yang belum diberikan ditandai `[PLACEHOLDER]` dan tidak dikarang (lihat §15).
>
> **Tidak ada perubahan produk di sini.** Dokumen ini tidak mengubah sitemap, menu, route, permission, atau keputusan produk. Route di bawah adalah usulan teknis dari `SITEMAP.md`, bukan keputusan final. Angka kebijakan (biaya, bobot/ambang UKT, kuota, durasi soal) **tidak dicantumkan sebagai nilai** — wireframe hanya menunjukkan *tempat* nilai konfigurasi itu tampil, dengan label generik (mis. "Biaya: [nilai dari konfigurasi event]").

## Cara membaca

Setiap halaman memakai template yang sama:

| Field | Isi |
|---|---|
| **ID** | ID sitemap (`SITEMAP.md`), mis. P-01, M-06, A-16. |
| **Aktor** | Klasifikasi/aktor yang boleh memakai halaman, sesuai `PERMISSION-MATRIX.md`. |
| **Tujuan** | Satu kalimat: apa yang diselesaikan pengguna di halaman ini (jejak ke flow F-xx bila ada). |
| **Layout** | Zona per breakpoint: **Desktop / Tablet / Mobile** — header, sidebar, konten, aksi utama, footer — dan perbedaannya. |
| **Elemen & urutan** | Daftar elemen dalam urutan tampil (atas → bawah, kiri → kanan pada desktop). Urutan ini juga urutan baca/tab logis (lihat §13). |
| **Aksi** | Aksi utama (satu, paling menonjol) dan aksi sekunder. |
| **State** | State yang relevan pada halaman itu (rujukan ke katalog state §12; mis. kosong, loading, error, ditolak). |

Halaman sejenis dikelompokkan dalam **satu pola wireframe** (mis. "Pola Daftar + Filter", "Pola Form") agar tidak mengulang susunan yang identik — tetapi **setiap halaman tetap disebut namanya dan diberi baris/variasi khususnya sendiri** di dalam kelompok itu, sehingga cakupan 69 halaman dapat diverifikasi pada §16. Pola didefinisikan di §10; halaman yang memakai pola itu merujuk ke pola tersebut dan hanya mencantumkan perbedaan spesifiknya.

**Konvensi penamaan zona (dipakai konsisten di seluruh dokumen):**

- `Header Publik` / `Header Dashboard` / `Header Admin` — bilah atas.
- `Sidebar` — navigasi samping dashboard (dapat dibuka/tutup, D-015).
- `Konten` — area isi utama halaman.
- `Aksi Utama` — tombol/aksi primer halaman (satu per layar, kecuali dinyatakan lain).
- `Footer` — kaki halaman (publik) atau kaki konten dashboard (minimal).
- `[PLACEHOLDER]` — elemen yang menunggu aset/data resmi; bukan karangan.

## 1. Breakpoint & grid wireframe

Breakpoint ini adalah **konvensi wireframe** untuk menjelaskan perbedaan layout; token final (nilai piksel, spacing, tipografi) ditetapkan di `DESIGN-TOKENS.md` (Bagian B) dan tidak diduplikasi sebagai keputusan di sini.

| Breakpoint | Lebar | Ciri layout |
|---|---|---|
| **Mobile** | < 768 px | Satu kolom. Sidebar menjadi drawer (overlay) yang dibuka lewat tombol hamburger; header ringkas; tabel berubah menjadi kartu/tumpukan baris atau tabel dengan gulir horizontal yang diberi label; aksi utama menjadi tombol lebar penuh atau tombol mengambang yang tetap terlihat (hanya bila aman — tidak pada halaman ujian, lihat §13.6); footer menumpuk vertikal. |
| **Tablet** | 768–1023 px | Satu–dua kolom. Sidebar dapat diciutkan (ikon saja) atau menjadi drawer; konten dua kolom untuk kartu ringkasan; tabel tetap tabel dengan kolom yang diprioritaskan (kolom sekunder disembunyikan di balik detail). |
| **Desktop** | ≥ 1024 px | Layout penuh: sidebar tetap terlihat (dapat diciutkan), konten multi-kolom, tabel penuh, aksi utama di kanan atas area konten atau di akhir form. |

Aturan umum semua breakpoint:

1. **Satu kolom konten utama** pada form panjang (form tidak pernah dibuat dua kolom yang memecah urutan tab logis).
2. **Aksi utama selalu terlihat tanpa gulir berlebihan** pada halaman aksi tunggal (login, submit ujian, verifikasi pembayaran): tombol berada di akhir konten yang terlihat atau menempel di bawah konten pada mobile.
3. **Tidak ada konten yang hanya dapat dijangkau dengan hover.** Semua aksi dapat dijangkau dengan keyboard dan sentuhan.
4. **Judul halaman (`<h1>`) selalu satu per halaman**, tepat di bawah header/breadcrumb, dan menjadi target skip link.
5. Bahasa UI: Bahasa Indonesia (SYSTEM-ARCHITECTURE.md §10).

## 2. Shell bersama (tiga shell — semua halaman memakai salah satunya)

Wireframe halaman di bawah memakai salah satu dari tiga shell ini. Shell tidak diulang per halaman; halaman hanya mencantumkan isi `Konten`-nya dan perbedaan shell-nya.

### 2.1 Shell Publik (P-01 s.d. P-10, S-02, S-04, S-06)

| Zona | Desktop | Tablet | Mobile |
|---|---|---|---|
| Header Publik | Baris atas: kiri `[PLACEHOLDER] Logo PIMPDA 145` + nama organisasi (teks); tengah/kanan: navigasi Beranda · Profil · Sejarah · Kegiatan · Galeri · Cabang · Kontak; kanan: tombol `Masuk` (ke P-08). | Sama, navigasi menyempit; bila tidak muat, navigasi menjadi menu hamburger di kanan. | Header ringkas: logo + nama singkat + tombol hamburger (membuka menu navigasi vertikal) + tombol `Masuk`. Menu terbuka sebagai panel vertikal di bawah header. |
| Konten | Lebar konten terpusat, satu kolom (artikel/daftar) atau grid kartu untuk daftar. | Sama, grid kartu 2 kolom. | Satu kolom, kartu menumpuk. |
| Footer Publik | 3 kolom: (1) nama organisasi + alamat/kontak resmi `[PLACEHOLDER — menunggu data resmi]`; (2) tautan navigasi; (3) tautan Login, Verifikasi Sertifikat (bila aktif), Kebijakan Privasi. Baris bawah: teks hak cipta generik (tanpa tahun/nama yang dikarang). | 2 kolom, lalu menumpuk. | Satu kolom menumpuk; tautan tetap dapat diklik dengan target sentuh yang cukup. |
| Elemen tetap | Skip link `Lewati ke konten utama` (lihat §13). Breadcrumb hanya pada halaman detail (P-04 detail, P-05 album, P-06 detail). | Sama. | Sama. |
| State | Konten kosong (mis. belum ada kegiatan terbit) → pesan kosong + tautan kembali (lihat §12.7). Error muat → pesan error + tombol `Muat ulang` (§12.9). Konten draft/arsip **tidak pernah** tampil di shell ini. | Sama. | Sama. |

### 2.2 Shell Dashboard Anggota (M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03, S-01, S-05)

Dasbor memakai navigasi hamburger/sidebar yang dapat dibuka dan ditutup serta responsif (D-015).

| Zona | Desktop | Tablet | Mobile |
|---|---|---|---|
| Header Dashboard | Kiri: tombol hamburger (buka/tutup sidebar) + judul halaman saat ini. Kanan: ikon lonceng Notifikasi (dengan penanda jumlah belum dibaca) + menu akun (nama anggota, NBDTS, klasifikasi — menu tarik-turun: Profil Saya, Ganti Password, Keluar). | Sama; judul halaman dapat disingkat. | Sama; menu akun menjadi ikon/inisial; lonceng tetap terlihat. |
| Sidebar | Kolom kiri tetap terlihat, dapat diciutkan menjadi ikon saja (tombol hamburger). Isi: (1) `[PLACEHOLDER] Logo` kecil + nama singkat; (2) kartu identitas ringkas: nama, NBDTS, klasifikasi + Melati `[PLACEHOLDER — visual Melati menunggu referensi resmi U-002; tampil sebagai teks, mis. "Siswa Satu — Melati 1"]`; (3) menu navigasi sesuai permission efektif akun (lihat §3 dan §11); (4) tautan `Keluar` di bawah. Menu aktif ditandai secara visual dan dengan `aria-current`. | Sidebar menjadi panel yang dapat diciutkan (ikon saja) atau drawer overlay; tombol hamburger mengontrolnya. Kartu identitas ringkas tetap ada di atas menu saat drawer dibuka. | Sidebar **tersembunyi secara default**; tombol hamburger membuka drawer overlay dari kiri (dengan tombol tutup yang jelas, latar belakang halaman digelapkan, fokus dikunci di dalam drawer sampai ditutup — tanpa jebakan keyboard permanen, lihat §13). Menu yang sama seperti desktop, sesuai permission. |
| Konten | Area utama di kanan sidebar: breadcrumb (bila membantu) → `<h1>` judul halaman → konten halaman. | Sama; padding menyempit. | Satu kolom; breadcrumb disingkat (hanya induk terdekat + judul). |
| Footer Dashboard | Kaki konten minimal: satu baris teks (nama organisasi singkat + tautan Kebijakan Privasi). Bukan footer besar seperti publik. | Sama. | Sama. |
| Aksi Utama | Di kanan atas area konten (desktop/tablet) atau lebar penuh di bawah judul (mobile), kecuali halaman yang aksi utamanya berada di akhir form/ujian (lihat per halaman). | Sama. | Sama. |

### 2.3 Shell Admin (`/admin/*` — A-01 s.d. A-27)

Shell yang sama dengan Shell Dashboard Anggota, dengan perbedaan berikut:

| Zona | Perbedaan dari Shell Dashboard Anggota |
|---|---|
| Header Admin | Judul halaman diawali konteks Admin (mis. "Admin — Anggota"). Lonceng notifikasi Admin (antrean verifikasi, pembayaran menunggu) + menu akun Admin. |
| Sidebar Admin | Menu Admin (A-01 s.d. A-27) sesuai permission Admin; kartu identitas menampilkan nama + `Admin` (bukan klasifikasi anggota). **Akun Admin yang juga anggota tidak mencampur portal anggota ke dalam sidebar ini** — portal anggota diakses terpisah sesuai klasifikasinya (SITEMAP.md §9). |
| Konten | Sama; ditambah pola antrean/tabel Admin yang padat (filter + tabel + pagination) pada halaman daftar. |
| Keamanan tampil | Halaman Admin yang memerlukan permission khusus (audit log, backup, pengaturan izin) menampilkan penanda akses terbatas di header konten bila relevan; akses tetap diperiksa backend (§11). |

---

## 3. Dashboard per klasifikasi (M-01 / A-01) — 15 wireframe dashboard

**Komponen bersama semua dashboard anggota (M-01):** shell §2.2; kartu identitas (nama, NBDTS, klasifikasi + Melati sebagai teks); widget "Status saya" (status akun, status UKT terakhir, status pembayaran terakhir — masing-masing berupa label status + tautan ke halaman terkait); daftar "Kegiatan mendatang"; daftar "Materi terbaru"; daftar "Notifikasi terbaru" (3 item + tautan `Lihat semua`); dan tautan cepat ke halaman yang paling sering dipakai. **Yang berbeda per klasifikasi hanyalah widget/menu yang diizinkan** — susunan shell, header, sidebar, dan komponen bersama **sama** untuk semua (prinsip Tahap 03 poin 8: hindari perbedaan visual tidak beralasan).

**Aturan umum dashboard:**

- Desktop: konten 2 kolom — kolom utama (kiri, lebih lebar): kartu identitas + status UKT/pembayaran + kegiatan mendatang; kolom samping (kanan): materi terbaru + notifikasi terbaru.
- Tablet: 2 kolom kartu ringkasan di atas, lalu satu kolom ke bawah.
- Mobile: satu kolom, urutan: kartu identitas → status saya → aksi cepat → kegiatan mendatang → materi terbaru → notifikasi terbaru.
- Aksi utama dashboard: **tidak ada satu tombol primer global** — tiap widget punya tautan/aksi sendiri (mis. `Lihat UKT`, `Lihat materi`). Ini disengaja: dashboard adalah ringkasan, bukan form.
- State kosong: anggota baru tanpa prestasi/UKT/kegiatan melihat widget dengan pesan kosong + tautan ke halaman terkait (§12.7), bukan widget yang hilang tanpa penjelasan.
- Akun ditangguhkan/nonaktif/terkunci: dashboard **tidak** menampilkan ringkasan data — lihat §12.1 (halaman penolakan + arahan menghubungi Admin).

### 3.1 Admin — Dashboard Admin (A-01)

- **ID:** A-01 (`/admin`). **Aktor:** Admin. **Tujuan:** melihat statistik organisasi dan antrean kerja yang menunggu tindakan.
- **Layout:** Desktop — grid kartu statistik 4 kolom di atas (jumlah anggota per klasifikasi/status, jumlah cabang, kegiatan/UKT mendatang, pendaftaran/pembayaran menunggu); di bawahnya 2 kolom: kiri antrean (verifikasi prestasi, verifikasi sertifikat, verifikasi pembayaran, review UKT), kanan aktivitas terbaru. Tablet — kartu statistik 2 kolom; antrean dan aktivitas menumpuk. Mobile — satu kolom: statistik → antrean → aktivitas.
- **Elemen & urutan:** (1) `<h1>` "Dashboard Admin"; (2) kartu statistik (angka agregat saja, tanpa data pribadi — mis. "Anggota aktif: [jumlah]", "Pembayaran menunggu verifikasi: [jumlah]"); (3) antrean kerja — tiap antrean: nama antrean, jumlah menunggu, tautan `Lihat antrean`; (4) kegiatan/UKT mendatang (daftar ringkas: nama, tanggal); (5) aktivitas terbaru (daftar: waktu, aktor, tindakan — tanpa data sensitif).
- **Aksi utama:** — (tidak ada; tiap antrean punya tautan sendiri). **Aksi sekunder:** `Lihat laporan` (ke A-21), `Kelola anggota` (ke A-02).
- **State:** antrean kosong → "Tidak ada antrean menunggu" per antrean; data belum ada → kartu statistik menampilkan `0` dengan label yang jelas (bukan kosong); error muat → pesan error per widget + `Muat ulang` (§12.9).
- **Yang tidak ada di sini:** menu portal anggota (Siswa/Kader/Pendekar) — Admin yang juga anggota mengakses portal itu terpisah (§2.3).

### 3.2 Siswa Satu — Dashboard (M-01)

- **ID:** M-01. **Aktor:** Siswa Satu. **Tujuan:** melihat identitas, Melati 1 (teks), status UKT/pembayaran, prestasi, kegiatan, dan materi sesuai tingkatan.
- **Layout:** mengikuti pola umum §3 (2 kolom desktop, 1 kolom mobile).
- **Elemen & urutan:** (1) kartu identitas: nama, NBDTS, "Siswa Satu — Melati 1 [teks]", cabang, pelatih; (2) widget "Status saya": status UKT terakhir + status pembayaran terakhir (label + tautan); (3) aksi cepat: `Lihat UKT`, `Lihat materi`, `Tambah prestasi`; (4) ringkasan prestasi terkini (3 item terakhir + `Lihat semua`); (5) kegiatan mendatang; (6) materi terbaru sesuai audience Siswa Satu; (7) notifikasi terbaru.
- **Menu sidebar:** hanya menu §3 SITEMAP (M-01 s.d. M-13). **Tidak ada** menu Cabang Latihan, Jurnal, Data Pembinaan, atau menu Admin — menu itu tidak ditampilkan, dan akses langsung via URL tetap ditolak backend (§11).
- **Aksi:** utama — (tiap widget); sekunder — `Profil saya` (M-12).
- **State:** belum ada UKT → widget UKT menampilkan "Belum ada pendaftaran UKT" + tautan `Lihat event UKT`; belum ada prestasi → pesan kosong + `Tambah prestasi`.

### 3.3 Siswa Dua — Dashboard (M-01)

- Sama dengan §3.2, dengan perbedaan: kartu identitas "Siswa Dua — Melati 2 [teks]"; materi yang tampil adalah materi untuk audience Siswa Dua (dan materi umum); eligibility UKT yang tampil mengikuti tingkatan Siswa Dua (event yang syarat tingkatannya tidak terpenuhi **tidak** ditampilkan sebagai kesempatan mendaftar — atau ditampilkan sebagai terkunci dengan alasan, lihat §11.3). Menu, shell, dan komponen bersama **sama** dengan Siswa Satu.

### 3.4 Siswa Tiga — Dashboard (M-01)

- Sama dengan §3.2, dengan perbedaan: kartu identitas "Siswa Tiga — Melati 3 [teks]"; materi/eligibility UKT mengikuti tingkatan Siswa Tiga. Menu, shell, dan komponen bersama **sama**.

### 3.5 Siswa Empat — Dashboard (M-01)

- Sama dengan §3.2, dengan perbedaan: kartu identitas "Siswa Empat — Melati 4 [teks]"; materi/eligibility UKT mengikuti tingkatan Siswa Empat. Menu, shell, dan komponen bersama **sama**.

### 3.6 Kader Dasar — Dashboard (M-01 + menu Kader)

- **ID:** M-01. **Aktor:** Kader Dasar. **Tujuan:** sama dengan dashboard anggota, ditambah ringkasan cabang latihan dan jurnal.
- **Layout:** pola umum §3, ditambah satu widget: "Cabang saya" (daftar cabang yang menjadi tanggung jawabnya + jumlah anggota/sesi mendatang) di kolom utama, di bawah widget "Status saya".
- **Elemen & urutan:** kartu identitas ("Kader Dasar — tanpa Melati [teks]") → status saya → cabang saya → aksi cepat (`Kelola cabang`, `Tulis jurnal`, `Lihat UKT`) → prestasi terkini → kegiatan mendatang → materi terbaru → jurnal terbaru (draft/diajukan milik sendiri) → notifikasi terbaru.
- **Menu sidebar:** menu §3 (M-01 s.d. M-13) **+** menu Kader §4 (K-01 s.d. K-10). **Tidak ada** menu Data Pembinaan (PD-01/PD-02) atau menu Admin.
- **State:** belum mengelola cabang → widget "Cabang saya" menampilkan "Belum ada cabang yang Anda kelola" + tautan `Lihat daftar cabang`; belum ada jurnal → pesan kosong + `Tulis jurnal`.

### 3.7 Kader Muda — Dashboard (M-01 + menu Kader)

- Sama dengan §3.6, dengan perbedaan: kartu identitas "Kader Muda — Melati 1 [teks]"; materi/eligibility UKT mengikuti tingkatan Kader Muda. Menu, widget, dan komponen bersama **sama** dengan Kader Dasar.

### 3.8 Kader Madya — Dashboard (M-01 + menu Kader)

- Sama dengan §3.6, dengan perbedaan: kartu identitas "Kader Madya — Melati 2 [teks]"; materi/eligibility UKT mengikuti tingkatan Kader Madya. Menu, widget, dan komponen bersama **sama**.

### 3.9 Kader Kepala — Dashboard (M-01 + menu Kader)

- Sama dengan §3.6, dengan perbedaan: kartu identitas "Kader Kepala — Melati 3 [teks]"; materi/eligibility UKT mengikuti tingkatan Kader Kepala. Menu, widget, dan komponen bersama **sama**.

### 3.10 Kader Utama — Dashboard (M-01 + menu Kader)

- Sama dengan §3.6, dengan perbedaan: kartu identitas "Kader Utama — Melati 4 [teks]"; materi/eligibility UKT mengikuti tingkatan Kader Utama. Menu, widget, dan komponen bersama **sama**.

### 3.11 Pendekar Muda — Dashboard (M-01 + menu Kader + menu Pendekar)

- **ID:** M-01. **Aktor:** Pendekar Muda. **Tujuan:** sama dengan dashboard Kader, ditambah ringkasan pembinaan.
- **Layout:** pola umum §3 + widget "Cabang saya" (§3.6) + satu widget tambahan: "Pembinaan" (ringkasan laporan perkembangan cabang/anggota sesuai akses + evaluasi yang menunggu tinjauan) di kolom samping, di bawah notifikasi.
- **Elemen & urutan:** kartu identitas ("Pendekar Muda — Melati 1 [teks; visual Melati Pendekar menunggu referensi resmi U-002]") → status saya → cabang saya → pembinaan (ringkas) → aksi cepat (`Lihat data pembinaan`, `Kelola cabang`, `Tinjau evaluasi`) → prestasi → kegiatan → materi → jurnal → notifikasi.
- **Menu sidebar:** menu §3 **+** menu Kader §4 **+** menu Pendekar §5 (PD-01, PD-02; PD-03 hanya bila memegang permission teknis peran UKT — lihat §11). **Tidak ada** menu Admin.
- **State:** tidak ada evaluasi menunggu tinjauan → widget pembinaan menampilkan "Tidak ada evaluasi menunggu tinjauan".

### 3.12 Pendekar Madya — Dashboard (M-01 + menu Kader + menu Pendekar)

- Sama dengan §3.11, dengan perbedaan: kartu identitas "Pendekar Madya — Melati 2 [teks]". Menu, widget, dan komponen bersama **sama**.

### 3.13 Pendekar Kepala — Dashboard (M-01 + menu Kader + menu Pendekar)

- Sama dengan §3.11, dengan perbedaan: kartu identitas "Pendekar Kepala — Melati 3 [teks]". Menu, widget, dan komponen bersama **sama**.

### 3.14 Pendekar Utama — Dashboard (M-01 + menu Kader + menu Pendekar)

- Sama dengan §3.11, dengan perbedaan: kartu identitas "Pendekar Utama — Melati 4 [teks]". Menu, widget, dan komponen bersama **sama**.

### 3.15 Pendekar Besar — Dashboard (M-01 + menu Kader + menu Pendekar)

- Sama dengan §3.11, dengan perbedaan: kartu identitas "Pendekar Besar — Melati 5 [teks]". Menu, widget, dan komponen bersama **sama**.

**Ringkasan perbedaan dashboard (matriks):**

| Dashboard | Menu | Widget khusus |
|---|---|---|
| Admin (A-01) | Admin (A-01 s.d. A-27) | Statistik organisasi + antrean kerja + aktivitas terbaru |
| Siswa 1–4 (M-01) | M-01 s.d. M-13 | — (komponen bersama saja) |
| Kader Dasar–Utama (M-01) | M-01 s.d. M-13 + K-01 s.d. K-10 | + "Cabang saya" + "Jurnal terbaru" |
| Pendekar Muda–Besar (M-01) | M-01 s.d. M-13 + K-01 s.d. K-10 + PD-01 s.d. PD-03* | + "Cabang saya" + "Jurnal terbaru" + "Pembinaan" |

\* PD-03 tampil hanya bila akun memegang permission teknis peran UKT yang relevan (PERMISSION-MATRIX.md §3.8, catatan 14).

---

## 4. Area Publik — P-01 s.d. P-10 (shell §2.1)

### P-01 — Beranda (`/`)

- **Aktor:** Pengunjung (tanpa login). **Tujuan:** gambaran organisasi, pengumuman terbaru, kegiatan mendatang, statistik agregat, dan jalan masuk ke halaman lain/login. **Flow:** — (pintu masuk; F-09 untuk kegiatan).
- **Layout:** Desktop — hero di atas (judul organisasi + teks pengantar singkat + tombol `Lihat Profil` dan `Masuk`), lalu deretan seksi: pengumuman terbaru (3 kartu), kegiatan mendatang (3 kartu), statistik agregat (jumlah cabang/anggota — angka agregat saja, tanpa data pribadi), tautan ke galeri/cabang. Tablet — hero sama, kartu 2 kolom. Mobile — satu kolom, hero ringkas, tombol lebar penuh.
- **Elemen & urutan:** (1) hero: `[PLACEHOLDER] Logo/gambar hero netral` + nama organisasi + pengantar singkat + tombol `Lihat Profil` / `Masuk`; (2) pengumuman terbaru; (3) kegiatan mendatang; (4) statistik agregat; (5) tautan cepat (Profil, Kegiatan, Galeri, Cabang, Kontak).
- **Aksi utama:** `Masuk` (ke P-08). **Aksi sekunder:** `Lihat Profil`, `Lihat Kegiatan`.
- **State:** belum ada pengumuman/kegiatan → seksi menampilkan pesan kosong ("Belum ada pengumuman/kegiatan mendatang") dan seksi tidak menampilkan kartu kosong; error muat → pesan error + `Muat ulang`. Konten draft tidak tampil.

### P-02 — Profil Organisasi (`/profil`)

- **Aktor:** Pengunjung. **Tujuan:** profil, visi/misi, struktur organisasi dari data yang disetujui.
- **Layout:** satu kolom artikel pada semua breakpoint (lebar baca terpusat); struktur organisasi sebagai daftar teks/daftar bertingkat — **tanpa nama pejabat yang dikarang** (U-011); bila struktur belum diberikan, tampilkan `[PLACEHOLDER — struktur organisasi menunggu data resmi]`.
- **Elemen & urutan:** (1) `<h1>` "Profil Organisasi"; (2) teks profil; (3) visi; (4) misi (daftar); (5) struktur organisasi (daftar teks); (6) tautan ke Sejarah, Kegiatan, Kontak.
- **Aksi utama:** — (halaman baca). **Aksi sekunder:** tautan ke P-03, P-04, P-07.
- **State:** data belum diberikan → seksi yang bersangkutan menampilkan placeholder netral, bukan karangan (§15).

### P-03 — Sejarah (`/sejarah`)

- **Aktor:** Pengunjung. **Tujuan:** sejarah organisasi dari data resmi yang diberikan.
- **Layout:** satu kolom artikel (semua breakpoint), seperti P-02.
- **Elemen & urutan:** (1) `<h1>` "Sejarah"; (2) teks sejarah (hanya dari data resmi); (3) tautan kembali ke Profil.
- **Aksi:** — (halaman baca). **State:** isi menunggu data resmi → tampilkan `[PLACEHOLDER — sejarah menunggu data resmi dari pemilik proyek; jangan mengarang sejarah]` sebagai isi halaman, bukan teks karangan.

### P-04 — Kegiatan, daftar + detail (`/kegiatan`, `/kegiatan/{id}`)

- **Aktor:** Pengunjung. **Tujuan:** daftar kegiatan publik + detail kegiatan (F-09).
- **Layout:** Daftar — Desktop: filter di atas, grid kartu 3 kolom; Tablet: 2 kolom; Mobile: 1 kolom. Detail — satu kolom artikel + panel info di samping (desktop), menumpuk di bawah konten (tablet/mobile).
- **Elemen & urutan (daftar):** (1) `<h1>` "Kegiatan"; (2) filter tanggal/status; (3) kartu kegiatan: poster `[PLACEHOLDER bila belum ada gambar]`, judul, tanggal/jam, tempat, status (mendatang/berlangsung/selesai); (4) pagination. **(detail):** (1) breadcrumb `Kegiatan / [judul]`; (2) `<h1>` judul; (3) poster; (4) deskripsi; (5) panel info: penyelenggara, tanggal/jam, tempat, target peserta, syarat, kontak; (6) tombol kembali ke daftar.
- **Aksi utama (daftar):** — (pilih kartu untuk melihat detail). **Aksi sekunder:** filter, pagination. **Detail:** `Kembali ke daftar kegiatan`.
- **State:** tidak ada kegiatan terbit → pesan kosong; kegiatan arsip/draft tidak tampil; filter tanpa hasil → pesan "Tidak ada kegiatan yang cocok dengan filter" + tombol `Hapus filter`.

### P-05 — Galeri (`/galeri`)

- **Aktor:** Pengunjung. **Tujuan:** album foto/video yang disetujui publik, ditautkan ke kegiatan bila sesuai.
- **Layout:** Daftar album — grid kartu 3 kolom (desktop), 2 (tablet), 1 (mobile). Detail album — grid media 3/2/1 kolom; tiap item media memakai `alt text` yang bermakna.
- **Elemen & urutan:** (1) `<h1>` "Galeri"; (2) filter album/kegiatan; (3) kartu album (sampul, judul, jumlah item, tanggal); (4) pada detail album: judul album, deskripsi singkat, grid item media, tautan kegiatan terkait bila ada.
- **Aksi:** pilih album/item; `Kembali ke galeri`. **State:** belum ada album → pesan kosong; item tanpa alt text tidak diterbitkan (aturan konten — dicatat sebagai validasi Admin di A-11, bukan diisi di sini).

### P-06 — Direktori Cabang, publik (`/cabang`)

- **Aktor:** Pengunjung. **Tujuan:** daftar cabang dengan profil publik yang disetujui tampil publik.
- **Layout:** Daftar — filter + kartu cabang (desktop 3 kolom, tablet 2, mobile 1). Detail — satu kolom + panel info.
- **Elemen & urutan (daftar):** (1) `<h1>` "Cabang Latihan"; (2) pencarian/filter wilayah; (3) kartu cabang: nama, alamat singkat, jadwal latihan, tautan detail. **(detail):** nama cabang, alamat, jadwal, kontak **hanya bila disetujui sebagai informasi publik** (bila tidak disetujui, field kontak tidak ditampilkan sama sekali — bukan ditampilkan kosong).
- **Aksi:** pencarian/filter; `Lihat detail`. **State:** tidak ada cabang publik → pesan kosong; cabang nonaktif/arsip atau tidak disetujui publik tidak tampil.

### P-07 — Kontak (`/kontak`)

- **Aktor:** Pengunjung. **Tujuan:** informasi kontak organisasi resmi.
- **Layout:** satu kolom (semua breakpoint): blok kontak + tautan terkait.
- **Elemen & urutan:** (1) `<h1>` "Kontak"; (2) blok kontak resmi (alamat, telepon, email — hanya data resmi yang diberikan); (3) tautan ke Beranda/Profil.
- **Aksi:** — (halaman baca). **State:** isi menunggu data resmi → `[PLACEHOLDER — kontak resmi menunggu data dari pemilik proyek]`, bukan kontak karangan.

### P-08 — Login (`/login`)

- **Aktor:** Pengunjung (semua akun). **Tujuan:** login dengan NBDTS + password (F-01).
- **Layout:** semua breakpoint — kartu form terpusat, lebar sempit, satu kolom; header/footer publik minimal (tanpa navigasi penuh yang mengalihkan perhatian — navigasi tetap tersedia lewat logo/tautan Beranda).
- **Elemen & urutan:** (1) `[PLACEHOLDER] Logo` kecil; (2) `<h1>` "Masuk"; (3) field `NBDTS` (label jelas, contoh format `n.145` sebagai placeholder teks, mis. `1.145`); (4) field `Password` (dengan tombol tampil/sembunyikan password); (5) pesan error (bila ada) di atas form; (6) tombol `Masuk`; (7) tautan `Lupa password?` (ke P-09); (8) tautan `Kembali ke Beranda`.
- **Aksi utama:** `Masuk`. **Aksi sekunder:** `Lupa password?`.
- **State:** kredensial salah → pesan **generik** ("NBDTS atau password salah") — tidak membocorkan apakah NBDTS terdaftar (F-01); akun ditangguhkan/nonaktif/terkunci → pesan penolakan + arahan menghubungi Admin; password sementara → setelah login berhasil, sistem memaksa ganti password (S-01, F-02) sebelum dapat memakai portal; loading saat submit → tombol dinonaktifkan + indikator "Memeriksa…"; sesi kedaluwarsa → redirect ke halaman ini dengan pesan "Sesi Anda telah berakhir, silakan masuk kembali". Aksesibilitas: lihat §13.5.

### P-09 — Lupa Password (`/lupa-password`)

- **Aktor:** Pengunjung. **Tujuan:** minta tautan reset (F-03a).
- **Layout:** kartu form terpusat seperti P-08, satu kolom semua breakpoint.
- **Elemen & urutan:** (1) `<h1>` "Lupa Password"; (2) penjelasan singkat (tautan reset dikirim ke kontak pemulihan terverifikasi); (3) field `NBDTS / kontak pemulihan`; (4) tombol `Kirim tautan reset`; (5) tautan `Kembali ke Masuk`.
- **Aksi utama:** `Kirim tautan reset`. **State:** setelah submit — pesan konfirmasi yang **sama** terlepas dari apakah kontak terverifikasi ("Bila kontak terverifikasi, tautan reset telah dikirim") — tidak membocorkan keberadaan akun; kontak belum terverifikasi → arahan menghubungi Admin (tanpa menyebut data akun). Mekanisme kanal eksternal menunggu U-013.

### P-10 — Verifikasi Sertifikat (`/verifikasi-sertifikat`) — rekomendasi, bukan rilis awal

- **Aktor:** Pengunjung. **Tujuan:** cek keaslian sertifikat via token/QR — hanya metadata minimum (U-017).
- **Layout:** kartu form terpusat seperti P-08/P-09 + area hasil di bawahnya, satu kolom semua breakpoint.
- **Elemen & urutan:** (1) `<h1>` "Verifikasi Sertifikat"; (2) field `Token / kode sertifikat` (atau pemindai QR bila tersedia — tidak diasumsikan); (3) tombol `Verifikasi`; (4) area hasil: status (valid/dicabut/tidak ditemukan) + metadata minimum saja (jenis, nama pemegang, tanggal terbit — tanpa data pribadi lain).
- **Aksi utama:** `Verifikasi`. **State:** tidak ditemukan → "Sertifikat tidak ditemukan" (tanpa membocorkan data lain); dicabut → status dicabut + tanggal pencabutan bila ada; **status dokumen: rekomendasi — halaman ini tidak aktif pada rilis awal sampai U-017 diputuskan.**

## 5. Portal Anggota — menu bersama, M-02 s.d. M-13 (shell §2.2)

M-01 (Dashboard) sudah diuraikan per klasifikasi di §3 dan tidak diulang di sini.

### M-02 — Materi, Daftar (`/materi`) — Pola Daftar + Filter

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** daftar materi sesuai tingkatan/audience.
- **Layout:** Desktop — filter di atas (pencarian + kategori), daftar kartu/tabel 2 kolom; Tablet — sama, 1–2 kolom; Mobile — filter menciut (tombol filter membuka panel), daftar 1 kolom.
- **Elemen & urutan:** (1) `<h1>` "Materi"; (2) pencarian + filter kategori; (3) daftar materi: judul, kategori, tanggal publikasi, penanda wajib/opsional bila dipakai; (4) pagination.
- **Aksi utama:** pilih materi (ke M-03). **Aksi sekunder:** pencarian/filter.
- **State:** materi hanya yang `terbit` dan sesuai audience yang tampil; tidak ada materi → pesan kosong; pencarian tanpa hasil → pesan + `Hapus filter`.

### M-03 — Materi, Detail (`/materi/{id}`) — Pola Detail + Lampiran

- **Aktor:** Siswa/Kader/Pendekar (sesuai audience). **Tujuan:** membaca materi + mengunduh lampiran terotorisasi.
- **Layout:** satu kolom artikel (semua breakpoint); panel lampiran di bawah konten (mobile) atau samping (desktop).
- **Elemen & urutan:** (1) breadcrumb `Materi / [judul]`; (2) `<h1>` judul; (3) metadata (kategori, tanggal publikasi, penanda wajib/opsional); (4) isi materi; (5) lampiran: daftar file (nama, jenis, ukuran) + tombol unduh per file; (6) `Kembali ke daftar materi`.
- **Aksi utama:** `Unduh lampiran` (per file). **Aksi sekunder:** kembali ke daftar.
- **State:** lampiran privat hanya lewat endpoint terotorisasi; materi di luar audience → halaman akses ditolak (§11.2), bukan isi materi; file tidak tersedia → pesan error per lampiran.

### M-04 — Info Kegiatan, Daftar (`/kegiatan-saya`) — Pola Daftar + Filter

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** kegiatan yang relevan (mendatang/berlangsung/selesai) + status pendaftaran.
- **Layout:** seperti M-02 (filter status di atas; kartu kegiatan dengan penanda status pendaftaran).
- **Elemen & urutan:** (1) `<h1>` "Kegiatan Saya"; (2) filter status (mendatang/berlangsung/selesai) + pencarian; (3) kartu: judul, tanggal/jam, tempat, status pendaftaran (bila diaktifkan: terdaftar/menunggu/dibatalkan — bila pendaftaran tidak diaktifkan, tidak ada penanda pendaftaran); (4) pagination.
- **Aksi:** pilih kegiatan (ke M-05). **State:** belum ada kegiatan → pesan kosong; pendaftaran di luar periode/kuota penuh → ditolak pada detail (M-05), bukan disembunyikan tanpa alasan.

### M-05 — Info Kegiatan, Detail & Pendaftaran (`/kegiatan-saya/{id}`) — Pola Detail + Form

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** detail kegiatan; pendaftaran online bila opsi per kegiatan diaktifkan (U-018); pembatalan bila diizinkan.
- **Layout:** satu kolom + panel info (desktop: konten kiri, panel info kanan; mobile: menumpuk — info dulu, lalu form pendaftaran).
- **Elemen & urutan:** (1) breadcrumb; (2) `<h1>` judul; (3) deskripsi + poster; (4) panel info (tanggal/jam, tempat, penyelenggara, syarat, kontak, kuota bila aktif, periode pendaftaran); (5) status pendaftaran saya (bila sudah mendaftar); (6) form pendaftaran (bila pendaftaran diaktifkan dan periode buka) **atau** pesan status pendaftaran tidak aktif dengan alasan; (7) `Kembali ke daftar`.
- **Aksi utama:** `Daftar` (bila pendaftaran aktif). **Aksi sekunder:** `Batalkan pendaftaran` (bila diizinkan dan sudah terdaftar), `Kembali`.
- **State:** pendaftaran tidak diaktifkan → tidak ada tombol daftar (dengan penjelasan singkat, bukan tombol mati tanpa alasan); kuota penuh / di luar periode → tombol daftar dinonaktifkan dengan alasan yang terlihat (§11.3); kegiatan arsip → tidak menerima pendaftaran; sukses mendaftar → pesan sukses + status pendaftaran terbaru.

### M-06 — Prestasi Diri, Prestasi (`/prestasi`) — Pola Daftar + Form (tambah/edit)

- **Aktor:** Siswa/Kader/Pendekar (data sendiri). **Tujuan:** daftar, tambah, dan edit prestasi sendiri (F-07; D-018).
- **Layout:** Daftar — filter + tabel/kartu (desktop tabel; mobile kartu). Form tambah/edit — satu kolom form di halaman sendiri atau panel di atas daftar (diputuskan di Tahap 04; wireframe ini menetapkan urutan field, bukan penempatan panel).
- **Elemen & urutan (daftar):** (1) `<h1>` "Prestasi Saya"; (2) tombol `Tambah Prestasi`; (3) filter (jenis, status review); (4) daftar: nama event, penyelenggara, tanggal, tingkat/wilayah, jenis (`Prestasi`/`Pemasalan`), hasil, status review (label: draft/menunggu verifikasi/disetujui/perlu perbaikan/ditolak — §12.5); (5) aksi per baris: `Lihat`, `Edit` (hanya bila belum disetujui), `Kirim untuk verifikasi` (bila draft).
- **Elemen & urutan (form):** nama event → penyelenggara → tanggal → tingkat/wilayah → jenis partisipasi → cabang/kategori → kelas → kelompok umur → hasil → deskripsi → unggah bukti (file) → tombol `Simpan draft` / `Kirim untuk verifikasi`.
- **Aksi utama:** `Tambah Prestasi`. **Aksi sekunder:** `Edit`, `Kirim untuk verifikasi`.
- **State:** belum ada prestasi → pesan kosong + `Tambah Prestasi`; perlu perbaikan → baris menampilkan alasan Admin + tombol `Perbaiki dan kirim ulang`; ditolak → alasan terlihat, tidak dapat diedit diam-diam setelah disetujui (perubahan data terverifikasi memerlukan jejak/audit — F-07); anggota tidak dapat menyetujui datanya sendiri (tidak ada tombol setujui di halaman ini).

### M-07 — Prestasi Diri, Sertifikat (`/sertifikat`) — Pola Daftar + Form + Unggah

- **Aktor:** Siswa/Kader/Pendekar (data sendiri). **Tujuan:** daftar sertifikat sendiri + unggah sertifikat (F-08a).
- **Layout:** seperti M-06 (daftar + form unggah).
- **Elemen & urutan (daftar):** (1) `<h1>` "Sertifikat Saya"; (2) tombol `Unggah Sertifikat`; (3) filter (jenis, status verifikasi); (4) daftar: jenis, judul, penerbit, tanggal terbit, nomor (bila ada), status verifikasi (menunggu verifikasi/terverifikasi/perlu perbaikan/ditolak/dicabut — §12.5), tombol unduh file (milik sendiri).
- **Elemen & urutan (form):** jenis → judul → penerbit → tanggal terbit → nomor (opsional) → unggah file → `Simpan`.
- **Aksi utama:** `Unggah Sertifikat`. **State:** menunggu verifikasi → label + keterangan "menunggu verifikasi Admin"; terverifikasi → label + tautan unduh; perlu perbaikan/ditolak → alasan Admin terlihat.

### M-08 — UKT, Daftar (`/ukt`) — Pola Daftar UKT (Pimda/Cabang terpisah)

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** daftar event UKT Pimda dan UKT Cabang yang terpisah + riwayat UKT (F-10/F-11).
- **Layout:** Desktop — dua seksi/tab di atas konten: tab `UKT Pimda` dan `UKT Cabang` (tab yang jelas, bukan dua daftar yang tercampur); di bawah tab: filter jenis/status + kartu event; lalu seksi `Riwayat UKT saya` di bawah daftar. Tablet/mobile — tab menumpuk menjadi selektor di atas daftar; riwayat di bawah.
- **Elemen & urutan:** (1) `<h1>` "Ujian Kenaikan Tingkat (UKT)"; (2) tab Pimda/Cabang; (3) filter status; (4) kartu event: judul, jenis, tanggal, lokasi, batas pendaftaran, status (pendaftaran dibuka/ditutup), penanda eligibility ("Anda memenuhi syarat" / "Tidak memenuhi syarat — [alasan singkat, mis. tingkatan]"); (5) riwayat UKT: event, tanggal, status (terdaftar/ujian/lulus/tidak lulus/menunggu pengesahan — §12.4).
- **Aksi utama:** pilih event (ke M-09). **State:** hanya event `terbit` dan masih buka pendaftaran yang tampil sebagai kesempatan mendaftar; event draft tidak tampil; tidak memenuhi syarat → kartu tetap terlihat (agar anggota tahu ada event) tetapi tombol daftar dinonaktifkan dengan alasan (§11.3) — kecuali kebijakan organisasi memutuskan sebaliknya (catat sebagai pertanyaan terbuka, jangan sembunyikan diam-diam tanpa alasan).

### M-09 — UKT, Detail & Pendaftaran (`/ukt/{id}`) — Pola Detail + Pendaftaran + Pembayaran

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** detail event, pendaftaran, unggah bukti pembayaran, pantau status (F-11).
- **Layout:** satu kolom + panel status di samping (desktop); mobile menumpuk: detail → panel status saya → form.
- **Elemen & urutan:** (1) breadcrumb `UKT / [judul event]`; (2) `<h1>` judul event + label jenis (Pimda/Cabang); (3) detail: tanggal, lokasi, syarat tingkatan, biaya `[nilai dari konfigurasi event]`, batas pendaftaran, kuota, syarat, petunjuk pembayaran, penyelenggara/kontak; (4) panel `Status pendaftaran saya` (belum mendaftar / terdaftar / menunggu pembayaran / pembayaran terverifikasi / terkonfirmasi / dibatalkan — §12.3/§12.4); (5) bila belum mendaftar dan memenuhi syarat: tombol `Daftar`; (6) bila menunggu pembayaran: form unggah bukti (nominal, metode, nama pengirim, tanggal, referensi transaksi, file bukti) + tombol `Unggah bukti pembayaran`; (7) bila pembayaran ditolak: alasan penolakan + form unggah bukti baru; (8) `Kembali ke daftar UKT`.
- **Aksi utama:** `Daftar` (sebelum mendaftar) / `Unggah bukti pembayaran` (setelah mendaftar). **Aksi sekunder:** kembali.
- **State:** unggah bukti **tidak** mengubah status menjadi terverifikasi — status tetap "menunggu verifikasi" sampai petugas memverifikasi (F-11); pendaftaran ganda aktif dicegah (tombol daftar tidak tampil bila sudah terdaftar aktif); di luar periode/kuota penuh → daftar ditolak dengan pesan yang jelas.

### M-10 — UKT, Ujian Teori (`/ukt/{id}/ujian`) — Pola Ujian (khusus — lihat §13.6)

- **Aktor:** Siswa/Kader/Pendekar (peserta terkonfirmasi). **Tujuan:** mengikuti ujian teori online (F-12).
- **Layout:** **Berbeda dari pola lain dan disengaja:** header ujian yang ringkas (tanpa sidebar — sidebar disembunyikan selama ujian agar fokus; navigasi keluar hanya lewat tombol `Keluar ujian` yang meminta konfirmasi); konten satu kolom sempit terpusat. Desktop/tablet/mobile — satu kolom; panel soal (daftar nomor soal + status dijawab/belum) berada di samping (desktop) atau di atas soal dalam bentuk ringkas yang dapat dibuka/tutup (tablet/mobile).
- **Elemen & urutan:** (1) header ujian: judul event + **timer** (sisa waktu, zona Asia/Jakarta) + status autosave ("Tersimpan otomatis — [waktu]"); (2) panel navigasi soal (nomor 1…n, penanda dijawab/belum/ditandai); (3) soal saat ini: nomor, teks soal, pilihan jawaban (pilihan tunggal) atau area jawaban esai; (4) tombol `Sebelumnya` / `Berikutnya`; (5) tombol `Tandai soal ini` (opsional); (6) tombol `Kirim jawaban` (di akhir, dengan dialog konfirmasi yang menampilkan jumlah soal belum dijawab); (7) tautan `Keluar ujian` (konfirmasi — jawaban tersimpan otomatis tetap ada).
- **Aksi utama:** `Kirim jawaban`. **Aksi sekunder:** `Sebelumnya`/`Berikutnya`, `Tandai soal`.
- **State:** belum dibuka (di luar jadwal) → halaman penolakan jadwal + jadwal ujian (bukan halaman soal); attempt habis → pesan attempt habis; sudah diserahkan → halaman "Jawaban sudah diserahkan" (tidak dapat menjawab ulang); gangguan jaringan → pesan "Koneksi terputus — jawaban tersimpan lokal dan akan dikirim ulang" + autosave tetap berjalan; waktu habis → submit otomatis + pesan "Waktu habis — jawaban diserahkan otomatis"; hasil **hanya** tampil setelah dipublikasikan (sebelum itu: "Hasil akan diumumkan setelah pengesahan/publikasi"). Aksesibilitas ujian: §13.6.

### M-11 — UKT, Praktik (`/ukt/{id}/praktik`) — Pola Detail Jadwal + Hasil

- **Aktor:** Siswa/Kader/Pendekar (peserta). **Tujuan:** petunjuk dan jadwal ujian praktik langsung; hasil setelah dipublikasikan (F-13).
- **Layout:** satu kolom + panel jadwal (desktop samping, mobile menumpuk).
- **Elemen & urutan:** (1) breadcrumb; (2) `<h1>` "Ujian Praktik — [judul event]"; (3) petunjuk ujian praktik; (4) jadwal/lokasi praktik; (5) status: jadwal praktik / sudah mengikuti / hasil (hanya setelah dipublikasikan — sebelum itu: "Hasil akan diumumkan setelah pengesahan/publikasi"); (6) `Kembali ke UKT`.
- **Aksi:** — (halaman informasi; tidak ada input nilai oleh peserta). **State:** belum ada jadwal → "Jadwal praktik akan diumumkan"; hasil belum dipublikasikan → hasil tidak ditampilkan (bukan nilai kosong).

### M-12 — Profile (`/profil-saya`) — Pola Profil + Form

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** lihat/edit field yang diizinkan; riwayat keanggotaan/tingkatan; ganti password; kontak pemulihan bila ada (F-05a).
- **Layout:** Desktop — 2 kolom: kiri kartu identitas + riwayat tingkatan, kanan form edit; Tablet/mobile — satu kolom: identitas → form → riwayat.
- **Elemen & urutan:** (1) `<h1>` "Profil Saya"; (2) kartu identitas: nama, NBDTS (terkunci), klasifikasi + Melati [teks], cabang, pelatih, status akun; (3) form edit (field yang diizinkan: alamat, telepon, email, foto, sekolah — urutan ini): tiap field berlabel jelas; (4) **field terkunci** yang ditampilkan tetapi tidak dapat diubah: NBDTS, tingkatan resmi, hasil UKT final, status pembayaran — masing-masing diberi penanda "Tidak dapat diubah" + alasan singkat; (5) tombol `Simpan perubahan`; (6) seksi `Riwayat tingkatan` (daftar: tingkatan lama → baru, tanggal efektif, event UKT); (7) seksi `Ganti password` (tautan/tombol ke S-01); (8) kontak pemulihan bila ada.
- **Aksi utama:** `Simpan perubahan`. **Aksi sekunder:** `Ganti password`.
- **State:** percobaan mengubah field terkunci → ditolak backend (frontend tidak menyediakan inputnya); sukses simpan → pesan sukses + riwayat perubahan tercatat.

### M-13 — Notifikasi (`/notifikasi`) — Pola Daftar Notifikasi

- **Aktor:** Siswa/Kader/Pendekar. **Tujuan:** daftar notifikasi in-app; tandai dibaca (F-16).
- **Layout:** satu kolom daftar (semua breakpoint); tiap notifikasi satu baris/kartu.
- **Elemen & urutan:** (1) `<h1>` "Notifikasi"; (2) aksi `Tandai semua dibaca`; (3) filter (semua/belum dibaca — berdasarkan tipe bila ada); (4) daftar: penanda belum dibaca, judul/pesan, entitas terkait (tautan ke halaman terkait bila ada), waktu; (5) pagination.
- **Aksi utama:** `Tandai semua dibaca`. **Aksi sekunder:** buka notifikasi (ke halaman terkait), `Tandai dibaca` per item.
- **State:** belum ada notifikasi → pesan kosong; notifikasi sudah dibaca → penanda belum dibaca hilang; notifikasi yang entitasnya sudah tidak dapat diakses → tautan tidak ditampilkan (bukan tautan mati).

---

## 6. Portal Anggota — menu Kader, K-01 s.d. K-10 (shell §2.2; aktor Kader/Pendekar)

Semua menu §5 tetap tersedia. Cakupan record (cabang mana yang dapat dilihat/diubah) mengikuti U-004 — default sementara: cabang yang menjadi tanggung jawabnya (PERMISSION-MATRIX.md §6). Wireframe menampilkan **menu dan halaman yang sama** untuk semua Kader/Pendekar; bila sebuah cabang di luar tanggung jawab, halaman detailnya menampilkan state akses terbatas (§11.2), bukan data cabang itu.

### K-01 — Cabang Latihan, Daftar (`/cabang`) — Pola Daftar + Filter

- **Aktor:** Kader/Pendekar (D-009). **Tujuan:** daftar cabang; tambah cabang baru (F-17).
- **Layout:** seperti M-02: filter status di atas, kartu/tabel cabang (desktop tabel, mobile kartu).
- **Elemen & urutan:** (1) `<h1>` "Cabang Latihan"; (2) tombol `Tambah Cabang`; (3) pencarian + filter status (aktif/nonaktif/arsip); (4) daftar: nama cabang, alamat singkat, jumlah anggota, status; (5) pagination.
- **Aksi utama:** `Tambah Cabang`. **Aksi sekunder:** pilih cabang (ke K-02).
- **State:** belum ada cabang → pesan kosong + `Tambah Cabang`; cabang arsip → label arsip, tidak dapat dipilih untuk sesi baru.

### K-02 — Cabang, Detail & Profil (`/cabang/{id}`) — Pola Detail + Form Edit

- **Aktor:** Kader/Pendekar. **Tujuan:** profil cabang + edit (F-17).
- **Layout:** Desktop — 2 kolom: kiri profil, kanan panel aksi/ringkasan (jumlah anggota, sesi mendatang); Tablet/mobile — satu kolom.
- **Elemen & urutan:** (1) breadcrumb `Cabang Latihan / [nama cabang]`; (2) `<h1>` nama cabang + label status; (3) profil: nama, alamat, lokasi, kontak, jadwal, status, dokumentasi, pelatih/penanggung jawab; (4) tombol `Edit Profil`; (5) tautan ke Roster (K-03), Jadwal (K-04), Absensi (K-05), Evaluasi (K-06), Laporan (K-07) sebagai tab/tautan seksi di bawah profil (bukan menu sidebar ganda — tab ini adalah navigasi dalam konteks cabang).
- **Aksi utama:** `Edit Profil`. **Aksi sekunder:** tautan ke K-03 s.d. K-07.
- **State:** cabang di luar tanggung jawab (U-004) → halaman menampilkan pesan akses terbatas (§11.2) tanpa data roster/evaluasi; cabang arsip → tombol edit dinonaktifkan dengan alasan "Cabang diarsipkan".

### K-03 — Cabang, Roster (`/cabang/{id}/anggota`) — Pola Daftar Anggota Cabang

- **Aktor:** Kader/Pendekar. **Tujuan:** daftar siswa/anggota cabang; tautkan anggota yang sudah terdaftar; histori afiliasi (F-06).
- **Layout:** filter di atas (pencarian, filter tingkatan/status), tabel anggota (desktop) / kartu (mobile).
- **Elemen & urutan:** (1) breadcrumb (nama cabang) + `<h1>` "Anggota — [nama cabang]"; (2) tombol `Tautkan Anggota`; (3) pencarian + filter tingkatan/status; (4) daftar: nama, NBDTS, tingkatan, status afiliasi, tanggal bergabung; (5) aksi per baris: `Lihat` (profil ringkas sesuai akses — tanpa data pribadi yang tidak berhak dilihat), `Pindah cabang` (membuka form: cabang tujuan + tanggal efektif); (6) seksi `Histori afiliasi` di bawah daftar (anggota, cabang lama/baru, tanggal).
- **Aksi utama:** `Tautkan Anggota`. **Aksi sekunder:** `Pindah cabang` per anggota.
- **State:** anggota tidak ditemukan saat penautan → pesan "Anggota tidak ditemukan atau sudah terafiliasi aktif"; cabang tujuan nonaktif/arsip → penolakan dengan alasan; data pribadi anggota lain hanya tampil seperlunya mengikuti U-004 (nama + NBDTS + tingkatan; alamat/telepon **tidak** tampil di roster kecuali berizin).

### K-04 — Cabang, Jadwal & Sesi (`/cabang/{id}/jadwal`) — Pola Daftar Sesi + Form

- **Aktor:** Kader/Pendekar. **Tujuan:** buat, ubah, batalkan sesi latihan.
- **Layout:** kalender/daftar sesi — Desktop: daftar sesi kronologis + tombol tambah di atas; Tablet/mobile: satu kolom.
- **Elemen & urutan:** (1) `<h1>` "Jadwal & Sesi — [nama cabang]"; (2) tombol `Buat Sesi`; (3) filter periode; (4) daftar sesi: tanggal/jam, tempat, pelatih, status (terjadwal/berlangsung/selesai/dibatalkan); (5) aksi per sesi: `Edit`, `Batalkan` (dengan alasan), `Lihat absensi` (ke K-05).
- **Aksi utama:** `Buat Sesi`. **State:** sesi dibatalkan → label dibatalkan + alasan; sesi lampau tidak dapat diedit (tombol edit dinonaktifkan dengan alasan).

### K-05 — Cabang, Absensi (`/cabang/{id}/absensi`) — Pola Form Absensi per Sesi

- **Aktor:** Kader/Pendekar. **Tujuan:** catat absensi per sesi; koreksi duplikasi melalui revisi tercatat.
- **Layout:** satu kolom form daftar hadir — pilih sesi di atas, lalu daftar anggota dengan pilihan status hadir per anggota.
- **Elemen & urutan:** (1) `<h1>` "Absensi — [nama cabang]"; (2) pemilih sesi (tanggal/jam); (3) daftar anggota sesi: nama, NBDTS, pilihan status hadir (hadir/tidak hadir/izin — label sesuai keputusan organisasi; wireframe tidak menetapkan label final), kolom catatan per anggota (opsional); (4) field pencatat (terisi otomatis dari akun login, tidak dapat diubah) + waktu pencatatan; (5) tombol `Simpan Absensi`.
- **Aksi utama:** `Simpan Absensi`. **State:** absensi sudah tercatat → form menampilkan data tersimpan + tombol `Revisi` (revisi tercatat, data lama tidak dihapus diam-diam); duplikasi terdeteksi → peringatan + arahan revisi, bukan entri ganda baru.

### K-06 — Cabang, Evaluasi (`/cabang/{id}/evaluasi`) — Pola Daftar Evaluasi (sensitif)

- **Aktor:** Kader/Pendekar. **Tujuan:** evaluasi/perkembangan siswa (hanya pihak berwenang).
- **Layout:** daftar evaluasi + form tambah (satu kolom form; daftar di atas/bawah seperti M-06).
- **Elemen & urutan:** (1) `<h1>` "Evaluasi — [nama cabang]"; (2) tombol `Tambah Evaluasi`; (3) filter (anggota, tanggal); (4) daftar: tanggal, nama anggota, penilai, ringkasan/tindak lanjut, tingkat kerahasiaan; (5) detail evaluasi: tanggal, penilai, catatan/rubrik, tindak lanjut — **hanya tampil bila berwenang**; (6) form: anggota → tanggal → catatan/rubrik → tindak lanjut → tingkat kerahasiaan → `Simpan`.
- **Aksi utama:** `Tambah Evaluasi`. **State:** evaluasi sensitif — anggota yang tidak berwenang melihat daftar tanpa isi catatan (hanya penanda "Evaluasi terbatas" — tanpa membocorkan isi, §11.2); evaluasi yang bukan milik/penilaiannya tidak menampilkan tombol edit.

### K-07 — Cabang, Laporan (`/cabang/{id}/laporan`) — Pola Laporan Cabang

- **Aktor:** Kader/Pendekar. **Tujuan:** ringkasan aktivitas dan laporan cabang (F-15, sisi cabang).
- **Layout:** filter periode di atas, kartu ringkasan, lalu tabel rincian; tombol ekspor di kanan atas.
- **Elemen & urutan:** (1) `<h1>` "Laporan — [nama cabang]"; (2) filter periode; (3) kartu ringkasan (jumlah sesi, kehadiran, anggota aktif — angka agregat); (4) tabel rincian (sesi/kehadiran/anggota); (5) tombol `Ekspor` (format sesuai permission — kolom sensitif dibatasi, ekspor sensitif diaudit).
- **Aksi utama:** `Ekspor`. **Aksi sekunder:** ubah filter.
- **State:** periode tanpa data → pesan kosong + ringkasan `0`; ekspor tanpa permission kolom sensitif → kolom itu tidak ada di file (bukan dikosongkan dengan pesan error).

### K-08 — Jurnal/Penelitian, Daftar (`/jurnal`) — Pola Daftar + Filter

- **Aktor:** Kader/Pendekar. **Tujuan:** daftar karya (F-18).
- **Layout:** seperti M-02 (pencarian/filter kategori/status, daftar kartu).
- **Elemen & urutan:** (1) `<h1>` "Jurnal / Penelitian"; (2) tombol `Tulis Jurnal`; (3) pencarian + filter (kategori, status tinjauan/publikasi); (4) daftar: judul, penulis, kategori, tanggal, status (draft/diajukan/disetujui/perlu revisi/arsip — §12.5); (5) pagination.
- **Aksi utama:** `Tulis Jurnal`. **State:** belum ada karya → pesan kosong + `Tulis Jurnal`; karya orang lain yang belum disetujui tidak tampil isinya (hanya penanda bila relevan).

### K-09 — Jurnal/Penelitian, Tulis/Edit (`/jurnal/baru`, `/jurnal/{id}/edit`) — Pola Form Panjang

- **Aktor:** Kader/Pendekar (penulis). **Tujuan:** tulis/ajukan jurnal (F-18).
- **Layout:** satu kolom form panjang (semua breakpoint).
- **Elemen & urutan:** (1) `<h1>` "Tulis Jurnal" / "Edit Jurnal"; (2) judul → penulis (terisi dari akun, dapat ditambah penulis lain bila diizinkan) → kategori → abstrak → deskripsi/dokumen → referensi → lampiran (unggah) → (3) tombol `Simpan draft` (utama sekunder) dan `Ajukan untuk tinjauan` (utama).
- **Aksi utama:** `Ajukan untuk tinjauan`. **Aksi sekunder:** `Simpan draft`, `Batal` (kembali ke K-08 tanpa menyimpan — dengan konfirmasi bila ada perubahan).
- **State:** draft tersimpan → pesan sukses + tetap di halaman edit; diajukan → status berubah, form menjadi hanya-baca kecuali dikembalikan untuk revisi (tombol edit aktif kembali dengan alasan reviewer).

### K-10 — Jurnal/Penelitian, Detail (`/jurnal/{id}`) — Pola Detail + Status Tinjauan

- **Aktor:** Kader/Pendekar. **Tujuan:** detail karya + status tinjauan; dokumen privat terlindungi (F-18).
- **Layout:** satu kolom artikel + panel status tinjauan (desktop samping, mobile menumpuk).
- **Elemen & urutan:** (1) breadcrumb; (2) `<h1>` judul; (3) metadata (penulis, kategori, tanggal, status); (4) abstrak + isi/deskripsi; (5) dokumen/lampiran (unduh hanya bila berwenang); (6) panel status tinjauan (riwayat: diajukan/disetujui/perlu revisi + alasan reviewer + waktu); (7) tombol `Edit` (bila masih draft/perlu revisi dan penulis), `Kembali ke daftar`.
- **Aksi utama:** `Edit` (bila berlaku). **State:** dokumen privat — pengguna tanpa akses melihat pesan "Dokumen tidak tersedia untuk Anda" tanpa tautan unduh; perlu revisi → alasan reviewer terlihat jelas di atas konten.

## 7. Portal Anggota — menu Pendekar, PD-01 s.d. PD-03 (shell §2.2)

Semua menu §5 dan §6 tetap tersedia.

### PD-01 — Data Pembinaan, Laporan Perkembangan (`/pembinaan`) — Pola Laporan Pembinaan

- **Aktor:** Pendekar. **Tujuan:** melihat laporan perkembangan cabang/anggota sesuai akses; tren kegiatan cabang dan keanggotaan.
- **Layout:** seperti K-07, tetapi cakupan lintas cabang (sesuai akses): filter cabang/periode di atas, kartu tren, tabel rincian.
- **Elemen & urutan:** (1) `<h1>` "Data Pembinaan — Laporan Perkembangan"; (2) filter cabang + periode; (3) kartu ringkasan/tren (jumlah cabang aktif, anggota, sesi, kehadiran — agregat); (4) tabel per cabang (nama cabang, anggota, sesi, kehadiran); (5) tombol `Ekspor` (terbatas pada cakupan izin).
- **Aksi utama:** `Ekspor`. **State:** cabang di luar akses tidak tampil di filter maupun tabel (bukan tampil kosong); periode tanpa data → pesan kosong.

### PD-02 — Data Pembinaan, Tinjau Evaluasi (`/pembinaan/evaluasi`) — Pola Daftar Evaluasi Lintas Cabang

- **Aktor:** Pendekar. **Tujuan:** meninjau evaluasi siswa/Kader sesuai permission; mencatat pembinaan dan tindak lanjut.
- **Layout:** filter + daftar evaluasi lintas cabang (desktop tabel, mobile kartu); detail evaluasi di bawah/di halaman sendiri.
- **Elemen & urutan:** (1) `<h1>` "Tinjau Evaluasi"; (2) filter (cabang, anggota, tanggal); (3) daftar: tanggal, anggota, cabang, penilai, ringkasan; (4) detail: catatan/rubrik + tindak lanjut sebelumnya; (5) form tindak lanjut: catatan pembinaan → tindak lanjut → `Simpan tindak lanjut`.
- **Aksi utama:** `Simpan tindak lanjut`. **State:** evaluasi di luar permission → tidak tampil di daftar (bukan tampil dengan isi tersembunyi); evaluasi sensitif hanya untuk pihak berwenang (§11.2).

### PD-03 — UKT, Penilaian — peran fungsional (`/ukt/{id}/penilaian`) — Pola Penilaian UKT (peran)

- **Aktor:** Pendekar (dengan permission teknis) / Admin — **bukan menu jabatan organisasi**; tampil hanya bila akun memegang permission teknis peran UKT yang relevan (penguji / penanggung jawab / pejabat pengesah). **Tujuan:** penguji menginput nilai praktik/esai; penanggung jawab memeriksa; pejabat mengesahkan (F-12/F-13/F-14; D-012).
- **Layout:** halaman per peran — **satu peran per tampilan** (bukan tiga peran dalam satu form). Tab/seksi di atas halaman menunjukkan peran aktif akun pada event ini ("Anda sebagai: Penguji" / "Penanggung jawab" / "Pejabat pengesah" — istilah generik, U-011). Daftar peserta di bawah, lalu form penilaian per peserta.
- **Elemen & urutan:** (1) breadcrumb `UKT / [event] / Penilaian`; (2) `<h1>` "Penilaian UKT — [judul event]"; (3) penanda peran aktif + event; (4) filter peserta; (5) daftar peserta: nama, NBDTS, tingkatan, status nilai (belum dinilai/sudah dinilai/diperiksa/disahkan); (6) form per peserta — **penguji:** nilai praktik per kategori rubrik `[struktur rubrik menunggu U-008]` + catatan + bukti bila dibutuhkan → `Simpan nilai`; **penanggung jawab:** daftar nilai untuk diperiksa + keputusan `Tandai siap disahkan` / `Kembalikan untuk koreksi` (+ alasan) ; **pejabat:** ringkasan hasil + keputusan `Sahkan` / `Tolak` (+ alasan) ; (7) riwayat keputusan pada event ini (siapa, kapan, keputusan — tanpa nilai yang tidak berhak dilihat).
- **Aksi utama:** sesuai peran — `Simpan nilai` / `Tandai siap disahkan` / `Sahkan`. **Aksi sekunder:** `Kembalikan untuk koreksi` (+ alasan).
- **State:** peran tidak dimiliki → menu tidak tampil dan akses langsung ditolak (§11.2); satu orang tidak merangkap tiga peran pada hasil yang sama (default sementara, N-003) — bila akun memegang dua peran, sistem menampilkan peran yang berlaku untuk peserta itu dan menonaktifkan aksi peran lainnya dengan alasan "Anda tidak dapat memeriksa/mengesahkan nilai yang Anda input sendiri"; hasil belum lengkap → tombol sahkan dinonaktifkan dengan alasan "Nilai belum lengkap"; setelah pengesahan → status berubah, nilai terkunci (koreksi memerlukan permission khusus + alasan, jejak awal tetap ada).

---

## 8. Panel Admin — A-01 s.d. A-27 (shell §2.3)

A-01 (Dashboard Admin) sudah diuraikan di §3.1 dan tidak diulang di sini.

### A-02 — Anggota, Daftar (`/admin/anggota`) — Pola Daftar Admin

- **Aktor:** Admin. **Tujuan:** cari/filter anggota; pagination.
- **Layout:** filter di atas (pencarian NBDTS/nama, filter cabang/tingkatan/status), tabel padat (desktop), kartu (mobile); tombol tambah di kanan atas.
- **Elemen & urutan:** (1) `<h1>` "Anggota"; (2) tombol `Tambah Anggota` (ke A-03) + `Import/Export` (ke A-05); (3) pencarian + filter; (4) tabel: NBDTS, nama, klasifikasi, cabang, status akun, aksi `Lihat`; (5) pagination.
- **Aksi utama:** `Tambah Anggota`. **State:** pencarian tanpa hasil → pesan + `Hapus filter`; pencarian NBDTS tidak membocorkan data kepada yang tidak berwenang (halaman ini hanya untuk Admin).

### A-03 — Anggota, Tambah (`/admin/anggota/baru`) — Pola Form Pembuatan Akun

- **Aktor:** Admin. **Tujuan:** buat akun anggota; NBDTS dialokasikan otomatis (F-04).
- **Layout:** satu kolom form panjang (semua breakpoint), dengan seksi berkelompok.
- **Elemen & urutan:** (1) `<h1>` "Tambah Anggota"; (2) seksi Identitas: nama → tempat/tanggal lahir → sekolah/pendidikan → alamat → telepon → email (opsional) → kontak darurat; (3) seksi Keanggotaan: klasifikasi awal → cabang → pelatih → tanggal bergabung; (4) area peringatan duplikasi (muncul bila sistem mendeteksi calon duplikat: nama + tanggal lahir / telepon — dengan tombol `Bukan duplikat, lanjutkan` / `Batalkan`); (5) tombol `Buat Akun`; (6) setelah sukses: panel hasil — NBDTS yang dialokasikan (`n.145` berikutnya) + status "menunggu aktivasi" + arahan penerbitan kredensial aktivasi (mekanisme penyampaian menunggu N-007 — tidak ditampilkan password sementara di layar ini kecuali melalui kanal aman yang disepakati).
- **Aksi utama:** `Buat Akun`. **State:** duplikat terdeteksi → form tidak tersimpan sampai Admin mengonfirmasi; gagal transaksi → tidak ada akun setengah jadi + pesan error; NBDTS tidak pernah diinput manual (tidak ada field NBDTS pada form ini).

### A-04 — Anggota, Detail (`/admin/anggota/{id}`) — Pola Detail Anggota + Aksi Status

- **Aktor:** Admin. **Tujuan:** profil lengkap + edit, arsip, suspend, aktifkan kembali; reset password (F-03b, F-05b).
- **Layout:** Desktop — 2 kolom: kiri profil + tab (Cabang, Prestasi, Sertifikat, UKT, Pembayaran, Histori tingkatan), kanan panel aksi status; Tablet/mobile — satu kolom: profil → aksi → tab.
- **Elemen & urutan:** (1) breadcrumb `Anggota / [nama]`; (2) `<h1>` nama + NBDTS + klasifikasi + label status akun; (3) profil lengkap (identitas, cabang, pelatih, tanggal bergabung); (4) tab: Prestasi, Sertifikat, UKT, Pembayaran, Histori tingkatan (tiap tab daftar ringkas + tautan ke halaman terkait); (5) panel aksi: `Edit Data`, `Reset Password`, `Suspend`, `Aktifkan Kembali`, `Arsipkan` — tiap aksi sensitif meminta konfirmasi + alasan (alasan dicatat di audit log); (6) catatan: "Admin tidak dapat melihat password asli anggota" (D-016) — tidak ada field password di halaman ini.
- **Aksi utama:** `Edit Data`. **Aksi sekunder:** `Reset Password`, `Suspend`/`Aktifkan Kembali`, `Arsipkan`.
- **State:** akun ditangguhkan → label + tombol `Aktifkan Kembali` (bukan `Suspend`); akun diarsipkan → label + tombol `Aktifkan Kembali`; NBDTS tidak pernah berubah (tidak ada field edit NBDTS); perubahan klasifikasi/status diaudit.

### A-05 — Anggota, Import/Export (`/admin/anggota/import`) — Pola Import + Export

- **Aktor:** Admin. **Tujuan:** import dengan preview/validasi/laporan kesalahan; export sesuai permission (rekomendasi).
- **Layout:** dua seksi: (1) Import di atas, (2) Export di bawah; satu kolom.
- **Elemen & urutan:** (1) `<h1>` "Import / Export Anggota"; (2) seksi Import: area unggah file → tombol `Pratinjau` → tabel pratinjau (baris valid / baris bermasalah dengan alasan per baris) → tombol `Proses Import` (hanya bila pratinjau lolos) → laporan hasil import (berhasil/gagal per baris); (3) seksi Export: filter (sama dengan A-02) + pilihan format → tombol `Ekspor` (kolom sensitif dibatasi; ekspor sensitif diaudit).
- **Aksi utama:** `Proses Import` / `Ekspor`. **State:** file tidak valid → laporan kesalahan per baris, tidak ada data yang ter-import setengah; import kosong → pesan kosong.

### A-06 — Tingkatan & Hak Akses (`/admin/tingkatan`) — Pola Konfigurasi Permission

- **Aktor:** Admin. **Tujuan:** kelola klasifikasi + metadata Melati; permission dasar per klasifikasi; pengecualian per akun; preview effective permission.
- **Layout:** daftar klasifikasi di kiri/atas (15 klasifikasi), panel edit di kanan/bawah; satu kolom pada mobile.
- **Elemen & urutan:** (1) `<h1>` "Tingkatan & Hak Akses"; (2) daftar 15 klasifikasi (Admin; Siswa 1–4; Kader Dasar/Muda/Madya/Kepala/Utama; Pendekar Muda/Madya/Kepala/Utama/Besar) — pilih satu untuk mengedit; (3) panel klasifikasi: nama, metadata Melati (teks; visual Melati Pendekar `[PLACEHOLDER — U-002]`); (4) daftar permission dasar per klasifikasi (centang per permission, dikelompokkan: anggota, cabang, konten, prestasi, UKT, laporan, pengaturan); (5) seksi pengecualian per akun: cari akun → tambah grant/revoke + alasan (wajib) → daftar pengecualian aktif; (6) tombol `Pratinjau Effective Permission` (menampilkan hasil perhitungan klasifikasi + pengecualian untuk satu akun, sebelum disimpan); (7) tombol `Simpan`.
- **Aksi utama:** `Simpan`. **Aksi sekunder:** `Pratinjau Effective Permission`.
- **State:** perubahan belum disimpan → penanda "Belum disimpan"; pencegahan penguncian: sistem menolak menyimpan konfigurasi yang menghilangkan seluruh akses Admin tanpa jalur pemulihan (pesan penolakan yang jelas, §11.3); perubahan permission diaudit.

### A-07 — Cabang, Admin (`/admin/cabang`) — Pola Daftar + Detail Cabang (Admin)

- **Aktor:** Admin. **Tujuan:** lihat/kelola semua cabang, profil, roster, pelatih, jadwal, absensi, evaluasi, ringkasan; arsip cabang; atasi data ganda; atur visibilitas publik.
- **Layout:** daftar cabang (seperti K-01) + detail cabang dengan tab yang sama dengan K-02 s.d. K-07, ditambah panel Admin.
- **Elemen & urutan:** (1) `<h1>` "Cabang (Admin)"; (2) tombol `Tambah Cabang`; (3) pencarian/filter (termasuk filter visibilitas publik); (4) daftar semua cabang; (5) pada detail: profil + tab Roster/Jadwal/Absensi/Evaluasi/Laporan (sama dengan K-02 s.d. K-07) + panel Admin: `Arsipkan Cabang`, `Atur Visibilitas Publik` (centang tampil publik — hanya field yang disetujui), `Atasi Data Ganda` (daftar calon duplikat + aksi gabung/pertahankan — dengan konfirmasi).
- **Aksi utama:** `Tambah Cabang`. **Aksi sekunder:** `Arsipkan`, `Atur Visibilitas Publik`.
- **State:** cabang arsip → label arsip, histori anggota tetap ada; data ganda → panel peringatan, bukan penghapusan diam-diam.

### A-08 — Konten, Materi (`/admin/materi`) — Pola CRUD Konten

- **Aktor:** Admin. **Tujuan:** CRUD materi + publikasi, audience, jadwal publikasi, lampiran, histori penggantian file.
- **Layout:** daftar materi (filter status/audience) + form tambah/edit (satu kolom).
- **Elemen & urutan (daftar):** (1) `<h1>` "Materi (Admin)"; (2) tombol `Tambah Materi`; (3) filter (status draft/terjadwal/terbit/kedaluwarsa/arsip, audience); (4) tabel: judul, kategori, audience, status, tanggal publikasi, aksi `Edit`/`Lihat`. **(form):** judul → kategori → audience (tingkatan) → isi → lampiran (unggah, dengan histori penggantian file) → jadwal publikasi (opsional) → status (draft/terbit) → `Simpan` / `Terbitkan`.
- **Aksi utama:** `Tambah Materi`. **State:** draft tidak tampil publik/peserta; tarik dari publikasi (terbit → draft) meminta alasan + diaudit; lampiran lama tetap tercatat di histori penggantian file.

### A-09 — Konten, Kegiatan (`/admin/kegiatan`) — Pola CRUD Konten (kegiatan)

- **Aktor:** Admin. **Tujuan:** CRUD kegiatan + publikasi, periode pendaftaran, kuota, target peserta (F-09).
- **Layout:** seperti A-08 (daftar + form).
- **Elemen & urutan (daftar):** judul, tanggal, status, target peserta, aksi. **(form):** judul → deskripsi → poster (unggah) → penyelenggara → tanggal/jam → tempat → target peserta → syarat → kontak → periode pendaftaran → kuota (opsional) → opsi pendaftaran online (per kegiatan, U-018) → status → `Simpan` / `Terbitkan`.
- **Aksi utama:** `Tambah Kegiatan`. **State:** draft tidak tampil publik; perubahan/pembatalan kegiatan memicu notifikasi kepada pendaftar (pesan konfirmasi sebelum menyimpan perubahan besar).

### A-10 — Konten, Pengumuman (`/admin/pengumuman`) — Pola CRUD Konten (pengumuman)

- **Aktor:** Admin. **Tujuan:** CRUD pengumuman + publikasi.
- **Layout:** seperti A-08 (daftar + form singkat).
- **Elemen & urutan (daftar):** judul, status, tanggal publikasi, aksi. **(form):** judul → isi → audience (bila dipakai) → jadwal publikasi (opsional) → status → `Simpan` / `Terbitkan`.
- **Aksi utama:** `Tambah Pengumuman`. **State:** sama dengan A-08 (draft tidak tampil; tarik publikasi beralasan + diaudit).

### A-11 — Konten, Galeri (`/admin/galeri`) — Pola CRUD Galeri

- **Aktor:** Admin. **Tujuan:** CRUD album/item galeri, tautan kegiatan, status publikasi.
- **Layout:** daftar album + detail album (grid item) + form album/item.
- **Elemen & urutan:** (1) `<h1>` "Galeri (Admin)"; (2) tombol `Tambah Album`; (3) daftar album (judul, jumlah item, status); (4) pada detail album: form album (judul, deskripsi, tautan kegiatan, status) + grid item media (unggah, alt text wajib per item, status) + tombol `Tambah Item`.
- **Aksi utama:** `Tambah Album`. **State:** item tanpa alt text tidak dapat diterbitkan (pesan validasi pada form); album draft tidak tampil publik.

### A-12 — Prestasi, Antrean Review (`/admin/prestasi`) — Pola Antrean Review

- **Aktor:** Admin. **Tujuan:** antrean verifikasi prestasi: setujui / perlu perbaikan / tolak dengan alasan; riwayat review (F-07).
- **Layout:** antrean di kiri/atas (daftar), detail pengajuan di kanan/bawah; satu kolom pada mobile (daftar dulu, detail setelah dipilih).
- **Elemen & urutan:** (1) `<h1>` "Review Prestasi"; (2) filter (status menunggu/perlu perbaikan/ditolak/disetujui); (3) daftar antrean: nama anggota, nama event, tanggal pengajuan, status; (4) detail pengajuan: semua field prestasi + file bukti (unduh terotorisasi) + riwayat review sebelumnya; (5) form keputusan: pilihan `Setujui` / `Perlu Perbaikan` / `Tolak` + field alasan (wajib untuk perlu perbaikan/tolak) + tombol `Simpan Keputusan`.
- **Aksi utama:** `Simpan Keputusan`. **State:** pengirim tidak dapat menyetujui datanya sendiri (bila Admin yang mengajukan prestasi sendiri, tombol keputusan dinonaktifkan dengan alasan); keputusan tersimpan → item keluar dari antrean menunggu + notifikasi ke anggota.

### A-13 — Sertifikat, Kelola (`/admin/sertifikat`) — Pola Review + Terbitkan Sertifikat

- **Aktor:** Admin. **Tujuan:** review sertifikat anggota; tambah/terbitkan sertifikat UKT dan kegiatan sesuai kewenangan (F-08).
- **Layout:** seperti A-12 (antrean + detail + keputusan), ditambah form terbitkan sertifikat.
- **Elemen & urutan:** (1) `<h1>` "Sertifikat (Admin)"; (2) tab `Antrean Verifikasi` / `Terbitkan Sertifikat`; (3) antrean: nama anggota, jenis, judul, tanggal, status; (4) detail + file (unduh terotorisasi) + keputusan (terverifikasi/perlu perbaikan/ditolak + alasan); (5) form terbitkan: anggota → jenis (UKT/kegiatan/lainnya) → judul → penerbit → tanggal terbit → nomor (bila ada) → file → `Terbitkan`.
- **Aksi utama:** `Simpan Keputusan` / `Terbitkan`. **State:** nomor/format sertifikat menunggu U-017 — nomor bersifat opsional, bukan format yang dikarang; sertifikat terverifikasi dapat dicabut (dengan alasan, tercermin pada verifikasi publik bila QR dipakai).

### A-14 — UKT, Daftar Event (`/admin/ukt`) — Pola Daftar Event UKT

- **Aktor:** Admin. **Tujuan:** daftar event UKT Pimda/Cabang + status siklus.
- **Layout:** filter + tabel event (desktop) / kartu (mobile).
- **Elemen & urutan:** (1) `<h1>` "Event UKT"; (2) tombol `Buat Event` (ke A-15); (3) filter (jenis Pimda/Cabang, status siklus); (4) tabel: judul, jenis, tanggal, status siklus (draft → dipublikasikan → pendaftaran ditutup → … → arsip — §12.4), jumlah peserta, aksi `Lihat` (ke detail event: peserta A-16, sesi A-18, nilai A-19, pengesahan A-20).
- **Aksi utama:** `Buat Event`. **State:** event draft tidak menerima pendaftaran; event arsip hanya-baca.

### A-15 — UKT, Buat/Edit Event (`/admin/ukt/baru`, `/admin/ukt/{id}/edit`) — Pola Form Event UKT

- **Aktor:** Admin. **Tujuan:** buat event UKT (F-10).
- **Layout:** satu kolom form panjang berkelompok (semua breakpoint).
- **Elemen & urutan:** (1) `<h1>` "Buat Event UKT" / "Edit Event UKT"; (2) seksi Umum: jenis (Pimda/Cabang) → judul → penyelenggara/referensi cabang → deskripsi → lokasi; (3) seksi Jadwal: jadwal event → periode pendaftaran; (4) seksi Peserta: eligibility (tingkatan yang memenuhi syarat) → kuota → dokumen syarat; (5) seksi Biaya & Kebijakan: biaya `[nilai konfigurasi — U-009]`, konfigurasi bobot/ambang/remedial `[konfigurasi — U-006, tanpa angka contoh]`, pengaturan soal per sesi `[U-007]`; (6) tombol `Simpan draft` / `Publikasikan` (publikasi membuka pendaftaran).
- **Aksi utama:** `Publikasikan`. **Aksi sekunder:** `Simpan draft`.
- **State:** perubahan event setelah dimulai harus berversi/diaudit dengan alasan (form menampilkan peringatan + field alasan bila event sudah dimulai); delegasi pembuatan UKT Cabang ke Kader/Pendekar menunggu U-005 — form ini hanya untuk Admin (tidak ada pilihan delegasi di wireframe ini).

### A-16 — UKT, Peserta & Pembayaran (`/admin/ukt/{id}/peserta`) — Pola Daftar Peserta + Verifikasi Pembayaran

- **Aktor:** Admin / petugas verifikasi (`payment.verify`). **Tujuan:** kelola peserta; review bukti pembayaran (F-11).
- **Layout:** daftar peserta (tabel) + detail peserta/pembayaran di bawah/setelah dipilih; satu kolom mobile.
- **Elemen & urutan:** (1) breadcrumb `Event UKT / [judul] / Peserta`; (2) `<h1>` "Peserta & Pembayaran"; (3) filter (status pendaftaran/pembayaran); (4) tabel peserta: nama, NBDTS, tingkatan, status pendaftaran, status pembayaran (menunggu verifikasi/terverifikasi/ditolak — §12.3), aksi `Lihat`; (5) detail peserta: data pendaftaran + bukti pembayaran (file, nominal, metode, nama pengirim, tanggal, referensi transaksi) + form keputusan: `Verifikasi` (dengan field referensi transaksi terverifikasi) / `Tolak` (+ alasan wajib) → `Simpan Keputusan`.
- **Aksi utama:** `Simpan Keputusan`. **State:** verifikasi mengubah status pendaftaran menjadi terkonfirmasi (dalam satu transaksi — bukan dua aksi terpisah); penolakan → anggota dapat mengunggah bukti baru (status kembali menunggu verifikasi selama periode memungkinkan); petugas tanpa `payment.verify` melihat daftar tetapi tombol keputusan dinonaktifkan dengan alasan (§11.3).

### A-17 — UKT, Bank Soal (`/admin/ukt/soal`) — Pola Bank Soal

- **Aktor:** Admin. **Tujuan:** bank soal kategori Keislaman/Ketapaksucian; pilihan tunggal dan esai; versi soal; pengaturan per sesi.
- **Layout:** daftar soal (filter kategori/jenis) + form soal (satu kolom).
- **Elemen & urutan:** (1) `<h1>` "Bank Soal"; (2) tombol `Tambah Soal`; (3) filter (kategori, jenis pilihan tunggal/esai, versi); (4) tabel soal: teks soal (ringkas), kategori, jenis, versi, status; (5) form soal: kategori → jenis soal → teks soal → pilihan jawaban (untuk pilihan tunggal: daftar pilihan + penanda jawaban benar) / pedoman penilaian esai (untuk esai) → versi → `Simpan`.
- **Aksi utama:** `Tambah Soal`. **State:** perubahan bank soal tidak memengaruhi ujian yang sedang berjalan (snapshot soal per attempt terkunci — F-12); soal yang sudah dipakai pada attempt terkunci tidak dapat diubah diam-diam (perubahan membuat versi baru).

### A-18 — UKT, Sesi Ujian (`/admin/ukt/{id}/ujian`) — Pola Sesi Ujian + Monitor + Nilai Esai

- **Aktor:** Admin; reviewer esai (`ukt.score.essay`). **Tujuan:** atur sesi ujian, durasi, attempt limit; monitor ujian teori; nilai esai (F-12).
- **Layout:** seksi konfigurasi sesi di atas, monitor di tengah, antrean nilai esai di bawah.
- **Elemen & urutan:** (1) `<h1>` "Sesi Ujian — [judul event]"; (2) form sesi: durasi `[konfigurasi — U-007]`, attempt limit, jadwal buka/tutup, urutan acak (bila diaktifkan) → `Simpan Pengaturan Sesi`; (3) monitor ujian: daftar peserta (nama, status attempt: terjadwal/dibuka/berlangsung/diserahkan/dinilai — §12.4, waktu submit); (4) antrean nilai esai: daftar jawaban esai menunggu penilaian → detail jawaban + pedoman + form nilai esai → `Simpan Nilai Esai`.
- **Aksi utama:** `Simpan Pengaturan Sesi`. **Aksi sekunder:** `Simpan Nilai Esai`.
- **State:** sesi belum dibuka → monitor menampilkan "Sesi belum dibuka"; attempt diserahkan → nilai objektif terhitung otomatis, esai menunggu penilaian manual (label jelas).

### A-19 — UKT, Nilai Praktik & Review (`/admin/ukt/{id}/nilai`) — Pola Monitor Nilai + Review

- **Aktor:** Admin; penanggung jawab UKT (`ukt.review`). **Tujuan:** monitor input nilai praktik penguji; review penanggung jawab; koreksi (F-13/F-14).
- **Layout:** tabel nilai per peserta + panel review.
- **Elemen & urutan:** (1) `<h1>` "Nilai Praktik & Review — [judul event]"; (2) filter (peserta, status nilai); (3) tabel: nama, NBDTS, nilai teori (status), nilai praktik (per kategori rubrik — `[struktur rubrik menunggu U-008]`), penguji, waktu input, status (nilai masuk/diperiksa/siap disahkan); (4) panel review per peserta/event: ringkasan kelengkapan + keputusan `Tandai siap disahkan` / `Kembalikan untuk koreksi` (+ alasan) → `Simpan Review`.
- **Aksi utama:** `Simpan Review`. **State:** nilai belum lengkap → tombol siap disahkan dinonaktifkan dengan alasan; koreksi setelah review → tercatat dengan alasan (nilai lama tidak dihapus).

### A-20 — UKT, Pengesahan & Hasil (`/admin/ukt/{id}/pengesahan`) — Pola Pengesahan + Publikasi Hasil

- **Aktor:** Admin / pejabat berwenang (`ukt.approve`). **Tujuan:** pengesahan pejabat; publikasi hasil; perubahan tingkatan + histori; terbitkan sertifikat hasil (F-14).
- **Layout:** ringkasan hasil di atas, daftar peserta + keputusan di bawah, panel publikasi di akhir.
- **Elemen & urutan:** (1) `<h1>` "Pengesahan & Hasil — [judul event]"; (2) ringkasan: jumlah peserta, jumlah lulus/tidak lulus `[dihitung dari konfigurasi ambang — U-006, tanpa angka di wireframe]`, jumlah belum lengkap; (3) daftar peserta: nama, NBDTS, nilai teori/praktik, hasil (lulus/tidak lulus — hanya tampil di sini sebelum publikasi, bukan di portal peserta), status pengesahan; (4) form pengesahan per peserta/kelompok: `Sahkan` / `Tolak` (+ alasan wajib untuk tolak) → `Simpan Pengesahan`; (5) setelah pengesahan: tombol `Publikasikan Hasil` (dengan konfirmasi — publikasi memicu perubahan tingkatan + penerbitan sertifikat hasil bila berlaku + notifikasi kepada anggota); (6) tautan `Terbitkan Sertifikat` (ke A-13) setelah publikasi.
- **Aksi utama:** `Simpan Pengesahan`, lalu `Publikasikan Hasil`. **State:** hasil tidak dapat dipublikasikan sebelum pengesahan (tombol publikasi dinonaktifkan dengan alasan); level tidak berubah sebelum pengesahan final (D-013); setelah publikasi → status "Hasil diterbitkan", peserta melihat hasilnya di M-08/M-09; koreksi setelah pengesahan memerlukan permission khusus + alasan.

### A-21 — Laporan (`/admin/laporan`) — Pola Laporan Organisasi

- **Aktor:** Admin. **Tujuan:** laporan anggota, tingkatan, cabang, kehadiran, prestasi, UKT, pembayaran (F-15).
- **Layout:** pemilih jenis laporan di atas (tab/selektor), filter di bawahnya, kartu ringkasan, tabel rincian; tombol ekspor di kanan atas (ke A-22).
- **Elemen & urutan:** (1) `<h1>` "Laporan"; (2) pemilih jenis laporan (anggota/tingkatan/cabang/kehadiran/prestasi/UKT/pembayaran); (3) filter (tanggal, cabang, tingkatan, status, event, kategori — sesuai jenis laporan); (4) kartu total/ringkasan; (5) tabel rincian (total dan jumlah baris cocok dengan query sumber); (6) tombol `Ekspor` (ke A-22 dengan filter yang sama).
- **Aksi utama:** `Ekspor`. **State:** filter tanpa data → pesan kosong + total `0`; laporan hanya menampilkan data sesuai permission Admin (kolom sensitif hanya bila berizin).

### A-22 — Laporan, Ekspor (`/admin/laporan/ekspor`) — Pola Ekspor

- **Aktor:** Admin. **Tujuan:** ekspor CSV/XLSX/PDF sesuai permission; filter sama dengan tampilan; kolom sensitif dibatasi; ekspor sensitif diaudit (F-15).
- **Layout:** satu kolom form ekspor.
- **Elemen & urutan:** (1) `<h1>` "Ekspor Laporan"; (2) ringkasan filter aktif (sama dengan tampilan A-21 — ditampilkan sebagai teks, dapat diubah kembali di A-21); (3) pilihan format (CSV/XLSX/PDF); (4) daftar kolom yang akan diekspor (dengan penanda kolom sensitif yang dibatasi); (5) tombol `Unduh Ekspor`; (6) setelah sukses: tautan unduh + catatan "Ekspor ini dicatat di audit log".
- **Aksi utama:** `Unduh Ekspor`. **State:** ekspor besar → pesan "Ekspor sedang disiapkan" + tautan unduh setelah selesai (queue); tanpa permission kolom sensitif → kolom itu tidak ada di daftar kolom.

### A-23 — Notifikasi (`/admin/notifikasi`) — Pola Kirim Notifikasi

- **Aktor:** Admin. **Tujuan:** kirim/kelola notifikasi in-app; template notifikasi (F-16, sisi Admin).
- **Layout:** form kirim di atas, daftar notifikasi terkirim di bawah.
- **Elemen & urutan:** (1) `<h1>` "Notifikasi (Admin)"; (2) form kirim: penerima (semua anggota / per klasifikasi / per cabang / per event — sesuai permission) → judul → pesan → tautan terkait (opsional) → template (pilih template bila ada) → tombol `Kirim Notifikasi` (dengan konfirmasi jumlah penerima); (3) daftar notifikasi terkirim: judul, penerima (agregat), waktu, status.
- **Aksi utama:** `Kirim Notifikasi`. **State:** penerima kosong (filter tidak cocok) → tombol kirim dinonaktifkan dengan alasan; kanal eksternal (email/WhatsApp/SMS) **tidak** ada di form ini (menunggu U-013).

### A-24 — Bantuan/Tiket (`/admin/bantuan`) — Pola Antrean Tiket (rekomendasi)

- **Aktor:** Admin. **Tujuan:** antrean tiket bantuan; tanggapi dan selesaikan.
- **Layout:** seperti A-12 (antrean + detail + tanggapan).
- **Elemen & urutan:** (1) `<h1>` "Bantuan / Tiket"; (2) filter status (baru/ditangani/selesai — §12.10); (3) daftar tiket: pengaju, topik (akun/data/pembayaran/teknis), waktu, status; (4) detail tiket + riwayat tanggapan; (5) form tanggapan → tombol `Kirim Tanggapan` + aksi `Tandai Selesai`.
- **Aksi utama:** `Kirim Tanggapan`. **State:** **rekomendasi — menunggu persetujuan scope; bukan rilis awal.**

### A-25 — Pengaturan (`/admin/pengaturan`) — Pola Pengaturan Organisasi

- **Aktor:** Admin. **Tujuan:** profil/identitas organisasi (data resmi), informasi pembayaran resmi, template notifikasi, pengaturan akun/password.
- **Layout:** tab/seksi pengaturan (satu kolom form per seksi).
- **Elemen & urutan:** (1) `<h1>` "Pengaturan"; (2) seksi Profil Organisasi (nama, alamat, kontak resmi — hanya data resmi); (3) seksi Informasi Pembayaran Resmi (rekening/e-wallet resmi — **hanya diisi setelah pemilik proyek memberikan data resmi, U-009**; sebelum itu field kosong dengan penanda `[PLACEHOLDER — menunggu data resmi]`); (4) seksi Template Notifikasi (daftar template + edit); (5) seksi Akun Admin (ganti password sendiri — ke S-01); (6) tombol `Simpan Pengaturan` per seksi.
- **Aksi utama:** `Simpan Pengaturan`. **State:** field pembayaran kosong → tidak ada rekening yang ditampilkan kepada anggota (M-09 menampilkan "Petunjuk pembayaran akan diumumkan" bila belum diisi — bukan rekening karangan).

### A-26 — Audit Log (`/admin/audit`) — Pola Daftar Audit (akses dibatasi)

- **Aktor:** Admin berwenang (`audit.view`). **Tujuan:** lihat audit log perubahan sensitif.
- **Layout:** filter di atas, tabel audit (desktop) / kartu (mobile).
- **Elemen & urutan:** (1) `<h1>` "Audit Log"; (2) penanda "Akses terbatas — aktivitas di halaman ini dapat dicatat"; (3) filter (tanggal, aktor, jenis aksi, entitas); (4) tabel: waktu, aktor, aksi, entitas, ringkasan perubahan (tanpa password/token/data pribadi lengkap); (5) pagination.
- **Aksi:** filter/pagination (tidak ada aksi ubah — audit log hanya-baca). **State:** tanpa permission `audit.view` → halaman akses ditolak (§11.2); filter tanpa hasil → pesan kosong.

### A-27 — Backup & Kesehatan Sistem (`/admin/sistem`) — Pola Operasional Sistem

- **Aktor:** Admin berwenang (`backup.manage`). **Tujuan:** backup/restore; kesehatan sistem dasar.
- **Layout:** dua seksi: (1) Kesehatan sistem, (2) Backup & restore; satu kolom.
- **Elemen & urutan:** (1) `<h1>` "Backup & Kesehatan Sistem"; (2) seksi Kesehatan: status antrean verifikasi, Job gagal, status queue/scheduler (ringkas, tanpa detail internal sensitif); (3) seksi Backup: tombol `Buat Backup` (database + file privat) + daftar backup sebelumnya (waktu, ukuran, status) + tombol `Pulihkan` per backup (dengan konfirmasi + peringatan — restore hanya oleh Admin berwenang, dengan rencana pemulihan); (4) catatan jadwal backup (mengikuti U-015 — tanpa angka yang dikarang).
- **Aksi utama:** `Buat Backup`. **Aksi sekunder:** `Pulihkan`.
- **State:** backup gagal → pesan error + tautan ke kesehatan sistem; tanpa permission → halaman akses ditolak (§11.2).

---

## 9. Halaman sistem / pendukung — S-01 s.d. S-06

### S-01 — Ganti Password (`/pengaturan/password`)

- **Aktor:** Semua akun. **Tujuan:** ganti password sendiri; wajib ganti password sementara saat login pertama (F-02).
- **Layout:** kartu form terpusat (shell dashboard §2.2 bila sudah login; shell publik minimal bila dalam alur paksa ganti password pertama — tanpa sidebar sampai password diganti).
- **Elemen & urutan:** (1) `<h1>` "Ganti Password"; (2) penjelasan (bila dari password sementara: "Anda memakai password sementara — wajib mengganti password sebelum memakai portal"); (3) field `Password saat ini` (tidak ditampilkan bila dari password sementara yang sudah diverifikasi lewat login — mengikuti alur F-02; bila ragu, tampilkan dan validasi); (4) field `Password baru` (+ indikator kebijakan kekuatan password — kebijakan menunggu N-008, jadi indikator menampilkan syarat yang berlaku dari konfigurasi, tanpa angka yang dikarang di wireframe); (5) field `Konfirmasi password baru`; (6) tombol `Simpan Password Baru`.
- **Aksi utama:** `Simpan Password Baru`. **State:** password baru tidak memenuhi kebijakan → pesan validasi per syarat; sukses → pesan sukses + status akun menjadi aktif (bila dari aktivasi) + redirect ke dashboard; sesi lama diinvalidasi setelah ganti password via reset (F-03).

### S-02 — Reset Password, Tautan Token (`/reset-password/{token}`)

- **Aktor:** Pengunjung (pemegang tautan reset). **Tujuan:** form password baru via token satu kali pakai + kedaluwarsa (F-03a).
- **Layout:** kartu form terpusat seperti P-08/P-09 (shell publik).
- **Elemen & urutan:** (1) `<h1>` "Atur Ulang Password"; (2) field `Password baru`; (3) field `Konfirmasi password baru`; (4) tombol `Simpan Password Baru`; (5) tautan `Kembali ke Masuk`.
- **Aksi utama:** `Simpan Password Baru`. **State:** token dipakai/kedaluwarsa → halaman menampilkan "Tautan reset sudah tidak berlaku" + tombol `Minta tautan baru` (ke P-09) — tanpa menyebut apakah token pernah valid untuk akun mana; sukses → pesan sukses + redirect ke login.

### S-03 — Akses Ditolak (403)

- **Aktor:** Semua akun. **Tujuan:** halaman unauthorized yang jelas bila permission tidak mencukupi.
- **Layout:** kartu pesan terpusat (shell sesuai konteks: dashboard bila sudah login, publik bila belum).
- **Elemen & urutan:** (1) `<h1>` "Tidak Memiliki Akses"; (2) pesan aman (lihat §11.2 — tanpa membocorkan data, tanpa menyebut nama halaman/resource yang dituju secara rinci bila itu membocorkan keberadaan data); (3) tombol `Kembali ke Dashboard` (bila login) / `Kembali ke Beranda`; (4) tautan `Hubungi Admin` (tanpa menampilkan kontak pribadi Admin — memakai kanal organisasi resmi bila tersedia).
- **Aksi utama:** `Kembali ke Dashboard` / `Kembali ke Beranda`. **State:** halaman ini tampil untuk semua penolakan permission (bukan pesan error teknis yang berbeda-beda per resource).

### S-04 — Tidak Ditemukan (404)

- **Aktor:** Semua. **Tujuan:** halaman not found.
- **Layout:** kartu pesan terpusat (shell publik atau dashboard sesuai konteks).
- **Elemen & urutan:** (1) `<h1>` "Halaman Tidak Ditemukan"; (2) pesan singkat; (3) tombol `Kembali ke Beranda` / `Kembali ke Dashboard`; (4) tautan pencarian/navigasi utama.
- **Aksi utama:** `Kembali ke Beranda`. **State:** 404 tidak membocorkan apakah resource ada tetapi tidak berhak diakses — bila resource ada tetapi tanpa permission, tampilkan 403 (S-03), bukan 404 yang menyesatkan, kecuali kebijakan keamanan menetapkan sebaliknya (diputuskan di Tahap 04; wireframe ini mencatat pilihannya).

### S-05 — Bantuan, Ajukan Tiket (`/bantuan`) — rekomendasi

- **Aktor:** Anggota. **Tujuan:** form ajukan tiket kendala akun/data/pembayaran/teknis.
- **Layout:** satu kolom form (shell dashboard §2.2).
- **Elemen & urutan:** (1) `<h1>` "Ajukan Bantuan"; (2) field topik (akun/data/pembayaran/teknis) → judul → deskripsi → lampiran (opsional) → tombol `Kirim Tiket`; (3) setelah sukses: pesan sukses + nomor tiket (bila sistem tiket aktif) + tautan `Lihat tiket saya` (bila ada).
- **Aksi utama:** `Kirim Tiket`. **State:** **rekomendasi — menunggu persetujuan scope; bukan rilis awal.** Bila belum aktif, menu/tombol ke halaman ini tidak tampil (bukan halaman kosong).

### S-06 — Kebijakan Privasi (`/kebijakan-privasi`)

- **Aktor:** Pengunjung. **Tujuan:** dokumen kebijakan privasi organisasi.
- **Layout:** satu kolom artikel (shell publik §2.1), seperti P-02/P-03.
- **Elemen & urutan:** (1) `<h1>` "Kebijakan Privasi"; (2) isi dokumen kebijakan; (3) tanggal berlaku dokumen (bila ada).
- **Aksi:** — (halaman baca). **State:** menunggu keputusan U-020 — isi menunggu dokumen kebijakan; sampai ada dokumen resmi, tampilkan `[PLACEHOLDER — kebijakan privasi menunggu dokumen resmi dari pemilik proyek]`, bukan teks kebijakan karangan.

---

## 10. Pola halaman (dipakai lintas wireframe di atas)

Pola ini adalah **ringkasan susunan** agar wireframe per halaman di §4–§9 tidak mengulang definisi yang sama. Halaman yang merujuk ke pola memakai susunan pola itu **plus** variasi spesifik yang sudah ditulis di halaman tersebut.

| # | Pola | Halaman yang memakai | Susunan baku |
|---|---|---|---|
| W-01 | Daftar + Filter | M-02, M-04, M-08 (bagian daftar), K-01, K-08, A-02, A-14 | Judul → aksi tambah (bila ada) → pencarian/filter → daftar (tabel desktop / kartu mobile) → pagination. |
| W-02 | Detail + Lampiran/Panel Info | M-03, M-05, M-11, K-10, K-02 | Breadcrumb → judul → metadata → isi → panel info/lampiran → kembali ke daftar. |
| W-03 | Daftar + Form (tambah/edit) | M-06, M-07, K-06, A-08, A-09, A-10, A-11 | Judul → tombol tambah → filter → daftar (dengan status) → form satu kolom (field berurutan, berlabel) → simpan/kirim. |
| W-04 | Form Panjang (satu kolom) | A-03, A-15, K-09, S-01, S-02, P-08, P-09 | Judul → penjelasan singkat → field berkelompok (satu kolom, urutan logis) → aksi utama di akhir form → tautan kembali/batal. |
| W-05 | Antrean Review | A-12, A-13, A-24 | Judul → filter status → daftar antrean → detail pengajuan → form keputusan (pilihan + alasan wajib bila menolak/perlu perbaikan) → simpan keputusan. |
| W-06 | Laporan + Ekspor | K-07, PD-01, A-21, A-22 | Judul → pemilih jenis/filter → kartu ringkasan → tabel rincian → ekspor (filter sama dengan tampilan). |
| W-07 | Ujian (khusus) | M-10 | Header ujian (timer + autosave) → panel navigasi soal → soal saat ini → sebelumnya/berikutnya → kirim jawaban (konfirmasi). Sidebar disembunyikan selama ujian. |
| W-08 | Penilaian UKT (peran) | PD-03, A-18 (esai), A-19, A-20 | Penanda peran → daftar peserta (dengan status nilai) → form penilaian/review/pengesahan per peserta → riwayat keputusan. |
| W-09 | Detail Anggota + Tab + Aksi Status | A-04, A-07 (detail cabang) | Breadcrumb → judul + label status → profil → tab rincian → panel aksi (konfirmasi + alasan untuk aksi sensitif). |
| W-10 | Pesan Sistem (terpusat) | P-08/P-09 (form), S-03, S-04 | Kartu terpusat → judul → pesan → satu aksi utama kembali → tautan sekunder. |

---

## 11. Variasi permission states

Prinsip yang mengikat semua wireframe di atas (AGENTS.md §4; PERMISSION-MATRIX.md §1): **menyembunyikan menu bukan keamanan.** Setiap halaman, API, unduhan, ekspor, dan tindakan tulis diperiksa di backend. Yang diuraikan di sini hanyalah **bagaimana penolakan itu tampil** — bukan pengganti pemeriksaan backend.

### 11.1 Menu tersembunyi vs akses ditolak — kapan memakai yang mana

| Situasi | Tampilan | Alasan |
|---|---|---|
| Menu/modul di luar permission klasifikasi (mis. Siswa membuka menu Cabang Latihan; anggota biasa membuka menu Admin) | **Menu tidak ditampilkan** di sidebar. | Mengurangi kebingungan; menu hanya menampilkan yang dapat dipakai. |
| Akses langsung via URL/API ke halaman di luar permission (mis. Siswa mengetik `/cabang` atau `/admin/anggota`) | **Halaman S-03 (403)** — "Tidak Memiliki Akses" + tombol kembali. Backend menolak; tidak ada data halaman yang dimuat. | Pengguna mungkin mengetik URL lama atau mengikuti tautan kedaluwarsa; penolakan harus jelas, bukan halaman kosong atau error teknis. |
| Menu tampil karena permission teknis per akun/event (mis. PD-03 untuk Pendekar tanpa peran UKT pada event itu) | **Menu tidak tampil** untuk event/peran itu; bila tautan diikuti, tampil S-03. | Peran fungsional UKT diberikan per event (U-011); ketiadaan peran = ketiadaan menu. |
| Data dalam halaman yang sebagian di luar permission (mis. evaluasi sensitif di K-06, hasil ujian sebelum publikasi di M-11/A-20) | **Baris/kolom tidak tampil atau menampilkan penanda terbatas** (lihat §11.2), bukan seluruh halaman ditolak. | Pengguna berhak atas halaman itu, tetapi tidak atas semua baris di dalamnya. |

### 11.2 Pesan "tidak memiliki akses" yang aman (tanpa membocorkan data)

Aturan untuk semua pesan penolakan (S-03, penanda terbatas di dalam halaman, dan pesan pada aksi yang dinonaktifkan):

1. **Pesan baku:** "Anda tidak memiliki akses ke halaman ini." / "Anda tidak memiliki akses ke data ini." — tanpa menyebut nama resource, ID, atau keberadaan data yang dituju (mis. jangan menulis "Cabang [nama] tidak ditemukan" bila yang terjadi adalah penolakan akses; jangan menulis "Anggota dengan NBDTS 12.145 tidak ada" pada pencarian yang tidak berwenang).
2. **Tanpa data pribadi orang lain** dalam pesan penolakan (tanpa nama, NBDTS, alamat, atau nilai).
3. **Tindakan yang ditawarkan:** tombol kembali (Dashboard/Beranda) + arahan menghubungi Admin melalui kanal organisasi resmi — tanpa menampilkan kontak pribadi Admin.
4. **Contoh penanda terbatas di dalam halaman:**
   - Evaluasi sensitif (K-06, PD-02): baris menampilkan "Evaluasi terbatas — hanya untuk pihak berwenang" tanpa isi catatan, nama penilai yang sensitif, atau rubrik.
   - Dokumen privat (K-10, M-03, A-12/A-13): "Dokumen tidak tersedia untuk Anda" tanpa tautan unduh dan tanpa nama file asli bila nama file itu sendiri sensitif.
   - Hasil ujian sebelum publikasi (M-10, M-11, A-20): peserta melihat "Hasil akan diumumkan setelah pengesahan/publikasi" — bukan nilai kosong, bukan nilai sebagian.
   - Cabang di luar tanggung jawab (K-02): "Anda tidak memiliki akses ke cabang ini." tanpa profil/roster cabang itu.
5. **Log:** penolakan akses yang berulang/mencurigakan dapat dicatat di audit log (tanpa data pribadi lengkap) — ini urusan backend (SECURITY-BOUNDARIES.md), bukan tampilan.

### 11.3 Aksi dinonaktifkan dengan alasan (bukan tombol mati tanpa penjelasan)

Bila aksi tidak dapat dipakai **untuk pengguna ini pada saat ini**, tombol ditampilkan dalam keadaan dinonaktifkan **dengan alasan yang terlihat di dekatnya** (teks kecil di bawah/di samping tombol, atau tooltip yang juga dapat dibaca keyboard — bukan hanya `title` hover). Contoh yang sudah dipakai di wireframe per halaman:

| Aksi dinonaktifkan | Alasan yang tampil |
|---|---|
| `Daftar` UKT — tidak memenuhi syarat tingkatan (M-08/M-09) | "Tingkatan Anda belum memenuhi syarat event ini." |
| `Daftar` kegiatan — kuota penuh / di luar periode (M-05) | "Kuota penuh." / "Periode pendaftaran sudah berakhir." |
| `Publikasikan Hasil` — belum disahkan (A-20) | "Hasil belum disahkan — publikasi menunggu pengesahan." |
| `Sahkan` — nilai belum lengkap (A-20, PD-03) | "Nilai belum lengkap." |
| `Simpan Keputusan` verifikasi pembayaran — tanpa `payment.verify` (A-16) | "Anda tidak memiliki izin verifikasi pembayaran." |
| `Edit` prestasi yang sudah disetujui (M-06) | Tidak ada tombol edit; baris menampilkan label "Disetujui" (perubahan memerlukan jejak/audit). |
| `Edit` sesi lampau (K-04) | "Sesi sudah berlalu — tidak dapat diubah." |
| `Simpan` konfigurasi yang menghilangkan seluruh akses Admin (A-06) | "Perubahan ini akan menghilangkan seluruh akses Admin — tidak dapat disimpan." |
| `Kirim Notifikasi` — penerima kosong (A-23) | "Tidak ada penerima yang cocok dengan filter." |

**Yang tidak dilakukan:** menonaktifkan tombol tanpa alasan; menyembunyikan tombol aksi utama tanpa penjelasan ke mana aksi itu pergi; menampilkan tombol aksi yang tidak pernah dapat dipakai oleh klasifikasi itu (tombol seperti itu tidak dirender sama sekali — lihat §11.1).

---

## 12. Katalog status states (dipakai oleh wireframe per halaman)

Status di bawah merujuk ke state machine `USER-FLOWS.md` §19. Wireframe per halaman hanya menyebut label status yang relevan; katalog ini menetapkan **tampilan** label itu (teks + penanda visual netral — warna final menunggu DESIGN-TOKENS.md; wireframe tidak menetapkan kode warna).

### 12.1 Akun (`accounts.account_status` — USER-FLOWS §19.1)

| Status | Tampilan | Di halaman |
|---|---|---|
| Menunggu aktivasi | Label "Menunggu aktivasi" pada profil/dashboard; pengguna diarahkan ke alur aktivasi (F-02) — portal tidak menampilkan ringkasan data sampai aktif. | M-01, M-12, A-02, A-04 |
| Aktif | Label "Aktif"; dashboard normal. | Semua dashboard |
| Ditangguhkan | **Bukan dashboard normal:** halaman penolakan "Akun Anda ditangguhkan — hubungi Admin" + tombol `Kembali ke Beranda`; tidak ada ringkasan data, menu, atau notifikasi yang tampil. Sesi aktif yang masih berlaku juga ditolak (TEST-STRATEGY §4). | M-01, P-08 (pesan saat login) |
| Nonaktif / diarsipkan | Sama dengan ditangguhkan (pesan + arahan Admin); NBDTS tetap sama dan tidak dipakai ulang. | M-01, A-04 |
| Terkunci | Pesan "Akun terkunci sementara — hubungi Admin / coba lagi setelah jeda" (sesuai konfigurasi N-006); tombol kembali. | P-08 |

### 12.2 Konten — draft / terjadwal / terbit / kedaluwarsa / arsip (USER-FLOWS §19.2)

| Status | Tampilan |
|---|---|
| Draft | Label "Draft" (hanya di Admin/penulis); **tidak tampil** di publik/portal anggota. |
| Terjadwal | Label "Terjadwal — terbit pada [tanggal]" (Admin/penulis saja). |
| Terbit | Label "Terbit"; tampil ke publik/peserta sesuai audience. |
| Kedaluwarsa | Label "Kedaluwarsa"; tidak tampil publik; Admin dapat mengarsipkan atau menerbitkan ulang. |
| Arsip | Label "Arsip"; tidak tampil publik; halaman detail Admin hanya-baca (tombol edit dinonaktifkan dengan alasan). |

Berlaku untuk: materi (M-02/M-03, A-08), kegiatan (P-04, M-04/M-05, A-09), pengumuman (P-01, A-10), galeri (P-05, A-11).

### 12.3 Pembayaran (`payments.payment_status` — USER-FLOWS §19.9; F-11)

| Status | Tampilan (peserta — M-09) | Tampilan (petugas — A-16) |
|---|---|---|
| Menunggu pembayaran | "Menunggu pembayaran — silakan ikuti petunjuk pembayaran dan unggah bukti." + form unggah bukti. | "Menunggu pembayaran" pada tabel peserta. |
| Menunggu verifikasi | "Bukti pembayaran sudah diunggah — menunggu verifikasi petugas." Unggah bukti **tidak** mengubah label menjadi terverifikasi. | "Menunggu verifikasi" + tombol keputusan aktif (bila berizin). |
| Terverifikasi | "Pembayaran terverifikasi — pendaftaran terkonfirmasi." | "Terverifikasi" + referensi transaksi terverifikasi + reviewer/waktu. |
| Ditolak | "Pembayaran ditolak — [alasan]. Silakan unggah bukti baru." + form unggah bukti baru. | "Ditolak" + alasan + riwayat unggahan. |

### 12.4 UKT — pendaftaran, event, ujian, hasil (USER-FLOWS §19.7–§19.11; F-10 s.d. F-14)

| Status | Tampilan |
|---|---|
| Event: draft / dipublikasikan (pendaftaran dibuka) / pendaftaran ditutup / siap ujian / teori-praktik berlangsung / review nilai / disahkan / hasil diterbitkan / arsip | Label status siklus pada A-14/A-15; pada M-08 hanya event "dipublikasikan + pendaftaran dibuka" yang tampil sebagai kesempatan mendaftar. |
| Pendaftaran: terdaftar → menunggu pembayaran → pembayaran terverifikasi → terkonfirmasi → mengikuti ujian → selesai; alternatif: batal; tidak lulus (setelah hasil diterbitkan) | Label + panel status pada M-09; tabel status pada A-16. |
| Ujian teori (attempt): terjadwal → dibuka → berlangsung → diserahkan → dinilai → selesai | Label pada M-10 (sebelum/diselama/sesudah ujian) dan monitor A-18. |
| Hasil UKT: nilai masuk → diperiksa penanggung jawab → disahkan/ditolak pejabat → diterbitkan | Label pada A-19/A-20/PD-03 (internal); peserta hanya melihat hasil **setelah diterbitkan** — label peserta: "Lulus" / "Tidak lulus" / "Menunggu pengesahan" (sebelum diterbitkan, peserta melihat "Menunggu pengesahan/publikasi", bukan nilai). |

### 12.5 Prestasi, sertifikat, jurnal (USER-FLOWS §19.4–§19.6; F-07/F-08/F-18)

| Entitas | Status | Tampilan |
|---|---|---|
| Prestasi | draft / menunggu verifikasi / disetujui / perlu perbaikan / ditolak / arsip | Label pada M-06 dan A-12; "perlu perbaikan"/"ditolak" selalu disertai alasan Admin. |
| Sertifikat | draft / menunggu verifikasi / terverifikasi / perlu perbaikan / ditolak / dicabut | Label pada M-07 dan A-13; "dicabut" tercermin pada verifikasi publik (P-10) bila QR dipakai. |
| Jurnal | draft / diajukan / disetujui / perlu revisi / arsip | Label pada K-08/K-09/K-10; "perlu revisi" disertai alasan reviewer. |

### 12.6 Cabang & afiliasi (USER-FLOWS §19.3)

| Status | Tampilan |
|---|---|
| Cabang: aktif / nonaktif / arsip | Label pada K-01/K-02/A-07; cabang arsip tidak menerima sesi/pendaftaran baru; histori anggota tetap ada. |
| Afiliasi: aktif / berakhir | Label pada roster K-03 + histori afiliasi (cabang lama/baru, tanggal efektif). |

### 12.7 Data kosong (empty state) — semua halaman daftar

Pola baku (dipakai di semua halaman daftar di §4–§9): area daftar menampilkan **pesan kosong yang menjelaskan + satu aksi yang relevan**, bukan ruang kosong:

- "Belum ada [entitas] — [aksi yang disarankan]." Mis. M-06: "Belum ada prestasi — Tambah Prestasi"; M-13: "Belum ada notifikasi"; P-04: "Belum ada kegiatan yang diterbitkan."
- Filter tanpa hasil: "Tidak ada [entitas] yang cocok dengan filter." + tombol `Hapus filter`.
- Widget dashboard kosong (anggota baru): pesan kosong + tautan ke halaman terkait (§3).
- **Yang tidak dilakukan:** menampilkan tabel kosong dengan header saja; menampilkan `0` tanpa label; menampilkan pesan kosong yang menyalahkan pengguna.

### 12.8 Loading state

- **Halaman penuh (navigasi):** indikator loading + teks "Memuat…" (skeleton teks sederhana — bukan spinner tanpa teks, agar terbaca screen reader; lihat §13).
- **Widget dashboard:** tiap widget menampilkan "Memuat…" secara independen — widget lain tetap tampil (tidak ada satu loading yang memblokir seluruh dashboard).
- **Tombol submit:** tombol dinonaktifkan + label berubah ("Menyimpan…", "Mengirim…", "Memeriksa…") sampai respons kembali; submit ganda dicegah (submit ujian bersifat idempotent — F-12).
- **Autosave ujian (M-10):** status autosave selalu terlihat ("Tersimpan otomatis — [waktu]" / "Menyimpan…" / "Koneksi terputus — akan dikirim ulang").

### 12.9 Error state

- **Error muat halaman/widget:** pesan "Tidak dapat memuat [konten]. Silakan coba lagi." + tombol `Muat ulang` (per widget bila widget independen; per halaman bila halaman gagal total). Tanpa detail teknis internal (tanpa stack trace, tanpa pesan database).
- **Error validasi form:** pesan per field di bawah field yang bermasalah + ringkasan error di atas form dengan tautan ke field pertama yang bermasalah (lihat §13.5); field bermasalah ditandai secara visual **dan** teks (bukan warna saja).
- **Error jaringan saat ujian (M-10):** pesan + autosave tetap berjalan (§12.8); submit ulang aman (idempotent).
- **Error aksi sensitif (mis. gagal menyimpan pengesahan):** pesan "Perubahan tidak tersimpan — silakan coba lagi." + data form tetap ada (tidak hilang).

### 12.10 Notifikasi & tiket (USER-FLOWS §19.12–§19.13)

| Status | Tampilan |
|---|---|
| Notifikasi: belum dibaca / dibaca | Penanda belum dibaca (titik/label "Baru") pada M-13 + penanda jumlah pada lonceng header; setelah dibaca, penanda hilang. |
| Tiket bantuan (bila disetujui): baru / ditangani / selesai | Label pada A-24/S-05; tiket selesai tidak dapat ditanggapi lagi tanpa membuka kembali (bila kebijakan mengizinkan — menunggu keputusan scope). |

---

## 13. Aksesibilitas dasar & navigasi keyboard (per pola halaman)

Aturan di bawah berlaku untuk **semua** halaman; §13.6 menambahkan aturan khusus halaman ujian teori (M-10). Nilai ambang kontras, ukuran fokus, dan token final ditetapkan di `DESIGN-TOKENS.md` — wireframe ini menetapkan **perilaku**, bukan nilai piksel/warna.

### 13.1 Aturan umum (semua pola W-01 s.d. W-10)

1. **Skip link:** setiap halaman (publik, dashboard, Admin) diawali skip link "Lewati ke konten utama" yang terlihat saat difokuskan keyboard dan memindahkan fokus ke `<h1>`/konten utama. Pada shell dashboard, skip link kedua "Lewati ke navigasi" disediakan bila navigasi panjang.
2. **Urutan tab logis:** urutan tab mengikuti urutan visual dan urutan elemen yang ditulis di wireframe per halaman (atas → bawah, kiri → kanan pada desktop; pada mobile mengikuti urutan menumpuk). Tidak ada elemen yang dapat difokuskan yang tersembunyi secara visual tetapi tetap dalam urutan tab, dan sebaliknya.
3. **Focus visible:** setiap elemen interaktif (tautan, tombol, field, tab, baris yang dapat dipilih) menampilkan indikator fokus yang jelas saat difokuskan keyboard — berbeda dari keadaan hover dan tidak mengandalkan warna saja.
4. **Satu `<h1>` per halaman** dengan judul yang sama dengan judul yang tampil; heading berikutnya berurutan (`<h2>` untuk seksi, `<h3>` untuk sub-seksi) tanpa melompat level.
5. **Label form:** setiap field memiliki `<label>` yang terlihat dan terhubung ke field-nya; field wajib ditandai dengan teks "(wajib)" — bukan hanya tanda bintang tanpa penjelasan; pesan error terhubung ke field (`aria-describedby`) dan disebutkan saat field difokuskan.
6. **Kontras:** teks dan ikon bermakna memenuhi kontras minimum terhadap latarnya; status tidak disampaikan dengan warna saja — setiap label status selalu disertai **teks** (mis. "Lulus", "Menunggu verifikasi", bukan hanya titik berwarna). Ini berlaku untuk semua label di §12.
7. **Target sentuh/klik:** tombol dan tautan cukup besar untuk sentuhan pada mobile; tautan yang berdekatan tidak saling menempel.
8. **Tidak ada jebakan keyboard:** drawer sidebar (mobile), modal konfirmasi, dan menu tarik-turun dapat dibuka dan ditutup dengan keyboard (`Esc` menutup; fokus kembali ke tombol pemicu saat ditutup); fokus tidak terjebak di dalam komponen apa pun kecuali selama modal/drawer terbuka — dan setelah ditutup, fokus kembali ke pemicu.
9. **Konten dinamis:** perubahan status yang penting (autosave, notifikasi baru, hasil submit) diumumkan lewat live region yang sopan (`aria-live="polite"`) — tanpa mengalihkan fokus pengguna secara tiba-tiba. Timer ujian adalah pengecualian yang diatur di §13.6.
10. **Gambar/media:** semua gambar bermakna memiliki alt text; gambar dekoratif murni ditandai dekoratif (alt kosong); poster/konten galeri tanpa alt text tidak diterbitkan (A-11).

### 13.2 Per pola halaman

| Pola | Aksesibilitas khusus |
|---|---|
| W-01 Daftar + Filter (M-02, M-04, K-01, A-02, A-14, dsb.) | Filter adalah form dengan label; tombol `Hapus filter` dapat difokuskan; tabel memakai header kolom (`<th scope>`) dan judul tabel/caption; pagination adalah daftar tautan dengan penanda halaman aktif (`aria-current="page"`); kartu yang dapat diklik juga menyediakan tautan teks yang dapat difokuskan (kartu bukan satu-satunya target). |
| W-02 Detail + Lampiran (M-03, M-05, K-10) | Breadcrumb adalah daftar tautan dengan penanda halaman saat ini (`aria-current="page"`); tautan unduh menyebut nama file dan jenisnya; panel info memakai daftar definisi/heading, bukan teks tanpa struktur. |
| W-03 Daftar + Form (M-06, M-07, K-06) | Form tambah/edit berada setelah daftar dalam urutan tab (atau pada halaman sendiri — bila pada halaman sendiri, tombol `Kembali` berada sebelum form dalam urutan tab); field unggah file memiliki label + deskripsi jenis/ukuran yang diterima; pesan validasi per field (§12.9). |
| W-04 Form Panjang (A-03, A-15, K-09, P-08, P-09, S-01, S-02) | Form satu kolom agar urutan tab = urutan baca; seksi form memakai `<fieldset>`/`<legend>` atau heading seksi; tombol utama di akhir form; tombol `Batal` tidak menghapus data tanpa konfirmasi bila ada perubahan; halaman login: pesan error generik (§4, P-08) dibacakan saat tampil. |
| W-05 Antrean Review (A-12, A-13, A-24) | Daftar antrean dan detail adalah dua wilayah yang dapat dinavigasi keyboard secara terpisah; memilih item antrean memindahkan fokus ke heading detail (dengan pengumuman yang sopan); field alasan wajib diberi label dan pesan bila kosong. |
| W-06 Laporan + Ekspor (K-07, PD-01, A-21, A-22) | Filter memakai label; tabel laporan memakai header kolom + caption; tombol ekspor menyebut format file yang akan diunduh; ringkasan total memakai teks, bukan hanya angka tanpa label. |
| W-07 Ujian (M-10) | Lihat §13.6. |
| W-08 Penilaian UKT (PD-03, A-18, A-19, A-20) | Form penilaian per peserta memakai fieldset per peserta dengan legend nama peserta; tombol keputusan (`Sahkan`/`Tolak`) selalu disertai alasan (untuk tolak/kembalikan) dan dialog konfirmasi yang dapat diakses keyboard; nilai yang hanya-baca ditampilkan sebagai teks, bukan field yang dinonaktifkan tanpa label. |
| W-09 Detail Anggota + Tab (A-04, A-07) | Tab memakai pola tab yang dapat diakses keyboard (panah kiri/kanan berpindah tab, `Tab` masuk ke panel); panel aksi sensitif memakai dialog konfirmasi dengan fokus yang dikelola (§13.1 poin 8). |
| W-10 Pesan Sistem (S-03, S-04) | Pesan utama adalah heading; tombol kembali adalah aksi pertama dalam urutan tab setelah pesan. |

### 13.3 Navigasi sidebar/hamburger (shell §2.2/§2.3)

- Tombol hamburger memiliki label yang berubah sesuai keadaan ("Buka menu" / "Tutup menu") dan penanda keadaan terbuka/tertutup (`aria-expanded`).
- Menu aktif ditandai dengan `aria-current="page"` dan teks penanda (bukan warna saja).
- Pada mobile, drawer yang terbuka: fokus masuk ke drawer; `Esc` atau tombol tutup mengembalikan fokus ke tombol hamburger; latar belakang tidak dapat difokuskan selama drawer terbuka (tetapi tidak ada jebakan permanen — drawer selalu dapat ditutup).
- Kartu identitas di sidebar bukan tautan yang menyesatkan — nama/NBDTS adalah teks; tautan ke profil tersedia sebagai item menu yang jelas ("Profil Saya").

### 13.4 Notifikasi (lonceng header, M-13, A-23)

- Ikon lonceng adalah tombol dengan label "Notifikasi, [jumlah] belum dibaca" (jumlah dibacakan, bukan hanya penanda visual).
- Panel/dropdown notifikasi dapat dibuka/ditutup dengan keyboard; tiap item adalah tautan yang dapat difokuskan.

### 13.5 Form & error (berlaku untuk semua form)

- Pesan error ringkas di atas form mencantumkan jumlah error + tautan ke tiap field bermasalah; mengklik tautan memindahkan fokus ke field itu.
- Field bermasalah ditandai dengan teks error di bawah field **dan** penanda visual (bukan warna saja).
- Password: tombol tampil/sembunyikan password berlabel ("Tampilkan password" / "Sembunyikan password"); field password tidak pernah terisi otomatis dengan nilai yang dapat dibaca.
- Field terkunci (M-12, A-04): ditampilkan sebagai teks hanya-baca dengan label "Tidak dapat diubah" — bukan sebagai field input yang dinonaktifkan tanpa penjelasan (field yang dinonaktifkan tanpa label membingungkan screen reader).

### 13.6 Halaman ujian teori (M-10) — aturan khusus

Halaman ujian memiliki risiko aksesibilitas tertinggi (tekanan waktu + autosave + navigasi soal), sehingga aturannya ditulis eksplisit:

1. **Timer:** timer menampilkan sisa waktu sebagai teks ("Sisa waktu: [jam:menit:detik]") yang diperbarui tanpa mengalihkan fokus; timer **tidak** diumumkan berulang kali oleh screen reader (live region timer dimatikan/dibuat sopan — hanya peringatan pada ambang yang ditetapkan konfigurasi, mis. "5 menit tersisa", yang diumumkan sekali). Zona waktu ujian: Asia/Jakarta.
2. **Autosave:** status autosave ("Tersimpan otomatis — [waktu]") ditampilkan sebagai teks di header ujian dan diperbarui secara sopan (live region `polite`); kegagalan autosave menampilkan pesan yang jelas + instruksi ("Koneksi terputus — jawaban Anda tersimpan dan akan dikirim ulang otomatis").
3. **Tanpa jebakan keyboard:** pengguna dapat berpindah antar soal, panel navigasi soal, dan tombol aksi hanya dengan keyboard (`Tab`/`Shift+Tab`, panah pada pilihan jawaban); tidak ada komponen yang mengunci fokus; dialog konfirmasi `Kirim jawaban` dapat ditutup dengan `Esc` (jawaban tidak hilang).
4. **Pilihan jawaban:** tiap pilihan adalah kontrol radio/checkbox dengan label yang terhubung; jawaban esai adalah textarea berlabel dengan petunjuk jumlah kata/karakter bila ada (dari konfigurasi soal — tanpa angka yang dikarang di wireframe).
5. **Panel navigasi soal:** daftar nomor soal adalah tombol-tombol yang dapat difokuskan, masing-masing berlabel "Soal [n] — [dijawab/belum dijawab/ditandai]"; soal yang belum dijawab tidak hanya ditandai warna.
6. **Submit:** tombol `Kirim jawaban` membuka dialog konfirmasi yang menyebutkan jumlah soal belum dijawab (teks); konfirmasi submit bersifat idempotent (submit berulang tidak menggandakan hasil); setelah submit, fokus dipindahkan ke pesan konfirmasi "Jawaban sudah diserahkan".
7. **Waktu habis:** submit otomatis menampilkan pesan yang jelas dan memindahkan fokus ke pesan itu; pengguna tidak kehilangan jawaban yang sudah tersimpan otomatis.
8. **Sidebar disembunyikan selama ujian** (§5, M-10) — tetapi tautan keluar ujian yang aman (`Keluar ujian`, dengan konfirmasi) selalu tersedia dan dapat dijangkau keyboard; tidak ada jalan keluar yang hanya berupa klik logo.

---

## 14. Komponen bersama vs komponen khusus

Komponen visual (nama, varian, dan token) dirinci di `COMPONENT-INVENTORY.md` (Bagian B). Tabel ini menetapkan **pemakaian** komponen di wireframe — halaman/pola mana memakai komponen bersama, dan mana yang memakai komponen khusus — agar tidak ada perbedaan visual yang tidak beralasan (Tahap 03 poin 8).

### 14.1 Komponen bersama (dipakai di banyak halaman/pola — satu tampilan, satu perilaku)

| Komponen bersama | Dipakai pada |
|---|---|
| Header Publik + Footer Publik (shell §2.1) | P-01 s.d. P-07, P-10, S-02, S-04, S-06 |
| Header Dashboard + Sidebar hamburger (shell §2.2) | M-01 s.d. M-13, K-01 s.d. K-10, PD-01 s.d. PD-03, S-01, S-05 |
| Header Admin + Sidebar Admin (shell §2.3) | A-01 s.d. A-27 |
| Kartu identitas anggota (nama, NBDTS, klasifikasi + Melati [teks]) | M-01 (semua klasifikasi), M-12, sidebar dashboard |
| Kartu ringkasan/statistik | M-01, A-01, K-07, PD-01, A-21 |
| Label status (teks + penanda — §12) | Semua halaman yang menampilkan status (M-06/M-07/M-08/M-09, K-06/K-08, A-12/A-13/A-14/A-16/A-18/A-19/A-20) |
| Tabel daftar + filter + pagination (W-01) | M-02, M-04, K-01, K-08, A-02, A-14, A-21, A-26 |
| Form satu kolom + pesan validasi (W-04) | P-08, P-09, S-01, S-02, A-03, A-15, K-09 |
| Dialog konfirmasi (aksi sensitif) | A-04 (suspend/arsip/reset), A-20 (publikasi hasil), M-10 (kirim jawaban), K-04 (batalkan sesi), A-27 (pulihkan backup) |
| Pesan kosong / loading / error (§12.7–§12.9) | Semua halaman daftar, widget dashboard, dan halaman muat data |
| Daftar notifikasi + lonceng header | M-13, A-23, header dashboard/Admin |
| Breadcrumb | Semua halaman detail (M-03, M-05, K-02, A-04, A-16, dsb.) |

### 14.2 Komponen khusus (hanya dipakai pada halaman/pola tertentu — dengan alasan)

| Komponen khusus | Dipakai pada | Alasan kekhususan |
|---|---|---|
| Header ujian + timer + status autosave + panel navigasi soal | M-10 (W-07) | Ujian membutuhkan fokus, timer, dan autosave yang tidak dibutuhkan halaman lain; sidebar sengaja disembunyikan. |
| Panel status pendaftaran/pembayaran UKT | M-09, A-16 | Alur pendaftaran + pembayaran (F-11) memiliki status bertahap yang tidak ada pada modul lain. |
| Panel penilaian per peran UKT | PD-03, A-18 (esai), A-19, A-20 | Tiga peran fungsional (penguji/penanggung jawab/pejabat) dengan aksi berbeda pada hasil yang sama (D-012). |
| Panel preview effective permission | A-06 | Satu-satunya tempat perhitungan klasifikasi + pengecualian per akun ditampilkan sebelum disimpan. |
| Panel antrean review + form keputusan (setujui/perlu perbaikan/tolak + alasan) | A-12, A-13 (W-05) | Alur review membutuhkan keputusan + alasan + riwayat dalam satu layar. |
| Panel kesehatan sistem + daftar backup | A-27 | Operasional sistem, bukan data anggota. |
| Kartu hero Beranda | P-01 | Halaman publik utama; hero tidak dipakai di halaman lain. |
| Panel verifikasi sertifikat (hasil token/QR) | P-10 | Satu-satunya halaman publik yang menampilkan hasil verifikasi dari input token. |

**Aturan:** komponen khusus tidak boleh dipakai ulang di halaman lain tanpa alasan; komponen bersama tidak boleh dibuatkan varian visual baru per klasifikasi (dashboard Siswa/Kader/Pendekar memakai komponen bersama yang sama — §3).

---

## 15. Bukan desain visual final — placeholder & hal yang menunggu keputusan

1. **Wireframe ini bukan desain visual final.** Susunan zona, urutan, dan aksi di atas adalah spesifikasi; tampilan akhir (warna, tipografi, jarak, ikon, dan citra) mengikuti `DESIGN-TOKENS.md` / `DESIGN-BRIEF.md` dan **menunggu aset resmi** (U-001/U-002). Persetujuan atas wireframe ini bukan persetujuan atas warna/logo/lambang apa pun.
2. **Placeholder yang dipakai di wireframe ini (bertanda `[PLACEHOLDER]`):**
   - Logo PIMPDA 145 / Tapak Suci (header publik, header dashboard, halaman login) — U-001.
   - Warna resmi, tipografi resmi, dan panduan visual — U-001/U-002.
   - Visual Melati Pendekar (bentuk/warna) — U-002. Di wireframe, Melati hanya tampil sebagai **teks** (mis. "Melati 1", "tanpa Melati") — bukan gambar lambang.
   - Gambar hero Beranda, poster kegiatan, foto galeri — bila belum ada aset, tampilkan placeholder netral (kotak bertanda "[PLACEHOLDER] Gambar"), bukan gambar hasil AI.
   - Isi Sejarah (P-03), Kontak (P-07), struktur organisasi (P-02), dan Kebijakan Privasi (S-06) — menunggu data/dokumen resmi dari pemilik proyek.
   - Informasi pembayaran resmi (rekening/e-wallet) pada A-25/M-09 — menunggu U-009.
   - Nama pejabat pengesah / penanggung jawab (PD-03, A-19, A-20) — istilah generik "pejabat berwenang" dipakai sampai U-011 dijawab.
3. **Yang tidak dikarang di dokumen ini:** logo, lambang, warna resmi, sejarah, struktur organisasi, nama pejabat, biaya, rekening, bobot/ambang UKT, kuota, durasi soal, dan ambang penguncian akun. Di mana wireframe membutuhkan tempat bagi nilai-nilai itu, ia menuliskan label generik + rujukan keputusan (mis. "[nilai dari konfigurasi event — U-009]").
4. **Keputusan terbuka yang memengaruhi wireframe (tidak diputuskan di sini):** U-001, U-002 (aset visual); U-004 (cakupan record cabang — default sementara: cabang tanggung jawab); U-005 (delegasi UKT Cabang); U-006 s.d. U-010 (angka/kebijakan UKT); U-011 (pejabat); U-013 (kanal notifikasi eksternal); U-014 (payment gateway); U-015 (hosting); U-016/U-019/U-020 (data di bawah umur, data wajib profil, privasi/retensi); N-001 s.d. N-011 (lihat `OPEN-DECISIONS.md`). Bila keputusan-keputusan itu dijawab, wireframe yang terdampak diperbarui melalui gerbang tahap — bukan diam-diam di dokumen ini.
5. **Halaman rekomendasi (bukan rilis awal):** P-10 (Verifikasi Sertifikat), A-24 (Bantuan/Tiket Admin), S-05 (Ajukan Tiket) — wireframe-nya ditulis agar scope-nya jelas bila disetujui, tetapi halaman-halaman itu **tidak aktif** sampai ada persetujuan. S-06 menunggu U-020.

---

## 16. Cakupan & jejak (verifikasi 69 halaman)

### 16.1 Hitungan cakupan

| Area | Halaman | Jumlah |
|---|---|---|
| Publik | P-01, P-02, P-03, P-04, P-05, P-06, P-07, P-08, P-09, P-10 | 10 |
| Portal anggota — bersama | M-01, M-02, M-03, M-04, M-05, M-06, M-07, M-08, M-09, M-10, M-11, M-12, M-13 | 13 |
| Portal anggota — Kader | K-01, K-02, K-03, K-04, K-05, K-06, K-07, K-08, K-09, K-10 | 10 |
| Portal anggota — Pendekar | PD-01, PD-02, PD-03 | 3 |
| Panel Admin | A-01, A-02, A-03, A-04, A-05, A-06, A-07, A-08, A-09, A-10, A-11, A-12, A-13, A-14, A-15, A-16, A-17, A-18, A-19, A-20, A-21, A-22, A-23, A-24, A-25, A-26, A-27 | 27 |
| Sistem/pendukung | S-01, S-02, S-03, S-04, S-05, S-06 | 6 |
| **Total halaman/modul** | | **69** |
| Dashboard per klasifikasi (§3) | Admin (A-01) + Siswa Satu–Empat (4) + Kader Dasar/Muda/Madya/Kepala/Utama (5) + Pendekar Muda/Madya/Kepala/Utama/Besar (5) | **15 wireframe dashboard** |
| Pola halaman (§10) | W-01 s.d. W-10 | 10 pola |

M-01 dihitung sekali sebagai halaman (di §3 diuraikan menjadi 15 wireframe dashboard per klasifikasi — 1 Admin + 4 Siswa + 5 Kader + 5 Pendekar). Total halaman tetap 69 sesuai `SITEMAP.md` §8.

### 16.2 Jejak ke flow & keputusan

| Jejak | Rujukan |
|---|---|
| Flow F-01 s.d. F-18 | P-08 (F-01), S-01 (F-02), P-09/S-02/A-04 (F-03), A-03 (F-04), M-12/A-04 (F-05), K-03 (F-06), M-06/A-12 (F-07), M-07/A-13 (F-08), A-09/M-04/M-05/P-04 (F-09), A-14/A-15 (F-10), M-08/M-09/A-16 (F-11), M-10/A-18 (F-12), M-11/A-19 (F-13), A-19/A-20/PD-03 (F-14), A-21/A-22/K-07/PD-01 (F-15), M-13/A-23 (F-16), K-01 s.d. K-07/A-07 (F-17), K-08 s.d. K-10 (F-18). |
| State machine USER-FLOWS §19 | §12.1 (akun §19.1), §12.2 (konten §19.2), §12.6 (cabang §19.3), §12.5 (prestasi §19.4, sertifikat §19.5, jurnal §19.6), §12.4 (event §19.7, pendaftaran §19.8, pembayaran §19.9, attempt §19.10, hasil §19.11), §12.10 (notifikasi §19.12, tiket §19.13). |
| Permission PERMISSION-MATRIX.md | §3 (dashboard per klasifikasi), §11 (permission states), dan kolom Aktor pada tiap halaman §4–§9. |
| Keputusan D-001 s.d. D-020 | D-002/D-003 (NBDTS — P-08, A-03, A-04), D-005 (15 klasifikasi — §3), D-006 s.d. D-008 (Melati sebagai teks — §3), D-009 (cabang untuk semua Kader/Pendekar — §6), D-010/D-011 (UKT Pimda/Cabang, teori online + praktik langsung — §5, M-08 s.d. M-11), D-012/D-013 (pengesahan tiga tahap, tingkatan hanya berubah setelah pengesahan — PD-03, A-20), D-014 (identitas resmi — §15), D-015 (hamburger/sidebar — §2.2/§2.3), D-016 (Admin tidak melihat password — A-04), D-017 (tiga area, satu database — §2), D-020 (stack — header dokumen). |
| Arsitektur SYSTEM-ARCHITECTURE.md | Blade server-rendered + API JSON internal (§1, header); tiga area dalam satu aplikasi (§2, §3); otorisasi backend (§11); file privat lewat endpoint terotorisasi (M-03, M-07, A-12/A-13). |

### 16.3 Yang tidak dicakup dokumen ini (bukan kekurangan — di luar Bagian C)

- Design tokens (warna, tipografi, spacing, radius, shadow, grid, breakpoint final, icon rules) — `DESIGN-TOKENS.md` (Bagian B).
- Inventaris komponen visual per komponen (varian, state visual, token yang dipakai) — `COMPONENT-INVENTORY.md` (Bagian B).
- Brief desain dan arah visual — `DESIGN-BRIEF.md` (Bagian A).
- Matriks breakpoint/responsivitas final — menyertai `DESIGN-TOKENS.md` (Bagian B); §1 dokumen ini hanya konvensi wireframe.
- Kode produksi, route final, dan implementasi — Tahap 04, setelah Tahap 03 disetujui pemilik proyek.
