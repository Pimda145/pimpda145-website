# Laporan Tahap 02 — Arsitektur Teknis, Database, dan API

Tanggal: 2026-12-02 (Asia/Jakarta)
Branch/commit: main — belum ada commit (repo baru, sesuai GIT-BASELINE Tahap 00)
Status: Menunggu Review

## 1. Tujuan tahap

Membuat rancangan teknis yang dapat diimplementasikan dan diuji untuk stack PHP 8.2 + Laravel + MySQL (D-020), berdasarkan kebutuhan dan sitemap Tahap 01 yang sudah disetujui: arsitektur dan batas modul, ERD/model data logis, rancangan NBDTS allocator, klasifikasi dan permission teknis, authorization boundary, file storage, kontrak API/route, state transition dan transaction boundary, audit/logging/backup, migration plan, serta threat model ringkas. Tanpa membuat migration aplikasi, tanpa coding, tanpa instalasi dependency.

## 2. Pekerjaan yang benar-benar dilakukan

- Membaca `AGENTS.md`, `PROJECT_DECISIONS.md` (D-001 s.d. D-020, U-001 s.d. U-020), `DEVELOPMENT-ROADMAP.md`, `PROJECT-STATUS.md`, seluruh `docs/product/` Tahap 01, `docs/audit/`, dan referensi skill (`data-model.md`, `feature-spec.md`, `SECURITY-PRIVACY.md`, `workflows-and-acceptance.md`, `TEST-STRATEGY.md`).
- Menulis 6 deliverable di `docs/architecture/` (lihat §3).
- Melakukan rekonsiliasi ERD ↔ DATABASE-DICTIONARY ↔ MIGRATION-PLAN (lihat §7): jumlah awal tidak cocok (ERD 50 tabel; migration plan 50 migration / 49 tabel) dan ada dua perbedaan rancangan (`exam_scores` vs `ukt_results`; counter NBDTS). Diselaraskan menjadi kanonik **56 tabel / 56 migration** — lihat MIGRATION-PLAN §2 (catatan rekonsiliasi) dan ERD §7.
- Memperbarui `PROJECT-STATUS.md`: Tahap 01 menjadi Lulus (persetujuan pemilik 2026-12-02), tahap aktif menjadi Tahap 02, Tahap 02 menjadi Sedang Dikerjakan.
- Tidak memulai Tahap 03. Tidak ada file migration PHP/SQL yang dibuat, tidak ada coding aplikasi, tidak ada instalasi dependency.

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Arsitektur sistem | `docs/architecture/SYSTEM-ARCHITECTURE.md` (347 baris) | ADA | Laravel monolith, 9 modul, diagram Mermaid (konteks + lapisan), Blade server-rendered + API JSON internal; Livewire/Inertia ditegaskan BUKAN keputusan final (diputuskan Tahap 03/04) |
| ERD | `docs/architecture/ERD.md` (960+ baris) | ADA | Diagram Mermaid `erDiagram` 56 entitas unik, 91 relasi, 26 relasi kritis, lifecycle/status, rancangan NBDTS allocator (§5) |
| Kamus database | `docs/architecture/DATABASE-DICTIONARY.md` (1.150 baris) | ADA | 56 tabel: kolom, tipe MySQL, PK/FK/unique/index, penelusuran REQ-xxx per tabel |
| Kontrak API | `docs/architecture/API-CONTRACTS.md` (754 baris) | ADA | 175 endpoint API JSON internal `/api/v1` (session auth + CSRF; tanpa API publik), envelope response, validasi/error, rate limit, `Idempotency-Key`, state transition & transaction boundary |
| Batas keamanan | `docs/architecture/SECURITY-BOUNDARIES.md` (375 baris) | ADA | Authorization boundary (halaman/API/record/file/ekspor/admin), klasifikasi data, storage public/private, threat model STRIDE-lite + R-001 s.d. R-019 |
| Migration plan | `docs/architecture/MIGRATION-PLAN.md` (343+ baris) | ADA | 56 migration dalam 5 tahap dependency, seeder master (tanpa data nyata/kredensial hard-code), strategi rollback & forward-fix, checklist eksekusi Tahap 04 |
| Laporan tahap | `docs/reports/PHASE-02-REPORT.md` | ADA | Dokumen ini |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `docs/architecture/SYSTEM-ARCHITECTURE.md` | Baru (deliverable Tahap 02) | Rancangan arsitektur; bukan kode |
| `docs/architecture/ERD.md` | Baru + rekonsiliasi (6 tabel infrastruktur ditambahkan) | ERD kanonik 56 tabel |
| `docs/architecture/DATABASE-DICTIONARY.md` | Baru + rekonsiliasi (§5.14 `exam_scores`, §7 tabel infrastruktur) | Kamus kanonik 56 tabel |
| `docs/architecture/API-CONTRACTS.md` | Baru (deliverable Tahap 02) | Kontrak 175 endpoint; bukan kode |
| `docs/architecture/SECURITY-BOUNDARIES.md` | Baru (deliverable Tahap 02) | Batas keamanan & threat model |
| `docs/architecture/MIGRATION-PLAN.md` | Baru + rekonsiliasi (6 migration ditambahkan: 1.4a, 2.16, 2.17, 3.5, 4.1b, 4.1c) | Rencana 56 migration; bukan file migration |
| `PROJECT-STATUS.md` | Tahap 01 Lulus; Tahap 02 Sedang Dikerjakan | Pelacakan status |
| `docs/reports/PHASE-02-REPORT.md` | Baru (laporan tahap) | — |

