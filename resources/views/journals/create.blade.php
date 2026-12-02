@extends('layouts.app')

@section('title', 'Tulis Jurnal — PIMPDA 145')

@section('content')
    <h1>Tulis Jurnal / Penelitian</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('journals.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="title">Judul</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="{{ old('category') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="abstract">Abstrak</label>
                <textarea id="abstract" name="abstract">{{ old('abstract') }}</textarea>
            </div>
            <div class="field">
                <label for="body">Isi / deskripsi karya</label>
                <textarea id="body" name="body">{{ old('body') }}</textarea>
            </div>
            <div class="field">
                <label for="references_text">Referensi</label>
                <textarea id="references_text" name="references_text">{{ old('references_text') }}</textarea>
            </div>
            <div class="field">
                <label>Penulis tambahan (Kader/Pendekar)</label>
                @foreach($members as $member)
                    <label style="display:block;">
                        <input type="checkbox" name="co_author_ids[]" value="{{ $member['id'] }}"> {{ $member['label'] }}
                    </label>
                @endforeach
            </div>
            <div class="field">
                <label for="file">Dokumen (PDF/dokumen, maks. 10 MB)</label>
                <input type="file" id="file" name="file">
            </div>
            <p class="muted">Jurnal disimpan sebagai draft. Setelah disimpan, ajukan untuk ditinjau dari halaman detail.</p>
            <button class="btn btn-primary" type="submit">Simpan sebagai Draft</button>
            <a class="btn" href="{{ route('journals.index') }}">Batal</a>
        </form>
    </div>
@endsection
