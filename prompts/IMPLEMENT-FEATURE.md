# PROMPT — IMPLEMENTASI SATU FITUR TANPA SCOPE CREEP

Gunakan skill `$pimpda145-development`. Baca aturan, keputusan, roadmap/status, dan referensi terkait sebelum bekerja.

**Fitur:** [NAMA FITUR]  
**Tahap roadmap:** [TAHAP]  
**Tujuan pengguna:** [HASIL YANG DIBUTUHKAN]  
**Batasan in-scope:** [YANG BOLEH DIUBAH]  
**Batasan out-of-scope:** [YANG TIDAK BOLEH DIUBAH]  
**Acceptance criteria tambahan:** [KRITERIA]

Sebelum coding:
1. Periksa implementasi, struktur file, route, database, test, dan Git status aktual.
2. Cocokkan permintaan dengan PROJECT_DECISIONS dan feature-spec.
3. Laporkan rencana file yang akan diubah serta dampak UI/backend/database/API/permission.
4. Identifikasi migrasi, risiko kompatibilitas, dan rollback.
5. Jangan lanjut bila usulan bertentangan dengan keputusan; ajukan change request.

Saat coding:
- Buat perubahan minimum tetapi lengkap.
- Pertahankan behavior halaman/fitur lain.
- Terapkan validasi, otorisasi backend, audit untuk aksi sensitif, loading/empty/error/success state, dan responsivitas.
- Tambahkan test untuk success, validation failure, unauthorized, dan regression.
- Jangan menambahkan dependency/fitur lain tanpa persetujuan.

Sesudah coding:
- Jalankan test/lint/build yang relevan.
- Periksa git diff.
- Laporkan file, migration, cara menguji, hasil aktual, risiko dan keputusan pending.
- Jangan klaim selesai bila acceptance criteria belum dibuktikan.
