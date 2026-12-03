<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/**
 * Gagal membuat/memutar versi scan foto bukti.
 *
 * Penyebab umum: ekstensi GD PHP tidak aktif di server, atau foto
 * tidak dapat didekode (file rusak). Ini BUKAN error 500: pemanggil
 * (AchievementService) mengubahnya menjadi pesan validasi berbahasa
 * Indonesia, dan file asli + draft prestasi tetap tersimpan supaya
 * pengguna dapat mencoba lagi setelah GD diaktifkan.
 */
class ScanException extends Exception
{
    public const GD_UNAVAILABLE_MESSAGE = 'Foto bukti tidak dapat diproses menjadi versi scan. Pastikan ekstensi GD PHP aktif di server, lalu coba lagi.';

    public const UNDECODABLE_MESSAGE = 'Foto bukti tidak dapat diproses menjadi versi scan. Coba unggah ulang foto dengan format JPG, PNG, atau WebP yang valid.';

    public static function gdUnavailable(): self
    {
        return new self(self::GD_UNAVAILABLE_MESSAGE);
    }

    public static function undecodable(): self
    {
        return new self(self::UNDECODABLE_MESSAGE);
    }
}
