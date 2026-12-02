# Laporan Tahap 03 — UI/UX, Design System, dan Wireframe

Tanggal: 2026-12-02
Branch/commit: main — repo belum ada commit (seluruh file untracked, sesuai baseline Tahap 00)
Status: Menunggu Review

## 1. Tujuan tahap
Menyusun design system dan wireframe lengkap sebelum implementasi UI utama, memakai hanya aset resmi yang benar-benar diberikan dan menandai semua aset yang belum diberikan sebagai placeholder netral.

## 2. Pekerjaan yang benar-benar dilakukan
- Tahap 02 dinyatakan Lulus berdasarkan persetujuan eksplisit pemilik proyek 2026-12-02; `PROJECT-STATUS.md` diperbarui (Tahap 02 Lulus, tahap aktif Tahap 03, Tahap 03 Sedang Dikerjakan).
- Inventarisasi aset visual: logo Tapak Suci/PIMPDA, warna resmi, font resmi, ikon resmi, lambang Melati, foto dan teks resmi — semuanya dicatat BELUM DIBERIKAN (U-001/U-002, D-014) dengan daftar file yang ditunggu dan perlakuan placeholder netral.
- Disusun design tokens netral sementara (warna, tipografi, spacing, radius, shadow, grid, breakpoints, aturan ikon, token status, token Melati placeholder).
- Disusun inventaris 43 komponen (32 bersama, 11 khusus) dengan varian, state, props/data, aturan aksesibilitas, dan halaman pemakaian merujuk ID sitemap.
- Disusun matriks breakpoint/responsivitas untuk seluruh 69 halaman/modul sitemap.
- Disusun wireframe spesifikasi teks untuk seluruh 69 halaman/modul, termasuk 15 wireframe dashboard (satu per klasifikasi), variasi permission states dan status states, serta aturan aksesibilitas dan navigasi keyboard.
- Tidak ada coding ke halaman produksi, tidak ada perubahan sitemap/menu, tidak ada keputusan produk baru, tidak ada logo/warna/lambang resmi hasil rekaan AI.

## 3. Deliverable dan bukti
| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Design Brief | `docs/design/DESIGN-BRIEF.md` (340 baris) | ADA | Tujuan, persona 15 klasifikasi, prinsip P-1–P-8, inventaris 11 aset resmi yang ditunggu, prosedur swap token saat aset resmi diterima |
| Design Tokens | `docs/design/DESIGN-TOKENS.md` (364 baris) | ADA | Palet netral sementara; `--color-accent: #33566B` ditandai BUKAN warna resmi; `--color-brand-*` kosong sampai U-001 dijawab; font stack sistem; spacing 4/8pt; grid 12 kolom; token Melati hanya jumlah 0–5 + label teks |
| Component Inventory | `docs/design/COMPONENT-INVENTORY.md` (698 baris) | ADA | 43 komponen: B-01–B-32 bersama, K-01–K-11 khusus (termasuk timer ujian, panel soal, rubrik praktik, verifikasi pembayaran) |
| Wireframes | `docs/design/WIREFRAMES.md` (1.037 baris) | ADA | 69 halaman/modul terverifikasi (P 10, M 13, K 10, PD 3, A 27, S 6); 15 dashboard; 10 pola wireframe W-01–W-10; 16 penanda [PLACEHOLDER] |
| Responsive Matrix | `docs/design/RESPONSIVE-MATRIX.md` (356 baris) | ADA | Breakpoint Mobile <640, Tablet 640–1023, Desktop ≥1024, Wide ≥1440; 66 baris matriks halaman × breakpoint; aturan sentuh ≥44px |
| Laporan Tahap 03 | `docs/reports/PHASE-03-REPORT.md` | ADA | Dokumen ini |

## 4. File yang berubah
| File | Alasan perubahan | Dampak |
|---|---|---|
| `PROJECT-STATUS.md` | Tahap 02 Lulus (persetujuan pemilik 2026-12-02); Tahap 03 Sedang Dikerjakan | Pelacakan tahap; tidak ada dampak produk |
| `docs/design/DESIGN-BRIEF.md` | Deliverable Tahap 03 (baru) | Arah desain sementara; tidak ada kode produksi |
| `docs/design/DESIGN-TOKENS.md` | Deliverable Tahap 03 (baru) | Satu sumber kebenaran token; tidak ada kode produksi |
| `docs/design/COMPONENT-INVENTORY.md` | Deliverable Tahap 03 (baru) | Acuan komponen Tahap 04–06 |
| `docs/design/WIREFRAMES.md` | Deliverable Tahap 03 (baru) | Acuan layout Tahap 04–06 |
| `docs/design/RESPONSIVE-MATRIX.md` | Deliverable Tahap 03 (baru) | Acuan responsivitas Tahap 04–06 |
| `docs/reports/PHASE-03-REPORT.md` | Laporan tahap (baru) | Bukti Tahap 03 |

