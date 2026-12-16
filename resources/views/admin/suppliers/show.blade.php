@extends('admin.layout')
@section('title', $supplier->exists ? $supplier->name : 'Novo fornecedor')

@section('content')
    <a href="{{ route('admin.suppliers.index') }}">Voltar aos fornecedores</a>
    <div class="section-header">
        <h1>{{ $supplier->exists ? $supplier->name : 'Novo fornecedor' }}</h1>
    </div>

    @if ($supplier->status === 'archived')
        <section class="panel">
            <h2>Fornecedor arquivado</h2>
            <p>{{ $supplier->city }} · {{ $supplier->state }}</p>
            <p>Identificador {{ $supplier->slug }}</p>
            @if ($supplier->description)
                <p>{{ $supplier->description }}</p>
            @endif
        </section>
    @else
        <section class="panel">
            <h2>Dados do fornecedor</h2>
            <form class="fields" method="post" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}">
                @csrf
                @if ($supplier->exists)
                    @method('PATCH')
                @endif
                <label>Nome <input name="name" maxlength="255" value="{{ old('name', $supplier->name) }}" required></label>
                <label>Identificador na URL
                    <input name="slug" maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug', $supplier->slug) }}" required>
                    <small>Use letras minúsculas, números e hífens.</small>
                </label>
                <div class="fields columns">
                    <label>Cidade <input name="city" maxlength="255" value="{{ old('city', $supplier->city) }}" required></label>
                    <label>UF <input name="state" maxlength="2" pattern="[A-Z]{2}" value="{{ old('state', $supplier->state) }}" required></label>
                </div>
                <label>Bairro <input name="neighborhood" maxlength="255" value="{{ old('neighborhood', $supplier->neighborhood) }}"></label>
                <label>Descrição <textarea name="description" maxlength="4000" rows="3">{{ old('description', $supplier->description) }}</textarea></label>
                <div class="fields columns">
                    <label>Canal oficial
                        <select name="contact_type">
                            <option value="">Não informado</option>
                            <option value="email" @selected(old('contact_type', $supplier->contact_type) === 'email')>E-mail</option>
                            <option value="whatsapp" @selected(old('contact_type', $supplier->contact_type) === 'whatsapp')>WhatsApp</option>
                        </select>
                    </label>
                    <label>Contato oficial
                        <input name="official_contact" maxlength="255" value="{{ old('official_contact', $supplier->official_contact) }}">
                        <small>Para WhatsApp, use o número com DDI, como +5511912345678.</small>
                    </label>
                </div>
                <label>Situação
                    <select name="status">
                        @foreach (['draft', 'active', 'suspended'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $supplier->status) === $status)>{{ __('admin.status.'.$status) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Salvar fornecedor</button>
            </form>
        </section>
    @endif

    @if ($supplier->exists)
        <section class="panel">
            <h2>Autorização de catálogo</h2>
            <p>Situação atual <strong>{{ __('admin.authorization.'.($supplier->authorizationHasExpired() ? 'expired' : $supplier->authorization_status)) }}</strong></p>
            @if ($supplier->authorization_reference)
                <p>Referência privada <strong>{{ $supplier->authorization_reference }}</strong></p>
            @endif
            @if ($supplier->authorization_expires_at)
                <p>Vencimento {{ $supplier->authorization_expires_at->format('d/m/Y') }} (UTC)</p>
            @endif
            @can('manageAuthorization', $supplier)
                <form class="fields" method="post" action="{{ route('admin.suppliers.authorization', $supplier) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="authorization_status" value="authorized">
                    <label>Referência da autorização
                        <input name="authorization_reference" maxlength="255" value="{{ $supplier->authorization_reference }}" required>
                        <small>Use o identificador do documento mantido em local privado.</small>
                    </label>
                    <label>Data de vencimento (opcional)
                        <input type="date" name="authorization_expires_at" value="{{ old('authorization_expires_at', $supplier->authorization_expires_at?->toDateString()) }}">
                        <small>A vigência termina no início da data informada, em UTC.</small>
                    </label>
                    <button type="submit">Registrar autorização</button>
                </form>
                @if ($supplier->authorization_status === 'authorized')
                    <form class="separate" method="post" action="{{ route('admin.suppliers.authorization', $supplier) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="authorization_status" value="revoked">
                        <button type="submit" class="secondary">Revogar autorização</button>
                    </form>
                @endif
            @endcan
        </section>

        @can('delete', $supplier)
            <section class="panel">
                <h2>Arquivamento</h2>
                <p>O fornecedor fica somente para consulta na administração e os registros vinculados são preservados.</p>
                <form method="post" action="{{ route('admin.suppliers.destroy', $supplier) }}">
                    @csrf
                    @method('DELETE')
                    <label class="confirmation"><input type="checkbox" required> Confirmo o arquivamento</label>
                    <button type="submit" class="secondary">Arquivar fornecedor</button>
                </form>
            </section>
        @endcan
    @endif
@endsection
