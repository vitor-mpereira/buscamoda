@extends('member.layout')
@section('title', isset($token) ? 'Redefinir senha' : 'Recuperar senha')
@section('content')
    <section class="panel narrow">
        <h1>{{ isset($token) ? 'Redefinir senha' : 'Recuperar senha' }}</h1>
        <form method="post" action="{{ route(isset($token) ? 'password.update' : 'password.email') }}" class="fields">
            @csrf
            <label>E-mail <input type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="username" required></label>
            @isset($token)
                <input type="hidden" name="token" value="{{ $token }}">
                <label>Nova senha (mínimo de 16 caracteres) <input type="password" name="password" autocomplete="new-password" minlength="16" required></label>
                <label>Confirme a senha <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            @endisset
            <button>{{ isset($token) ? 'Salvar senha' : 'Enviar link' }}</button>
        </form>
    </section>
@endsection
