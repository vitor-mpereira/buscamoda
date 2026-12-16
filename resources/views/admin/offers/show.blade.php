@extends('admin.layout')
@section('title', $offer->exists ? $offer->title : 'Nova oferta')
@if ($offer->exists)
    @push('scripts')
        @vite('resources/js/admin-media.ts')
    @endpush
@endif

@section('content')
    <a href="{{ route('admin.offers.index') }}">Voltar às ofertas</a>
    <div class="section-header"><h1>{{ $offer->exists ? $offer->title : 'Nova oferta' }}</h1></div>
    @if ($offer->exists)
        <section class="panel">
            <h2>Publicação</h2>
            <p>{{ __('admin.status.'.$offer->status) }} · {{ $visible ? 'Elegível para exibição' : 'Fora do catálogo público' }}</p>
            <p>Última confirmação {{ $offer->last_confirmed_at?->format('d/m/Y H:i') ?? '—' }} (UTC)</p>
            <p>Vencimento {{ $offer->expires_at?->format('d/m/Y H:i') ?? '—' }} (UTC)</p>
            @can('update', $offer)
                <form method="post" action="{{ route('admin.offers.publish', $offer) }}">
                    @csrf
                    <label class="confirmation">
                        <input type="checkbox" name="confirmed" value="1" required>
                        Confirmei as condições desta oferta com o fornecedor.
                    </label>
                    <button type="submit">{{ $offer->status === 'published' ? 'Confirmar novamente' : 'Publicar oferta' }}</button>
                </form>
                @if ($offer->status === 'published')
                    <form method="post" action="{{ route('admin.offers.pause', $offer) }}">
                        @csrf
                        <button class="secondary" type="submit">Pausar oferta</button>
                    </form>
                @endif
            @endcan
        </section>
    @endif

    @if ($offer->status !== 'archived')
        <section class="panel">
            <h2>Dados da oferta</h2>
            @if ($offer->status === 'published')
                <p>Alterações pausam a oferta publicada até que as condições sejam confirmadas novamente.</p>
            @endif
            <form class="fields" method="post" action="{{ $offer->exists ? route('admin.offers.update', $offer) : route('admin.offers.store') }}">
                @csrf
                @if ($offer->exists)
                    @method('PATCH')
                    <p>Fornecedor <a href="{{ route('admin.suppliers.show', $offer->supplier) }}">{{ $offer->supplier->name }}</a></p>
                @else
                    <label>Fornecedor
                        <select name="supplier_id" required>
                            <option value="">Selecione um fornecedor</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label>Categoria
                    <select name="category_id" required>
                        <option value="">Selecione uma categoria</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $offer->category_id) === (string) $category->id)>
                                {{ $category->name }}{{ $category->active ? '' : ' (inativa)' }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Título <input name="title" maxlength="255" value="{{ old('title', $offer->title) }}" required></label>
                <div class="fields columns">
                    <label>Identificador na URL
                        <input name="slug" maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug', $offer->slug) }}" required>
                    </label>
                    <label>SKU do fornecedor <input name="external_sku" maxlength="255" value="{{ old('external_sku', $offer->external_sku) }}"></label>
                </div>
                <label>Descrição <textarea name="description" maxlength="4000" rows="3">{{ old('description', $offer->description) }}</textarea></label>
                <div class="fields columns">
                    <label>Cor <input name="color" maxlength="255" value="{{ old('color', $offer->color) }}"></label>
                    <label>Material <input name="material" maxlength="255" value="{{ old('material', $offer->material) }}"></label>
                    <label>Tamanhos ou grade <input name="size_info" maxlength="255" value="{{ old('size_info', $offer->size_info) }}"></label>
                </div>
                <div class="fields columns">
                    <label>Preço por peça em centavos
                        <input type="number" name="unit_price_cents" min="0" max="2147483647" value="{{ old('unit_price_cents', $offer->unit_price_cents) }}">
                        <small>Exemplo: 3490 para R$ 34,90. Deixe em branco se for desconhecido.</small>
                    </label>
                    <label>Pedido mínimo em peças
                        <input type="number" name="min_order_qty" min="1" max="2147483647" value="{{ old('min_order_qty', $offer->min_order_qty) }}">
                        <small>Deixe em branco se for desconhecido.</small>
                    </label>
                </div>
                <div class="fields columns">
                    <label>Disponibilidade informada
                        <select name="availability">
                            @foreach (['unknown', 'available', 'unavailable'] as $availability)
                                <option value="{{ $availability }}" @selected(old('availability', $offer->availability) === $availability)>
                                    {{ __('admin.availability.'.$availability) }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>Data da informação (UTC)
                        <input type="datetime-local" name="observed_at" value="{{ old('observed_at', $offer->observed_at?->format('Y-m-d\TH:i')) }}">
                    </label>
                </div>
                <label>Página de origem <input type="url" name="source_url" maxlength="2048" value="{{ old('source_url', $offer->source_url) }}"></label>
                <button type="submit">Salvar oferta</button>
            </form>
        </section>
    @else
        <section class="panel">
            <h2>Oferta arquivada</h2>
            <p>{{ $offer->supplier->name }} · {{ $offer->category->name }}</p>
            @if ($offer->description)<p>{{ $offer->description }}</p>@endif
        </section>
    @endif

    @if ($offer->exists)
        <section class="panel">
            <h2>Fotos autorizadas</h2>
            @if (!$previewMedia)
                <p>Para enviar ou visualizar fotos, o fornecedor precisa estar ativo e com autorização vigente.</p>
            @endif
            @forelse ($offer->images as $image)
                <div class="separate fields">
                    <p>Referência da foto no CSV <code>foto:{{ $image->id }}</code></p>
                    @if ($previewMedia && $image->authorized_at)
                        <img class="photo-preview" src="{{ route('admin.offers.images.show', [$offer, $image]) }}" alt="Foto da oferta {{ $offer->title }}" loading="lazy">
                    @else
                        <p>Foto sem autorização vigente.</p>
                    @endif
                    @if ($previewMedia && $offer->status !== 'archived')
                        <details>
                            <summary>Substituir foto</summary>
                            @include('admin.offers.image-form', ['image' => $image])
                        </details>
                    @endif
                    <form method="post" action="{{ route('admin.offers.images.destroy', [$offer, $image]) }}">
                        @csrf
                        @method('DELETE')
                        <label class="confirmation"><input type="checkbox" required> Confirmo a remoção desta foto</label>
                        <button type="submit" class="secondary">Remover foto</button>
                    </form>
                </div>
            @empty
                <p>A oferta ainda não tem fotos.</p>
            @endforelse
            @if ($previewMedia && $offer->status !== 'archived')
                @include('admin.offers.image-form', ['image' => null])
            @endif
        </section>
        @can('delete', $offer)
            <section class="panel">
                <h2>Arquivamento</h2>
                <form method="post" action="{{ route('admin.offers.destroy', $offer) }}">
                    @csrf
                    @method('DELETE')
                    <label class="confirmation"><input type="checkbox" required> Confirmo o arquivamento da oferta</label>
                    <button type="submit" class="secondary">Arquivar oferta</button>
                </form>
            </section>
        @endcan
    @endif
@endsection
