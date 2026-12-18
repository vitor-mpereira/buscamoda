<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · BuscaModa</title>
    @vite('resources/css/admin.css')
</head>
<body>
    <header class="admin-header"><a href="/">BuscaModa</a>
        @auth
            <form method="post" action="{{ route('member.logout') }}">@csrf<button>Sair</button></form>
        @endauth
    </header>
    <main>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
