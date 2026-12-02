@extends('layouts.app')

@section('title', 'Izin Efektif Anggota — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Izin Efektif Anggota</h1>
    <p class="muted">{{ $member->full_name }} — NBDTS {{ $account->nbdts }} ({{ $member->level?->name ?? '—' }}).</p>

    <div class="card">
        <h2>Effective Permission</h2>
        <p class="muted">Gabungan permission dasar klasifikasi + pengecualian per akun (yang masih berlaku).</p>
        @if(empty($effectivePermissions))
            <p class="muted">Akun ini tidak memiliki permission efektif (mis. akun tidak aktif).</p>
        @else
            <ul>
                @foreach($effectivePermissions as $key)
                    <li><code>{{ $key }}</code></li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Pengecualian per Akun (Overrides)</h2>
        @if($overrides->isEmpty())
            <p class="muted">Tidak ada pengecualian per akun. Perubahan override dilakukan lewat API internal (L9/L10) oleh Admin berwenang dan selalu diaudit.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Permission</th>
                        <th>Diberikan / dicabut</th>
                        <th>Alasan</th>
                        <th>Oleh</th>
                        <th>Berlaku sampai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($overrides as $override)
                        <tr>
                            <td><code>{{ $override->permission?->permission_key ?? '—' }}</code></td>
                            <td>{{ $override->is_granted ? 'Diberikan' : 'Dicabut' }}</td>
                            <td>{{ $override->reason ?? '—' }}</td>
                            <td>{{ $override->grantedBy?->member?->full_name ?? $override->grantedBy?->nbdts ?? '—' }}</td>
                            <td>{{ $override->expires_at?->format('d-m-Y H:i') ?? 'Tanpa batas' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Riwayat Audit Override</h2>
        @if($overrideAudit->isEmpty())
            <p class="muted">Belum ada perubahan override tercatat untuk akun ini.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Tindakan</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($overrideAudit as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ $log->actor?->member?->full_name ?? $log->actor?->nbdts ?? 'Sistem' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p><a class="btn" href="{{ route('admin.members.show', $member) }}">Kembali ke Detail Anggota</a></p>
    </div>
@endsection
