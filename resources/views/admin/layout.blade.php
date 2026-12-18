<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · BuscaModa Atacado</title>
    @vite('resources/css/admin.css')
    @stack('scripts')
</head>
<body>
    <header class="admin-header">
        <a href="{{ route(auth()->check() ? 'admin.suppliers.index' : 'admin.login') }}">BuscaModa Atacado · Administração</a>
        @auth
            @can('access-admin')
                <nav class="admin-nav" aria-label="Administração">
                    <a href="{{ route('admin.suppliers.index') }}" @if(request()->routeIs('admin.suppliers.*')) aria-current="page" @endif>Fornecedores</a>
                    <a href="{{ route('admin.offers.index') }}" @if(request()->routeIs('admin.offers.*')) aria-current="page" @endif>Ofertas</a>
                    <a href="{{ route('admin.imports.index') }}" @if(request()->routeIs('admin.imports.*')) aria-current="page" @endif>Importações</a>
                    <a href="{{ route('admin.reports.index') }}" @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif>Denúncias</a>
                    <a href="{{ route('admin.metrics.index') }}" @if(request()->routeIs('admin.metrics.*')) aria-current="page" @endif>Métricas</a>
                    <a href="{{ route('admin.access.index') }}" @if(request()->routeIs('admin.access.*')) aria-current="page" @endif>Acesso dos lojistas</a>
                </nav>
            @endcan
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="secondary" type="submit">Sair</button>
            </form>
        @endauth
    </header>
    <main>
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
