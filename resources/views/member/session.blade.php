@extends('member.layout')
@section('title', $register ? 'Criar conta' : 'Entrar')
@section('content')
    <section class="panel narrow">
        <h1>{{ $register ? 'Criar conta de lojista' : 'Entrar na sua conta' }}</h1>
        <form method="post" action="{{ route($register ? 'member.register.store' : 'member.login.store') }}" class="fields">
            @csrf
            @if ($register)
                <label>Nome <input name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required></label>
            @endif
            <label>E-mail <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Senha <input type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if ($register) minlength="16" @endif required></label>
            @if ($register)
                <p>Use pelo menos 16 caracteres. A criação da conta permite acompanhar seu acesso ao catálogo.</p>
                <label>Confirme a senha <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            @endif
            <button>{{ $register ? 'Criar conta' : 'Entrar' }}</button>
        </form>
        <a href="{{ route($register ? 'member.login' : 'member.register') }}">{{ $register ? 'Já tenho conta' : 'Criar conta' }}</a>
        <a href="{{ route('password.request') }}">Esqueci minha senha</a>
    </section>
@endsection