## 5. Tes dan verifikasi

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| Verifikasi ERD (script): hitung entitas Mermaid + duplikasi + relasi | PASS | 56 entitas unik, 0 duplikat, 91 garis relasi, header `erDiagram` ada |
| Cross-check 56 tabel ERD ↔ kamus ↔ migration plan (script) | PASS | Semua tabel ada di ketiga dokumen; satu-satunya perbedaan nama adalah alias yang didokumentasikan: `password_resets` (ERD/kamus) = `password_reset_tokens` (migration, nama bawaan Laravel 11+) |
| Verifikasi klaim 175 endpoint API | PASS (dengan catatan) | 185 kemunculan `/api/v1/` di API-CONTRACTS (termasuk acuan di teks); rekap per modul di dokumen total 175 |
| Grep angka kebijakan hard-code (nominal Rp, bobot/ambang) | PASS | Tidak ada nominal Rp atau angka kebijakan yang di-hard-code; semua nilai kebijakan adalah kolom konfigurasi nullable |
| Tes aplikasi / migration | NOT RUN | Belum ada kode aplikasi (larangan Tahap 02); migration baru dibuat di Tahap 04 setelah persetujuan rancangan ini |

## 6. Keputusan yang masih menunggu

- **U-004** — Cakupan data cabang per Kader/Pendekar (default sementara: cabang tanggung jawab; final sebelum produksi, Tahap 06).
- **U-005** — Siapa boleh membuat UKT Cabang (rancangan awal: hanya Admin).
- **U-006 / U-007 / U-008** — Bobot, ambang lulus, bank soal, rubrik praktik (kolom konfigurasi di `ukt_configurations`, tanpa nilai).
- **U-009 / U-010** — Biaya, rekening, kuota (kolom `fee`/`quota` nullable, tanpa nominal).
- **U-011 + N-003** — Nama pejabat pengesah & pemisahan tugas UKT (penugasan via `ukt_event_assignments` + permission teknis; default: tidak rangkap peran).
- **U-012** — Multi-cabang aktif (default sementara: satu afiliasi aktif).
- **U-013 / U-014** — Kanal notifikasi eksternal & payment gateway (rilis awal: in-app + pembayaran manual).
- **U-015** — Domain/hosting/backup produksi, RPO/RTO (tanpa angka; memblokir Tahap 11).
- **U-016 / U-020** — Data di bawah umur & kebijakan privasi/retensi (memblokir go-live).
- **U-017** — Nomor/format sertifikat & QR verifikasi (opsional, belum diaktifkan).
- **N-001, N-002, N-004 s.d. N-011** — Decision request baru dari Tahap 01 (lihat `docs/product/OPEN-DECISIONS.md`); tidak ada yang diputuskan di Tahap 02.
- **Persetujuan rancangan Tahap 02 ini** — wajib sebelum implementasi schema di Tahap 04.

## 7. Risiko/bug/pekerjaan tersisa

