<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\FileAsset;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\MaterialCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Materi PAMUKAT Edisi 2026 (Panduan Materi Ujian Tingkat Tapak Suci,
 * Siswa Dasar Satu – Dasar Empat).
 *
 * Sumber data: `database/seeders/data/pamukat-2026.json` beserta foto di
 * `database/seeders/data/pamukat-2026/images/`, hasil ekstraksi dari
 * `PAMUKAT_-_Edisi_2026.pdf` (teks) dan `.docx` (foto + teks Arab doa)
 * memakai `scripts/pamukat/extract_pamukat.py`. Isi disalin apa adanya;
 * catatan bagian yang garbled ada di field `notes` pada JSON tersebut.
 * Setiap foto tersedia juga sebagai `<nama>.jpg.b64` (base64 dari JPEG
 * yang sama) karena pengiriman snapshot ke GitHub hanya menerima file
 * UTF-8; seeder memakai JPEG bila ada, dan base64 bila tidak — bytes
 * hasil decode diverifikasi dengan checksum sha256 yang sama.
 *
 * Dijalankan SECARA EKSPLISIT, bukan lewat DatabaseSeeder (pola yang
 * sudah ditetapkan: DatabaseSeeder hanya men-seed data master; materi
 * adalah konten yang direview pemilik sebelum diterbitkan):
 *
 *   php artisan db:seed --class=PamukatMaterialSeeder
 *
 * Semua materi berstatus `draft`, `is_required=false`, dan memakai
 * kategori `pamukat-2026`. Foto Tampilan Gerak disimpan di disk privat
 * (`storage/app/private/pamukat-2026/...`) dengan kunci deterministik,
 * bukan URL publik — unduhannya mengikuti aturan akses FileService
 * yang sudah ada (hanya setelah materi diterbitkan dan sesuai
 * target_levels).
 *
 * Idempotent dan aman diulang: material/kategori/lampiran dicari dulu
 * berdasarkan slug/kunci unik; bila sudah ada, TIDAK ditimpa (edit
 * pemilik dipertahankan) dan file yang sudah ada tidak ditulis ulang.
 * Bila materi pernah dihapus (soft delete), seeder memulihkannya.
 */
class PamukatMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/pamukat-2026.json');
        $imagesDir = database_path('seeders/data/pamukat-2026/images');

        if (! is_file($jsonPath)) {
            throw new RuntimeException("Data PAMUKAT tidak ditemukan: {$jsonPath}");
        }

        $data = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        if (! is_dir($imagesDir)) {
            throw new RuntimeException("Folder foto PAMUKAT tidak ditemukan: {$imagesDir}");
        }

        DB::transaction(function () use ($data, $imagesDir): void {
            $category = MaterialCategory::query()->firstOrCreate(
                ['slug' => $data['category']['slug']],
                [
                    'name' => $data['category']['name'],
                    'description' => $data['category']['description'],
                ],
            );

            foreach ($data['materials'] as $item) {
                $material = Material::query()->withTrashed()->firstOrCreate(
                    ['slug' => $item['slug']],
                    [
                        'category_id' => $category->id,
                        'title' => $item['title'],
                        'body' => $item['body'],
                        'target_levels' => $item['target_levels'],
                        'is_required' => $item['is_required'],
                        'status' => $item['status'],
                    ],
                );

                if ($material->trashed()) {
                    $material->restore();
                }

                foreach ($item['attachments'] as $attachment) {
                    $this->attachImage($material, $attachment, $imagesDir);
                }
            }
        });

        $this->command?->info('PamukatMaterialSeeder: '.count($data['materials']).' materi PAMUKAT 2026 (draft).');
    }

    /** Simpan satu foto sebagai FileAsset privat + MaterialAttachment. */
    private function attachImage(Material $material, array $attachment, string $imagesDir): void
    {
        $contents = $this->readImageBytes($imagesDir.'/'.$attachment['file']);
        $checksum = hash('sha256', $contents);

        if ($checksum !== $attachment['sha256']) {
            throw new RuntimeException("Checksum foto tidak cocok (JSON vs file): {$attachment['file']}");
        }

        $storageKey = 'pamukat-2026/tampilan-gerak/'.$attachment['file'];

        if (Storage::disk('private')->missing($storageKey)) {
            Storage::disk('private')->put($storageKey, $contents);
        }

        $asset = FileAsset::query()->firstOrCreate(
            ['storage_key' => $storageKey],
            [
                'original_name' => $attachment['file'],
                'mime_type' => 'image/jpeg',
                'size_bytes' => strlen($contents),
                'checksum' => $checksum,
                'visibility' => FileAsset::VISIBILITY_PRIVATE,
                'uploaded_by' => null,
            ],
        );

        MaterialAttachment::query()->firstOrCreate(
            [
                'material_id' => $material->id,
                'sort_order' => $attachment['sort_order'],
            ],
            [
                'file_asset_id' => $asset->id,
                'label' => $attachment['label'],
            ],
        );
    }

    /**
     * Baca bytes foto: utamakan file JPEG asli; bila tidak ada (mis. hasil
     * clone dari GitHub, yang pengiriman snapshot-nya hanya menerima file
     * UTF-8), pakai salinan base64 `<nama>.jpg.b64` di folder yang sama.
     * Bytes hasil decode diverifikasi dengan checksum sha256 dari JSON,
     * sama seperti file asli — jadi hasil akhirnya identik.
     */
    private function readImageBytes(string $sourcePath): string
    {
        if (is_file($sourcePath)) {
            return (string) file_get_contents($sourcePath);
        }

        $encodedPath = $sourcePath.'.b64';

        if (! is_file($encodedPath)) {
            throw new RuntimeException("Foto PAMUKAT tidak ditemukan: {$sourcePath} (atau {$encodedPath})");
        }

        $decoded = base64_decode((string) file_get_contents($encodedPath), true);

        if ($decoded === false) {
            throw new RuntimeException("Salinan base64 foto rusak: {$encodedPath}");
        }

        return $decoded;
    }
}
