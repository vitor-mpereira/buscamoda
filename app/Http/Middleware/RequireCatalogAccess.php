<?php

namespace App\Http\Middleware;

use App\Modules\Identity\Actions\CatalogAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireCatalogAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('busca', 'ofertas/*', 'fornecedores', 'fornecedores/*', 'api/v1/search', 'api/v1/search/*', 'api/v1/catalog/*', 'feedback', 'eventos/contato')) {
            return $next($request);
        }

        $user = $request->user();
        if (! app(CatalogAccess::class)->allows($user)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $response = response()->json(['message' => $user === null ? 'Entre para consultar o catálogo.' : 'Seu acesso ao catálogo precisa de liberação ou renovação.'], $user === null ? 401 : 403);
            } else {
                $response = redirect()->route($user === null ? 'member.login' : 'member.account');
            }
        } else {
            $response = $next($request);
        }

        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, noarchive');

        return $response;
    }
}
