@extends('layouts.app')

@section('title', 'Pengaturan — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Pengaturan</h1>
    <p class="muted">Identitas organisasi dan data pembayaran manual. Nilai yang belum diputuskan pemilik proyek (mis. rekening, U-009) dibiarkan kosong sampai diputuskan — jangan isi dengan data karangan. Nomor rekening/e-wallet adalah rahasia: nilainya tidak pernah ditampilkan di halaman ini, hanya status tersimpan/belum diisi.</p>

    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @foreach($grouped as $group => $settings)
                <h2>{{ ucfirst($group) }}</h2>
                @foreach($settings as $setting)
                    <div class="field">
                        <label for="setting-{{ str_replace('.', '-', $setting['key']) }}">{{ $setting['label'] }}</label>
                        @if($setting['secret'])
                            <input type="password" id="setting-{{ str_replace('.', '-', $setting['key']) }}" name="settings[{{ $setting['key'] }}]" value="" autocomplete="off" placeholder="{{ $setting['has_value'] ? 'Tersimpan — isi untuk mengganti' : 'Belum diisi' }}">
                            <p class="hint">Nilai rahasia tidak ditampilkan. Kosongkan bila tidak ingin mengubah.</p>
                        @else
                            <input type="text" id="setting-{{ str_replace('.', '-', $setting['key']) }}" name="settings[{{ $setting['key'] }}]" value="{{ old('settings.'.$setting['key'], $setting['value'] ?? '') }}">
                        @endif
                        @error('settings.'.$setting['key'])
                            <p class="error">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            @endforeach
            <button class="btn" type="submit">Simpan pengaturan</button>
        </form>
    </div>
@endsection
