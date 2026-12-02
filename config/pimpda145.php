<?php

declare(strict_types=1);

/*
 * Konfigurasi teknis PIMPDA 145 (bukan kebijakan organisasi).
 * Semua angka/kebijakan yang belum diputuskan pemilik proyek (U-006 s.d.
 * U-010, N-006, N-008) TIDAK diberi nilai yang mengikat di sini — nilainya
 * kosong/null sampai diputuskan dan diisi lewat system_settings.
 */

return [
    // Suffix NBDTS (D-002): nomor urut + `.145`.
    'nbdts_suffix' => '.145',

    // Batas teknis minimum password (bukan kebijakan formal — N-008 masih
    // menunggu keputusan; nilai ini hanya lantai teknis dan dapat diubah).
    'password_min_length' => 8,

    // Rate limit login: 5 percobaan per menit per NBDTS+IP (throttle).
    'login_throttle_attempts' => 5,
    'login_throttle_decay_minutes' => 1,

    // Masa berlaku token reset password, dalam menit (F-03).
    'reset_token_expiry_minutes' => 60,

    // Ambang penguncian akun (N-006) — BELUM DIPUTUSKAN. null = penguncian
    // otomatis berdasarkan jumlah gagal login tidak aktif; yang aktif
    // hanyalah rate limit di atas + penguncian manual oleh Admin.
    'account_lockout_max_attempts' => null,
    'account_lockout_duration_minutes' => null,
];
