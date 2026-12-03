<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FileAsset;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\MaterialCategory;
use Database\Seeders\PamukatMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji PamukatMaterialSeeder: 14 materi PAMUKAT 2026 berstatus draft
 * dengan target_levels per tingkatan, 40 foto Tampilan Gerak sebagai
 * lampiran privat dalam urutan dokumen, dan idempotensi (dijalankan
 * dua kali tanpa duplikasi dan tanpa menimpa edit pemilik).
 */
class PamukatMaterialSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
    }

    private function seedPamukat(): void
    {
        $this->seed(PamukatMaterialSeeder::class);
    }

    public function test_creates_category_and_fourteen_draft_materials(): void
    {
        $this->seedPamukat();

        $category = MaterialCategory::query()->where('slug', 'pamukat-2026')->firstOrFail();
        $this->assertSame('PAMUKAT 2026', $category->name);

        $materials = Material::query()->where('category_id', $category->id)->get();
        $this->assertCount(14, $materials);
        $this->assertSame(14, $materials->where('status', 'draft')->count());
        $this->assertSame(0, $materials->where('status', 'published')->count());
        $this->assertSame(0, $materials->where('is_required', true)->count());
        $this->assertSame(14, Material::query()->where('slug', 'like', 'pamukat-2026-%')->count());
    }

    public function test_target_levels_match_owner_split(): void
    {
        $this->seedPamukat();

        $all = ['siswa_1', 'siswa_2', 'siswa_3', 'siswa_4'];
        $expected = [
            'pamukat-2026-kata-pengantar' => $all,
            'pamukat-2026-ikrar-dan-motto' => $all,
            'pamukat-2026-keislaman-rasulullah' => $all,
            'pamukat-2026-keislaman-hukum-dan-ketetapan-islam' => $all,
            'pamukat-2026-keorganisasian-muhammadiyah' => $all,
            'pamukat-2026-keorganisasian-tapak-suci' => $all,
            'pamukat-2026-lambang-dan-tingkatan-sabuk' => $all,
            'pamukat-2026-jurus-dasar' => $all,
            'pamukat-2026-dasar-satu' => ['siswa_1'],
            'pamukat-2026-dasar-dua' => ['siswa_2'],
            'pamukat-2026-dasar-tiga' => ['siswa_3'],
            'pamukat-2026-dasar-empat' => ['siswa_4'],
            'pamukat-2026-tampilan-gerak' => $all,
            'pamukat-2026-penutup' => $all,
        ];

        foreach ($expected as $slug => $levels) {
            $material = Material::query()->where('slug', $slug)->firstOrFail();
            $this->assertSame($levels, $material->target_levels, "target_levels {$slug}");
            $this->assertNotEmpty($material->body, "body {$slug}");
        }
    }

    public function test_bodies_contain_source_content_verbatim(): void
    {
        $this->seedPamukat();

        $this->assertStringContainsString(
            'Setia menjalankan ibadah dengan ikhlas karena allah.',
            Material::query()->where('slug', 'pamukat-2026-ikrar-dan-motto')->firstOrFail()->body,
        );
        $this->assertStringContainsString(
            'Dengan Iman Dan Akhlak Saya Menjadi Kuat',
            Material::query()->where('slug', 'pamukat-2026-ikrar-dan-motto')->firstOrFail()->body,
        );
        $this->assertStringContainsString(
            'Karya Tulis Ilmiah',
            Material::query()->where('slug', 'pamukat-2026-dasar-empat')->firstOrFail()->body,
        );
        $this->assertStringContainsString(
            'Membahas Tentang Keilmuan Tapak Suci.',
            Material::query()->where('slug', 'pamukat-2026-dasar-empat')->firstOrFail()->body,
        );
        $this->assertStringContainsString(
            'Bentuk Bulat : Bertekad Bulat',
            Material::query()->where('slug', 'pamukat-2026-lambang-dan-tingkatan-sabuk')->firstOrFail()->body,
        );
        $this->assertStringContainsString(
            'Siswa Dasar (Kuning polos)',
            Material::query()->where('slug', 'pamukat-2026-lambang-dan-tingkatan-sabuk')->firstOrFail()->body,
        );
    }

    public function test_tampilan_gerak_has_forty_private_image_attachments_in_order(): void
    {
        $this->seedPamukat();

        $material = Material::query()->where('slug', 'pamukat-2026-tampilan-gerak')->firstOrFail();
        $attachments = MaterialAttachment::query()
            ->where('material_id', $material->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(40, $attachments);
        $this->assertSame('Hormat Perguruan', $attachments[0]->label);
        $this->assertSame('Sikap Pasang Slewah', $attachments[39]->label);
        $this->assertSame(range(1, 40), $attachments->pluck('sort_order')->all());

        $assets = FileAsset::query()->whereIn('id', $attachments->pluck('file_asset_id'))->get();
        $this->assertCount(40, $assets);
        $this->assertSame(0, $assets->where('visibility', 'public')->count());
        $this->assertSame(40, $assets->where('visibility', 'private')->count());
        $this->assertSame(40, $assets->where('mime_type', 'image/jpeg')->count());

        foreach ($assets as $asset) {
            $this->assertStringStartsWith('pamukat-2026/tampilan-gerak/', $asset->storage_key);
            $this->assertTrue(Storage::disk('private')->exists($asset->storage_key), $asset->storage_key);
            $this->assertSame(
                hash('sha256', (string) Storage::disk('private')->get($asset->storage_key)),
                $asset->checksum,
            );
        }
    }

    public function test_seeder_is_idempotent_and_preserves_owner_edits(): void
    {
        $this->seedPamukat();
        $this->seedPamukat();

        $this->assertSame(14, Material::query()->where('slug', 'like', 'pamukat-2026-%')->count());
        $this->assertSame(1, MaterialCategory::query()->where('slug', 'pamukat-2026')->count());
        $this->assertSame(40, MaterialAttachment::query()->count());
        $this->assertSame(40, FileAsset::query()->where('storage_key', 'like', 'pamukat-2026/%')->count());

        // Edit pemilik pada body tidak ditimpa saat seeder dijalankan ulang.
        $material = Material::query()->where('slug', 'pamukat-2026-penutup')->firstOrFail();
        $material->update(['body' => 'Isi hasil review pemilik.']);

        $this->seed(PamukatMaterialSeeder::class);

        $this->assertSame(
            'Isi hasil review pemilik.',
            Material::query()->where('slug', 'pamukat-2026-penutup')->firstOrFail()->body,
        );
        $this->assertSame(14, Material::query()->where('slug', 'like', 'pamukat-2026-%')->count());
        $this->assertSame(40, MaterialAttachment::query()->count());
    }
}
