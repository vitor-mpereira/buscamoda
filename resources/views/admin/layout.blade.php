<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · BuscaModa Atacado</title>
    @vite('resources/css/admin.css')
</head>
<body>
    <header class="admin-header">
        <a href="{{ route(auth()->check() ? 'admin.suppliers.index' : 'admin.login') }}">BuscaModa Atacado · Administração</a>
        @auth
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
