@extends('layouts.app')

@section('title', 'Login — PIMPDA 145')

@section('content')
    <div class="card form-narrow">
        <h1>Login Anggota</h1>
        <p class="muted">Masuk dengan NBDTS (contoh: 1.145) dan password Anda.</p>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="nbdts">NBDTS</label>
                <input id="nbdts" name="nbdts" type="text" value="{{ old('nbdts') }}" required autofocus autocomplete="username" placeholder="1.145">
                @error('nbdts')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary" type="submit">Login</button>
        </form>
        <p><a href="{{ route('password.request') }}">Lupa password?</a></p>
    </div>
@endsection
