@extends('layout')
@section('title', 'Equipe — Prainha Vôlei')
@section('content')
<section class="dashboard">
    <div class="dash-head"><div><div class="eyebrow">ADMINISTRAÇÃO</div><h1>Acessos da equipe</h1><p>Crie contas administrativas para as pessoas responsáveis pela Prainha.</p></div><a href="{{ route('dashboard') }}" class="quiet-link">← Voltar ao painel</a></div>
    <details class="form-panel" open>
        <summary>＋ Criar conta da equipe</summary>
        <form method="post" action="{{ route('admin.team.create') }}" class="manage-form">@csrf
            <div class="form-grid">
                <label>Nome completo<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255"></label>
                <label>E-mail<input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255"></label>
                <label>Senha<input name="password" type="password" autocomplete="new-password" minlength="8" required></label>
                <label>Confirme a senha<input name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></label>
            </div>
            <button class="button button-dark">Criar acesso <span>↗</span></button>
        </form>
    </details>
    <div class="table-head"><div><div class="eyebrow">{{ $teamMembers->count() }} CONTAS</div><h2>Equipe cadastrada</h2></div></div>
    <div class="table-scroll"><table><thead><tr><th>NOME</th><th>E-MAIL</th><th>CRIADA EM</th><th>AÇÕES</th></tr></thead><tbody>
        @foreach($teamMembers as $member)
            <tr>
                <td><b>{{ $member->name }}</b></td>
                <td>{{ $member->email }}</td>
                <td>{{ $member->created_at->format('d/m/Y') }}</td>
                <td>
                    @if((int) $member->id === (int) auth()->id())
                        <span class="form-note">Sua conta</span>
                    @else
                        <form method="post" action="{{ route('admin.team.delete', $member) }}" onsubmit="return confirm('Excluir esta conta de administrador? O histórico de reservas será mantido.')">@csrf @method('DELETE')
                            <button class="text-button danger-text">Excluir administrador</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    @if($teamMembers->isEmpty())<tr><td colspan="4" class="empty-row">Nenhuma conta da equipe cadastrada.</td></tr>@endif
    </tbody></table></div>
</section>
@endsection
