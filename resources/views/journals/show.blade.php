@extends('layouts.app')

@section('title', 'Detail Jurnal — PIMPDA 145')

@section('content')
    <h1>{{ $journal->title }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Penulis utama</dt>
            <dd>{{ $journal->author?->member?->full_name ?? $journal->author?->nbdts }}</dd>
            <dt>Penulis tambahan</dt>
            <dd>
                @if($journal->authors->isEmpty())
                    —
                @else
                    {{ $journal->authors->map(fn ($a) => $a->account?->member?->full_name ?? $a->account?->nbdts)->implode(', ') }}
                @endif
            </dd>
            <dt>Kategori</dt>
            <dd>{{ $journal->category ?? '—' }}</dd>
            <dt>Tanggal publikasi</dt>
            <dd>{{ $journal->publication_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Status tinjauan</dt>
            <dd><span class="badge">{{ $journal->review_status }}</span></dd>
            <dt>Catatan reviewer</dt>
            <dd>{{ $journal->review_note ?? '—' }}</dd>
            <dt>Dokumen</dt>
            <dd>
                @if($journal->fileAsset)
                    <a href="{{ route('api.files.download', ['asset' => $journal->file_asset_id]) }}">{{ $journal->fileAsset->original_name }}</a>
                @else
                    —
                @endif
            </dd>
        </dl>
        @if($journal->abstract)
            <h2>Abstrak</h2>
            <p>{{ $journal->abstract }}</p>
        @endif
        @if($journal->body)
            <h2>Isi</h2>
            <p>{{ $journal->body }}</p>
        @endif
        @if($journal->references_text)
            <h2>Referensi</h2>
            <p>{{ $journal->references_text }}</p>
        @endif
        @if($journal->isEditableByAuthor())
            <p><a class="btn" href="{{ route('journals.edit', $journal) }}">Ubah</a></p>
        @endif
        @if(in_array($journal->review_status, ['draft', 'needs_revision'], true))
            <form method="POST" action="{{ route('journals.submit', $journal) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Ajukan untuk Ditinjau</button>
            </form>
        @endif
    </div>
    <p><a href="{{ route('journals.index') }}">&larr; Kembali ke daftar jurnal</a></p>
@endsection
