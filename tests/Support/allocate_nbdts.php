<?php

/**
 * Worker CLI untuk NbdtsConcurrencyTest.
 *
 * Dijalankan sebagai proses terpisah dengan env DB_* menunjuk ke database
 * test MySQL (pimpda145_test). Mencetak satu NBDTS yang dialokasikan.
 * Dipanggil: php tests/Support/allocate_nbdts.php <nomor>
 */

declare(strict_types=1);

use App\Services\NbdtsAllocator;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$index = $argv[1] ?? '0';

// Kegagalan harus keluar dengan kode non-nol dan pesan ke STDERR agar
// tidak tertukar dengan NBDTS yang berhasil dialokasikan (stdout).
try {
    $account = app(NbdtsAllocator::class)->allocate(
        'siswa_1',
        'Rahasia123',
        ['full_name' => "Uji Konkurensi {$index}"],
    );
} catch (\Throwable $e) {
    fwrite(STDERR, get_class($e).': '.$e->getMessage().PHP_EOL);
    exit(1);
}

echo $account->nbdts.PHP_EOL;
