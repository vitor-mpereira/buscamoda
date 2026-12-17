<!doctype html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="{{ config('app.public_indexing') && isset($canonical) ? 'index, follow' : 'noindex' }}">
        <title>{{ $pageTitle ?? config('app.name') }}</title>
        @isset($pageDescription)
            <meta name="description" content="{{ $pageDescription }}">
            <meta property="og:description" content="{{ $pageDescription }}">
        @endisset
        @isset($canonical)
            <link rel="canonical" href="{{ $canonical }}">
            <meta property="og:url" content="{{ $canonical }}">
            <meta property="og:title" content="{{ $pageTitle }}">
        @endisset
        @vite('resources/js/app.ts')
        @inertiaHead
    </head>
    <body>
        @if (isset($catalogOffer) || isset($catalogSupplier))
            @include('catalog-initial')
        @endif
        @inertia
    </body>
</html>
