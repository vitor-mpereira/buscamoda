@extends('admin.layout')
@section('title', 'Denúncias')

@section('content')
    <h1>Denúncias de ofertas</h1>
    <nav aria-label="Status das denúncias">
        @foreach (['pending' => 'Pendentes', 'reviewed' => 'Revisadas', 'dismissed' => 'Arquivadas'] as $value => $label)
            <a href="{{ route('admin.reports.index', ['status' => $value]) }}" @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @php
        $reasons = ['price' => 'Preço incorreto', 'availability' => 'Disponibilidade incorreta', 'incorrect_info' => 'Dados incorretos', 'other' => 'Outro'];
    @endphp
    @forelse ($reports as $report)
        <article class="panel">
            <h2>{{ $report->offer_title ?? 'Oferta removida' }}</h2>
            @if ($report->offer_id)
                <p><a href="{{ route('admin.offers.show', $report->offer_id) }}">Ver oferta no catálogo</a></p>
            @endif
            <p>{{ $reasons[$report->reason_code] ?? $report->reason_code }}</p>
            @if ($report->message)
                <p>{{ $report->message }}</p>
            @endif
            @if ($status === 'pending')
                <form method="post" action="{{ route('admin.reports.update', $report->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" name="status" value="reviewed">Marcar como revisada</button>
                    <button type="submit" name="status" value="dismissed">Arquivar</button>
                </form>
            @endif
        </article>
    @empty
        <p>Nenhuma denúncia neste status.</p>
    @endforelse
    {{ $reports->links() }}
@endsection
