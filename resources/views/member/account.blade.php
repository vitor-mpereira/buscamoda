@extends('member.layout')
@section('title', 'Minha conta')
@section('content')
    <h1>Minha conta</h1>
    <p>{{ auth()->user()->name }}</p>
    @if (! auth()->user()->hasVerifiedEmail())
        <p>Confirme seu e-mail para manter os dados da sua conta verificados.</p>
        <form method="post" action="{{ route('verification.send') }}">@csrf<button>Reenviar confirmação</button></form>
    @endif
    @if (! auth()->user()->hasVerifiedEmail() && ! auth()->user()->isAdministrator())
        <p>Confirme seu e-mail para consultar o catálogo após a liberação do acesso.</p>
    @elseif ($allowed)
        <p>Acesso ao catálogo ativo.</p>
        <a href="/busca">Consultar catálogo</a>
    @else
        <p>Seu acesso ao catálogo precisa de liberação ou renovação pela administração.</p>
    @endif
@endsection
