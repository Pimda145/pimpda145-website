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
                @if(! empty($sidebarIdentity))
                    <div class="sidebar-identity">
                        <strong>{{ $sidebarIdentity['full_name'] }}</strong>
                        <span>{{ $sidebarIdentity['nbdts'] }}</span>
                        <span>{{ $sidebarIdentity['level_name'] }} &middot; {{ $sidebarIdentity['melati_label'] }}</span>
                    </div>
                @endif
                <nav>
                    @foreach(($sidebarMenu ?? []) as $item)
                        @if($item['type'] === 'header')
                            <div class="sidebar-section">{{ $item['label'] }}</div>
                        @elseif($item['type'] === 'note')
                            <p class="muted sidebar-note">{{ $item['label'] }}</p>
                        @else
                            <a href="{{ route($item['route']) }}" @if(request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*')) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </nav>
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
