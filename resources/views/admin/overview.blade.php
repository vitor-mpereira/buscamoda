@extends('admin.layout')
@section('title', 'Visão geral')
@section('content')
    <h1>Visão geral</h1>
    <p class="page-description">Gerencie o catálogo e o acesso dos lojistas.</p>
    <div class="admin-module-grid">
        @foreach ([['admin.access.index', 'Lojistas e acessos', 'Consulte contas e libere ou revogue períodos de acesso.'], ['admin.suppliers.index', 'Fornecedores', 'Mantenha os cadastros, contatos e autorizações.'], ['admin.offers.index', 'Peças do catálogo', 'Cadastre peças, fotos e condições comerciais.'], ['admin.imports.index', 'Importações', 'Envie catálogos e acompanhe o processamento.'], ['admin.reports.index', 'Denúncias', 'Revise informações sinalizadas pelos lojistas.'], ['admin.metrics.index', 'Métricas', 'Acompanhe o uso do catálogo e das buscas.']] as [$route, $title, $description])
            <a class="panel admin-module" href="{{ route($route) }}"><h2>{{ $title }}</h2><p>{{ $description }}</p><span>Abrir módulo →</span></a>
        @endforeach
    </div>
@endsection
