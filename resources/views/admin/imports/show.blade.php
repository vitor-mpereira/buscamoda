@extends('admin.layout')
@section('title', 'Relatório do lote '.$import->id)

@section('content')
    <a href="{{ route('admin.imports.index') }}">Voltar às importações</a>
    <div class="section-header">
        <h1>Relatório do lote {{ $import->id }}</h1>
        <a class="button secondary" href="{{ route('admin.imports.report', $import) }}">Baixar relatório CSV</a>
    </div>
    <section class="panel">
        <h2>{{ $import->supplier->name }}</h2>
        <p>{{ __('admin.import_status.'.$import->status) }} · {{ $import->attempts }} {{ $import->attempts === 1 ? 'tentativa' : 'tentativas' }}</p>

        @if ($import->batch_error)
            <p class="errors" role="alert">Linha {{ $import->batch_error['line'] }}. {{ $import->batch_error['message'] }}</p>
            <p>Corrija o arquivo e abra uma nova importação.</p>
        @elseif ($import->totals)
            <p>{{ $import->totals['created'] }} criadas · {{ $import->totals['updated'] }} atualizadas ·
                {{ $import->totals['unchanged'] }} sem alterações · {{ $import->totals['rejected'] }} rejeitadas</p>
        @endif

        @if (!$import->batch_error && in_array($import->status, ['pending', 'partial', 'failed'], true))
            <p>Reprocesse este arquivo depois de corrigir uma dependência no sistema. Para corrigir campos do CSV, envie um novo arquivo e mantenha os SKUs ou códigos internos já atribuídos.</p>
            <form method="post" action="{{ route('admin.imports.retry', $import) }}">
                @csrf
                <button type="submit">Reprocessar pendências</button>
            </form>
        @endif
    </section>
    @if ($import->result_rows)
        <h2>Resultados por linha</h2>
        <div class="table-scroll" role="region" aria-label="Relatório por linha" tabindex="0">
            <table>
                <thead><tr><th scope="col">Linha</th><th scope="col">Resultado</th><th scope="col">Detalhe</th></tr></thead>
                <tbody>
                    @foreach ($import->result_rows as $row)
                        <tr>
                            <td>{{ $row['line'] }}</td>
                            <td>{{ __('admin.import_outcome.'.$row['outcome']) }}</td>
                            <td>
                                @if ($row['errors'])
                                    <ul>
                                        @foreach ($row['errors'] as $field => $messages)
                                            @foreach ($messages as $error)
                                                <li><code>{{ $field }}</code> · {{ $error }}</li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                @elseif ($row['offer_id'])
                                    <a href="{{ route('admin.offers.show', $row['offer_id']) }}">Ver oferta</a>
                                    @if ($row['import_code'])
                                        · Código interno <code>{{ $row['import_code'] }}</code>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
