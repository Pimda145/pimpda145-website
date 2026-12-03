<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemSetting;

/**
 * Pengaturan organisasi (REQ-OPS-01). Allowlist ketat — hanya kunci di
 * bawah ini yang boleh dibaca/ditulis lewat Admin. Nilai secret
 * (rekening, nomor e-wallet) TIDAK PERNAH dikembalikan lewat API/web;
 * yang ditampilkan hanya status "tersimpan / belum diisi". Secret
 * produksi (API key, kredensial) tetap hanya via environment.
 *
 * Nilai yang belum diputuskan pemilik proyek (U-009 biaya/rekening,
 * U-011 pejabat) disimpan KOSONG — tanpa nilai default yang mengikat.
 */
class SettingsService
{
    /**
     * Allowlist: kunci => [grup, label, tipe, secret].
     */
    public const ALLOWLIST = [
        // Identitas organisasi (D-001 — nama sudah diketahui; sisanya placeholder).
        'org.name' => ['group' => 'organisasi', 'label' => 'Nama organisasi', 'type' => 'string', 'secret' => false],
        'org.address' => ['group' => 'organisasi', 'label' => 'Alamat organisasi', 'type' => 'string', 'secret' => false],
        'org.phone' => ['group' => 'organisasi', 'label' => 'Telepon organisasi', 'type' => 'string', 'secret' => false],
        'org.email' => ['group' => 'organisasi', 'label' => 'Email organisasi', 'type' => 'string', 'secret' => false],
        'org.description' => ['group' => 'organisasi', 'label' => 'Deskripsi singkat', 'type' => 'string', 'secret' => false],
        // Data pembayaran manual (U-009 — belum diputuskan; kosong sampai diisi Admin).
        'payment.bank_name' => ['group' => 'pembayaran', 'label' => 'Nama bank', 'type' => 'string', 'secret' => false],
        'payment.account_name' => ['group' => 'pembayaran', 'label' => 'Nama pemilik rekening', 'type' => 'string', 'secret' => false],
        'payment.account_number' => ['group' => 'pembayaran', 'label' => 'Nomor rekening', 'type' => 'string', 'secret' => true],
        'payment.ewallet_provider' => ['group' => 'pembayaran', 'label' => 'Penyedia e-wallet', 'type' => 'string', 'secret' => false],
        'payment.ewallet_number' => ['group' => 'pembayaran', 'label' => 'Nomor e-wallet', 'type' => 'string', 'secret' => true],
        'payment.instructions' => ['group' => 'pembayaran', 'label' => 'Instruksi pembayaran untuk anggota', 'type' => 'string', 'secret' => false],
        // Pengaturan teknis yang sudah ada (Tahap 04) — boleh diubah Admin.
        'pagination.per_page' => ['group' => 'teknis', 'label' => 'Baris per halaman', 'type' => 'integer', 'secret' => false],
        'auth.password_min_length' => ['group' => 'teknis', 'label' => 'Panjang minimum password', 'type' => 'integer', 'secret' => false],
        'auth.reset_token_expiry_minutes' => ['group' => 'teknis', 'label' => 'Masa berlaku token reset (menit)', 'type' => 'integer', 'secret' => false],
        'auth.account_lockout_max_attempts' => ['group' => 'teknis', 'label' => 'Batas gagal login sebelum kunci (N-006, kosong = tidak aktif)', 'type' => 'integer', 'secret' => false],
        'auth.account_lockout_duration_minutes' => ['group' => 'teknis', 'label' => 'Durasi kunci akun (menit, N-006)', 'type' => 'integer', 'secret' => false],
    ];

    /** Daftar pengaturan per grup — nilai secret selalu dimask. */
    public function list(): array
    {
        $grouped = [];

        foreach (self::ALLOWLIST as $key => $meta) {
            $setting = SystemSetting::query()->where('setting_key', $key)->first();
            $value = $setting?->setting_value;

            $grouped[$meta['group']][] = [
                'key' => $key,
                'label' => $meta['label'],
                'type' => $meta['type'],
                'secret' => $meta['secret'],
                // Secret: hanya status tersimpan — nilainya tidak keluar.
                'value' => $meta['secret'] ? null : $value,
                'has_value' => $value !== null && $value !== '',
            ];
        }

        return $grouped;
    }

    /**
     * Tulis pengaturan dari input Admin. Kunci di luar allowlist ditolak.
     * Nilai kosong menghapus nilai tersimpan (kembali ke placeholder).
     * Mengembalikan daftar kunci yang berubah (tanpa nilai — agar aman
     * dicatat di audit log).
     *
     * @param  array<string, mixed>  $input
     * @return array<int, string>
     */
    public function update(array $input): array
    {
        $changed = [];

        foreach ($input as $key => $rawValue) {
            if (! isset(self::ALLOWLIST[$key])) {
                abort(422, "Pengaturan '{$key}' tidak dikenal.");
            }

            $meta = self::ALLOWLIST[$key];
            $value = $rawValue === null ? null : trim((string) $rawValue);
            $value = $value === '' ? null : $value;

            if ($value !== null && $meta['type'] === 'integer' && ! ctype_digit($value)) {
                abort(422, "Pengaturan '{$key}' harus berupa bilangan bulat.");
            }

            $setting = SystemSetting::query()->where('setting_key', $key)->first();
            $old = $setting?->setting_value;

            if ($old === $value) {
                continue;
            }

            SystemSetting::query()->updateOrCreate(
                ['setting_key' => $key],
                [
                    'setting_value' => $value,
                    'value_type' => $meta['type'],
                    'is_secret' => $meta['secret'],
                ],
            );

            $changed[] = $key;
        }

        return $changed;
    }
}
