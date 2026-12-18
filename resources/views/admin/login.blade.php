@extends('admin.layout')
@section('title', 'Entrar na administração')

@section('content')
    <div class="admin-login-back"><a href="{{ url('/') }}"><span aria-hidden="true">←</span> Voltar à página inicial</a></div>
    <section class="panel narrow">
        <h1>Entrar na administração</h1>
        <p class="page-description">Acesse o painel para gerenciar o catálogo e os lojistas.</p>
        <form method="post" action="{{ route('admin.login.store') }}" class="fields">
            @csrf
            <label>E-mail
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
            </label>
            <label>Senha
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button type="submit">Entrar</button>
        </form>
    </section>
@endsection
