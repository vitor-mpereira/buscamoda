<?php

namespace App\Modules\Catalog\Import\Http;

use App\Models\User;
use App\Modules\Catalog\Actions\OfferPublication;
use App\Modules\Catalog\Import\Actions\ImportCatalog;
use App\Modules\Catalog\Import\Csv\CatalogCsvReader;
use App\Modules\Catalog\Import\Models\CatalogImport;
use App\Modules\Supplier\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogImportController
{
    public function __construct(private ImportCatalog $catalog, private OfferPublication $publication) {}

    public function index(Request $request): View|AnonymousResourceCollection
    {
        $imports = CatalogImport::with('supplier')->latest('id')->paginate(20);

        return $request->routeIs('api.*')
            ? CatalogImportResource::collection($imports)
            : view('admin.imports.index', [
                'imports' => $imports,
                'suppliers' => $this->publication->authorizedSuppliers(now())->orderBy('name')->get(['id', 'name']),
            ]);
    }

    public function store(Request $request): RedirectResponse|CatalogImportResource
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'csv' => ['required', 'file', 'max:'.CatalogCsvReader::MAX_KIB],
            'allow_unkeyed' => ['sometimes', 'boolean'],
        ]);
        $file = $request->file('csv');
        abort_unless($file instanceof UploadedFile, 422);
        $supplier = Supplier::findOrFail($data['supplier_id']);
        $import = $this->catalog->submit($this->actor($request), $supplier, $file->getContent(), $request->boolean('allow_unkeyed'));

        return $request->routeIs('api.*')
            ? new CatalogImportResource($import)
            : to_route('admin.imports.show', $import);
    }

    public function show(Request $request, CatalogImport $catalogImport): View|CatalogImportResource
    {
        return $request->routeIs('api.*')
            ? new CatalogImportResource($catalogImport)
            : view('admin.imports.show', ['import' => $catalogImport->load('supplier')]);
    }

    public function retry(Request $request, CatalogImport $catalogImport): RedirectResponse|CatalogImportResource
    {
        $result = $this->catalog->retry($this->actor($request), $catalogImport);

        return $request->routeIs('api.*')
            ? new CatalogImportResource($result)
            : to_route('admin.imports.show', $result)->with('notice', 'Reprocessamento concluído. Confira o relatório atualizado.');
    }

    public function report(CatalogImport $catalogImport): StreamedResponse
    {
        return response()->streamDownload(function () use ($catalogImport): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                return;
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['linha', 'resultado', 'campo', 'mensagem', 'oferta_id', 'codigo_interno'], ',', '"', '');
            if ($catalogImport->batch_error !== null) {
                fputcsv($stream, [$catalogImport->batch_error['line'], 'Arquivo rejeitado', 'csv', $catalogImport->batch_error['message'], '', ''], ',', '"', '');
            }
            foreach ($catalogImport->result_rows as $row) {
                $outcome = __('admin.import_outcome.'.$row['outcome']);
                if ($row['errors'] === []) {
                    fputcsv($stream, [$row['line'], $outcome, '', '', $row['offer_id'], $row['import_code']], ',', '"', '');
                } else {
                    foreach ($row['errors'] as $field => $errors) {
                        foreach ($errors as $error) {
                            fputcsv($stream, [$row['line'], $outcome, $field, $error, '', ''], ',', '"', '');
                        }
                    }
                }
            }
            fclose($stream);
        }, 'relatorio-importacao-'.$catalogImport->id.'.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return response()->download(base_path('docs/validation/catalog-template.csv'), 'modelo-catalogo.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        return $actor;
    }
}
