# PROMPT — CODE REVIEW PIMPDA 145

Gunakan skill `$pimpda145-development`. Lakukan review terhadap diff/branch/commit yang diberikan. Review harus mengutamakan bug, regression, keamanan, integritas data, akses, dan kesesuaian keputusan; bukan sekadar gaya kode.

**Scope review:** [BRANCH/COMMIT/FILES]  
**Fitur terkait:** [MODUL]  
**Acceptance criteria:** [DAFTAR]

Periksa:
1. Kepatuhan terhadap AGENTS dan PROJECT_DECISIONS.
2. Perubahan di luar scope dan potensi regression.
3. Validasi input frontend/backend.
4. AuthN/AuthZ semua route/API/file/export; IDOR.
5. Konsistensi transaksi, foreign key, unique constraint, concurrency, migration dan rollback.
6. Password/secret/log/data pribadi.
7. File upload/download dan publikasi konten.
8. State machine UKT/pembayaran/ujian/approval/level update jika terkait.
9. Error handling, pagination, query performance, accessibility, responsive behavior.
10. Test yang ada dan celah pengujian.

Laporkan temuan berdasarkan severity:
- Critical: compromise/kehilangan data besar atau akses penuh.
- High: data pribadi/keuangan/level/hasil dapat dimanipulasi atau fungsi inti gagal.
- Medium: bug signifikan dengan dampak terbatas.
- Low: masalah minor/maintainability.

Setiap temuan wajib menyebut file/area, kondisi pemicu, dampak, dan rekomendasi. Jangan mengubah kode saat review kecuali diminta. Jangan menyatakan tidak ada masalah tanpa menjelaskan batas review dan tes yang dijalankan.
