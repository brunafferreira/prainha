@extends('layout')
@section('title', 'Quadras — Prainha Vôlei')
@section('content')
<section class="page-hero"><div class="eyebrow">ESCOLHA SEU CANTO NA AREIA</div><h1>Quadras da <em>Prainha.</em></h1><p>Escolha uma quadra, consulte um horário e faça sua reserva por R$ {{ number_format($hourlyRate, 2, ',', '.') }} a hora.</p></section>
<section class="section-wrap">
    <div class="court-grid court-grid-large">
        @forelse($courts as $court)
            <article class="court-card"><div class="court-card-art court-art-{{ $loop->iteration % 3 + 1 }}"><span>AREIA • VÔLEI</span><div class="mini-court"><i></i></div></div><div class="court-card-info"><div><h3>{{ $court->name }}</h3><p>{{ $court->description ?: 'Uma quadra pronta para receber seu time.' }}</p></div><strong>R$ {{ number_format($hourlyRate, 2, ',', '.') }}<small>/ hora</small></strong></div>
                <a class="button button-dark court-action reservation-link" href="#reservation-form" data-court-id="{{ $court->id }}">Fazer uma reserva <span>↗</span></a>
            </article>
        @empty<div class="empty-state">Nenhuma quadra disponível no momento. Tente novamente mais tarde.</div>@endforelse
    </div>
</section>
@if($courts->isNotEmpty())
<section class="dashboard reservation-booking" id="reservation-form">
    <div class="dash-head"><div><div class="eyebrow">RESERVA SEM CADASTRO</div><h1>Marque seu jogo</h1><p>Informe seus dados de contato, escolha o horário e confira o valor.</p></div></div>
    <form method="post" action="{{ route('reservations.create') }}" class="form-panel manage-form" data-reservation-form data-availability-url="{{ route('reservations.availability') }}" data-hourly-rate="{{ $hourlyRate }}">
        @csrf
        <div class="form-grid">
            <label>Nome de quem reserva<input name="guest_name" value="{{ old('guest_name') }}" maxlength="255" autocomplete="name" required></label>
            <label>Telefone<input name="guest_phone" type="tel" value="{{ old('guest_phone') }}" maxlength="30" autocomplete="tel" required></label>
            <label>E-mail (opcional)<input name="guest_email" type="email" value="{{ old('guest_email') }}" maxlength="255" autocomplete="email"></label>
            <label>Quadra<select name="court_id" required>@foreach($courts as $court)<option value="{{ $court->id }}" @selected(old('court_id') == $court->id)>{{ $court->name }}</option>@endforeach</select></label>
            <label>Início<input type="datetime-local" name="start_at" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('start_at', now()->addHour()->startOfHour()->format('Y-m-d\TH:i')) }}" required></label>
            <label>Duração<select name="duration_hours" required>@foreach(range(1, 3) as $hours)<option value="{{ $hours }}" @selected(old('duration_hours', 1) == $hours)>{{ $hours }} {{ $hours === 1 ? 'hora' : 'horas' }}</option>@endforeach</select></label>
            <label>Quantidade de jogadores<select name="players_count" required>@foreach(range(2, 8) as $count)<option value="{{ $count }}" @selected(old('players_count', 4) == $count)>{{ $count }} jogadores</option>@endforeach</select></label>
            <label class="wide-field">Observações (opcional)<input name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="Algum recado para a equipe?"></label>
        </div>
        <div class="booking-summary">
            <p data-availability-message role="status" aria-live="polite">Confira a disponibilidade escolhendo a quadra e o horário.</p>
            <strong>Valor da reserva: <span data-reservation-total>—</span></strong>
        </div>
        <button type="submit" class="button button-dark">Solicitar reserva <span>↗</span></button>
        <span class="form-note">Escolha de 1 a 3 horas. A reserva aguarda confirmação da equipe e o pagamento é feito por quem reservou.</span>
    </form>
</section>
@endif
@endsection
