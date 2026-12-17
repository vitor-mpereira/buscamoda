@extends('admin.layout')
@section('title', 'Métricas')

@section('content')
    <h1>Métricas</h1>
    <section class="panel">
        <h2>Catálogo</h2>
        <dl>
            <dt>Fornecedores ativos e autorizados</dt>
            <dd>{{ $activeSuppliers }}</dd>
            <dt>Ofertas públicas</dt>
            <dd>{{ $publicOffers }}</dd>
            <dt>Ofertas públicas confirmadas nos últimos 7 dias</dt>
            <dd>{{ $recentOffers }}</dd>
        </dl>
    </section>
    <section class="panel">
        <h2>Atividade nos últimos 30 dias</h2>
        <dl>
            <dt>Buscas iniciadas</dt>
            <dd>{{ $eventCounts->get('search_submitted', 0) }}</dd>
            <dt>Buscas concluídas com resultado</dt>
            <dd>{{ $coverage }} de {{ $eventCounts->get('search_completed', 0) }}</dd>
            <dt>Falhas registradas</dt>
            <dd>{{ $eventCounts->get('search_failed', 0) }}</dd>
            <dt>Visualizações de ofertas</dt>
            <dd>{{ $eventCounts->get('offer_viewed', 0) }}</dd>
            <dt>Cliques no contato do fornecedor</dt>
            <dd>{{ $eventCounts->get('supplier_contact_clicked', 0) }}</dd>
            <dt>Denúncias recebidas</dt>
            <dd>{{ $eventCounts->get('offer_reported', 0) }}</dd>
            @foreach (['text' => 'Busca por texto', 'image' => 'Busca por imagem até o primeiro resultado consultado'] as $type => $label)
                @if ($latencies->has($type))
                    <dt>{{ $label }} (P95)</dt>
                    <dd>{{ $latencies->get($type) }} ms</dd>
                @endif
            @endforeach
        </dl>
    </section>
    <section class="panel">
        <h2>Utilidade da busca nos últimos 30 dias</h2>
        @if ($responses > 0)
            <p>{{ number_format(100 * $useful / $responses, 1, ',', '.') }}% das avaliações foram positivas ({{ $useful }} de {{ $responses }}).</p>
        @else
            <p>Nenhuma avaliação no período.</p>
        @endif
    </section>
@endsection
