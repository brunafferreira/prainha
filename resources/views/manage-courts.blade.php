@extends('layout')
@section('title', 'Gerenciar quadras — Prainha Vôlei')
@section('content')
<section class="dashboard">
    <div class="dash-head"><div><div class="eyebrow">ADMINISTRAÇÃO</div><h1>Quadras</h1><p>Cadastre os espaços e controle a disponibilidade. O valor é fixo em R$ 35,00 por hora.</p></div><a href="{{ route('dashboard') }}" class="quiet-link">← Voltar ao painel</a></div>
    <details class="form-panel" open><summary>＋ Cadastrar quadra</summary><form method="post" action="{{ route('admin.courts.create') }}" class="manage-form">@csrf
        <div class="form-grid"><label>Nome<input name="name" required maxlength="100" value="{{ old('name') }}" placeholder="Ex.: Quadra 1"></label><label>Valor por hora<strong class="fixed-rate">R$ {{ number_format($hourlyRate, 2, ',', '.') }}</strong></label><label>Disponibilidade<select name="is_active" required><option value="1">Ativa</option><option value="0">Inativa</option></select></label><label class="wide-field">Descrição<input name="description" maxlength="500" value="{{ old('description') }}" placeholder="Detalhes da quadra"></label></div>
        <button class="button button-dark">Cadastrar quadra <span>↗</span></button>
    </form></details>
    <div class="table-head"><div><div class="eyebrow">{{ $courts->count() }} QUADRAS</div><h2>Espaços cadastrados</h2></div></div>
    <div class="table-scroll"><table><thead><tr><th>QUADRA</th><th>VALOR / HORA</th><th>SITUAÇÃO</th><th>AÇÕES</th></tr></thead><tbody>
    @forelse($courts as $court)
        <tr><td><b>{{ $court->name }}</b><small>{{ $court->description }}</small></td><td>R$ {{ number_format($hourlyRate, 2, ',', '.') }}</td><td><span class="status {{ $court->is_active ? 'status-confirmed' : 'status-cancelled' }}">{{ $court->is_active ? 'Ativa' : 'Inativa' }}</span></td><td><details class="inline-edit"><summary>Editar</summary><form method="post" action="{{ route('admin.courts.update', $court) }}" class="manage-form">@csrf @method('PUT')
            <div class="form-grid"><label>Nome<input name="name" value="{{ $court->name }}" required maxlength="100"></label><label>Valor por hora<strong class="fixed-rate">R$ {{ number_format($hourlyRate, 2, ',', '.') }}</strong></label><label>Disponibilidade<select name="is_active" required><option value="1" @selected($court->is_active)>Ativa</option><option value="0" @selected(!$court->is_active)>Inativa</option></select></label><label class="wide-field">Descrição<input name="description" value="{{ $court->description }}" maxlength="500"></label></div><button class="button button-dark small">Salvar alterações</button>
        </form></details></td></tr>
    @empty<tr><td colspan="4" class="empty-row">Nenhuma quadra cadastrada.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
