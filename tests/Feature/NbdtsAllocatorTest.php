<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\NbdtsAllocation;
use App\Models\NbdtsCounter;
use App\Services\AccountService;
use App\Services\NbdtsAllocator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji alokator NBDTS (ERD.md §5, MIGRATION-PLAN.md §3.1).
 * Berjalan di SQLite :memory: (phpunit.xml) — kunci baris FOR UPDATE
 * diabaikan SQLite, tetapi unique constraint + transaksi tetap diuji di
 * sini; uji konkurensi sebenarnya di MySQL ada di
 * NbdtsConcurrencyTest (grup mysql).
 */
class NbdtsAllocatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_allocate_assigns_sequential_nbdts(): void
    {
        $allocator = app(NbdtsAllocator::class);

        $first = $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Pertama']);
        $second = $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Kedua']);

        $this->assertSame('1.145', $first->nbdts);
        $this->assertSame('2.145', $second->nbdts);
        $this->assertSame(Account::STATUS_PENDING_ACTIVATION, $first->account_status);
        $this->assertTrue($first->must_change_password);
        $this->assertSame('Siswa Pertama', $first->member->full_name);
        $this->assertSame('siswa_1', $first->member->level->code);

        $allocation = NbdtsAllocation::query()->where('nbdts', '1.145')->firstOrFail();
        $this->assertSame(NbdtsAllocation::STATUS_ALLOCATED, $allocation->status);
        $this->assertSame($first->id, (int) $allocation->account_id);

        $this->assertSame(3, $allocator->nextNumber());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'nbdts.allocate',
            'entity_type' => 'accounts',
            'entity_id' => $first->id,
        ]);
    }

    public function test_duplicate_nbdts_is_rejected_by_unique_constraint(): void
    {
        $allocator = app(NbdtsAllocator::class);
        $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Pertama']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Account::query()->create([
            'nbdts' => '1.145',
            'password_hash' => 'x',
            'account_status' => Account::STATUS_ACTIVE,
        ]);
    }

    public function test_suspended_account_nbdts_is_never_reused(): void
    {
        $allocator = app(NbdtsAllocator::class);
        $accounts = app(AccountService::class);

        $first = $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Pertama']);
        $second = $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Kedua']);

        $admin = $allocator->allocate('admin', 'Rahasia123', ['full_name' => 'Admin Uji']);
        $accounts->changeStatus($admin, Account::STATUS_ACTIVE, $admin, 'Aktivasi admin uji.');
        // Transisi yang diizinkan: pending_activation → active → suspended.
        $accounts->changeStatus($second, Account::STATUS_ACTIVE, $admin, 'Aktivasi untuk uji.');
        $accounts->changeStatus($second, Account::STATUS_SUSPENDED, $admin, 'Ditangguhkan untuk uji.');

        $third = $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Ketiga']);

        $this->assertSame('4.145', $third->nbdts); // 3.145 dipakai akun Admin di atas.
        $this->assertSame('2.145', $second->fresh()->nbdts);
        $this->assertDatabaseHas('accounts', ['nbdts' => '2.145', 'account_status' => Account::STATUS_SUSPENDED]);
    }

    public function test_failed_allocation_rolls_back_everything(): void
    {
        $allocator = app(NbdtsAllocator::class);

        try {
            $allocator->allocate('level_tidak_ada', 'Rahasia123', ['full_name' => 'Gagal']);
            $this->fail('Alokasi dengan level tidak dikenal seharusnya gagal.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            // Diharapkan.
        }

        $this->assertSame(0, Account::query()->count());
        $this->assertSame(0, NbdtsAllocation::query()->count());
        $this->assertSame(1, $allocator->nextNumber());
    }

    public function test_counter_rollback_on_unique_violation_leaves_no_partial_account(): void
    {
        $allocator = app(NbdtsAllocator::class);
        $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Pertama']);

        // Rusak counter secara sengaja: nomor berikutnya menunjuk ke nomor
        // yang sudah terpakai — alokasi harus gagal total (rollback).
        NbdtsCounter::query()->where('id', 1)->update(['next_number' => 1]);

        try {
            $allocator->allocate('siswa_1', 'Rahasia123', ['full_name' => 'Siswa Kedua']);
            $this->fail('Alokasi dengan nomor duplikat seharusnya gagal.');
        } catch (\Illuminate\Database\QueryException) {
            // Diharapkan — unique constraint menjadi pengaman kedua.
        }

        $this->assertSame(1, Account::query()->count());
        $this->assertSame(1, NbdtsAllocation::query()->count());
        $this->assertSame(1, (int) NbdtsCounter::query()->find(1)->next_number);
        $this->assertSame(0, DB::table('members')->where('full_name', 'Siswa Kedua')->count());
    }
}
