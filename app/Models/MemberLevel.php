<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Klasifikasi keanggotaan gabungan tingkatan/jabatan (D-004, D-005):
 * 15 klasifikasi. Bukan tabel jabatan organisasi terpisah.
 *
 * Melati Pendekar: jumlah 1–5, tetapi warna/desain resmi menunggu referensi
 * (D-008, U-002) — kolom `melati_color`/`melati_design_ref` Pendekar
 * dibiarkan NULL/placeholder.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.3
 */
class MemberLevel extends Model
{
    protected $table = 'member_levels';

    protected $fillable = [
        'code',
        'name',
        'group_name',
        'ordinal',
        'melati_count',
        'melati_color',
        'melati_design_ref',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'current_level_id');
    }

    /**
     * Label Melati sebagai teks netral (D-006/D-007/D-008, U-002).
     * Siswa: "Melati N (cokelat)"; Kader: "Melati N (merah)" atau
     * "Tanpa Melati"; Pendekar: "Melati N" tanpa warna — warna/desain
     * resmi menunggu referensi, JANGAN dikarang.
     */
    public function melatiLabel(): string
    {
        if ($this->melati_count === null) {
            return 'Tanpa Melati';
        }

        $label = "Melati {$this->melati_count}";

        if ($this->melati_color !== null) {
            $label .= " ({$this->melati_color})";
        } elseif ($this->group_name === 'pendekar') {
            $label .= ' — warna menunggu referensi resmi';
        }

        return $label;
    }
}
