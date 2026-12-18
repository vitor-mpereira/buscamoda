<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        if ($request->is('admin', 'admin/*', 'api/*', 'busca', 'conta', 'entrar', 'cadastro', 'recuperar-senha', 'redefinir-senha/*', 'confirmar-email', 'confirmar-email/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        if ($request->is('conta', 'entrar', 'cadastro', 'recuperar-senha', 'redefinir-senha/*', 'confirmar-email', 'confirmar-email/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
