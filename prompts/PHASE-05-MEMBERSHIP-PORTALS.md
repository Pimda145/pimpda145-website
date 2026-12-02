# PROMPT TAHAP 05 — KEANGGOTAAN DAN DASHBOARD

Gunakan skill `$pimpda145-development`. Pastikan fondasi auth/permission telah lulus gerbang.

## Tujuan
Menyelesaikan siklus hidup anggota serta shell dashboard seluruh klasifikasi.

## Wajib dikerjakan
1. Admin CRUD/arsip/suspend/reactivate anggota dan pencarian NBDTS/nama/tingkatan/status.
2. Profil anggota dan pengaturan field mana yang boleh diedit sendiri.
3. Klasifikasi Admin, 4 tingkatan Siswa, 5 tingkatan Kader, dan 5 tingkatan Pendekar.
4. Metadata Melati untuk tingkatan; gunakan placeholder Pendekar sampai referensi diberikan.
5. Permission mapping dan account overrides dengan audit.
6. Dashboard dan navigasi hamburger untuk Siswa, Kader, Pendekar, Admin.
7. Ringkasan data profil, UKT, prestasi, kegiatan, dan status anggota.
8. Riwayat perubahan level dan data penting.
9. Import anggota jika scope disetujui: preview, dedupe, validasi, error report, transaction/rollback.
10. Cegah anggota mengubah NBDTS, status verifikasi, pembayaran, nilai final, dan level resmi sendiri.

## Exit criteria
Semua klasifikasi bekerja; menu sesuai effective permission; akses langsung diperiksa backend; profil tunggal tidak terduplikasi; histori tetap ada; UI desktop/mobile konsisten; regresi auth lulus.
