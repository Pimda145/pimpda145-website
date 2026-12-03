@extends('layouts.app')

@section('title', 'Backup — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Backup</h1>
    <p class="muted">Backup database dan file privat lingkungan saat ini. File backup disimpan di storage privat dan hanya dapat diunduh Admin. RPO/RTO produksi menunggu keputusan U-015.</p>

    <div class="card">
        <h2>Buat Backup Baru</h2>
        <form method="POST" action="{{ route('admin.backups.store') }}">
            @csrf
            <div class="field">
                <label for="scope">Scope backup</label>
                <select id="scope" name="scope" required>
                    <option value="database">Database saja</option>
                    <option value="files">File privat saja</option>
                    <option value="full">Penuh (database + file privat)</option>
                </select>
            </div>
            <button class="btn" type="submit">Buat backup</button>
        </form>
    </div>

    <div class="card">
        <h2>Riwayat Backup</h2>
        @if($backups->isEmpty())
            <p class="muted">Belum ada backup.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Versi</th>
                        <th>Scope</th>
                        <th>Status</th>
                        <th>Ukuran</th>
                        <th>Dibuat</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($backups as $backup)
                        <tr>
                            <td>{{ $backup->version }}</td>
                            <td>{{ $backup->scope }}</td>
                            <td>{{ $backup->status }}@if($backup->failure_reason) — {{ $backup->failure_reason }}@endif</td>
                            <td>{{ $backup->size_bytes !== null ? number_format($backup->size_bytes) . ' byte' : '—' }}</td>
                            <td>{{ $backup->created_at?->format('d-m-Y H:i') ?? '—' }} oleh {{ $backup->creator?->member?->full_name ?? '—' }}</td>
                            <td>
                                @if($backup->isUsable())
                                    <a class="btn" href="{{ route('admin.backups.download', $backup) }}">Unduh</a>
                                @endif
                                <form method="POST" action="{{ route('admin.backups.verify', $backup) }}" style="display:inline;">
                                    @csrf
                                    <button class="btn" type="submit">Verifikasi</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $backups->links() }}</div>
        @endif
    </div>

    <div class="card">
        <h2>Restore (Prosedur CLI)</h2>
        <p>Restore <strong>tidak</strong> disediakan lewat UI karena destruktif. Prosedur restore manual (hanya di lingkungan yang tepat, setelah backup terbaru dibuat):</p>
        <ol>
            <li>Unduh file backup dari tabel di atas.</li>
            <li>Restore database: <code>mysql -u pimpda145 -p pimpda145_dev &lt; backup-YYYYMMDD-HHMMSS.sql</code> (untuk backup penuh, ekstrak dulu <code>database.sql</code> dari ZIP).</li>
            <li>Restore file privat: ekstrak isi folder <code>private/</code> dari ZIP ke <code>storage/app/private/</code>.</li>
            <li>Jalankan <code>php artisan migrate --seed</code> hanya bila skema tertinggal, lalu verifikasi dengan <code>php artisan test</code>.</li>
            <li>Catat restore di audit log dan tandai backup sebagai terverifikasi setelah uji pemulihan berhasil.</li>
        </ol>
        <p class="muted">Prosedur lengkap ada di <code>docs/admin/ADMIN-GUIDE.md</code>. Backup/restore produksi menunggu keputusan hosting (U-015).</p>
    </div>
@endsection
