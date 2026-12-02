@extends('layouts.app')

@section('title', $activity->title.' — Kegiatan — PIMPDA 145')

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
            <dt>Kuota</dt><dd>{{ $activity->quota ?? 'Tanpa batas' }} (terdaftar: {{ $activity->registeredCount() }})</dd>
        </dl>
        <p>{{ $activity->description }}</p>

        @if($activity->registration_enabled && $activity->registrationOpenNow())
            @if($registration && $registration->status === 'registered')
                <p class="alert alert-success" role="status">Anda sudah terdaftar pada kegiatan ini.</p>
                <form method="POST" action="{{ route('activities.cancel', $activity) }}">
                    @csrf
                    <button class="btn" type="submit">Batalkan Pendaftaran</button>
                </form>
            @else
                <form method="POST" action="{{ route('activities.register', $activity) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Daftar Kegiatan</button>
                </form>
            @endif
        @elseif($activity->registration_enabled)
            <p class="muted">Pendaftaran online untuk kegiatan ini sedang tidak dibuka.</p>
        @else
            <p class="muted">Kegiatan ini tidak membuka pendaftaran online.</p>
        @endif

        <p><a class="btn" href="{{ route('activities.index') }}">Kembali ke daftar kegiatan</a></p>
    </div>
@endsection
