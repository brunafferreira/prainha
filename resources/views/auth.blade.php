@extends('layout')
@section('title', 'Acesse sua conta — Prainha Vôlei')
@section('content')
<section class="auth-page">
    <div class="auth-aside"><div class="eyebrow">ACESSO RESTRITO</div><h1>Equipe da<br>Prainha.<br><em>Gestão da areia.</em></h1><p>Esta área é exclusiva para as pessoas responsáveis pela operação da Prainha.</p><span>“Organize a agenda e acompanhe os pagamentos.”</span></div>
    <div class="auth-card">
        <div class="eyebrow">PAINEL ADMINISTRATIVO</div><h2>Entrar</h2><p>Use as credenciais fornecidas pela equipe.</p>
        <form method="post" action="{{ route('login') }}">@csrf
            <label>E-mail<input name="email" type="email" value="{{ old('email') }}" placeholder="equipe@prainha.com" autocomplete="username" required></label>
            <label>Senha<input name="password" type="password" placeholder="Sua senha" autocomplete="current-password" required></label>
            <button class="button button-dark full">Entrar <span>↗</span></button>
        </form>
        <div class="divider"><span>AINDA NÃO TEM ACESSO?</span></div>
        <form method="post" action="{{ route('team.register') }}">@csrf
            <label>Nome completo<input name="name" value="{{ old('name') }}" autocomplete="name" required></label>
            <label>E-mail<input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <div class="two-fields">
                <label>Senha<input name="password" type="password" autocomplete="new-password" minlength="8" required></label>
                <label>Confirme a senha<input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></label>
            </div>
            <button class="button button-outline full">Criar conta da equipe <span>↗</span></button>
        </form>
        <small class="form-note">Ao criar uma conta, você terá acesso ao painel administrativo.</small>
    </div>
</section>
@endsection
