<?php

/**
 * Worker CLI untuk UktQuotaConcurrencyTest.
 *
 * Dijalankan sebagai proses terpisah dengan env DB_* menunjuk ke database
 * test MySQL (pimpda145_test). Mendaftarkan satu anggota ke event UKT dan
 * mencetak kode status: "201" bila berhasil, "409" bila kuota penuh /
 * duplikat. Status lain (kesalahan tak terduga) keluar non-nol ke STDERR.
 * Dipanggil: php tests/Support/register_ukt.php <event_id> <nbdts>
 */

declare(strict_types=1);

use App\Models\Account;
use App\Models\UktEvent;
use App\Services\UktService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$eventId = (int) ($argv[1] ?? 0);
$nbdts = (string) ($argv[2] ?? '');

try {
    $event = UktEvent::query()->findOrFail($eventId);
    $account = Account::query()->where('nbdts', $nbdts)->firstOrFail();

    app(UktService::class)->register($account, $event);

    echo "201".PHP_EOL;
} catch (HttpExceptionInterface|HttpResponseException $e) {
    $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : $e->getResponse()->getStatusCode();
    echo (string) $status.PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e).': '.$e->getMessage().PHP_EOL);
    exit(1);
}
