<main id="catalog-initial">
    @isset($catalogOffer)
        <article>
            <h1>{{ $catalogOffer['title'] }}</h1>
            <p>{{ $catalogOffer['description'] }}</p>
            <p>
                @if ($catalogOffer['unit_price_cents'] !== null)
                    R$ {{ number_format($catalogOffer['unit_price_cents'] / 100, 2, ',', '.') }} por peça
                @else
                    Consulte o fornecedor para saber o preço.
                @endif
            </p>
            <p><a href="{{ route('public.suppliers.show', $catalogOffer['supplier']['slug'], false) }}">{{ $catalogOffer['supplier']['name'] }}</a></p>
        </article>
    @else
        <h1>{{ $catalogSupplier['name'] }}</h1>
        <p>{{ $catalogSupplier['city'] }} · {{ $catalogSupplier['state'] }}</p>
        <p>{{ $catalogSupplier['description'] }}</p>
        <h2>Ofertas disponíveis</h2>
        <ul>
            @foreach ($catalogOffers as $offer)
                <li><a href="{{ route('public.offers.show', $offer['slug'], false) }}">{{ $offer['title'] }}</a></li>
            @endforeach
        </ul>
    @endisset
</main>
