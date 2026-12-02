<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
