#!/usr/bin/env python3
"""Ekstrak PAMUKAT Edisi 2026 menjadi data seeder materi.

Sumber (keduanya buku yang sama, disediakan pemilik proyek):
  - PAMUKAT_-_Edisi_2026.pdf  -> sumber TEKS (urutan baca bersih).
  - PAMUKAT_-_Edisi_2026.docx -> sumber GAMBAR (foto Tampilan Gerak
    dalam urutan dokumen) + teks Arab doa (lebih utuh daripada hasil
    ekstraksi PDF yang mengacak urutan huruf RTL).

Mengapa teks TIDAK diambil dari .docx saja: file .docx adalah hasil
konversi PDF -> Word; isinya tersebar di ~1100 textbox (wps:txbx) yang
duplikatif dan terfragmentasi (satu halaman menjadi satu grup shape),
sehingga `python-docx` (d.paragraphs, 256 paragraf) hanya menemukan
sebagian isi: bab B/C Jurus Dasar Satu/Dua, Ikrar butir 3-6, Motto,
Karya Tulis Ilmiah, Lambang, dan Tingkatan Sabuk hilang dari paragraf
tingkat atas. Teks PDF (pdftotext -layout) memuat seluruh isi dengan
urutan baca yang benar; skrip ini memverifikasi silang keduanya dan
melaporkan selisih.

Gambar: dari 88 file media di .docx hanya 44 unik (sha256). Yang
diimpor hanya 40 foto JPEG Tampilan Gerak (masing-masing muncul tepat
sekali sebagai drawing blip, dalam urutan dokumen). Yang TIDAK diimpor:
  - logo Tapak Suci warna (image2/image4/image30, 3x) dan sampul,
  - watermark logo pudar (image3, 29x, latar halaman),
  - artefak 63x24 px (image0/image1).
Urutan foto .docx cocok persis dengan urutan caption di PDF per halaman
(hal. 22: 7 foto, 23: 6, 24: 8, 25: 6, 26: 7, 27: 6 = 40).

Keluaran:
  - database/seeders/data/pamukat-2026.json
  - database/seeders/data/pamukat-2026/images/NN-caption.jpg (40 foto)

Penggunaan:
  python3 scripts/pamukat/extract_pamukat.py [--docx ...] [--pdf ...]
  # lalu periksa JSON hasil ekstraksi sebelum menjalankan seeder.

Butuh: poppler-utils (`pdftotext`) di PATH. Tanpa itu skrip gagal
dengan pesan jelas (tidak menebak isi).
"""

from __future__ import annotations

import argparse
import hashlib
import json
import re
import shutil
import subprocess
import sys
import unicodedata
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

REPO_ROOT = Path(__file__).resolve().parents[2]
DEFAULT_DOCX = Path.home() / "workspace/user/files/PAMUKAT_-_Edisi_2026.docx"
DEFAULT_PDF = Path.home() / "workspace/user/files/PAMUKAT_-_Edisi_2026.pdf"
OUT_DIR = REPO_ROOT / "database/seeders/data/pamukat-2026"
OUT_JSON = REPO_ROOT / "database/seeders/data/pamukat-2026.json"
IMG_DIR = OUT_DIR / "images"

ALL_LEVELS = ["siswa_1", "siswa_2", "siswa_3", "siswa_4"]

