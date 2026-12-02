@extends('layouts.app')

@section('title', $bank->name.' — Bank Soal — PIMPDA 145')

@section('content')
    <h1>Bank Soal: {{ $bank->name }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Kategori</dt>
            <dd>{{ $bank->category }}</dd>
            <dt>Deskripsi</dt>
            <dd>{{ $bank->description ?? '—' }}</dd>
            <dt>Status</dt>
            <dd>{{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
        </dl>
    </div>
    <div class="card form-narrow">
        <h2>Tambah Soal</h2>
        <p class="muted">Soal pilihan tunggal wajib punya minimal 2 pilihan dengan tepat 1 kunci benar. Perubahan soal membuat versi baru.</p>
        <form method="POST" action="{{ route('admin.ukt.banks.questions.store', $bank) }}">
            @csrf
            <div class="field">
                <label for="question_type">Tipe soal</label>
                <select id="question_type" name="question_type" required>
                    <option value="single_choice" @selected(old('question_type') === 'single_choice')>Pilihan tunggal</option>
                    <option value="essay" @selected(old('question_type') === 'essay')>Esai</option>
                </select>
            </div>
            <div class="field">
                <label for="question_text">Teks soal</label>
                <textarea id="question_text" name="question_text" rows="3" required>{{ old('question_text') }}</textarea>
            </div>
            <div class="field">
                <label for="points">Poin</label>
                <input type="number" id="points" name="points" value="{{ old('points', 1) }}" min="1" max="100">
            </div>
            <div class="field">
                <label for="options_0_text">Pilihan 1 (teks)</label>
                <input type="text" id="options_0_text" name="options[0][text]" maxlength="1000">
                <label><input type="checkbox" name="options[0][is_correct]" value="1"> Kunci benar</label>
            </div>
            <div class="field">
                <label for="options_1_text">Pilihan 2 (teks)</label>
                <input type="text" id="options_1_text" name="options[1][text]" maxlength="1000">
                <label><input type="checkbox" name="options[1][is_correct]" value="1"> Kunci benar</label>
            </div>
            <div class="field">
                <label for="options_2_text">Pilihan 3 (opsional)</label>
                <input type="text" id="options_2_text" name="options[2][text]" maxlength="1000">
                <label><input type="checkbox" name="options[2][is_correct]" value="1"> Kunci benar</label>
            </div>
            <div class="field">
                <label for="options_3_text">Pilihan 4 (opsional)</label>
                <input type="text" id="options_3_text" name="options[3][text]" maxlength="1000">
                <label><input type="checkbox" name="options[3][is_correct]" value="1"> Kunci benar</label>
            </div>
            <button class="btn btn-primary" type="submit">Tambah Soal</button>
        </form>
    </div>
    <div class="card">
        <h2>Soal ({{ $questions->total() }})</h2>
        @if($questions->isEmpty())
            <p class="muted">Belum ada soal di bank ini.</p>
        @else
            @foreach($questions as $question)
                <div>
                    <strong>{{ $question->question_text }}</strong>
                    <span class="muted">{{ $question->question_type }} &middot; versi {{ $question->version }} &middot; {{ $question->points }} poin &middot; {{ $question->is_active ? 'aktif' : 'nonaktif' }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $questions->links() }}</div>
        @endif
    </div>
@endsection
