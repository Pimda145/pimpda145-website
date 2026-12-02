@extends('layouts.app')

@section('title', 'Hasil UKT — '.$event->title.' — PIMPDA 145')

@section('content')
    <h1>Hasil UKT — {{ $event->title }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Status hasil</dt>
            <dd><span class="badge">{{ $result->result_status }}</span></dd>
            <dt>Nilai teori</dt>
            <dd>{{ $result->theory_score ?? '—' }}</dd>
            <dt>Nilai praktik</dt>
            <dd>{{ $result->practical_score ?? '—' }}</dd>
            <dt>Nilai akhir</dt>
            <dd>{{ $result->final_score ?? '—' }} <span class="muted">(bila bobot sudah diputuskan — U-006)</span></dd>
            <dt>Tingkatan dituju</dt>
            <dd>{{ $result->targetLevel?->name ?? '—' }}</dd>
            <dt>Tingkatan saat ini</dt>
            <dd>{{ auth()->user()->member->level?->name ?? '—' }}</dd>
            <dt>Diterbitkan</dt>
            <dd>{{ $result->published_at?->format('d-m-Y H:i') ?? '—' }}</dd>
        </dl>
        <p class="muted">Sertifikat UKT diterbitkan setelah hasil disahkan (lihat menu Sertifikat Saya).</p>
    </div>
@endsection