# 40 caption foto Tampilan Gerak, dalam urutan dokumen (= urutan PDF).
# Ditulis eksplisit karena caption di PDF tersebar 1-2 baris per foto;
# skrip memverifikasi setiap caption muncul di teks PDF bagian Tampilan.
CAPTIONS = [
    ("1. Kaidah", ["Hormat Perguruan", "Sikap Mawar/Tapak Suci"]),
    ("2. Kuda – Kuda Dasar", [
        "Kuda-kuda 1 — Kuda-kuda dua garis sempit",
        "Kuda-kuda 2 — Kuda-kuda dua garis lebar",
        "Kuda-kuda (3) Segaris Menghadap",
        "Kuda-kuda (3) Segaris Menghadap (Tampak samping)",
        "Kuda-kuda (4) Segaris Kedepan",
        "Kuda-kuda (5) Satu Kaki",
        "Kuda-kuda (6) Lipat",
    ]),
    ("3. Katak", [
        "Katak Pelempar Tubuh",
        "Katak Pelempar Tubuh (Tampak Samping)",
        "Katak Kembar",
        "Bandulan Katak",
    ]),
    ("4. Mawar", ["Mawar Mekar", "Mawar Layu"]),
    ("5. Naga", [
        "Tandukan Naga",
        "Tandukan Naga Jantan",
        "Naga Terbang Dari Dalam Keluar",
        "Naga Terbang Dari Luar Ke Dalam",
        "Sambaran Naga",
        "Tandukan Naga Kembar",
    ]),
    ("6. Lembu", [
        "Lembu Dari Bawah Keatas",
        "Lembu Dari Atas Kebawah",
        "Lembu Dari Dalam Keluar",
        "Lembu Dari Luar Kedalam",
    ]),
    ("7. Rajawali", [
        "Rajawali Membuka Sayap",
        "Rajawali Menutup Sayap",
        "Rajawali Mengibas Sayap",
        "Rajawali Membentang Sayap",
    ]),
    ("8. Merpati", [
        "Merpati Mengibas Sayap",
        "Pagutan Merpati",
        "Merpati Mengibas Ekor",
        "Sambaran Merpati",
        "Pagutan Merpati (Tampak Samping)",
    ]),
    ("9. Ikan", [
        "Ikan Menggoyang Sirip",
        "Ikan Menerjang Sarang",
        "Ikan Menjulang Ke Angkasa",
    ]),
    ("10. Harimau", ["Harimau Membuka Jalan"]),
    ("11. Sikap Pasang", ["Sikap Pasang Kelit", "Sikap Pasang Slewah"]),
]
FLAT_CAPTIONS = [c for _, group in CAPTIONS for c in group]
assert len(FLAT_CAPTIONS) == 40, len(FLAT_CAPTIONS)

NOTES = [
    "Teks disalin apa adanya dari sumber; ejaan/tipografi sumber dipertahankan "
    "(mis. 'Rasullah', 'kebeanaran', 'lembagalembaga', 'menpergiat', "
    "'mrnumbuhkan', 'senbjata', 'berakhidah', 'Mukatamar', 'Kholifah', "
    "'dishaf', 'lakilaki', 'pertauran'). Jangan 'memperbaiki' diam-diam; "
    "koreksi hanya atas persetujuan pemilik.",
    "Isi bagian Rasulullah memuat pernyataan yang perlu verifikasi pemilik "
    "sebelum diterbitkan (mis. 'Rasullah menikah pada usia 15 tahun', "
    "'Al Qur'an dishaf dan dibukukan oleh ... Ustman Bin Affan', "
    "'6666 Ayat', urutan pengasuhan Halimah Tusa'diah vs paman). "
    "Disalin apa adanya, tidak dikoreksi di sini.",
    "Teks Arab Doa Pembuka/Penutup di kedua file sumber sudah rusak/garbled "
    "(mis. 'الشَّيْطَانِ الرَّحِيمِ', akhir kalimat terpotong 'ورزقني فهم ا'). "
    "Diambil versi .docx (lebih utuh daripada hasil pdftotext yang mengacak "
    "urutan huruf RTL). Wajib dikoreksi pemilik sebelum diterbitkan.",
    "Daftar Isi .docx rusak untuk bagian E ('E.' diikuti '1.' '2.' '3.' tanpa "
    "teks); isi bab E sendiri lengkap di badan buku dan dipakai di sini.",
    "Buku mencantumkan 'Siswa Dasar (Kuning polos)' pada Tingkatan Sabuk; "
    "klasifikasi website hanya mengenal Siswa Satu-Empat (D-005). Tidak "
    "dibuat level baru; teks dipertahankan apa adanya di materi Lambang "
    "dan Tingkatan Sabuk.",
    "Baris tunggal 's' dan butir bernomor '6) s' di PDF hal. 13 (bagian "
    "Tingkatan Sabuk) adalah artefak layout dan tidak dimasukkan.",
    "Caption 'Kuda-kuda 1/2' di PDF terdiri dari dua baris ('(Kuda-kuda 1)' "
    "di atas foto, 'Kuda-kuda dua garis sempit' di bawahnya); digabung "
    "dengan '—' pada label lampiran.",
]


