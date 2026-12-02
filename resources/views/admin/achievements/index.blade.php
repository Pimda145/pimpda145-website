@extends('layouts.app')

@section('title', 'Admin — Antrean Tinjauan — PIMPDA 145')

@section('content')
    <h1>Admin — Antrean Tinjauan</h1>
    <div class="card">
        <p>
            Prestasi menunggu: <strong>{{ $queues['achievements_pending'] }}</strong> &middot;
            Sertifikat menunggu: <strong>{{ $queues['certificates_pending'] }}</strong> &middot;
            Jurnal diajukan: <strong>{{ $queues['journals_submitted'] }}</strong>
        </p>
        <p><a class="btn" href="{{ route('admin.certificates.issue.create') }}">Terbitkan Sertifikat untuk Anggota</a></p>
    </div>
    <div class="card">
        <h2>Prestasi Menunggu Tinjauan</h2>
        @if($pendingAchievements->isEmpty())
            <p class="muted">Tidak ada prestasi yang menunggu tinjauan.</p>
        @else
            @foreach($pendingAchievements as $achievement)
                <div>
                    <strong><a href="{{ route('admin.achievements.show', $achievement) }}">{{ $achievement->event_name }}</a></strong>
                    <span class="muted">{{ $achievement->member?->full_name }} ({{ $achievement->member?->account?->nbdts }}) &middot; {{ $achievement->participation_type === 'prestasi' ? 'Prestasi' : 'Pemasalan' }} &middot; {{ $achievement->submitted_at?->format('d-m-Y H:i') }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $pendingAchievements->links() }}</div>
        @endif
    </div>
    <div class="card">
        <h2>Sertifikat Menunggu Verifikasi</h2>
        @if($pendingCertificates->isEmpty())
            <p class="muted">Tidak ada sertifikat yang menunggu verifikasi.</p>
        @else
            @foreach($pendingCertificates as $certificate)
                <div>
                    <strong><a href="{{ route('admin.certificates.show', $certificate) }}">{{ $certificate->title }}</a></strong>
                    <span class="muted">{{ $certificate->member?->full_name }} ({{ $certificate->member?->account?->nbdts }}) &middot; {{ $certificate->certificate_type }} &middot; {{ $certificate->issuer ?? '—' }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $pendingCertificates->links() }}</div>
        @endif
    </div>
    <div class="card">
        <h2>Jurnal Diajukan</h2>
        @if($submittedJournals->isEmpty())
            <p class="muted">Tidak ada jurnal yang diajukan.</p>
        @else
            @foreach($submittedJournals as $journal)
                <div>
                    <strong><a href="{{ route('admin.journals.show', $journal) }}">{{ $journal->title }}</a></strong>
                    <span class="muted">{{ $journal->author?->member?->full_name ?? $journal->author?->nbdts }} &middot; {{ $journal->category ?? '—' }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $submittedJournals->links() }}</div>
        @endif
    </div>
@endsection
