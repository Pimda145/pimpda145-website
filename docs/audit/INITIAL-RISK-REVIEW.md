# Initial Risk Review — PIMPDA 145 Kabupaten Serang

Tanggal: 2026-12-02 (Asia/Jakarta)
Tahap: 00 — Audit Awal dan Pemeriksaan Lingkungan
Repo: `~/workspace/pimpda145/website/`
Sumber register: `RISK-REGISTER.md` (R-001 s.d. R-015, semua berstatus awal Terbuka/Menunggu)

> Catatan: ini adalah tinjauan awal berdasarkan audit read-only atas proyek greenfield. Belum ada aplikasi, data, atau kerentanan yang dapat dibuktikan terjadi. Status di bawah ini adalah penilaian awal, bukan pernyataan bahwa risiko sudah terjadi.

## 1. Risiko terpenting (prioritas untuk diputuskan/dimitigasi lebih dulu)

| ID | Risiko | Dampak bila terjadi | Relevansi saat ini (greenfield) | Mitigasi minimum (dari register) | Tahap terkait |
|---|---|---|---|---|---|
| R-011 | AI mengubah fitur/desain di luar scope | Regresi dan biaya ulang | **Tinggi** — risiko aktif sejak sekarang; paket governance ada justru untuk mengendalikannya | Patuhi AGENTS.md, branch, narrow diff, regression checklist, phase gate | Semua |
| R-012 | Aset/logo resmi direka oleh AI | Identitas organisasi salah | **Tinggi** — logo/Melati Pendekar belum ada (U-001/U-002); godaan memakai hasil reka AI besar | Placeholder netral sampai file resmi diberikan | 03/05 |
| R-003 | Akses data anggota lintas pengguna tanpa izin (IDOR) | Kebocoran privasi | **Tinggi** — 15 klasifikasi + akses cabang luas (D-009) membuat otorisasi jadi titik kritis | Server-side record authorization, negative tests | 04/10 |
| R-001 | NBDTS ganda karena request bersamaan | Identitas bentrok | **Tinggi** — NBDTS adalah identitas login permanen; kesalahan di awal sulit diperbaiki | DB unique constraint, transaction/locking/counter atomik, concurrency test | 02/04/10 |
| R-004 | Scope data cabang belum jelas | Data terlalu terbuka atau akses operasional terhambat | **Tinggi** — D-009 memberi akses modul cabang ke semua Kader/Pendekar, tetapi record scope belum dirinci (U-004) | Pertahankan akses modul; putuskan record scope sebelum produksi | 01/02/06 |
| R-013 | Data siswa di bawah umur tidak dikelola secara tepat | Risiko privasi/kepatuhan | **Tinggi** — anggota Tapak Suci dapat mencakup anak di bawah umur; kebijakan belum ada (U-016) | Data minimization, guardian policy, permission, retention review | 01/02/10 |
| R-008 | File pribadi/bukti pembayaran dapat diakses publik | Kebocoran dokumen | **Sedang-Tinggi** — akan menjadi nyata saat modul upload dibangun (Tahap 06–08) | Private storage, authenticated download, signed URL singkat bila perlu | 06–10 |
| R-015 | Export/laporan membocorkan kolom sensitif | Kebocoran data | **Sedang-Tinggi** — laporan direncanakan di Tahap 09; kolom sensitif harus dibatasi sejak rancangan | Permission, allowlist kolom, audit export | 09/10 |

## 2. Risiko lain dari register (tetap terbuka)

| ID | Risiko | Mitigasi minimum | Tahap |
|---|---|---|---|
| R-002 | Password bocor atau bisa dibaca Admin | Adaptive hash, reset aman, rate limit, redaksi log | 04/10 |
| R-005 | Bukti transfer dianggap pembayaran sah | Review transaksi aktual, status terpisah, reviewer audit | 08/10 |
| R-006 | Nilai UKT atau kenaikan tingkat berubah tanpa izin | Approval workflow, transaction atomik, audit immutable | 08/10 |
| R-007 | Jadwal/waktu ujian salah zona waktu | Simpan waktu konsisten, tampilkan Asia/Jakarta, uji batas waktu | 08/10 |
| R-009 | Data anggota ganda | Duplicate detection, unique NBDTS, merge workflow terkontrol | 04/05/10 |
| R-010 | Migrasi merusak data yang sudah ada | Backup, migration test, rollback plan, staging rehearsal | 02–11 |
| R-014 | Backup ada tetapi tidak dapat dipulihkan | Restore drill berkala dan catatan hasil | 09–11 |

## 3. Risiko baru yang muncul dari audit Tahap 00

| ID | Risiko | Dampak | Mitigasi yang diusulkan |
|---|---|---|---|
| R-016 | Stack final belum diputuskan; lingkungan dev tidak memiliki PHP/MySQL (U-003) | Tahap 02/04 tertunda atau stack dipilih tanpa dasar | Putuskan stack setelah jawaban pemilik tentang pemelihara dan hosting; jangan instal runtime sebelum keputusan (lihat `ENVIRONMENT-AUDIT.md` §4) |
| R-017 | Hosting/domain/backup produksi belum diputuskan (U-015) | Tidak ada tempat deployment; risiko keputusan hosting mendadak di akhir proyek | Ajukan rencana hosting pada Tahap 02; jangan membeli layanan tanpa instruksi |
| R-018 | Tidak ada identitas Git dan belum ada initial commit | Riwayat pekerjaan tidak terlacak; risiko kehilangan baseline | Siapkan identitas Git dan lakukan initial commit setelah persetujuan Tahap 00 (lihat `GIT-BASELINE.md`) |
| R-019 | Kebijakan UKT/keuangan (bobot, ambang lulus, biaya, rekening) seluruhnya belum ditentukan (U-006 s.d. U-010) | Modul UKT tidak dapat dirancang final; risiko hard-code angka sementara menjadi permanen | Jadikan semua angka sebagai konfigurasi per kegiatan; jangan hard-code; minta keputusan saat Tahap 01/02 |

## 4. Fakta vs asumsi

- **Fakta:** belum ada aplikasi, database, data anggota, atau hosting — sehingga R-001, R-002, R-003, R-005, R-006, R-008, R-009, R-010, R-014, R-015 saat ini adalah risiko rancangan/implementasi masa depan, bukan kerentanan yang terbukti ada.
- **Fakta:** 20 keputusan masih Menunggu Keputusan (U-001 s.d. U-020) menurut `PROJECT_DECISIONS.md`.
- **Asumsi:** pemilik proyek akan memberikan file aset resmi dan jawaban atas U-003/U-004/U-011/U-015 sebelum tahap yang membutuhkannya; bila tidak, tahap terkait harus menunggu (status Terhambat) dan tidak boleh diisi dengan karangan.

## 5. Tindakan berikutnya

1. Pemilik proyek meninjau dan menyetujui hasil Tahap 00.
2. Sebelum Tahap 01: jawab U-003 (arah stack), U-015 (hosting), U-004 (cakupan data cabang), U-011 (pejabat pengesah), U-001/U-002 (aset resmi).
3. Pada Tahap 02, lengkapi register ini dengan pemilik risiko, probabilitas, dampak, prioritas, dan tenggat mitigasi per risiko.
