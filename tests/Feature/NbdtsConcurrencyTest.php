<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Uji konkuren NBDTS terhadap MySQL sungguhan (SELECT ... FOR UPDATE).
 *
 * Membutuhkan database test MySQL (pimpda145_test) dan password di
 * variabel lingkungan PIMPDA145_TEST_DB_PASSWORD. Dijalankan dengan:
 *
 *   PIMPDA145_MYSQL_TEST=1 \
 *   PIMPDA145_TEST_DB_PASSWORD='<password user pimpda145>' \
 *   php artisan test --group=mysql
 *
 * Tanpa variabel tersebut test ini di-skip (bukan dianggap lulus).
 */
#[Group('mysql')]
class NbdtsConcurrencyTest extends TestCase
{
    public function test_concurrent_allocations_produce_unique_sequential_nbdts(): void
    {
        if ((string) getenv('PIMPDA145_MYSQL_TEST') !== '1') {
            $this->markTestSkipped('Uji MySQL dilewati: PIMPDA145_MYSQL_TEST bukan 1.');
        }

        $dbPassword = getenv('PIMPDA145_TEST_DB_PASSWORD');
        if ($dbPassword === false || $dbPassword === '') {
            $this->markTestSkipped('Uji MySQL dilewati: PIMPDA145_TEST_DB_PASSWORD tidak diset.');
        }

        // phpunit.xml memaksa DB sqlite :memory: untuk proses test ini;
        // arahkan koneksi 'mysql' proses test ke database test MySQL.
        config([
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => '3306',
            'database.connections.mysql.database' => 'pimpda145_test',
            'database.connections.mysql.username' => 'pimpda145',
            'database.connections.mysql.password' => $dbPassword,
        ]);
        DB::purge('mysql');

        $env = [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'pimpda145_test',
            'DB_USERNAME' => 'pimpda145',
            'DB_PASSWORD' => $dbPassword,
            'APP_ENV' => 'local',
        ];

        // Segarkan database test MySQL dan isi data referensi.
        $fresh = Process::env($env)
            ->path(base_path())
            ->run('php artisan migrate:fresh --seed --force');
        $this->assertTrue($fresh->successful(), $fresh->output().$fresh->errorOutput());

        // Jalankan 10 worker paralel; tiap worker mengalokasikan 1 NBDTS.
        $processes = [];
        for ($i = 1; $i <= 10; $i++) {
            $processes[] = Process::env($env)
                ->path(base_path())
                ->start(['php', 'tests/Support/allocate_nbdts.php', (string) $i]);
        }

        $results = [];
        foreach ($processes as $process) {
            $result = $process->wait();
            $this->assertTrue($result->successful(), $result->errorOutput());
            $results[] = trim($result->output());
        }

        // NBDTS yang dikembalikan harus 1.145 s.d. 10.145, tanpa duplikat.
        // Urutkan natural: sort() string biasa menaruh '10.145' sebelum
        // '2.145'.
        sort($results, SORT_NATURAL);
        $expected = [];
        for ($i = 1; $i <= 10; $i++) {
            $expected[] = "{$i}.145";
        }
        $this->assertSame($expected, $results);

        $stored = DB::connection('mysql')
            ->table('accounts')
            ->orderByRaw('CAST(SUBSTRING_INDEX(nbdts, ".", 1) AS UNSIGNED)')
            ->pluck('nbdts')
            ->all();
        $this->assertSame($expected, $stored);
    }
}
