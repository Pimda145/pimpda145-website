@extends('layouts.app')

@section('title', 'Dashboard Admin — PIMPDA 145')

@section('content')
    <h1>Dashboard Admin</h1>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number">{{ $totalMembers }}</div>
            <div class="stat-label">Total anggota</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">{{ $byStatus[\App\Models\Account::STATUS_ACTIVE] ?? 0 }}</div>
            <div class="stat-label">Akun aktif</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">{{ $pendingActivation }}</div>
            <div class="stat-label">Menunggu aktivasi</div>
        </div>
        <div class="stat-card">
            <div class="stat-number">{{ $byStatus[\App\Models\Account::STATUS_SUSPENDED] ?? 0 }}</div>
            <div class="stat-label">Akun ditangguhkan</div>
        </div>
    </div>

    <div class="card">
        <h2>Anggota per Klasifikasi</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Klasifikasi</th>
                    <th>Melati</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byLevel as $row)
                    <tr>
                        <td>{{ $row['level']->name }}</td>
                        <td>{{ $row['level']->melatiLabel() }}</td>
                        <td>{{ $row['total'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p>
            <a class="btn" href="{{ route('admin.members.index') }}">Kelola anggota</a>
            <a class="btn" href="{{ route('admin.levels.index') }}">Tingkatan &amp; Hak Akses</a>
        </p>
    </div>

    <div class="card">
        <h2>Ringkasan Organisasi</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">{{ $overview['branches_active'] }} / {{ $overview['branches_total'] }}</div>
                <div class="stat-label">Cabang aktif / total</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $overview['activities_published'] }} / {{ $overview['activities_total'] }}</div>
                <div class="stat-label">Kegiatan terbit / total</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $overview['ukt_events_published'] }} / {{ $overview['ukt_events_total'] }}</div>
                <div class="stat-label">Event UKT terbit / total</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $overview['ukt_registrations_total'] }}</div>
                <div class="stat-label">Pendaftaran UKT</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $overview['achievements_approved'] }}</div>
                <div class="stat-label">Prestasi disetujui</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $overview['certificates_verified'] }}</div>
                <div class="stat-label">Sertifikat terverifikasi</div>
            </div>
        </div>
        <p>
            <a class="btn" href="{{ route('admin.reports.index') }}">Lihat laporan</a>
            <a class="btn" href="{{ route('admin.queues.index') }}">Antrean verifikasi</a>
        </p>
    </div>

    <div class="card">
        <h2>Antrean Kerja</h2>
        <ul>
            <li>Verifikasi prestasi: <strong>{{ $reviewQueues['achievements_pending'] }}</strong> menunggu tinjauan.</li>
            <li>Verifikasi sertifikat: <strong>{{ $reviewQueues['certificates_pending'] }}</strong> menunggu verifikasi.</li>
            <li>Tinjauan jurnal: <strong>{{ $reviewQueues['journals_submitted'] }}</strong> diajukan.</li>
            <li><a href="{{ route('admin.achievements.index') }}">Buka antrean tinjauan</a></li>
            <li>Verifikasi pembayaran: <strong>{{ $uktQueues['payments_pending_verification'] }}</strong> menunggu verifikasi.</li>
            <li>Review UKT: <strong>{{ $uktQueues['results_in_review'] }}</strong> menunggu review, <strong>{{ $uktQueues['results_ready_for_approval'] }}</strong> siap disahkan.</li>
            <li><a href="{{ route('admin.ukt.index') }}">Buka kelola UKT</a></li>
            <li><a href="{{ route('admin.queues.index') }}">Buka antrean verifikasi terpadu</a></li>
            <li>Akun menunggu aktivasi: <strong>{{ $pendingActivation }}</strong> akun.</li>
        </ul>
    </div>

    <div class="card">
        <h2>Aktivitas Terbaru</h2>
        @if($recentActivity->isEmpty())
            <p class="muted">Belum ada aktivitas tercatat.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Tindakan</th>
                        <th>Entitas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentActivity as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ $log->actor?->member?->full_name ?? $log->actor?->nbdts ?? 'Sistem' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
