# Laporan Tahap 08 — UKT End-to-End

Tanggal: 2026-12-03
Branch/commit: main (GitHub: https://github.com/Pimda145/pimpda145-website — push Tahap 08 menyusul setelah laporan ini, lihat §9)
Status: Menunggu Review

## 1. Tujuan tahap

Membangun alur UKT end-to-end sesuai `prompts/PHASE-08-UKT.md` dan API-CONTRACTS §8.1–§8.6 (U1–U41, R5): event UKT Pimda/Cabang, pendaftaran dengan validasi eligibility, pembayaran awal manual dengan verifikasi petugas, ujian teori online (bank soal Keislaman & Ketapaksucian), penilaian praktik langsung, alur penguji → penanggung jawab → pejabat berwenang, perubahan tingkatan HANYA setelah pengesahan final (atomik + rank history + sertifikat), serta audit log dan laporan. Tanpa payment gateway; tanpa mengarang rekening, biaya, bobot, ambang lulus, pejabat pengesah, atau kewenangan pembuat UKT Cabang (U-005, U-006, U-009, U-011 belum diputuskan).

## 2. Pekerjaan yang benar-benar dilakukan

- 15 file migration Tahap 08 dibuat dan dijalankan di MySQL dev (`pimpda145_dev`, kini 54 tabel): `ukt_events`, `ukt_configurations`, `ukt_event_assignments`, `ukt_registrations`, `payments`, `question_banks`, `questions`, `question_options`, `exam_sessions`, `exam_attempts` + `exam_answers` (satu file), `rank_histories.ukt_event_id` (alter), `practical_assessments`, `ukt_results`, `exam_scores`, `certificates.ukt_event_id` + `ukt_result_id` (alter, tertunda dari Tahap 07).
- 14 model UKT dibuat; `RankHistory` dan `Certificate` diperbarui (fillable kolom UKT).
- `app/Services/UktService.php`: event CRUD/publish/close/archive + penugasan peran per event; eligibility (`min_level_code` via ordinal `MemberLevel`, `target_level_code`, UKT Cabang wajib afiliasi `BranchMembership` aktif); pendaftaran dalam transaksi dengan `lockForUpdate` pada baris event (kuota + ganda terserialisasi); pembayaran dengan `Idempotency-Key` wajib (key sama → payment sama, key berbeda saat payment aktif → 409), verifikasi (reviewer ≠ pembayar) / penolakan (alasan wajib); bank soal (PATCH soal membuat baris versi baru, versi lama nonaktif tapi tersimpan); sesi/attempt ujian (resume attempt in-progress, snapshot soal tanpa kunci jawaban, `ends_at` = min(now+durasi, akhir sesi), autosave upsert, submit idempotent, auto-grade objektif deterministik dari snapshot, penilaian esai manual); penilaian praktik (penguji wajib ditunjuk per event + `ukt.score.practical`, satu per pendaftaran, koreksi dengan alasan bila hasil sudah masuk review); susun hasil (teori dari attempt graded terakhir + praktik, `final_score` hanya bila kedua bobot dikonfigurasi); review (N-003: reviewer ≠ penguji/penilai esai); approve (N-003 termasuk reviewer, wajib `review_status = ready_for_approval` dan kedua skor lengkap; penolakan wajib alasan; saat approve, SATU transaksi: update level anggota + `RankHistory` dengan `ukt_event_id` + `approval_reference` `UKT-RESULT-{id}` + sertifikat UKT terverifikasi + publikasi hasil + pendaftaran selesai); koreksi pasca-pengesahan (U40: menambah `correction_history` JSON, tidak menyentuh level/catatan pengesahan); laporan event minimal R5; `memberSummary` + `adminQueues`.
- `app/Policies/UktPolicy.php` + registrasi di `AppServiceProvider`; `FileService::canDownload` diperluas untuk bukti pembayaran (pemilik pendaftaran atau pemegang `payment.verify`).
- 11 Form Request, 6 API controller (U1–U41 + U41 compile — tambahan di luar kontrak, didokumentasikan), rute API + web anggota/Admin; rute total 237 → 312 (+75).
- View anggota (`ukt/index`, `show`, `exam`, `result`) dan Admin (`admin/ukt/index`, `create`, `show`, `banks`, `bank`); form praktik Admin diperbaiki dari `scores_text` menjadi input `scores[]` per kategori (bug form vs validasi, ditemukan saat pengerjaan).
- Dashboard anggota memakai ringkasan UKT nyata (`UktService::memberSummary`); dashboard Admin memakai antrean UKT nyata (`adminQueues`); teks "modul UKT belum tersedia" dihapus; `DashboardTest` diperbarui (bukan dihapus).
- 1 bug nyata ditemukan lewat tes dan diperbaiki: `approveResult` tidak punya guard `isApproved()` — approve kedua mengembalikan 200 dan akan menggandakan `RankHistory` + sertifikat. Kini ditolak 400 ("Hasil sudah disahkan; gunakan koreksi (U40)").
- Uji konkurensi kuota MySQL baru: `UktQuotaConcurrencyTest` + worker `tests/Support/setup_ukt_quota.php` + `register_ukt.php` (3 worker paralel, kuota 1 → tepat satu 201, dua 409, satu baris tersimpan).

## 3. Deliverable dan bukti

| Deliverable | Lokasi | Status | Catatan |
|---|---|---|---|
| Migration Tahap 08 (15 file) | `database/migrations/2026_12_03_030000`–`031400` | ADA | Berjalan di MySQL dev; 54 tabel |
| Model UKT (14) + update RankHistory/Certificate | `app/Models/` | ADA | — |
| UktService | `app/Services/UktService.php` | ADA | Termasuk guard double-approve |
| UktPolicy + FileService (bukti bayar) | `app/Policies/UktPolicy.php`, `app/Services/FileService.php` | ADA | — |
| Form Request (11) | `app/Http/Requests/` | ADA | — |
| API controller (6) | `app/Http/Controllers/Api*Ukt*.php`, `ApiExamController`, `ApiQuestionBankController`, `ApiUktResultController` | ADA | U1–U41 + R5 |
| Web controller + view | `app/Http/Controllers/UktController.php`, `Admin/UktController.php`, `resources/views/ukt/*`, `resources/views/admin/ukt/*` | ADA | — |
| Dashboard UKT nyata | `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php`, `resources/views/admin/dashboard.blade.php` | ADA | — |
| Laporan tahap ini | `docs/reports/PHASE-08-REPORT.md` | ADA | Status Menunggu Review |
| Tes UKT | `tests/Feature/UktEndToEndTest.php` (26 tes), `tests/Feature/UktQuotaConcurrencyTest.php`, `tests/Support/setup_ukt_quota.php`, `tests/Support/register_ukt.php` | ADA | Lihat §5 |

## 4. File yang berubah

| File | Alasan perubahan | Dampak |
|---|---|---|
| `database/migrations/2026_12_03_030000`–`031400` (15 file) | Skema UKT sesuai MIGRATION-PLAN Tahap 4 | 14 tabel baru + 2 alter; rollback per migration |
| `app/Models/Ukt*.php`, `Payment.php`, `Question*.php`, `Exam*.php`, `PracticalAssessment.php`, `UktResult.php`, `ExamScore.php` (14 file) | Model UKT | — |
| `app/Models/RankHistory.php`, `app/Models/Certificate.php` | Tambah `ukt_event_id` (RankHistory) dan `ukt_event_id`/`ukt_result_id` (Certificate) ke fillable | — |
| `app/Services/UktService.php` | Seluruh logika bisnis UKT + guard double-approve | Inti Tahap 08 |
| `app/Policies/UktPolicy.php`, `app/Providers/AppServiceProvider.php` | Otorisasi UKT backend | — |
| `app/Services/FileService.php` | Unduhan bukti bayar untuk pemilik/petugas verifikasi | — |
| `app/Http/Requests/Ukt*.php`, `Payment*.php`, `Question*.php`, `ExamSessionRequest.php`, `PracticalAssessmentRequest.php`, `EssayScoreRequest.php` (11 file) | Validasi UKT | — |
| `app/Http/Controllers/ApiUktEventController.php`, `ApiUktRegistrationController.php`, `ApiPaymentController.php`, `ApiQuestionBankController.php`, `ApiExamController.php`, `ApiUktResultController.php` | Endpoint U1–U41 + R5 | Rute 237 → 312 |
| `app/Http/Controllers/UktController.php`, `app/Http/Controllers/Admin/UktController.php` | Halaman web anggota + Admin | Termasuk perbaikan parsing `scores[]` form praktik |
| `routes/api.php`, `routes/web.php` | Rute UKT | — |
| `resources/views/ukt/*.blade.php`, `resources/views/admin/ukt/*.blade.php` | Halaman UKT | Form praktik memakai `scores[0..1][category/score]` |
| `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php`, `resources/views/admin/dashboard.blade.php` | Ringkasan/antrean UKT nyata | — |
| `tests/Feature/UktEndToEndTest.php`, `tests/Feature/UktQuotaConcurrencyTest.php`, `tests/Support/setup_ukt_quota.php`, `tests/Support/register_ukt.php` | Tes wajib Tahap 08 | — |
| `tests/Feature/DashboardTest.php` | Asertasi teks "modul UKT belum tersedia" diganti ringkasan UKT nyata | Tes tidak dihapus |
| `PROJECT-STATUS.md` | Tahap 08 → Menunggu Review | Bukan Lulus |

## 5. Tes dan verifikasi

| Perintah/skenario | Hasil aktual | Bukti/catatan |
|---|---|---|
| `php artisan test` (suite penuh, SQLite) | **139 lulus, 2 skipped, 0 gagal — 968 assertions** | 113 tes Tahap 04–07 regresi lulus + 26 tes UKT baru |
| `php artisan test --group=mysql` (`PIMPDA145_MYSQL_TEST=1`) | **2 lulus, 0 gagal — 20 assertions** | NBDTS konkuren 1.145–10.145 unik + race kuota UKT (3 worker paralel, kuota 1 → 201/409/409, 1 baris tersimpan) |
| Total | **141 lulus, 988 assertions** | — |
| `php artisan migrate --seed` (MySQL dev, pasca-restart VM) | OK | 54 tabel |
| Smoke test `php artisan serve` + curl | OK | home 200, `/ukt` guest 302, `/api/v1/ukt-events` guest 401, `/login` 200, `/admin/ukt` guest 302 |
| Tes wajib UKT (semua di `UktEndToEndTest`) | Lulus | Eligibility/waktu/ganda/kuota; bukti ≠ verifikasi (upload tetap `pending_payment`, self-verify 403, idempotency, 409 key berbeda); akses ujian tanpa izin (403) + kunci jawaban tidak bocor di snapshot; timing/autosave/resume/submit idempotent/duplicate-key 409/submit lewat deadline 409; pemisahan skor teori (28) vs praktik (17), final berbobot 23,6; urutan approve (approve sebelum review 400, skor tak lengkap 400) + bypass N-003 (403); level hanya berubah saat approve final (RankHistory + sertifikat dalam satu transaksi); koreksi pasca-pengesahan tanpa ubah level/pengesahan; versi soal; laporan R5; halaman web anggota/Admin |
| Bug ditemukan tes | Diperbaiki | Double-approve tanpa guard (lihat §2/§7) |

Catatan: angka di atas adalah hasil yang benar-benar dijalankan pada 2026-12-03 setelah pemulihan lingkungan (lihat §7). Tidak ada tes yang diklaim lulus tanpa dijalankan.

## 6. Keputusan yang masih menunggu

- **U-005** — Siapa yang boleh membuat/menerbitkan UKT Cabang. Dampak: saat ini hanya Admin (`ukt.create`/`ukt.publish`); kewenangan Cabang belum ditetapkan.
- **U-006** — Bobot teori/praktik, ambang lulus, remedial. Dampak: `scoring_config` konfigurasi per event; `final_score` null bila bobot belum diisi; ambang lulus bersifat penasihat — pejabat pengesah yang memutuskan lulus/tidak.
- **U-008** — Rubrik dan skala penilaian praktik. Dampak: `rubric_version` berupa teks bebas; belum ada rubrik baku.
- **U-009** — Biaya, rekening/e-wallet, tenggat, refund. Dampak: `fee` konfigurasi per event; metode bayar berupa teks (`bank_transfer`/`e_wallet`) tanpa rekening resmi; TIDAK ada payment gateway.
- **U-010** — Kuota. Dampak: `quota` konfigurasi per event (null = tanpa batas); race kuota sudah diuji.
- **U-011** — Nama pejabat pengesah. Dampak: peran approver ditunjuk per event (`ukt_event_assignments`), bukan nama jabatan resmi.
- **U-007** — Detail bank soal (jumlah soal, durasi, urutan, batas percobaan). Dampak: dikonfigurasi per sesi ujian; kategori hanya Keislaman/Ketapaksucian.
- **U-017** — Penomoran sertifikat/tanda tangan digital. Dampak: sertifikat UKT diterbitkan dengan `certificate_number` null; verifikasi QR belum dibangun (backlog).
- **N-003 (perilaku tercatat)** — `involvedAccountIds` mencakup `reviewer_account_id`: penanggung jawab yang sudah meninjau sebuah hasil tidak dapat meninjaunya ulang (mis. setelah `return_for_correction`, peninjauan ulang harus oleh penanggung jawab lain). Perlu konfirmasi pemilik apakah ini perilaku yang diinginkan atau perlu dilonggarkan.
- **N-006/N-007/N-008** (dari Tahap 04) — Ambang lockout akun, kanal token reset, kebijakan password; tetap belum diputuskan.

## 7. Risiko/bug/pekerjaan tersisa

- **Bug diperbaiki (ditemukan tes)**: `approveResult` tanpa guard `isApproved()` — approve kedua mengembalikan 200 dan menggandakan `RankHistory` + sertifikat. Sudah diperbaiki di `UktService::approveResult` (400 bila sudah disahkan) dan ditutup tes "Approve ulang → 400".
- **Perilaku N-003**: peninjau tidak dapat meninjau ulang hasil yang sama (lihat §6). Bukan bug yang terbukti, tetapi perlu keputusan pemilik.
- **Insiden lingkungan (bukan bug produk)**: VM restart pada 2026-12-03 ~20:00 UTC di tengah pengerjaan; PHP/MySQL hasil `apt` hilang; replay otomatis sistem macet di `apt-get update` (mirror ~19 kB/s, indeks penuh harus diunduh ulang karena `/var/lib/apt/lists/` kosong); update yang macet dihentikan, lalu instalasi manual sesuai `docs/setup/SETUP-LOCAL.md` §1 (PHP 8.3.6, Composer 2.7.1, MySQL 8.0.46), database + user dibuat ulang dari `.env`, `migrate --seed` OK (54 tabel). Tidak ada data produk yang hilang (file proyek di `~/workspace` utuh; database dev/test hanya berisi data seed).
- **Jumlah tabel**: 54 (bukan 55 seperti perkiraan awal) — 40 tabel Tahap 04–07 + 14 tabel baru Tahap 08 (2 migration alter tidak menambah tabel).
- **Penyimpangan desain yang dicatat** (bukan bug): `payments` memakai `proof_file_asset_id` FK ke `file_assets` (bukan `proof_storage_key` di rencana) + kolom `idempotency_key` unik; `exam_sessions` punya `question_bank_id` FK; `exam_attempts` punya `question_snapshot` JSON + `ends_at`; `ukt_results` punya `target_level_id` FK (null = pengesahan menerbitkan hasil + sertifikat tanpa perubahan level); duplikat pendaftaran dicegah transaksi + lock baris event (MySQL tidak punya partial unique index); penilai esai dihitung "penguji" untuk N-003 (via `exam_scores.scored_by`); `ukt.register` dari level (Siswa/Kader/Pendekar), `ukt.score.*`/`ukt.review`/`ukt.approve`/`ukt.correct` diberikan per akun/event oleh Admin, bukan per level; autosave web berupa tombol "Simpan jawaban", autosave sejati lewat API (U30); laporan R5 minimal sudah termasuk (laporan penuh tetap Tahap 09); endpoint compile U41 adalah tambahan di luar kontrak (POST `/ukt-events/{event}/registrations/{registration}/results/compile`); kunci jawaban tidak pernah dikirim ke peserta; soal yang sudah dipakai (ada `ExamAnswer`) tidak dapat dihapus (409).
- **Simulasi UKT butuh persetujuan pemilik sebelum dipakai untuk kegiatan nyata.** Data seed/pengujian bersifat fiktif dan ditandai; tidak ada event, soal, atau hasil UKT nyata yang dibuat.
- **Tidak ada perubahan di luar scope Tahap 08.** Tahap 09 belum dimulai.

## 8. Exit criteria

- [x] Semua exit criteria tahap diperiksa (15 poin `prompts/PHASE-08-UKT.md`).
- [x] Tidak ada perubahan di luar scope yang tidak dijelaskan.
- [x] Dokumentasi/status diperbarui (laporan ini + `PROJECT-STATUS.md` → Menunggu Review).
- [x] Bukti tes dilampirkan (§5 — hasil aktual, bukan klaim).

## 9. Permintaan persetujuan

Diminta persetujuan pemilik proyek atas **Tahap 08 (UKT End-to-End)** agar dapat dinyatakan Lulus, termasuk:

1. Hasil implementasi dan tes di atas (141 tes lulus, 988 assertions; 1 bug double-approve ditemukan tes dan diperbaiki).
2. Keputusan konfigurasi/placeholder untuk U-005, U-006, U-008, U-009, U-010, U-011, U-017 (lihat §6) — belum ada angka/nama/rekening resmi yang dikarang.
3. Perilaku N-003: peninjau tidak dapat meninjau ulang hasil yang sama.
4. Persetujuan untuk memulai **Tahap 09** setelah Tahap 08 dinyatakan Lulus.
5. Persetujuan penggunaan simulasi UKT sebelum dipakai untuk kegiatan nyata.

Tahap 08 **belum** dinyatakan Lulus dan Tahap 09 **belum** dimulai.
