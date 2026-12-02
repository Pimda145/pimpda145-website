@extends('layouts.app')

@section('title', 'Admin — Tinjau Jurnal — PIMPDA 145')

@section('content')
    <h1>Admin — Tinjau Jurnal</h1>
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
            <dt>Judul</dt>
            <dd>{{ $journal->title }}</dd>
            <dt>Kategori</dt>
            <dd>{{ $journal->category ?? '—' }}</dd>
            <dt>Tanggal publikasi</dt>
            <dd>{{ $journal->publication_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Status</dt>
            <dd><span class="badge">{{ $journal->review_status }}</span></dd>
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
    </div>
    <div class="card">
        <h2>Keputusan Tinjauan</h2>
        <form method="POST" action="{{ route('admin.journals.review', $journal) }}">
            @csrf
            <div class="field">
                <label for="decision">Keputusan</label>
                <select id="decision" name="decision" required>
                    <option value="approved">Disetujui (diterbitkan untuk anggota)</option>
                    <option value="needs_revision">Perlu Revisi</option>
                    <option value="archived">Diarsipkan</option>
                </select>
            </div>
            <div class="field">
                <label for="note">Alasan / catatan (wajib bila perlu revisi)</label>
                <textarea id="note" name="note">{{ old('note') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Keputusan</button>
            <a class="btn" href="{{ route('admin.achievements.index') }}">Kembali ke Antrean</a>
        </form>
    </div>
@endsection
