# Start Here — Cara Memulai Pekerjaan PIMPDA 145

## 1. Pasang governance pack

1. Salin `AGENTS.md`, `PROJECT_DECISIONS.md`, `DEVELOPMENT-ROADMAP.md`, `PROJECT-STATUS.md`, `MASTER-PROMPT.md`, dokumen pendukung, folder `.agents/skills/`, `prompts/`, dan `templates/` ke root repositori website.
2. Jika file dengan nama sama sudah ada, jangan menimpa. Bandingkan dan gabungkan secara manual setelah backup.
3. Pastikan `.agents/skills/pimpda145-development/SKILL.md` berada pada lokasi tersebut.
4. Buka ulang sesi coding agent jika skill/instruksi belum terbaca.

## 2. Verifikasi instruksi

Minta agent membaca `AGENTS.md`, `PROJECT_DECISIONS.md`, `DEVELOPMENT-ROADMAP.md`, `PROJECT-STATUS.md`, dan skill. Minta agent merangkum keputusan yang terkunci dan status tahap. Jangan izinkan perubahan kode pada langkah verifikasi ini.

## 3. Mulai sesuai tahap

Pekerjaan pertama adalah Tahap 00. Gunakan `PHASE-00-AUDIT.md`. Jangan langsung meminta seluruh website dibangun.

Setelah satu tahap selesai:
1. Periksa deliverable dan bukti.
2. Jalankan/verifikasi exit criteria.
3. Baca laporan agent.
4. Berikan persetujuan atau minta revisi.
5. Baru mulai prompt tahap berikutnya.

## 4. Cara meminta fitur/bugfix/perubahan

- Fitur baru: `IMPLEMENT-FEATURE.md`.
- Bug: `BUGFIX.md`.
- Perubahan keputusan: `CHANGE-APPROVAL.md`.
- Code review: `CODE-REVIEW.md`.
- Release: `RELEASE-GATE.md`.

## 5. Perintah skill

Pada Codex, jika skill terdeteksi, panggil `$pimpda145-development`. Pada tool lain, minta agent membaca file SKILL.md secara langsung. Skill harus disimpan di `.agents/skills/pimpda145-development/` pada root repo. Codex juga membaca instruksi `AGENTS.md` pada awal sesi sesuai lokasi kerja; mulai ulang sesi bila instruksi baru belum termuat.

## 6. Catatan

Paket ini adalah pedoman pengembangan, bukan aplikasi jadi. Paket tidak menjamin AI tidak pernah keliru. Lindungi proyek dengan Git, code review, backup, automated test, dan persetujuan pemilik proyek.
