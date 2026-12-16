@extends('admin.layout')
@section('title', 'Importações')

@section('content')
    <h1>Importações</h1>
    <section class="panel">
        <h2>Importar catálogo CSV</h2>
        <a href="{{ route('admin.imports.template') }}">Baixar modelo CSV</a>
        @if ($suppliers->isEmpty())
            <p>Ative um fornecedor e registre uma autorização vigente para enviar o catálogo.</p>
            <a href="{{ route('admin.suppliers.index') }}">Ver fornecedores</a>
        @else
            <p>Use CSV em UTF-8 com vírgulas e o cabeçalho do modelo. O arquivo pode ter até 200 ofertas e 2 MB.</p>
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.imports.store') }}" class="fields">
                @csrf
                <label>Fornecedor autorizado
                    <select name="supplier_id" required>
                        <option value="">Selecione um fornecedor</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Arquivo CSV <input type="file" name="csv" accept=".csv,text/csv" required></label>
                <label class="confirmation">
                    <input type="checkbox" name="allow_unkeyed" value="1" @checked(old('allow_unkeyed'))>
                    Confirmo que as linhas sem SKU são ofertas novas.
                </label>
                <button type="submit">Processar CSV</button>
            </form>
        @endif
    </section>
    <h2>Histórico</h2>
    @if ($imports->isEmpty())
        <p>Nenhum catálogo processado.</p>
    @else
        <div class="table-scroll" role="region" aria-label="Histórico de importações" tabindex="0">
            <table>
                <thead><tr><th scope="col">Lote</th><th scope="col">Fornecedor</th><th scope="col">Situação</th><th scope="col">Linhas rejeitadas</th></tr></thead>
                <tbody>
                    @foreach ($imports as $import)
                        <tr>
                            <td><a href="{{ route('admin.imports.show', $import) }}">Lote {{ $import->id }}</a></td>
                            <td>{{ $import->supplier->name }}</td>
                            <td>{{ __('admin.import_status.'.$import->status) }}</td>
                            <td>{{ $import->totals['rejected'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($imports->hasPages())
            <nav class="pagination" aria-label="Páginas de importações">
                @if ($imports->previousPageUrl())
                    <a href="{{ $imports->previousPageUrl() }}" rel="prev">Anterior</a>
                @endif
                <span>Página {{ $imports->currentPage() }} de {{ $imports->lastPage() }}</span>
                @if ($imports->nextPageUrl())
                    <a href="{{ $imports->nextPageUrl() }}" rel="next">Próxima</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
