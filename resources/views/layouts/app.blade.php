<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PIMPDA 145 Kabupaten Serang')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="app-header">
        <button class="hamburger" type="button" aria-label="Buka/tutup menu navigasi" aria-expanded="false" onclick="document.querySelector('.app-sidebar').classList.toggle('open'); this.setAttribute('aria-expanded', document.querySelector('.app-sidebar').classList.contains('open'));">&#9776;</button>
        <div class="brand">PIMPDA 145 <small>Kabupaten Serang &middot; Tapak Suci</small></div>
        <div style="margin-left:auto; display:flex; gap:12px; align-items:center;">
            @auth
                <span>{{ auth()->user()->nbdts }}</span>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button class="btn" type="submit">Logout</button>
                </form>
            @else
                <a class="btn" href="{{ route('login') }}">Login</a>
            @endauth
        </div>
    </header>
    <div class="app-shell">
        @auth
            <aside class="app-sidebar" aria-label="Navigasi utama">
                <nav>
                    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                    <a href="{{ route('password.change') }}">Ganti Password</a>
                </nav>
                <p class="muted" style="font-size:0.85rem;">Menu modul (anggota, cabang, UKT, dan lainnya) menyusul Tahap 05+.</p>
            </aside>
        @endauth
        <main class="app-main">
            <div class="content">
                @if(session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-error" role="alert">
                        <ul style="margin:0; padding-left:20px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
