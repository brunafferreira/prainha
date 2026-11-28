@extends('layout')
@section('title', 'Painel — Prainha Vôlei')
@section('content')
<section class="dashboard">
    <div class="dash-head"><div><div class="eyebrow">CENTRAL DA PRAINHA</div><h1>Olá, {{ explode(' ', auth()->user()->name)[0] }} <span>✳</span></h1><p>Confira a agenda, os clientes e os pagamentos.</p></div><a class="button button-dark" href="{{ route('courts') }}">Fazer reserva <span>＋</span></a></div>
    @if(auth()->user()->is_admin)
        <div class="metric-grid"><div class="metric"><span>QUADRAS ATIVAS</span><strong>{{ $courtsCount }}</strong><small>prontas para jogar</small><i>▤</i></div><div class="metric"><span>CLIENTES</span><strong>{{ $customersCount }}</strong><small>pessoas que já reservaram</small><i>♙</i></div><div class="metric"><span>JOGOS DE HOJE</span><strong>{{ $todayCount }}</strong><small>{{ $pendingCount }} aguardando confirmação</small><i>↗</i></div></div>
        <div class="quick-links"><a href="{{ route('admin.courts') }}">Gerenciar quadras <span>→</span></a><a href="{{ route('reservations') }}">Gerenciar reservas e pagamentos <span>→</span></a><a href="{{ route('admin.team') }}">Gerenciar acessos da equipe <span>→</span></a></div>
    @endif
    <div class="table-head"><div><div class="eyebrow">MOVIMENTO RECENTE</div><h2>Reservas recentes</h2></div><a class="quiet-link" href="{{ route('reservations') }}">Ver todas →</a></div>
    <div class="table-scroll"><table><thead><tr><th>QUADRA</th><th>CLIENTE</th><th>INÍCIO</th><th>DURAÇÃO</th><th>VALOR</th><th>PAGAMENTO</th><th>SITUAÇÃO</th></tr></thead><tbody>
    @forelse($reservations as $reservation)
        <tr><td><b>{{ $reservation->court->name }}</b><small>{{ $reservation->players_count }} jogadores</small></td><td>{{ $reservation->guest_name ?? $reservation->user?->name }}<small>{{ $reservation->guest_phone ?? $reservation->user?->phone }}</small></td><td>{{ $reservation->start_at->format('d/m/Y H:i') }}</td><td>{{ $reservation->start_at->diffForHumans($reservation->end_at, true) }}</td><td>R$ {{ number_format((float) $reservation->total_price, 2, ',', '.') }}</td><td><span class="status status-payment-{{ $reservation->payment_status }}">{{ \App\Models\Reservation::PAYMENT_STATUSES[$reservation->payment_status] }}</span></td><td><span class="status status-{{ $reservation->status }}">{{ $reservation->status_label }}</span></td></tr>
    @empty<tr><td colspan="7" class="empty-row">Ainda não há reservas.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
