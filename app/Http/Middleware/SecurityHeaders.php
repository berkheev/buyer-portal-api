<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Заголовки безопасности для всех ответов API. */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        // В URL заявки есть ключ доступа — не передаём его другим сайтам через Referer.
        $response->headers->set('Referrer-Policy', 'no-referrer');
        // Реквизиты и счета не кешируем ни в браузере, ни на промежуточных прокси.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
