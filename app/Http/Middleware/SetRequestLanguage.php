<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetRequestLanguage
{
    /** @param Closure(Request):Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->getPreferredLanguage(['en', 'zh_CN', 'cs', 'de', 'fi', 'fr', 'hr', 'it', 'nl', 'pl', 'sv']);
        app()->setLocale($locale);

        $response = $next($request);
        $response->setVary('Accept-Language', false);
        $response->headers->set('Content-Language', str_replace('_', '-', app()->getLocale()));

        return $response;
    }
}
