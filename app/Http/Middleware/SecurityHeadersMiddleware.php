<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        $response = $next($request);

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (str_contains($contentType, 'text/html') && is_string($content = $response->getContent())) {
            $cleaned = preg_replace(
                '/(<input\s+type="hidden"\s+name="_token"\s+value="[^"]*")\s+autocomplete="off"(>)/i',
                '$1$2',
                $content
            );
            if (is_string($cleaned)) {
                $response->setContent($cleaned);
            }
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: https://server.arcgisonline.com https://*.tile.openstreetmap.org; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self' https://sandbox.vnpaytest.vn https://sandbox.vnpayment.vn; frame-ancestors 'self';"
        );

        return $response;
    }
}
