@extends('admin.layout')
@section('title', 'Acesso dos lojistas')

@section('content')
    <h1>Acesso dos lojistas</h1>
    <form method="get" action="{{ route('admin.access.index') }}" class="filters">
        <label>E-mail do lojista <input type="email" name="email" value="{{ $email }}"></label>
        <button type="submit">Buscar</button>
        <a href="{{ route('admin.access.index') }}">Limpar busca</a>
    </form>
    @forelse ($members as $member)
        <section class="panel">
            <h2>{{ $member->name }}</h2>
            <p>{{ $member->email }}</p>
            <p>Datas no fuso {{ config('app.timezone') }}. O acesso termina à meia-noite da data final.</p>
            <form method="post" action="{{ route('admin.access.store', $member) }}" class="fields">
                @csrf
                <label>Início <input type="date" name="starts_at" required></label>
                <label>Plano
                    <select name="plan" required>
                        @foreach (config('catalog_plans') as $key => $plan)
                            <option value="{{ $key }}">{{ $plan['name'] }} — R$ {{ number_format($plan['price_cents'] / 100, 2, ',', '.') }}{{ isset($plan['mentoring_minutes']) ? ' + mentoria individual de '.$plan['mentoring_minutes'].' min' : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <p>Vencimento calculado a partir da data inicial. O anual termina na mesma data do ano seguinte, com ajuste para 28/02 em anos sem 29/02. Confirme o pagamento antes de liberar.</p>
                <label>Motivo <input name="reason" maxlength="230" required></label>
                <button type="submit">Conceder acesso</button>
            </form>
            @foreach ($grants->get($member->id, collect()) as $grant)
                <p>{{ $grant->starts_at }} até {{ $grant->ends_at }} — {{ $grant->reason }}</p>
                @if ($grant->revoked_at)
                    <p>Revogado em {{ $grant->revoked_at }}</p>
                @else
                    <form method="post" action="{{ route('admin.access.destroy', $grant->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Revogar esta concessão</button>
                    </form>
                @endif
            @endforeach
        </section>
    @empty
        <p>Nenhum lojista encontrado.</p>
    @endforelse
    {{ $members->links() }}
@endsection