## 5. Tes dan verifikasi
| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| Hitung ID sitemap unik di WIREFRAMES.md | PASS | P 10, M 13, K 10, PD 3, A 27, S 6 = 69 ID unik (grep) |
| Hitung komponen di COMPONENT-INVENTORY.md | PASS | 43 komponen (B-01–B-32, K-01–K-11) |
| Hitung penanda [PLACEHOLDER] | PASS | 16 di WIREFRAMES.md; token Melati tanpa nilai warna resmi di DESIGN-TOKENS.md |
| Periksa tidak ada coding produksi | PASS | Hanya file Markdown baru di `docs/design/` dan `docs/reports/`; `git status` menunjukkan seluruh repo untracked seperti baseline |
| Periksa tidak ada logo/warna/lambang resmi yang dikarang | PASS | Semua aset resmi dicatat BELUM DIBERIKAN; aksen netral `#33566B` ditandai bukan warna resmi dan mudah diganti |

## 6. Keputusan yang masih menunggu
- U-001 — Logo, warna resmi, font resmi, ikon resmi, panduan visual (memblokir desain visual final; placeholder netral dipakai sementara).
- U-002 — Warna/bentuk/file Melati Pendekar 1–5 (placeholder hanya teks jumlah; seluruh desain menunggu referensi).
- U-004 — Cakupan data cabang (mempengaruhi variasi tampilan data cabang per Kader/Pendekar).
- U-006/U-007/U-008 — Bobot/ambang lulus, bank soal, rubrik praktik (mempengaruhi label dan struktur form, bukan angka).
- U-009/U-010 — Biaya/kuota (mempengaruhi tampilan pembayaran dan pendaftaran UKT).
- U-011 — Nama pejabat/pengesah (label generik dipakai di wireframe).
- U-015 — Hosting/domain (tidak memblokir desain; memblokir Tahap 11).
- U-016/U-020 — Data di bawah umur dan kebijakan privasi (S-06 menunggu U-020; memblokir go-live).
- N-001–N-011 — Decision request baru dari Tahap 01 (lihat `docs/product/OPEN-DECISIONS.md`).

## 7. Risiko/bug/pekerjaan tersisa
- Ketidaksesuaian kecil yang perlu diselaraskan di Tahap 04: breakpoint Bagian A (DESIGN-TOKENS.md: 640/768/1024/1280) vs Bagian B (RESPONSIVE-MATRIX.md: <640 / 640–1023 / ≥1024 / ≥1440). Satu set breakpoint kanonik harus ditetapkan sebelum implementasi komponen; tidak memblokir persetujuan Tahap 03.
- Aset resmi (U-001/U-002) belum diterima; desain visual final tidak dapat diselesaikan sampai file resmi diberikan.
- Wireframe berupa spesifikasi teks, bukan mockup visual; mockup visual final menunggu aset resmi dan persetujuan arah desain ini.
- Tahap 04 belum dimulai.

## 8. Exit criteria
- [x] Seluruh halaman utama terwakili (69/69 halaman sitemap di wireframe).
- [x] Navigasi jelas (hamburger/sidebar D-015, breadcrumb, pola per breakpoint).
- [x] Komponen konsisten (43 komponen, aturan satu sumber token, larangan perbedaan visual tanpa alasan).
- [x] Aset placeholder ditandai (16 penanda [PLACEHOLDER] di wireframe; inventaris aset yang ditunggu di DESIGN-BRIEF.md §5.1).
- [ ] Pemilik proyek menyetujui wireframe/design direction — menunggu persetujuan (bagian 9).
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan.
- [x] Dokumentasi/status diperbarui.

## 9. Permintaan persetujuan
Mohon persetujuan pemilik proyek atas:
1. Kelima deliverable `docs/design/` (arah desain netral sementara, design tokens, inventaris 43 komponen, wireframe 69 halaman + 15 dashboard, matriks responsivitas).
2. Catatan ketidaksesuaian breakpoint (Bagian A vs Bagian B) untuk diselaraskan di Tahap 04.
3. Izin lanjut ke Tahap 04 (Fondasi, Auth & Permission) setelah gerbang ini disetujui.

Tahap 03 TIDAK dinyatakan Lulus dalam laporan ini; status Lulus hanya setelah persetujuan eksplisit pemilik proyek. Tahap 04 tidak dimulai sebelum itu.
