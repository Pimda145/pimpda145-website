<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Konfigurasi per event UKT 1:1 (MIGRATION-PLAN 4.1b).
 * Semua kolom nullable tanpa nilai default yang mengikat (U-006 s.d.
 * U-008, U-010). Bobot/ambang hanya berlaku bila diisi Admin setelah
 * keputusan pemilik proyek.
 */
class UktConfiguration extends Model
{
    protected $table = 'ukt_configurations';

    protected $fillable = [
        'ukt_event_id',
        'theory_weight',
        'practical_weight',
        'passing_threshold',
        'remedial_policy',
        'max_attempts',
        'theory_duration_minutes',
        'theory_question_count',
        'question_order',
        'rubric_config',
        'waitlist_enabled',
    ];

    protected function casts(): array
    {
        return [
            'theory_weight' => 'decimal:2',
            'practical_weight' => 'decimal:2',
            'passing_threshold' => 'decimal:2',
            'waitlist_enabled' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(UktEvent::class, 'ukt_event_id');
    }

    /** Bobot lengkap (teori + praktik) tersedia untuk skor final. */
    public function hasCompleteWeights(): bool
    {
        return $this->theory_weight !== null && $this->practical_weight !== null;
    }
}
