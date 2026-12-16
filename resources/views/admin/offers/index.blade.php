@extends('admin.layout')
@section('title', 'Ofertas')

@section('content')
    <div class="section-header">
        <h1>Ofertas</h1>
        <a class="button" href="{{ route('admin.offers.create') }}">Nova oferta</a>
    </div>
    <form class="filters" method="get" action="{{ route('admin.offers.index') }}">
        <label>Título da oferta
            <input type="search" name="q" value="{{ $search }}" maxlength="120">
        </label>
        <button type="submit" class="secondary">Buscar</button>
        @if ($search !== '')
            <a href="{{ route('admin.offers.index') }}">Limpar busca</a>
        @endif
    </form>
    @if ($offers->isEmpty())
        <p>Nenhuma oferta encontrada.</p>
    @else
        <div class="table-scroll" role="region" aria-label="Lista de ofertas" tabindex="0">
            <table>
                <thead>
                    <tr><th scope="col">Título</th><th scope="col">Fornecedor</th><th scope="col">Categoria</th><th scope="col">Situação</th><th scope="col">Vencimento (UTC)</th></tr>
                </thead>
                <tbody>
                    @foreach ($offers as $offer)
                        <tr>
                            <td><a href="{{ route('admin.offers.show', $offer) }}">{{ $offer->title }}</a></td>
                            <td>{{ $offer->supplier->name }}</td>
                            <td>{{ $offer->category->name }}</td>
                            <td>{{ __('admin.status.'.$offer->status) }}</td>
                            <td>{{ $offer->expires_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($offers->hasPages())
            <nav class="pagination" aria-label="Páginas de ofertas">
                @if ($offers->previousPageUrl())
                    <a href="{{ $offers->previousPageUrl() }}" rel="prev">Anterior</a>
                @endif
                <span>Página {{ $offers->currentPage() }} de {{ $offers->lastPage() }}</span>
                @if ($offers->nextPageUrl())
                    <a href="{{ $offers->nextPageUrl() }}" rel="next">Próxima</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
