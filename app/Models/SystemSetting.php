<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan sistem key/value dengan allowlist ketat. Secret TIDAK disimpan
 * di sini — secret hanya via environment.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §6.4
 */
class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'value_type',
        'is_secret',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    /**
     * Ambil nilai pengaturan yang sudah ditafsirkan sesuai `value_type`.
     * Mengembalikan $default bila kunci tidak ada. Nilai yang belum
     * diputuskan (mis. ambang penguncian akun, N-006) disimpan kosong
     * dan TIDAK diberi nilai default yang mengikat.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('setting_key', $key)->first();

        if ($setting === null || $setting->setting_value === null || $setting->setting_value === '') {
            return $default;
        }

        return match ($setting->value_type) {
            'integer' => (int) $setting->setting_value,
            'decimal' => (float) $setting->setting_value,
            'boolean' => filter_var($setting->setting_value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($setting->setting_value, true),
            default => $setting->setting_value,
        };
    }
}
