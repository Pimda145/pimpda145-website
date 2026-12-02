@extends('layouts.app')

@section('title', 'Ganti Password — PIMPDA 145')

@section('content')
    <div class="card form-narrow">
        <h1>Ganti Password</h1>
        <p class="muted">Password baru minimal 8 karakter. Setelah diganti, sesi lain Anda akan diakhiri.</p>
        <form method="POST" action="{{ route('password.change.store') }}">
            @csrf
            <div class="field">
                <label for="current_password">Password saat ini</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                @error('current_password')<div class="error">{{ $message }}</div>@enderror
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
            <button class="btn btn-primary" type="submit">Ganti Password</button>
        </form>
    </div>
@endsection
