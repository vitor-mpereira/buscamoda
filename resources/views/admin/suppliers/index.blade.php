@extends('admin.layout')
@section('title', 'Fornecedores')

@section('content')
    <div class="section-header">
        <h1>Fornecedores</h1>
        <a class="button" href="{{ route('admin.suppliers.create') }}">Novo fornecedor</a>
    </div>
    <form class="filters" method="get" action="{{ route('admin.suppliers.index') }}">
        <label>Nome do fornecedor
            <input type="search" name="q" value="{{ $search }}" maxlength="120">
        </label>
        <button type="submit" class="secondary">Buscar</button>
        @if ($search !== '')
            <a href="{{ route('admin.suppliers.index') }}">Limpar busca</a>
        @endif
    </form>
    @if ($suppliers->isEmpty())
        <p>Nenhum fornecedor encontrado.</p>
    @else
        <div class="table-scroll" role="region" aria-label="Lista de fornecedores" tabindex="0">
            <table>
                <thead>
                    <tr><th scope="col">Nome</th><th scope="col">Localização</th><th scope="col">Situação</th><th scope="col">Autorização</th></tr>
                </thead>
                <tbody>
                    @foreach ($suppliers as $supplier)
                        <tr>
                            <td><a href="{{ route('admin.suppliers.show', $supplier) }}">{{ $supplier->name }}</a></td>
                            <td>{{ $supplier->city }} · {{ $supplier->state }}</td>
                            <td>{{ __('admin.status.'.$supplier->status) }}</td>
                            <td>{{ __('admin.authorization.'.($supplier->authorizationHasExpired() ? 'expired' : $supplier->authorization_status)) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($suppliers->hasPages())
            <nav class="pagination" aria-label="Páginas de fornecedores">
                @if ($suppliers->previousPageUrl())
                    <a href="{{ $suppliers->previousPageUrl() }}" rel="prev">Anterior</a>
                @endif
                <span>Página {{ $suppliers->currentPage() }} de {{ $suppliers->lastPage() }}</span>
                @if ($suppliers->nextPageUrl())
                    <a href="{{ $suppliers->nextPageUrl() }}" rel="next">Próxima</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
