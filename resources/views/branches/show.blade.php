@extends('layouts.app')

@section('title', $branch->name.' — Cabang Latihan — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>{{ $branch->name }}</h1>
        <dl class="kv">
            <dt>Kode cabang</dt><dd>{{ $branch->branch_code }}</dd>
            <dt>Alamat</dt><dd>{{ $branch->address ?? '—' }}</dd>
            <dt>Kontak</dt><dd>{{ $branch->contact ?? '—' }}</dd>
            <dt>Jadwal</dt><dd>{{ $branch->schedule_text ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $branch->status }}</dd>
        </dl>
    </div>

    <div class="card">
        <h2>Sesi Latihan Mendatang</h2>
        @if($sessions->isEmpty())
            <p class="muted">Belum ada sesi latihan.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Sesi</th><th>Waktu</th><th>Tempat</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach($sessions as $session)
                        <tr>
                            <td>{{ $session->title }}</td>
                            <td>{{ $session->starts_at?->format('d M Y H:i') }}</td>
                            <td>{{ $session->venue ?? '—' }}</td>
                            <td>{{ $session->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($canManage)
        <div class="card">
            <h2>Roster Cabang</h2>
            @if($roster->isEmpty())
                <p class="muted">Roster cabang masih kosong.</p>
            @else
                <table class="table">
                    <thead>
                        <tr><th>Nama</th><th>NBDTS</th><th>Tingkatan</th><th>Peran</th><th>Sejak</th></tr>
                    </thead>
                    <tbody>
                        @foreach($roster as $membership)
                            <tr>
                                <td>{{ $membership->member?->full_name }}</td>
                                <td>{{ $membership->member?->account?->nbdts }}</td>
                                <td>{{ $membership->member?->level?->name }}</td>
                                <td>{{ $membership->role }}</td>
                                <td>{{ $membership->start_date?->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card">
            <h2>Evaluasi Pembinaan (yang dapat Anda lihat)</h2>
            @if($evaluations->isEmpty())
                <p class="muted">Belum ada evaluasi yang dapat Anda lihat.</p>
            @else
                @foreach($evaluations as $evaluation)
                    <div>
                        <strong>{{ $evaluation->member?->full_name }}</strong>
                        <span class="muted">{{ $evaluation->evaluation_date?->format('d M Y') }}</span>
                        <p>{{ $evaluation->observation }}</p>
                        @if($evaluation->follow_up)
                            <p class="muted">Tindak lanjut: {{ $evaluation->follow_up }}</p>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    @endif

    <p><a class="btn" href="{{ route('branches.index') }}">Kembali ke daftar cabang</a></p>
@endsection