- **Rekonsiliasi yang sudah diperbaiki di tahap ini:** (a) 6 tabel ERD tidak ada di migration plan awal (`nbdts_counters`, `ukt_configurations`, `ukt_event_assignments`, `journal_authors`, `material_progress`, `activity_attendance`) — sudah ditambahkan sebagai migration 1.4a, 2.16, 2.17, 3.5, 4.1b, 4.1c; (b) 6 tabel migration plan tidak ada di ERD awal (`jobs`, `failed_jobs`, `notification_templates`, `backups`, `idempotency_keys`, `exam_scores`) — sudah ditambahkan ke ERD + kamus; (c) `exam_scores` vs `ukt_results` sempat dicatat sebagai alternatif nama — diklarifikasi sebagai dua tabel berbeda: `exam_scores` = skor teori per attempt, `ukt_results` = hasil akhir per pendaftaran; (d) counter NBDTS sempat dirancang di tabel `nbdts_allocations` pada migration plan — diselaraskan ke ERD §5 (`nbdts_counters` + `nbdts_allocations`); (e) hitung Tahap 1 migration plan sempat tertulis 12 tabel — yang benar 14 tabel karena migration 1.12 membuat 2 tabel (`jobs`, `failed_jobs`).
- **Catatan hitung yang tersisa (bukan bug):** nama tabel reset password berbeda antar dokumen (`password_resets` di ERD/kamus vs `password_reset_tokens` di migration plan) — keduanya merujuk tabel bawaan Laravel yang sama; nama final mengikuti versi Laravel saat implementasi (didokumentasikan di kamus §1.10).
- **Tidak ada bug aplikasi** — belum ada aplikasi. Risiko rancangan mengikuti R-001 s.d. R-019 (SECURITY-BOUNDARIES §8).
- **Pekerjaan tersisa ke Tahap 03/04:** desain UI (Tahap 03), lalu implementasi migration + fondasi auth sesuai MIGRATION-PLAN §7 — hanya setelah pemilik proyek menyetujui rancangan ini.

## 8. Exit criteria

- [x] Rancangan bisa ditelusuri ke requirement (ID REQ-xxx / F-xx di semua dokumen; ringkasan penelusuran di kamus §8).
- [x] Tidak ada relasi kritis yang ambigu (26 relasi kritis ERD §3; FK + ON DELETE/UPDATE di kamus; rekonsiliasi §7 di atas).
- [x] Constraint dan transaksi kritis dijelaskan (unique/PK/FK/index per tabel; transaction boundary di API-CONTRACTS §9; allocator NBDTS di ERD §5).
- [x] Izin backend dan data privat didefinisikan (SECURITY-BOUNDARIES §2–§6; permission teknis di API-CONTRACTS §2.3).
- [x] Semua pertanyaan bisnis diberi status (ERD §6, MIGRATION-PLAN §8, laporan ini §6).
- [ ] Persetujuan pemilik proyek atas rancangan ini — **menunggu (diminta di §9)**.
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan.
- [x] Dokumentasi/status diperbarui (`PROJECT-STATUS.md`).
- [x] Bukti verifikasi dilampirkan (§5). Tidak ada tes aplikasi karena belum ada kode (sesuai larangan Tahap 02).

## 9. Permintaan persetujuan

Diminta persetujuan pemilik proyek atas:

1. Keenam deliverable `docs/architecture/` (arsitektur, ERD 56 tabel, kamus database, kontrak API 175 endpoint, batas keamanan, migration plan 56 migration).
2. Rekonsiliasi jumlah kanonik **56 tabel / 56 migration** (perubahan terhadap draf awal ketiga penulis, didokumentasikan di MIGRATION-PLAN §2).
3. Rancangan NBDTS allocator (ERD §5: counter terkunci + alokasi dalam transaksi, permanen, tidak dipakai ulang).
4. Izin untuk melanjutkan ke **Tahap 03 (UI/UX & design system)** — dan bahwa **migration aplikasi baru dibuat di Tahap 04 setelah gerbang ini disetujui**; tidak ada migration yang dibuat atau dijalankan pada Tahap 02.

Tahap 02 **tidak** dinyatakan Lulus dalam laporan ini; status Lulus hanya setelah persetujuan eksplisit pemilik proyek.
