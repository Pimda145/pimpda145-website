<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Uji race kuota pendaftaran UKT terhadap MySQL sungguhan.
 *
 * Tiga worker paralel mendaftarkan tiga anggota berbeda ke satu event
 * UKT Pimda berkuota 1. Pendaftaran memakai transaksi + lockForUpdate
 * pada baris event, sehingga tepat satu worker berhasil (201) dan dua
 * lainnya ditolak kuota penuh (409) — tanpa overbooking.
 *
 * Membutuhkan database test MySQL (pimpda145_test) dan password di
 * variabel lingkungan PIMPDA145_TEST_DB_PASSWORD. Dijalankan dengan:
 *
 *   PIMPDA145_MYSQL_TEST=1 \
 *   PIMPDA145_TEST_DB_PASSWORD=<redacted> \
 *   php artisan test --group=mysql
 *
 * Tanpa variabel tersebut test ini di-skip (bukan dianggap lulus).
 */
#[Group('mysql')]
class UktQuotaConcurrencyTest extends TestCase
{
    public function test_concurrent_registrations_respect_quota_of_one(): void
    {
        if ((string) getenv('PIMPDA145_MYSQL_TEST') !== '1') {
            $this->markTestSkipped('Uji MySQL dilewati: PIMPDA145_MYSQL_TEST bukan 1.');
        }

        $dbPassword = getenv('PIMPDA145_TEST_DB_PASSWORD');
        if ($dbPassword === false || $dbPassword === '') {
            $this->markTestSkipped('Uji MySQL dilewati: PIMPDA145_TEST_DB_PASSWORD tidak diset.');
        }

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

        // Siapkan event kuota 1 + 3 anggota.
        $setup = Process::env($env)
            ->path(base_path())
            ->run('php tests/Support/setup_ukt_quota.php');
        $this->assertTrue($setup->successful(), $setup->errorOutput());
        $setupData = json_decode(trim($setup->output()), true, 512, JSON_THROW_ON_ERROR);

        // Tiga worker paralel mendaftar bersamaan.
        $processes = [];
        foreach ($setupData['nbdts'] as $nbdts) {
            $processes[] = Process::env($env)
                ->path(base_path())
                ->start(['php', 'tests/Support/register_ukt.php', (string) $setupData['event_id'], $nbdts]);
        }

        $results = [];
        foreach ($processes as $process) {
            $result = $process->wait();
            $this->assertTrue($result->successful(), $result->errorOutput());
            $results[] = trim($result->output());
        }

        sort($results);
        $this->assertSame(['201', '409', '409'], $results);

        // Tepat satu pendaftaran tersimpan di database.
        $count = DB::connection('mysql')
            ->table('ukt_registrations')
            ->where('ukt_event_id', $setupData['event_id'])
            ->count();
        $this->assertSame(1, $count);
    }
}
