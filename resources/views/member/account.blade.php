@extends('member.layout')
@section('title', 'Minha conta')
@section('content')
    <div class="section-header"><div><h1>Minha conta</h1><p class="page-description">Confira seus dados e acompanhe seu acesso ao Vanilla Fornecedores.</p></div></div>
    <div class="account-grid">
        <section class="panel" aria-labelledby="profile-title">
            <h2 id="profile-title">Seus dados</h2>
            <dl class="account-details">
                <div><dt>Nome</dt><dd>{{ auth()->user()->name }}</dd></div>
                <div><dt>E-mail</dt><dd>{{ auth()->user()->email }}</dd></div>
                <div><dt>Perfil</dt><dd>{{ auth()->user()->isAdministrator() ? 'Administrador' : 'Lojista' }}</dd></div>
                <div><dt>Confirmação do e-mail</dt><dd>{{ auth()->user()->hasVerifiedEmail() ? 'Confirmado' : 'Pendente' }}</dd></div>
            </dl>
            @if (! auth()->user()->hasVerifiedEmail())
                <form method="post" action="{{ route('verification.send') }}">@csrf<button class="secondary">Reenviar confirmação</button></form>
            @endif
        </section>
        <section class="panel" aria-labelledby="access-title">
            <h2 id="access-title">Acesso ao catálogo</h2>
            @if (auth()->user()->isAdministrator())
                <p class="account-status">Acesso administrativo</p>
                <p>Seu perfil permite consultar o catálogo e administrar a plataforma.</p>
            @elseif (! auth()->user()->hasVerifiedEmail())
                <p class="account-status">Confirmação pendente</p>
                <p>Confirme seu e-mail para consultar o catálogo após a liberação do acesso.</p>
            @elseif ($allowed)
                <p class="account-status">Acesso ao catálogo ativo.</p>
                <p>Válido até {{ $expiresAt?->format('d/m/Y H:i') }} ({{ config('app.timezone') }}).</p>
            @else
                <p class="account-status">Acesso aguardando liberação</p>
                <p>Seu acesso ao catálogo precisa de liberação ou renovação pela administração.</p>
            @endif
            @if ($allowed)
                <div class="account-actions"><a class="button" href="{{ route('search.results') }}">Explorar catálogo</a><a href="{{ route('public.suppliers.index') }}">Consultar fornecedores</a></div>
            @endif
        </section>
    </div>
    @unless (auth()->user()->isAdministrator())
        <section class="panel">
            <h2>Planos de acesso</h2>
            <p>Todos os planos incluem o catálogo e as buscas por descrição e foto. O anual inclui uma sessão individual de mentoria.</p>
            <div class="admin-module-grid">
                @foreach (config('catalog_plans') as $plan)
                    <div><h3>{{ $plan['name'] }}</h3><p>R$ {{ number_format($plan['price_cents'] / 100, 2, ',', '.') }} pelo período</p>
                        @isset($plan['mentoring_minutes'])
                            <p>Inclui uma sessão individual de {{ $plan['mentoring_minutes'] }} minutos, focada em peças e fornecedores. Agendamento conforme disponibilidade, combinado com a administração.</p>
                        @endisset
                    </div>
                @endforeach
            </div>
            <p>Pagamento e renovação confirmados pela administração. A liberação é manual e o acesso termina na data informada na sua conta.</p>
        </section>
    @endunless
@endsection
