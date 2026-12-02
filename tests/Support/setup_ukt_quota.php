<?php

/**
 * Setup CLI untuk UktQuotaConcurrencyTest.
 *
 * Dijalankan sebagai proses terpisah dengan env DB_* menunjuk ke database
 * test MySQL (pimpda145_test). Membuat 1 Admin, 1 event UKT Pimda dengan
 * kuota 1 dan jendela pendaftaran terbuka, serta 3 anggota Siswa Satu.
 * Mencetak JSON: {"event_id": N, "nbdts": ["x.145", ...]}.
 * Dipanggil: php tests/Support/setup_ukt_quota.php
 */

declare(strict_types=1);

use App\Models\Account;
use App\Models\UktEvent;
use App\Services\UktService;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $admin = Account::factory()->admin()->create();

    /** @var UktService $ukt */
    $ukt = app(UktService::class);

    $event = $ukt->createEvent($admin, [
        'event_code' => 'UKT-QUOTA-RACE',
        'event_type' => 'Pimda',
        'title' => 'UKT Race Kuota (Fiktif)',
        'description' => 'Event fiktif untuk uji race kuota.',
        'location' => 'Serang',
        'starts_at' => now()->addDay()->toDateTimeString(),
        'ends_at' => now()->addDays(2)->toDateTimeString(),
        'registration_open_at' => now()->subHour()->toDateTimeString(),
        'registration_close_at' => now()->addDay()->toDateTimeString(),
        'fee' => 0,
        'quota' => 1,
        'eligibility_config' => ['min_level_code' => 'siswa_1'],
        'scoring_config' => [],
    ]);
    $ukt->publishEvent($event, $admin);

    $nbdts = [];

    for ($i = 1; $i <= 3; $i++) {
        $member = Account::factory()->level('siswa_1')->create();
        $nbdts[] = $member->nbdts;
    }

    echo json_encode(['event_id' => $event->id, 'nbdts' => $nbdts]).PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e).': '.$e->getMessage().PHP_EOL);
    exit(1);
}
