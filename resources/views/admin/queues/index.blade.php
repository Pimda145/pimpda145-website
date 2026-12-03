@extends('layouts.app')

@section('title', 'Antrean Verifikasi — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Antrean Verifikasi</h1>
    <p class="muted">Satu tempat untuk semua pekerjaan verifikasi yang menunggu: prestasi, sertifikat, jurnal, pembayaran, hasil UKT, dan cabang nonaktif.</p>

    <div class="card">
        <h2>Prestasi menunggu tinjauan ({{ $queues['achievements_pending'] }})</h2>
        @if($achievements->isEmpty())
            <p class="muted">Tidak ada prestasi menunggu tinjauan.</p>
        @else
            <ul>
                @foreach($achievements as $achievement)
                    <li><a href="{{ route('admin.achievements.show', $achievement) }}">{{ $achievement->event_name }}</a> — {{ $achievement->member->full_name }} ({{ $achievement->member->account?->nbdts ?? '—' }})</li>
                @endforeach
            </ul>
        @endif
        <p><a class="btn" href="{{ route('admin.achievements.index') }}">Buka antrean tinjauan</a></p>
    </div>

    <div class="card">
        <h2>Sertifikat menunggu verifikasi ({{ $queues['certificates_pending'] }})</h2>
        @if($certificates->isEmpty())
            <p class="muted">Tidak ada sertifikat menunggu verifikasi.</p>
        @else
            <ul>
                @foreach($certificates as $certificate)
                    <li><a href="{{ route('admin.certificates.show', $certificate) }}">{{ $certificate->title }}</a> — {{ $certificate->member->full_name }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Jurnal diajukan ({{ $queues['journals_submitted'] }})</h2>
        @if($journals->isEmpty())
            <p class="muted">Tidak ada jurnal diajukan.</p>
        @else
            <ul>
                @foreach($journals as $journal)
                    <li><a href="{{ route('admin.journals.show', $journal) }}">{{ $journal->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Pembayaran menunggu verifikasi ({{ $queues['payments_pending'] }})</h2>
        @if($payments->isEmpty())
            <p class="muted">Tidak ada pembayaran menunggu verifikasi.</p>
        @else
            <ul>
                @foreach($payments as $payment)
                    <li>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }} — {{ $payment->registration->member->full_name ?? '—' }} ({{ $payment->registration->event->title ?? '—' }})</li>
                @endforeach
            </ul>
        @endif
        <p><a class="btn" href="{{ route('admin.ukt.index') }}">Buka kelola UKT</a></p>
    </div>

    <div class="card">
        <h2>Hasil UKT menunggu review/pengesahan ({{ $queues['ukt_results_in_review'] + $queues['ukt_results_ready_for_approval'] }})</h2>
        @if($uktResults->isEmpty())
            <p class="muted">Tidak ada hasil UKT menunggu.</p>
        @else
            <ul>
                @foreach($uktResults as $result)
                    <li>{{ $result->registration->event->title ?? '—' }} — {{ $result->registration->member->full_name ?? '—' }} ({{ $result->result_status }})</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Cabang nonaktif yang perlu ditinjau ({{ $queues['branches_inactive'] }})</h2>
        <p class="muted">Cabang tidak punya alur verifikasi; yang ditampilkan adalah cabang berstatus nonaktif/arsip agar Admin dapat meninjau apakah perlu diaktifkan kembali atau tetap diarsipkan.</p>
        @if($inactiveBranches->isEmpty())
            <p class="muted">Semua cabang aktif.</p>
        @else
            <ul>
                @foreach($inactiveBranches as $branch)
                    <li><a href="{{ route('admin.branches.show', $branch) }}">{{ $branch->name }}</a> ({{ $branch->status }})</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
