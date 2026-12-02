@extends('layouts.app')

@section('title', 'Dashboard — PIMPDA 145')

@section('content')
    <div class="card">
        <h1>Dashboard</h1>
        @php($account = auth()->user())
        @php($member = $account->member)
        <dl class="kv">
            <dt>NBDTS</dt>
            <dd><strong>{{ $account->nbdts }}</strong></dd>
            <dt>Nama</dt>
            <dd>{{ $member?->full_name ?? '—' }}</dd>
            <dt>Klasifikasi</dt>
            <dd>{{ $member?->level?->name ?? '—' }}</dd>
            <dt>Melati</dt>
            <dd>
                @if($member?->level?->melati_count)
                    Melati {{ $member->level->melati_count }}
                    <span class="muted">[PLACEHOLDER] Lambang Melati menunggu referensi resmi (U-002).</span>
                @else
                    Tanpa Melati
                @endif
            </dd>
            <dt>Status akun</dt>
            <dd><span class="badge">{{ $account->account_status }}</span></dd>
        </dl>
        <p class="muted">Dashboard per klasifikasi (materi, kegiatan, UKT, dan lainnya) menyusul Tahap 05+.</p>
    </div>
@endsection
