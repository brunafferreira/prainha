@extends('layout')
@section('title', 'Reservas — Prainha Vôlei')
@section('content')
<section class="dashboard">
    <div class="dash-head"><div><div class="eyebrow">AGENDA DA AREIA</div><h1>Reservas</h1><p>Confira os horários, valores e pagamentos dos clientes.</p></div><a href="{{ route('dashboard') }}" class="quiet-link">← Voltar ao painel</a></div>
    <div class="table-head"><div><div class="eyebrow">{{ $reservations->count() }} REGISTROS</div><h2>Agenda completa</h2></div></div>
    <div class="table-scroll"><table><thead><tr><th>QUADRA</th><th>CLIENTE</th><th>DATA E HORÁRIO</th><th>JOGADORES</th><th>VALOR</th><th>PAGAMENTO</th><th>RESERVA</th><th>AÇÕES</th></tr></thead><tbody>
    @forelse($reservations as $reservation)
        <tr>
            <td><b>{{ $reservation->court->name }}</b>@if($reservation->notes)<small>{{ $reservation->notes }}</small>@endif</td>
            <td>{{ $reservation->guest_name ?? $reservation->user?->name }}<small>{{ $reservation->guest_phone ?? $reservation->user?->phone ?? $reservation->guest_email ?? $reservation->user?->email }}</small></td>
            <td>{{ $reservation->start_at->format('d/m/Y H:i') }}<small>até {{ $reservation->end_at->format('H:i') }}</small></td>
            <td>{{ $reservation->players_count }}</td>
            <td>R$ {{ number_format((float) $reservation->total_price, 2, ',', '.') }}</td>
            <td>
                <span class="status status-payment-{{ $reservation->payment_status }}">{{ \App\Models\Reservation::PAYMENT_STATUSES[$reservation->payment_status] }}</span>
                <form method="post" action="{{ route('admin.reservations.payment', $reservation) }}" class="status-form">@csrf @method('PATCH')
                    <select name="payment_status" aria-label="Situação do pagamento">
                        @foreach(\App\Models\Reservation::PAYMENT_STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($reservation->payment_status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="text-button">Salvar</button>
                </form>
            </td>
            <td><span class="status status-{{ $reservation->status }}">{{ $reservation->status_label }}</span></td>
            <td class="actions-cell">
                <form method="post" action="{{ route('admin.reservations.update', $reservation) }}" class="status-form">@csrf @method('PATCH')
                    <select name="status" aria-label="Situação da reserva">
                        @foreach(\App\Models\Reservation::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($reservation->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="text-button">Salvar</button>
                </form>
                <details class="inline-edit">
                    <summary>Editar dados</summary>
                    <form method="post" action="{{ route('admin.reservations.details', $reservation) }}" class="manage-form">@csrf @method('PUT')
                        @php
                            $durationMinutes = (int) $reservation->start_at->diffInMinutes($reservation->end_at);
                            $durationHours = $durationMinutes % 60 === 0 ? (int) ($durationMinutes / 60) : 0;
                        @endphp
                        <div class="form-grid">
                            <label>Nome<input name="guest_name" value="{{ $reservation->guest_name ?? $reservation->user?->name }}" maxlength="255" required></label>
                            <label>Telefone<input name="guest_phone" value="{{ $reservation->guest_phone ?? $reservation->user?->phone }}" maxlength="30" required></label>
                            <label>E-mail<input name="guest_email" type="email" value="{{ $reservation->guest_email ?? $reservation->user?->email }}" maxlength="255"></label>
                            <label>Quadra<select name="court_id" required>@foreach($courts as $court)<option value="{{ $court->id }}" @selected($reservation->court_id == $court->id)>{{ $court->name }}{{ $court->is_active ? '' : ' (Inativa)' }}</option>@endforeach</select></label>
                            <label>Início<input type="datetime-local" name="start_at" value="{{ $reservation->start_at->format('Y-m-d\TH:i') }}" required></label>
                            <label>Duração<select name="duration_hours" required>
                                @if(!in_array($durationHours, [1, 2, 3], true))<option value="" selected disabled>Atual: {{ number_format($durationMinutes / 60, 1, ',', '.') }} h — escolha 1 a 3</option>@endif
                                @foreach(range(1, 3) as $hours)<option value="{{ $hours }}" @selected($durationHours === $hours)>{{ $hours }} {{ $hours === 1 ? 'hora' : 'horas' }}</option>@endforeach
                            </select></label>
                            <label>Jogadores<select name="players_count" required>@foreach(range(2, 8) as $count)<option value="{{ $count }}" @selected((int) $reservation->players_count === $count)>{{ $count }} jogadores</option>@endforeach</select></label>
                            <label class="wide-field">Observações<input name="notes" value="{{ $reservation->notes }}" maxlength="500"></label>
                        </div>
                        <button class="button button-dark small">Salvar alterações</button>
                    </form>
                </details>
                <form method="post" action="{{ route('admin.reservations.delete', $reservation) }}" onsubmit="return confirm('Excluir esta reserva permanentemente? Esta ação não pode ser desfeita.')">@csrf @method('DELETE')
                    <button class="text-button danger-text">Excluir</button>
                </form>
            </td>
        </tr>
    @empty<tr><td colspan="8" class="empty-row">Nenhuma reserva encontrada.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
