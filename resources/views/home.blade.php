@extends('layout')
@section('title', 'Prainha Vôlei — seu próximo jogo começa aqui')
@section('content')
<section class="hero">
    <div class="hero-copy">
        <div class="eyebrow"><span class="dot"></span> A AREIA É SUA</div>
        <h1>Jogo bom é<br>jogo com <em>vista pro mar.</em></h1>
        <p>Encontre sua quadra, reúna a galera e reserve seu próximo jogo de vôlei de praia em poucos cliques.</p>
        <div class="hero-actions">
            <a href="{{ route('courts') }}" class="button button-dark">Ver quadras <span>↗</span></a>
            @auth
                <a class="quiet-link" href="{{ route('reservations') }}">Gerenciar reservas <span>→</span></a>
            @else
                <a class="quiet-link" href="{{ route('login') }}">Acesso da equipe <span>→</span></a>
            @endauth
        </div>
        <div class="hero-note"><span class="sun-icon">☀</span><span><b>Areia pronta, rede esticada.</b><br>Seu próximo jogo começa aqui.</span></div>
    </div>
    <div class="hero-art" role="img" aria-label="Ilustração de uma quadra de vôlei na praia">
        <div class="sun"></div><div class="ocean"></div><div class="shore"></div>
        <div class="court-lines"><span></span><i></i><b></b></div>
        <div class="volleyball">VB</div>
        <div class="art-label">PRAINHA VÔLEI <span>JOGA NA AREIA</span></div>
        <div class="art-caption">Encontre seu lugar em quadra.</div>
    </div>
</section>
<section class="home-stats">
    <div><strong>01.</strong><span>Escolha sua quadra</span><small>Conheça os espaços e valores por hora.</small></div>
    <div><strong>02.</strong><span>Monte seu time</span><small>Convide a galera e defina o horário.</small></div>
    <div><strong>03.</strong><span>Partiu jogar</span><small>Acompanhe sua reserva pelo painel.</small></div>
</section>
<section class="section-wrap">
    <div class="section-heading"><div><div class="eyebrow">PÉ NA AREIA</div><h2>Quadras para <em>todo tipo de jogo.</em></h2></div>    <a href="{{ route('courts') }}" class="quiet-link">Ver todas as quadras <span>→</span></a></div>
    <div class="court-grid">
        @forelse($courts->take(3) as $court)
            <article class="court-card"><div class="court-card-art court-art-{{ $loop->iteration }}"><span>QUADRA {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div class="mini-court"><i></i></div></div><div class="court-card-info"><div><h3>{{ $court->name }}</h3><p>{{ $court->description ?: 'Espaço preparado para seu próximo jogo.' }}</p></div><strong>R$ {{ number_format($hourlyRate, 2, ',', '.') }}<small>/ hora</small></strong></div></article>
        @empty
            <div class="empty-state">As quadras estão sendo preparadas. Volte em breve.</div>
        @endforelse
    </div>
</section>
<section class="quote-band"><span class="quote-mark">✳</span><p>Mais areia, menos desculpas.<br><em>Quem fecha o time?</em></p><small>{{ $todayCount }} {{ $todayCount === 1 ? 'reserva hoje' : 'reservas hoje' }} na Prainha</small></section>
@endsection
