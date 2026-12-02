@extends('layouts.app')

@section('title', 'Reset Password — PIMPDA 145')

@section('content')
    <div class="card form-narrow">
        <h1>Reset Password</h1>
        <p class="muted">Masukkan kontak pemulihan terverifikasi, token reset, dan password baru. Token hanya berlaku 60 menit dan satu kali pakai.</p>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <div class="field">
                <label for="recovery_contact">Kontak pemulihan</label>
                <input id="recovery_contact" name="recovery_contact" type="text" value="{{ old('recovery_contact', $recovery_contact) }}" required>
                @error('recovery_contact')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="token">Token reset</label>
                <input id="token" name="token" type="text" value="{{ old('token', $token) }}" required>
                @error('token')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">Password baru</label>
                <input id="password" name="password" type="password" required autocomplete="new-password">
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
            <button class="btn btn-primary" type="submit">Reset Password</button>
        </form>
    </div>
@endsection
