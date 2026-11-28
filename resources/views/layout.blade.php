<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0e5148">
    <title>@yield('title', 'Prainha Vôlei — esporte à beira-mar')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css','resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @endif
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}"><span class="brandmark">P</span><span>prainha<small>vôlei & areia</small></span></a>
    <nav><a href="{{ route('courts') }}">Quadras</a>@auth<a href="{{ route('reservations') }}">Reservas</a><a href="{{ route('dashboard') }}">Painel</a>@endauth</nav>
    <div class="nav-actions">
        @auth
            <span class="user-chip">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="text-button">Sair</button></form>
        @else
            <a class="login-link" href="{{ route('login') }}">Acesso da equipe</a>
        @endauth
    </div>
</header>
<main>
    @if(session('success'))<div class="flash success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
<footer>
    <a class="brand footer-brand" href="{{ route('home') }}"><span class="brandmark">P</span><span>prainha<small>vôlei & areia</small></span></a>
    <span>Sol, areia e jogo bonito.</span><span>© {{ date('Y') }} Prainha Vôlei</span>
</footer>
</body>
</html>
