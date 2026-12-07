<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // camera=(self): scanner check-in & POS butuh getUserMedia dari origin
        // sendiri; geolocation/mikrofon tetap diblokir (tidak dipakai fitur apa pun).
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; ".
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://app.sandbox.midtrans.com https://app.midtrans.com; ".
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; ".
            "img-src 'self' data: blob: https://images.unsplash.com; ".
            "font-src 'self' data: https://cdn.jsdelivr.net; ".
            "connect-src 'self' https://cdn.jsdelivr.net https://app.sandbox.midtrans.com https://app.midtrans.com; ".
            'frame-src https://app.sandbox.midtrans.com https://app.midtrans.com https://www.google.com; '.
            "frame-ancestors 'self'; ".
            "base-uri 'self'; ".
            "form-action 'self'"
        );

        return $response;
    }
}
