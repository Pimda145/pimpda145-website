@extends('layouts.app')

@section('title', 'Admin — Buat Materi — PIMPDA 145')

@section('content')
    <h1>Admin — Buat Materi</h1>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.materials.store') }}">
            @csrf
            <div class="field">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Judul</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="body">Isi materi</label>
                <textarea id="body" name="body" required>{{ old('body') }}</textarea>
            </div>
            <div class="field">
                <label>Audience tingkatan (kosongkan = semua anggota aktif)</label>
                @foreach($levels as $level)
                    <label style="display:block;">
                        <input type="checkbox" name="target_levels[]" value="{{ $level->code }}"> {{ $level->name }}
                    </label>
                @endforeach
            </div>
            <div class="field">
                <label for="is_required">Materi wajib</label>
                <input type="checkbox" id="is_required" name="is_required" value="1" @checked(old('is_required'))>
            </div>
            <button class="btn btn-primary" type="submit">Simpan sebagai Draft</button>
            <a class="btn" href="{{ route('admin.materials.index') }}">Batal</a>
        </form>
    </div>
@endsection
