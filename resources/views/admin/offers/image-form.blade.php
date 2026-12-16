<form data-photo-upload class="fields" method="post" enctype="multipart/form-data"
    action="{{ $image ? route('admin.offers.images.replace', [$offer, $image]) : route('admin.offers.images.store', $offer) }}">
    @csrf
    <label>{{ $image ? 'Nova foto' : 'Foto' }}
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
        <small>JPEG, PNG ou WebP, com até 8 MB e 20 megapixels.</small>
    </label>
    <img class="photo-preview" data-photo-preview alt="Prévia da foto selecionada" hidden>
    <label>Origem ou referência privada da foto
        <input name="origin" maxlength="255" required>
    </label>
    <label>Ordem
        <input type="number" name="sort_order" min="0" max="2147483647" value="{{ $image?->sort_order ?? 0 }}" required>
    </label>
    <label class="confirmation">
        <input type="checkbox" name="authorized" value="1" required>
        Confirmo que o fornecedor autorizou o uso desta foto no catálogo.
    </label>
    <button type="submit">{{ $image ? 'Substituir foto' : 'Adicionar foto' }}</button>
</form>
