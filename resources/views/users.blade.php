@extends('layout')
@section('title', 'Jogadores — Prainha Vôlei')
@section('content')
<section class="dashboard">
    <div class="dash-head"><div><div class="eyebrow">COMUNIDADE DA PRAINHA</div><h1>Jogadores</h1><p>Contatos dos jogadores cadastrados na plataforma.</p></div><a href="{{ route('dashboard') }}" class="quiet-link">← Voltar ao painel</a></div>
    <div class="table-head"><div><div class="eyebrow">{{ $users->count() }} JOGADORES</div><h2>Jogadores cadastrados</h2></div></div>
    <div class="table-scroll"><table><thead><tr><th>NOME</th><th>E-MAIL</th><th>TELEFONE</th><th>CADASTRO</th></tr></thead><tbody>
    @forelse($users as $user)<tr><td><b>{{ $user->name }}</b></td><td>{{ $user->email }}</td><td>{{ $user->phone ?: '—' }}</td><td>{{ $user->created_at->format('d/m/Y') }}</td></tr>
    @empty<tr><td colspan="4" class="empty-row">Ainda não há jogadores cadastrados.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
