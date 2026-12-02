@extends('layouts.app')

@section('title', 'Ubah Jurnal — PIMPDA 145')

@section('content')
    <h1>Ubah Jurnal / Penelitian</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('journals.update', $journal) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="title">Judul</label>
                <input type="text" id="title" name="title" value="{{ old('title', $journal->title) }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="{{ old('category', $journal->category) }}" maxlength="100">
            </div>
            <div class="field">
                <label for="abstract">Abstrak</label>
                <textarea id="abstract" name="abstract">{{ old('abstract', $journal->abstract) }}</textarea>
            </div>
            <div class="field">
                <label for="body">Isi / deskripsi karya</label>
                <textarea id="body" name="body">{{ old('body', $journal->body) }}</textarea>
            </div>
            <div class="field">
                <label for="references_text">Referensi</label>
                <textarea id="references_text" name="references_text">{{ old('references_text', $journal->references_text) }}</textarea>
            </div>
            <div class="field">
                <label>Penulis tambahan (Kader/Pendekar)</label>
                @foreach($members as $member)
                    <label style="display:block;">
                        <input type="checkbox" name="co_author_ids[]" value="{{ $member['id'] }}" @checked(in_array($member['id'], old('co_author_ids', $selectedCoAuthors)))> {{ $member['label'] }}
                    </label>
                @endforeach
            </div>
            <div class="field">
                <label for="file">Ganti dokumen (kosongkan bila tidak diganti)</label>
                <input type="file" id="file" name="file">
            </div>
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn" href="{{ route('journals.show', $journal) }}">Batal</a>
        </form>
    </div>
@endsection
