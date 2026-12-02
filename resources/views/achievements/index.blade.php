@extends('layouts.app')

@section('title', 'Prestasi Saya — PIMPDA 145')

@section('content')
    <h1>Prestasi Saya</h1>
    <div class="card">
        <form method="GET" action="{{ route('achievements.index') }}">
            <div class="field">
                <label for="q">Pencarian</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="participation_type">Jenis partisipasi</label>
                <select id="participation_type" name="participation_type">
                    <option value="">— Semua —</option>
                    <option value="prestasi" @selected(($filters['participation_type'] ?? '') === 'prestasi')>Prestasi</option>
                    <option value="pemasalan" @selected(($filters['participation_type'] ?? '') === 'pemasalan')>Pemasalan</option>
                </select>
            </div>
            <div class="field">
                <label for="review_status">Status tinjauan</label>
                <select id="review_status" name="review_status">
                    <option value="">— Semua —</option>
                    @foreach(['draft' => 'Draft', 'pending_review' => 'Menunggu Tinjauan', 'approved' => 'Disetujui', 'needs_revision' => 'Perlu Perbaikan', 'rejected' => 'Ditolak', 'archived' => 'Diarsipkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['review_status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
            @if($canSubmit)
                <a class="btn" href="{{ route('achievements.create') }}">Ajukan Prestasi</a>
            @endif
        </form>
    </div>
    <div class="card">
        @if($achievements->isEmpty())
            <p class="muted">Belum ada prestasi yang Anda ajukan.</p>
        @else
            @foreach($achievements as $achievement)
                <div>
                    <strong><a href="{{ route('achievements.show', $achievement) }}">{{ $achievement->event_name }}</a></strong>
                    <span class="muted">{{ $achievement->event_level ?? '—' }} &middot; {{ $achievement->event_date?->format('d-m-Y') ?? '—' }} &middot; {{ $achievement->participation_type === 'prestasi' ? 'Prestasi' : 'Pemasalan' }} &middot; {{ $achievement->result ?? '—' }}</span>
                    <span class="badge">{{ $achievement->review_status }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $achievements->links() }}</div>
        @endif
    </div>
@endsection
