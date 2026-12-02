@extends('layouts.app')

@section('title', 'Jurnal / Penelitian — PIMPDA 145')

@section('content')
    <h1>Jurnal / Penelitian</h1>
    <div class="card">
        <form method="GET" action="{{ route('journals.index') }}">
            <div class="field">
                <label for="q">Pencarian judul / abstrak</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="{{ $filters['category'] ?? '' }}" maxlength="100">
            </div>
            <div class="field">
                <label for="review_status">Status tinjauan</label>
                <select id="review_status" name="review_status">
                    <option value="">— Semua —</option>
                    @foreach(['draft' => 'Draft', 'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'needs_revision' => 'Perlu Revisi', 'archived' => 'Diarsipkan'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['review_status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
            @if($canSubmit)
                <a class="btn" href="{{ route('journals.create') }}">Tulis Jurnal</a>
            @endif
        </form>
    </div>
    <div class="card">
        @if($journals->isEmpty())
            <p class="muted">Belum ada jurnal yang disetujui atau ditulis oleh Anda.</p>
        @else
            @foreach($journals as $journal)
                <div>
                    <strong><a href="{{ route('journals.show', $journal) }}">{{ $journal->title }}</a></strong>
                    <span class="muted">{{ $journal->category ?? '—' }} &middot; {{ $journal->author?->member?->full_name ?? $journal->author?->nbdts }} &middot; {{ $journal->publication_date?->format('d-m-Y') ?? '—' }}</span>
                    <span class="badge">{{ $journal->review_status }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $journals->links() }}</div>
        @endif
    </div>
@endsection
