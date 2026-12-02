# PROMPT TAHAP 11 — DEPLOYMENT, PELATIHAN, DAN PEMELIHARAAN

Gunakan skill `$pimpda145-development`. Jalankan hanya setelah release candidate dan Go-Live plan disetujui.

## Tujuan
Menyiapkan dan meluncurkan aplikasi secara aman dan dapat dipelihara.

## Sebelum deployment
1. Konfirmasi domain, hosting, database service, storage, biaya, dan pemilik akun telah disetujui.
2. Periksa production environment dan secret management.
3. Siapkan backup database/file, migration plan, rollback/forward-fix, serta maintenance window.
4. Pastikan HTTPS, database least privilege, private file storage, rate limiting, logging, monitoring, scheduler/queue jika ada.
5. Siapkan proses membuat Admin pertama yang tidak hard-coded.
6. Siapkan data awal hanya dari file resmi yang disetujui, dengan validasi dan import preview.

## Proses deployment
1. Buat backup dan catat versi/commit.
2. Deploy ke staging dan smoke test.
3. Minta persetujuan pemilik proyek untuk production.
4. Deploy sesuai runbook.
5. Jalankan migration dengan kontrol dan verifikasi.
6. Jalankan smoke test login, permission, halaman publik, file privat, UKT simulasi, dan laporan.
7. Pantau error/log tanpa membuka data sensitif.
8. Siapkan rollback atau forward-fix sesuai hasil.

## Setelah deployment
- Buat dokumentasi Admin dan anggota.
- Latih Admin/pengelola.
- Tetapkan frekuensi backup, restore drill, update dependency, retensi, monitoring, dan jalur pelaporan masalah.
- Jangan mengimpor data anggota nyata sebelum izin dan prosedur privasi siap.

## Larangan
Jangan membeli domain/hosting, mengubah DNS, mengunggah data nyata, melakukan pembayaran layanan, atau men-deploy production tanpa perintah/approval eksplisit.

## Exit criteria
HTTPS aktif; secret aman; smoke test lulus; backup dan restore teruji; panduan tersedia; pemilik proyek memberi keputusan Go-Live secara eksplisit.
