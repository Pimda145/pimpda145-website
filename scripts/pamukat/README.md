# PAMUKAT 2026 — ekstraksi & seeder materi

## Ringkas

PAMUKAT Edisi 2026 dipecah menjadi 14 Material DRAFT dalam kategori
`PAMUKAT 2026` (slug `pamukat-2026`):

| Materi | Target |
|---|---|
| Kata Pengantar — PAMUKAT Edisi 2026 | siswa_1–siswa_4 |
| Ikrar Siswa/Anggota Tapak Suci Putera Muhammadiyah dan Motto | siswa_1–siswa_4 |
| Keislaman: Rasulullah | siswa_1–siswa_4 |
| Keislaman: Hukum dan Ketetapan Islam | siswa_1–siswa_4 |
| Keorganisasian: Organisasi Muhammadiyah | siswa_1–siswa_4 |
| Keorganisasian: Organisasi Tapak Suci | siswa_1–siswa_4 |
| Lambang dan Tingkatan Sabuk Tapak Suci | siswa_1–siswa_4 |
| Jurus Dasar Tapak Suci | siswa_1–siswa_4 |
| Jurus-Jurus Siswa Dasar Satu | siswa_1 |
| Jurus-Jurus Siswa Dasar Dua | siswa_2 |
| Jurus-Jurus Siswa Dasar Tiga | siswa_3 |
| Jurus-Jurus Siswa Dasar Empat (termasuk Karya Tulis Ilmiah) | siswa_4 |
| Tampilan Gerak dan Jurus Dasar (40 foto + caption) | siswa_1–siswa_4 |
| Penutup — PAMUKAT Edisi 2026 | siswa_1–siswa_4 |

Semua berstatus `draft`, `is_required=false`. Foto disimpan di disk
privat (`storage/app/private/pamukat-2026/tampilan-gerak/`).

## Menjalankan seeder (eksplisit, tidak auto-run)

```bash
php artisan db:seed --class=PamukatMaterialSeeder
```

Seeder ini **tidak** didaftarkan di `DatabaseSeeder` (pola yang sudah
ditetapkan: DatabaseSeeder hanya data master). Idempotent: dijalankan
berulang tidak menduplikasi dan tidak menimpa edit pemilik.

## Membuat ulang data ekstraksi

```bash
# Butuh poppler-utils (pdftotext) + Python 3 stdlib.
python3 scripts/pamukat/extract_pamukat.py \
  --docx ~/workspace/user/files/PAMUKAT_-_Edisi_2026.docx \
  --pdf  ~/workspace/user/files/PAMUKAT_-_Edisi_2026.pdf
```

Skrip menulis ulang `database/seeders/data/pamukat-2026.json` dan
`database/seeders/data/pamukat-2026/images/`. **Periksa hasil JSON
sebelum menjalankan seeder** — teks disalin apa adanya dari sumber.
Setelah ekstraksi, buat juga salinan base64 tiap foto
(`<nama>.jpg.b64`) agar seeder tetap bekerja dari hasil clone GitHub:
pengiriman snapshot ke GitHub hanya menerima file UTF-8, jadi file
`.jpg` biner tidak ikut ter-push; seeder memakai JPEG bila ada, dan
`.b64` bila tidak (bytes hasil decode diverifikasi dengan checksum
sha256 yang sama).

## Mengapa teks diambil dari PDF, bukan .docx

File `.docx` adalah hasil konversi PDF → Word: isinya tersebar di
~1100 textbox yang duplikatif dan terfragmentasi, sehingga
`python-docx` (`d.paragraphs`) hanya menemukan sebagian isi (bab
Jurus Dasar Satu/Dua, Ikrar butir 3–6, Motto, Karya Tulis Ilmiah,
Lambang, dan Tingkatan Sabuk hilang dari paragraf tingkat atas).
Teks PDF (`pdftotext -layout`) memuat seluruh isi dengan urutan baca
yang benar. Foto diambil dari `.docx` (40 foto JPEG Tampilan Gerak
dalam urutan dokumen; logo/watermark/artefak tidak diimpor), dan teks
Arab doa diambil dari `.docx` (lebih utuh daripada hasil `pdftotext`
yang mengacak urutan huruf RTL).

## Catatan isi (flag, bukan koreksi)

Lihat field `notes` di `database/seeders/data/pamukat-2026.json`:
ejaan sumber dipertahankan (`Rasullah`, `kebeanaran`, dll.); isi
Rasulullah memuat pernyataan yang perlu verifikasi pemilik; teks Arab
doa sudah rusak di kedua file sumber; Daftar Isi `.docx` rusak untuk
bagian E (isi bab E sendiri lengkap); buku mencantumkan `Siswa Dasar
(Kuning polos)` yang tidak ada di klasifikasi website (tidak dibuat
level baru).