def sha256(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def slugify(text: str) -> str:
    text = unicodedata.normalize("NFKD", text)
    text = "".join(c for c in text if not unicodedata.combining(c))
    text = text.lower()
    text = re.sub(r"[^a-z0-9]+", "-", text).strip("-")
    return re.sub(r"-+", "-", text)[:48].strip("-") or "foto"


# ---------------------------------------------------------------- docx: gambar
def extract_docx_images(docx_path: Path):
    """Foto JPEG Tampilan Gerak dalam urutan dokumen (drawing blip saja).

    Mengabaikan subtree mc:Fallback (salinan VML dari gambar yang sama)
    agar tiap foto terhitung sekali. Mengembalikan list (bytes, ext).
    """
    zf = zipfile.ZipFile(docx_path)
    rels = ET.fromstring(zf.read("word/_rels/document.xml.rels"))
    ns_rel = "{http://schemas.openxmlformats.org/package/2006/relationships}"
    rid2target = {}
    for rel in rels:
        rid2target[rel.get("Id")] = rel.get("Target", "")

    root = ET.fromstring(zf.read("word/document.xml"))
    mc = "{http://schemas.openxmlformats.org/markup-compatibility/2006}"
    for fb in list(root.iter(mc + "Fallback")):
        parent = fb.getparent() if hasattr(fb, "getparent") else None
        # xml.etree tidak punya getparent: hapus via parent map
        if parent is None:
            for p in root.iter():
                if fb in list(p):
                    p.remove(fb)
                    break
        else:
            parent.remove(fb)

    a = "{http://schemas.openxmlformats.org/drawingml/2006/main}"
    r = "{http://schemas.openxmlformats.org/officeDocument/2006/relationships}"
    photos = []
    seen_hashes = set()
    for blip in root.iter(a + "blip"):
        rid = blip.get(r + "embed")
        target = rid2target.get(rid, "")
        if not target.startswith("media/"):
            continue
        name = target.split("/")[-1]
        # Hanya foto JPEG (logo/watermark/artefak di sumber berupa PNG).
        if not name.lower().endswith((".jpg", ".jpeg")):
            continue
        data = zf.read("word/" + target)
        digest = sha256(data)
        if digest in seen_hashes:
            continue  # duplikat byte-identik di media (salinan VML/dll)
        seen_hashes.add(digest)
        photos.append((name, data))
    return photos


def extract_docx_arabic(docx_path: Path):
    """Paragraf tingkat atas beraksara Arab, dalam urutan dokumen.

    Dipakai untuk Doa Pembuka (2 paragraf pertama) dan Doa Penutup
    (2 paragraf berikutnya). Jumlah harus tepat 4.
    """
    zf = zipfile.ZipFile(docx_path)
    root = ET.fromstring(zf.read("word/document.xml"))
    w = "{http://schemas.openxmlformats.org/wordprocessingml/2006/main}"
    body = root.find(w + "body")
    arabic_paras = []
    for child in body:
        if child.tag != w + "p":
            continue
        text = "".join(t.text or "" for t in child.iter(w + "t"))
        if any("\u0600" <= ch <= "\u06FF" for ch in text):
            arabic_paras.append(re.sub(r"\s+", " ", text).strip())
    return arabic_paras


# ---------------------------------------------------------------- pdf: teks
def pdf_text(pdf_path: Path) -> str:
    if shutil.which("pdftotext") is None:
        sys.exit("ERROR: `pdftotext` (poppler-utils) tidak ditemukan di PATH.")
    out = subprocess.run(
        ["pdftotext", "-layout", str(pdf_path), "-"],
        capture_output=True, text=True,
    )
    if out.returncode != 0:
        sys.exit(f"ERROR: pdftotext gagal: {out.stderr.strip()}")
    return out.stdout


FOOTER_RE = re.compile(r"^\s*PAMUKAT\s+TAPAK\s+SUCI\s*-\s*\S+\s*$")
LIST_RE = re.compile(r"^(\s*)(•|-|[a-z]\.|[0-9]+[.)]|[0-9]+\)\s)\s?")
LABEL_RE = re.compile(r"^[^:]{1,40}\s*:\s*\S")
STRAY_S_RE = re.compile(r"^[0-9]+\)\s*s\s*$")  # butir bernomor berisi 's' saja

# Judul sub-bab Keislaman/Keorganisasian (penanda a.-j.): baris penanda
# yang diikuti prosa, bukan butir daftar. Dicocokkan eksplisit karena
# baris lanjutan butir daftar juga bisa berawalan huruf kapital
# ('... dan' / 'Pimpinan Tapak suci ...' adalah lanjutan butir).
SUBHEADINGS = {
    "pengertian muhammadiyah",
    "sejarah dan organisasi muhamadiyah",
    "sejarah singkat tapak suci",
    "tujuan tapak suci",
    "sifat dan keperibadian tapak suci",
    "maksud dan tujuan tapak suci",
    "tokoh-tokoh yang menjadi tim pembentukan perguruan tapak suci",
    "doa pembuka tapak suci",
    "doa penutup tapak suci",
    "keanggotaan tapak suci",
    "permusyawaratan",
    "struktur organisasi tapak suci",
}
CONTINUATION_END = {
    "dan", "atau", "yang", "di", "ke", "dari", "dengan", "serta",
    "pada", "untuk", "dalam", "sebagai", "maupun",
}


def clean_lines(text: str):
    """Baris mentah PDF -> baris bersih (tanpa footer/artefak)."""
    lines = []
    for raw in text.splitlines():
        line = re.sub(r"\s+", " ", raw).strip()
        if not line:
            lines.append("")
            continue
        if FOOTER_RE.match(line):
            continue
        if line == "s" or STRAY_S_RE.match(line):  # artefak layout hal. 13
            continue
        lines.append(line)
    # Buang blok Daftar Isi (hal. i-iii): judul-judulnya mengecoh penanda
    # bagian karena teksnya sama dengan judul bab di badan buku.
    toc_start = toc_end = None
    for i, line in enumerate(lines):
        if toc_start is None and line == "DAFTAR ISI":
            toc_start = i
        elif toc_start is not None and line == "KATA PENGANTAR":
            toc_end = i
            break
    if toc_start is not None and toc_end is not None:
        del lines[toc_start:toc_end]
    return lines


def join_paragraphs(lines):
    """Gabung baris-baris menjadi blok paragraf/butir daftar.

    Baris kosong = pemisah. Baris berawalan penanda daftar (•, a., 1.,
    1)) memulai blok baru. Kata terpotong tanda hubung disambung tanpa
    spasi. Selain itu baris lanjutan digabung dengan satu spasi.
    """
    blocks = []
    current = ""
    current_single_marker_line = False
    for line in lines:
        if not line:
            if current:
                blocks.append(current)
                current = ""
                current_single_marker_line = False
            continue
        starts_new = False
        if LIST_RE.match(line) or re.match(r"^[0-9]+\.\s+\S", line) or line == "Artinya:":
            starts_new = True
        elif current and LABEL_RE.match(line) and " : " in current:
            # Daftar definisi ('Bentuk Bulat : Bertekad Bulat', daftar
            # tokoh): tiap pasangan label:nilai adalah butir sendiri.
            starts_new = True
        elif current_single_marker_line and len(line.split()) >= 2:
            heading = LIST_RE.sub("", current, count=1).strip().lower()
            last_word = current.rstrip(".,;:").split()[-1].lower()
            if heading in SUBHEADINGS:
                # Judul sub-bab ('a. Sejarah Singkat Tapak Suci') diikuti
                # prosa: pisahkan judul dari isi.
                starts_new = True
            elif (" : " in current and line[0].isupper()
                    and last_word not in CONTINUATION_END):
                # Butir definisi lengkap ('• Tabligh : Penyampai')
                # diikuti paragraf baru ('Ibu nabi meninggal ...').
                starts_new = True
        if starts_new:
            if current:
                blocks.append(current)
            current = line
            current_single_marker_line = bool(LIST_RE.match(line))
            continue
        if not current:
            current = line
            current_single_marker_line = bool(LIST_RE.match(line))
        elif current.endswith("-"):
            current = current[:-1] + line
            current_single_marker_line = False
        else:
            current = current + " " + line
            current_single_marker_line = False
    if current:
        blocks.append(current)
    return merge_page_breaks(blocks)


def merge_page_breaks(blocks):
    """Sambung kembali paragraf yang terbelah pergantian halaman.

    pdftotext menaruh baris kosong di batas halaman; bila blok berakhir
    di tengah kalimat (tanpa tanda akhir) dan blok berikut dimulai huruf
    kecil/angka dan bukan penanda daftar, keduanya satu paragraf.
    """
    terminal = set(".!?:;”\"')]")
    merged = []
    for block in blocks:
        if (merged and merged[-1] and merged[-1][-1] not in terminal
                and block and (block[0].islower() or block[0].isdigit())
                and not LIST_RE.match(block)
                and not re.match(r"^[0-9]+\.\s+\S", block)
                and block != "Artinya:"):
            merged[-1] = merged[-1] + " " + block
        else:
            merged.append(block)
    return merged


def section_lines(lines, start_re, end_re=None):
    """Ambil baris di antara penanda awal (inklusif, dibuang judulnya)."""
    start = end = None
    for i, line in enumerate(lines):
        if start is None and re.search(start_re, line):
            start = i
            continue
        if start is not None and end_re and re.search(end_re, line):
            end = i
            break
    if start is None:
        raise ValueError(f"penanda awal tidak ditemukan: {start_re}")
    chunk = lines[start + 1: end if end is not None else None]
    # Buang baris judul lanjutan yang menempel pada penanda (mis. judul
    # dua baris 'IKRAR ... PUTERA' / 'MUHAMMADIYAH').
    while chunk and re.match(r"^(MUHAMMADIYAH|MATERI UJIAN.*|SISWA TAPAK SUCI)\s*$", chunk[0]):
        chunk = chunk[1:]
    return chunk


def body_from(lines, start_re, end_re=None):
    return "\n\n".join(join_paragraphs(section_lines(lines, start_re, end_re)))


# ---------------------------------------------------------------- utama
def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--docx", type=Path, default=DEFAULT_DOCX)
    ap.add_argument("--pdf", type=Path, default=DEFAULT_PDF)
    args = ap.parse_args()

    for path in (args.docx, args.pdf):
        if not path.exists():
            sys.exit(f"ERROR: file sumber tidak ditemukan: {path}")

    docx_sha = sha256(args.docx.read_bytes())
    pdf_sha = sha256(args.pdf.read_bytes())

    # --- gambar dari docx ---
    photos = extract_docx_images(args.docx)
    print(f"docx: {len(photos)} foto JPEG unik dalam urutan dokumen")
    if len(photos) != 40:
        sys.exit(f"ERROR: diharapkan 40 foto, dapat {len(photos)} — periksa sumber.")

    # --- teks Arab doa dari docx ---
    arabic = extract_docx_arabic(args.docx)
    print(f"docx: {len(arabic)} paragraf Arab tingkat atas")
    if len(arabic) != 4:
        sys.exit(f"ERROR: diharapkan 4 paragraf Arab (2 pembuka + 2 penutup), dapat {len(arabic)}.")

    # --- teks dari PDF ---
    lines = clean_lines(pdf_text(args.pdf))
    flat = re.sub(r"\s+", " ", "\n".join(lines))  # caption bisa terpotong 2 baris
    flat_words = flat.split()

    def words_in_order(phrase, words):
        """Periksa kata-kata frasa muncul berurutan (tidak harus bersebelahan):
        caption PDF tersusun multi-kolom sehingga barisnya terpotong."""
        strip = lambda w: w.strip("()[]{},.;:\"'–—-")
        tokens = [strip(t) for t in phrase.split()]
        words = [strip(w) for w in words]
        it = iter(words)
        return all(any(tok == w for w in it) for tok in tokens)

    for caption in FLAT_CAPTIONS:
        parts = [p.strip() for p in caption.split("—")]
        for part in parts:
            if not words_in_order(part, flat_words):
                print(f"PERINGATAN: caption tidak ditemukan di teks PDF: {part!r}")

    kata_pengantar = body_from(lines, r"^KATA PENGANTAR\s*$", r"IKRAR\s+SISWA/ANGGOTA")
    ikrar = body_from(lines, r"IKRAR\s+SISWA/ANGGOTA", r"MATERI UJIAN KENAIKAN TINGKAT")
    rasulullah = body_from(lines, r"^1\.\s+Rasulullah\s*$", r"^2\.\s+Hukum dan Ketetapan Islam\s*$")
    hukum = body_from(lines, r"^2\.\s+Hukum dan Ketetapan Islam\s*$", r"^B\.\s+Keorganisasian\s*$")
    muhammadiyah = body_from(lines, r"^1\.\s+Organisasi Muhammadiyah\s*$", r"^2\.\s+Organisasi Tapak Suci\s*$")
    tapak_suci = body_from(lines, r"^2\.\s+Organisasi Tapak Suci\s*$", r"^k\.\s+Lambang Tapak Suci\s*$")
    lambang = body_from(lines, r"^k\.\s+Lambang Tapak Suci\s*$", r"^l\.\s+Tingkatan Sabuk Tapak Suci\s*$")
    sabuk = body_from(lines, r"^l\.\s+Tingkatan Sabuk Tapak Suci\s*$", r"^\s*JURUS DASAR TAPAK SUCI\s*$")
    jurus_dasar = body_from(lines, r"^A\.\s+Jurus-Jurus Siswa Dasar\s*$", r"^B\.\s+Jurus\s*[–-]\s*jurus Siswa Dasar Satu\s*$")
    dasar_satu = body_from(lines, r"^B\.\s+Jurus\s*[–-]\s*jurus Siswa Dasar Satu\s*$", r"^C\.\s+Jurus-Jurus Siswa Dasar Dua\s*$")
    dasar_dua = body_from(lines, r"^C\.\s+Jurus-Jurus Siswa Dasar Dua\s*$", r"^D\.\s+Jurus-Jurus Siswa Dasar Tiga\s*$")
    dasar_tiga = body_from(lines, r"^D\.\s+Jurus-Jurus Siswa Dasar Tiga\s*$", r"^E\.\s+Jurus-Jurus Siswa Dasar Empat\s*$")
    dasar_empat = body_from(lines, r"^E\.\s+Jurus-Jurus Siswa Dasar Empat\s*$", r"^\s*TAMPILAN GERAK DAN JURUS DASAR\s*$")
    penutup = body_from(lines, r"^\s*PENUTUP\s*$", None)

    # Sisipkan teks Arab .docx ke tubuh Tapak Suci, ganti baris Arab PDF
    # yang rusak: buang dulu semua blok beraksara Arab hasil pdftotext,
    # lalu sisipkan 2 paragraf .docx sebelum tiap 'Artinya:'.
    def has_arabic(text):
        return any("\u0600" <= ch <= "\u06FF" for ch in text)

    ts_blocks = [b for b in tapak_suci.split("\n\n") if not has_arabic(b)]
    tapak_suci = "\n\n".join(ts_blocks)
    parts = tapak_suci.split("Artinya:")
    if len(parts) != 3:
        sys.exit(f"ERROR: diharapkan 2 kemunculan 'Artinya:' di Tapak Suci, dapat {len(parts) - 1}.")
    tapak_suci = (
        parts[0] + arabic[0] + "\n\n" + arabic[1] + "\n\nArtinya:"
        + parts[1] + arabic[2] + "\n\n" + arabic[3] + "\n\nArtinya:" + parts[2]
    )
    arabic_left = [b for b in tapak_suci.split("\n\n") if has_arabic(b)]
    print(f"tapak suci: {len(arabic_left)} blok Arab setelah penyisipan (diharapkan 4: 2 pembuka + 2 penutup)")
    if len(arabic_left) != 4:
        sys.exit("ERROR: penyisipan teks Arab doa tidak sesuai harapan.")

    tampilan_body = "TAMPILAN GERAK DAN JURUS DASAR\n\n" + "\n\n".join(
        heading + "\n" + "\n".join(captions) for heading, captions in CAPTIONS
    )

    materials = [
        ("pamukat-2026-kata-pengantar", "Kata Pengantar — PAMUKAT Edisi 2026", kata_pengantar, ALL_LEVELS),
        ("pamukat-2026-ikrar-dan-motto", "Ikrar Siswa/Anggota Tapak Suci Putera Muhammadiyah dan Motto", ikrar, ALL_LEVELS),
        ("pamukat-2026-keislaman-rasulullah", "Keislaman: Rasulullah", rasulullah, ALL_LEVELS),
        ("pamukat-2026-keislaman-hukum-dan-ketetapan-islam", "Keislaman: Hukum dan Ketetapan Islam", hukum, ALL_LEVELS),
        ("pamukat-2026-keorganisasian-muhammadiyah", "Keorganisasian: Organisasi Muhammadiyah", muhammadiyah, ALL_LEVELS),
        ("pamukat-2026-keorganisasian-tapak-suci", "Keorganisasian: Organisasi Tapak Suci", tapak_suci, ALL_LEVELS),
        ("pamukat-2026-lambang-dan-tingkatan-sabuk", "Lambang dan Tingkatan Sabuk Tapak Suci", lambang + "\n\n" + sabuk, ALL_LEVELS),
        ("pamukat-2026-jurus-dasar", "Jurus Dasar Tapak Suci", jurus_dasar, ALL_LEVELS),
        ("pamukat-2026-dasar-satu", "Jurus-Jurus Siswa Dasar Satu", dasar_satu, ["siswa_1"]),
        ("pamukat-2026-dasar-dua", "Jurus-Jurus Siswa Dasar Dua", dasar_dua, ["siswa_2"]),
        ("pamukat-2026-dasar-tiga", "Jurus-Jurus Siswa Dasar Tiga", dasar_tiga, ["siswa_3"]),
        ("pamukat-2026-dasar-empat", "Jurus-Jurus Siswa Dasar Empat", dasar_empat, ["siswa_4"]),
        ("pamukat-2026-tampilan-gerak", "Tampilan Gerak dan Jurus Dasar", tampilan_body, ALL_LEVELS),
        ("pamukat-2026-penutup", "Penutup — PAMUKAT Edisi 2026", penutup, ALL_LEVELS),
    ]

    # --- tulis gambar ---
    IMG_DIR.mkdir(parents=True, exist_ok=True)
    for old in IMG_DIR.glob("*.jpg"):
        old.unlink()
    attachments = []
    for i, ((orig_name, data), caption) in enumerate(zip(photos, FLAT_CAPTIONS), start=1):
        fname = f"{i:02d}-{slugify(caption)}.jpg"
        (IMG_DIR / fname).write_bytes(data)
        attachments.append({
            "file": fname,
            "label": caption,
            "sort_order": i,
            "source_media": orig_name,
            "sha256": sha256(data),
        })

    data = {
        "source": {
            "title": "PAMUKAT TAPAK SUCI — Panduan Materi Ujian Tingkat, Materi Siswa Dasar Satu – Dasar Empat, Edisi Kedua – 2026",
            "docx": {"file": args.docx.name, "sha256": docx_sha},
            "pdf": {"file": args.pdf.name, "sha256": pdf_sha},
            "extraction": "scripts/pamukat/extract_pamukat.py (teks dari PDF via pdftotext -layout; foto + teks Arab dari .docx)",
        },
        "category": {
            "name": "PAMUKAT 2026",
            "slug": "pamukat-2026",
            "description": "Panduan Materi Ujian Tingkat Tapak Suci, Materi Siswa Dasar Satu – Dasar Empat, Edisi Kedua – 2026. Seluruh materi berstatus DRAFT dan menunggu review pemilik sebelum diterbitkan.",
        },
        "notes": NOTES,
        "materials": [
            {
                "slug": slug,
                "title": title,
                "body": body,
                "target_levels": targets,
                "is_required": False,
                "status": "draft",
                "attachments": attachments if slug == "pamukat-2026-tampilan-gerak" else [],
            }
            for slug, title, body, targets in materials
        ],
    }

    empty = [m["slug"] for m in data["materials"] if not m["body"].strip()]
    if empty:
        sys.exit(f"ERROR: materi dengan body kosong: {empty}")
    for m in data["materials"]:
        print(f"  {m['slug']}: {len(m['body'])} karakter, target={','.join(m['target_levels'])}, lampiran={len(m['attachments'])}")

    OUT_JSON.parent.mkdir(parents=True, exist_ok=True)
    OUT_JSON.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"ditulis: {OUT_JSON} ({len(data['materials'])} materi, {len(attachments)} lampiran)")
    print(f"ditulis: {IMG_DIR}/ (40 foto)")


if __name__ == "__main__":
    main()
