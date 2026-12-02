@extends('layouts.app')

@section('title', $activity->title.' — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>{{ $activity->title }}</h1>
        <dl class="kv">
            <dt>Penyelenggara</dt><dd>{{ $activity->organizer ?? '—' }}</dd>
            <dt>Waktu</dt><dd>{{ $activity->starts_at?->format('d M Y H:i') }} @if($activity->ends_at) s.d. {{ $activity->ends_at->format('d M Y H:i') }} @endif</dd>
            <dt>Lokasi</dt><dd>{{ $activity->location ?? '—' }}</dd>
            <dt>Target peserta</dt><dd>{{ $activity->target_audience ?? '—' }}</dd>
            <dt>Persyaratan</dt><dd>{{ $activity->requirements ?? '—' }}</dd>
            <dt>Kontak</dt><dd>{{ $activity->contact_info ?? '—' }}</dd>
            <dt>Pendaftaran online</dt><dd>{{ $activity->registration_enabled ? 'Dibuka' : 'Tidak tersedia (pendaftaran langsung)' }}</dd>
        </dl>
        <p>{{ $activity->description }}</p>
        <p><a class="btn" href="{{ route('public.activities') }}">Kembali ke daftar kegiatan</a></p>
    </div>
@endsection
