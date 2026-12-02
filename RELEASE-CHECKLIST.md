# Release Checklist — PIMPDA 145

Gunakan checklist ini sebelum menyatakan kandidat rilis siap produksi. Tandai hanya setelah ada bukti.

## A. Scope dan persetujuan
- [ ] Semua fitur dalam scope rilis telah ditentukan.
- [ ] Tidak ada keputusan organisasi yang diasumsikan/diubah diam-diam.
- [ ] Sitemap dan rancangan yang relevan disetujui.
- [ ] Semua blocker/high-risk tercatat dan diselesaikan atau diterima tertulis.
- [ ] UAT oleh perwakilan organisasi telah dilakukan dan disetujui.

## B. Data dan migration
- [ ] Migration diperiksa dan diuji pada database kosong.
- [ ] Jalur upgrade diuji pada salinan database uji yang representatif.
- [ ] Unique constraint/FK/index penting aktif.
- [ ] NBDTS concurrency test lulus.
- [ ] Backup dibuat sebelum migration produksi.
- [ ] Rollback/forward-fix disiapkan dan diuji sesuai risiko.

## C. Keamanan dan privasi
- [ ] Tidak ada secret di repository atau bundle frontend.
- [ ] Password hash/reset/session telah diuji.
- [ ] Permission backend dan record-level access telah diuji.
- [ ] File privat tidak dapat dibuka tanpa izin.
- [ ] Validasi upload dan output encoding diuji.
- [ ] Login rate-limit dan CSRF/XSS/SQLi/IDOR test dijalankan sesuai stack.
- [ ] Audit log dan redaksi log berfungsi.
- [ ] Privacy/retention policy disetujui.

## D. Fungsionalitas
- [ ] Semua menu utama berjalan.
- [ ] Empty/loading/error/success state tersedia.
- [ ] Form validasi server-side.
- [ ] UKT teori dan praktik terintegrasi.
- [ ] Pengesahan UKT tidak dapat dilewati.
- [ ] Kenaikan tingkat hanya setelah persetujuan final.
- [ ] Laporan dan export sesuai filter dan permission.
- [ ] Notifikasi dikirim ke penerima yang tepat.

## E. Kualitas
- [ ] Unit/integration/feature/E2E test relevan lulus.
- [ ] Regression test lulus.
- [ ] Linter/formatter/static analysis/build lulus atau hasil yang dikecualikan dijelaskan.
- [ ] Desktop/tablet/mobile diperiksa.
- [ ] Aksesibilitas dasar diperiksa.
- [ ] Tidak ada bug critical/high yang terbuka tanpa penerimaan risiko tertulis.

## F. Operasional
- [ ] Production configuration diverifikasi.
- [ ] HTTPS aktif.
- [ ] Database/user memiliki least privilege.
- [ ] File storage privat dan izin direktori benar.
- [ ] Backup database dan file diaktifkan.
- [ ] Restore drill berhasil.
- [ ] Error monitoring/logging tersedia tanpa secret.
- [ ] Admin awal dibuat melalui proses aman.
- [ ] Panduan Admin dan anggota tersedia.
- [ ] Smoke test pasca-deployment berhasil.
- [ ] Pemilik proyek memberikan keputusan Go-Live eksplisit.

**Catatan:** Checklist ini adalah kontrol proyek, bukan jaminan bahwa aplikasi bebas dari seluruh risiko keamanan.
