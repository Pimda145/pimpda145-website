# PROMPT TAHAP 04 — FONDASI APLIKASI, DATABASE, AUTHENTICATION, AUTHORIZATION

Gunakan skill `$pimpda145-development`. Implementasi hanya boleh dimulai setelah arsitektur/database dan stack disetujui.

## Tujuan
Membangun fondasi aman yang menjadi dasar seluruh modul.

## Wajib dikerjakan
1. Siapkan environment dev/test dan `.env.example` tanpa secret.
2. Implementasikan struktur aplikasi dan koneksi database mengikuti arsitektur disetujui.
3. Buat migration inti account, member, classification, permission, audit log dasar.
4. Implementasikan NBDTS `n.145` dengan unique constraint dan allocator aman terhadap request bersamaan.
5. Implementasikan login/logout, session, account status, password hashing, reset, temporary password jika diperlukan, dan rate limiting.
6. Implementasikan permission service/policy di backend.
7. Siapkan audit untuk perubahan akun, level, dan permission.
8. Buat test unit/integration/API untuk jalur sukses, gagal, dan unauthorized.
9. Dokumentasikan setup lokal dan database test.

## Batasan
Jangan membuat user/credential Admin default yang hard-coded untuk produksi. Jangan menyimpan password plaintext. Jangan menjalankan migration pada database yang belum dipastikan environment-nya. Jangan melakukan reset/drop/truncate.

## Exit criteria
NBDTS benar format dan bebas duplikasi pada uji konkuren; login dan reset aman; direct endpoint tanpa izin ditolak; akun nonaktif ditolak; migration bisa dipasang pada DB test baru; seluruh tes fondasi lulus atau keterbatasan dicatat.

## Laporan
Daftar migration, perubahan file, cara menjalankan lokal, hasil test aktual, dan rencana rollback.
