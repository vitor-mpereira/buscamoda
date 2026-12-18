<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Vanilla Fornecedores</title>
    @vite('resources/css/admin.css')
    @stack('scripts')
</head>
<body>
    <header class="admin-header">
        <a href="{{ route(auth()->check() ? 'admin.home' : 'admin.login') }}">Vanilla Fornecedores · Administração</a>
        @auth
            @can('access-admin')
                <nav class="admin-nav" aria-label="Administração">
                    <a href="{{ route('admin.home') }}" @if(request()->routeIs('admin.home')) aria-current="page" @endif>Visão geral</a>
                    <a href="{{ route('admin.suppliers.index') }}" @if(request()->routeIs('admin.suppliers.*')) aria-current="page" @endif>Fornecedores</a>
                    <a href="{{ route('admin.offers.index') }}" @if(request()->routeIs('admin.offers.*')) aria-current="page" @endif>Ofertas</a>
                    <a href="{{ route('admin.imports.index') }}" @if(request()->routeIs('admin.imports.*')) aria-current="page" @endif>Importações</a>
                    <a href="{{ route('admin.reports.index') }}" @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif>Denúncias</a>
                    <a href="{{ route('admin.metrics.index') }}" @if(request()->routeIs('admin.metrics.*')) aria-current="page" @endif>Métricas</a>
                    <a href="{{ route('admin.access.index') }}" @if(request()->routeIs('admin.access.*')) aria-current="page" @endif>Lojistas e acessos</a>
                    <a href="{{ route('search.results') }}">Ver catálogo</a>
                    <a href="/">Ver vitrine</a>
                </nav>
            @endcan
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="secondary" type="submit">Sair</button>
            </form>
        @endauth
    </header>
    <main>
        @auth
            @can('access-admin')
                <nav class="admin-breadcrumb" aria-label="Localização"><a href="{{ route('admin.home') }}">Administração</a><span aria-hidden="true">/</span><span aria-current="page">@yield('title')</span></nav>
            @endcan
        @endauth
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @if (session('notice'))
            <p class="notice" role="status">{{ session('notice') }}</p>
        @endif
        @if ($errors->any())
            <div class="errors" role="alert">
                <p>Confira os dados informados.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
