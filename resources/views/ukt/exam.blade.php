@extends('layouts.app')

@section('title', 'Ujian Teori — '.$event->title.' — PIMPDA 145')

@section('content')
    <h1>Ujian Teori — {{ $event->title }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Sesi</dt>
            <dd>{{ $session->title ?? 'Sesi ujian' }}</dd>
            <dt>Waktu berakhir</dt>
            <dd>{{ $attempt->ends_at?->format('d-m-Y H:i') ?? '—' }} (WIB)</dd>
            <dt>Status attempt</dt>
            <dd><span class="badge">{{ $attempt->status }}</span></dd>
            <dt>Jumlah soal</dt>
            <dd>{{ count($questions) }}</dd>
        </dl>
        <p class="muted">Jawaban tersimpan saat Anda menekan tombol "Simpan jawaban". Tekan "Serahkan ujian" bila sudah selesai; submit tidak dapat diulang.</p>
    </div>

    <form method="POST" action="{{ route('ukt.exam.answers', $attempt) }}">
        @csrf
        <div class="card">
            @foreach($questions as $index => $question)
                <div class="field">
                    <p><strong>{{ $index + 1 }}. {{ $question['text'] }}</strong> <span class="muted">({{ $question['category'] }} &middot; {{ $question['points'] }} poin &middot; {{ $question['type'] === 'single_choice' ? 'Pilihan tunggal' : 'Esai' }})</span></p>
                    @if($question['type'] === 'single_choice')
                        @foreach($question['options'] as $option)
                            <label>
                                <input type="radio" name="answers[{{ $question['question_id'] }}][selected_option_id]" value="{{ $option['id'] }}" @checked((int) ($answers[$question['question_id']]->selected_option_id ?? 0) === (int) $option['id'])>
                                {{ $option['text'] }}
                            </label><br>
                        @endforeach
                    @else
                        <textarea name="answers[{{ $question['question_id'] }}][answer_text]" rows="4" aria-label="Jawaban esai soal {{ $index + 1 }}">{{ old('answers.'.$question['question_id'].'.answer_text', $answers[$question['question_id']]->answer_text ?? '') }}</textarea>
                    @endif
                </div>
            @endforeach
            <button class="btn btn-primary" type="submit">Simpan jawaban</button>
        </div>
    </form>

    <form method="POST" action="{{ route('ukt.exam.submit', $attempt) }}">
        @csrf
        <button class="btn" type="submit" onclick="return confirm('Serahkan ujian? Jawaban tidak dapat diubah setelah diserahkan.')">Serahkan ujian</button>
    </form>
@endsection
