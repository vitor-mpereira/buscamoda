<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Vanilla Fornecedores</title>
    @vite('resources/css/admin.css')
</head>
<body>
    <header class="admin-header"><a href="{{ auth()->check() ? route('search.results') : url('/') }}">Vanilla Fornecedores</a>
        @auth
            @can('access-admin')
                <a href="{{ route('admin.home') }}">Painel administrativo</a>
            @endcan
            <form method="post" action="{{ route('member.logout') }}">@csrf<button>Sair</button></form>
        @endauth
    </header>
    <main>
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
