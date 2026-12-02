# RISK REGISTER — PIMPDA 145

Gunakan register ini selama audit, arsitektur, implementasi, QA, dan operasi. Status awal adalah risiko yang perlu diperiksa; bukan pernyataan bahwa kerentanan sudah terjadi.

| ID | Risiko | Dampak | Mitigasi minimum | Tahap | Status awal |
|---|---|---|---|---|---|
| R-001 | NBDTS ganda karena request bersamaan | Identitas bentrok | DB unique constraint, transaction/locking/counter atomik, concurrency test | 02/04/10 | Terbuka |
| R-002 | Password bocor atau bisa dibaca Admin | Pengambilalihan akun | Adaptive hash, reset aman, rate limit, redaksi log | 04/10 | Terbuka |
| R-003 | Akses data anggota lintas pengguna tanpa izin (IDOR) | Kebocoran privasi | Server-side record authorization, negative tests | 04/10 | Terbuka |
| R-004 | Scope data cabang belum jelas | Data terlalu terbuka atau akses operasional terhambat | Pertahankan akses modul Kader/Pendekar; putuskan record scope sebelum produksi | 01/02/06 | Menunggu keputusan |
| R-005 | Bukti transfer dianggap pembayaran sah | Kesalahan keuangan | Review transaksi aktual, status terpisah, reviewer audit | 08/10 | Terbuka |
| R-006 | Nilai UKT atau kenaikan tingkat berubah tanpa izin | Kesalahan riwayat anggota | Approval workflow, transaction atomik, audit immutable | 08/10 | Terbuka |
| R-007 | Jadwal/waktu ujian salah zona waktu | Peserta gagal/akses salah | Simpan waktu konsisten, tampilkan Asia/Jakarta, uji batas waktu | 08/10 | Terbuka |
| R-008 | File pribadi/bukti pembayaran dapat diakses publik | Kebocoran dokumen | Private storage, authenticated download, signed URL singkat bila perlu | 06–10 | Terbuka |
| R-009 | Data anggota ganda | Laporan tidak akurat | Duplicate detection, unique NBDTS, merge workflow terkontrol | 04/05/10 | Terbuka |
| R-010 | Migrasi merusak data yang sudah ada | Kehilangan data | Backup, migration test, rollback plan, staging rehearsal | 02–11 | Terbuka |
| R-011 | AI mengubah fitur/desain di luar scope | Regresi dan biaya ulang | AGENTS, branch, narrow diff, regression checklist, phase gate | Semua | Terbuka |
| R-012 | Aset/logo resmi direka oleh AI | Identitas organisasi salah | Placeholder sampai file resmi diberikan | 03/05 | Menunggu aset |
| R-013 | Data siswa di bawah umur tidak dikelola secara tepat | Risiko privasi/kepatuhan | Data minimization, guardian policy, permission, retention review | 01/02/10 | Menunggu kebijakan |
| R-014 | Backup ada tetapi tidak dapat dipulihkan | Downtime/kehilangan data | Restore drill berkala dan catatan hasil | 09–11 | Terbuka |
| R-015 | Export/laporan membocorkan kolom sensitif | Kebocoran data | Permission, allowlist kolom, audit export | 09/10 | Terbuka |

Tambahkan pemilik risiko, probabilitas, dampak, prioritas, tenggat mitigasi, dan bukti saat tahap audit selesai.
