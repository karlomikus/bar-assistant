<?php

namespace Kami\Cocktail\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Kami\Cocktail\GenAI\AiProviders;
use Symfony\Component\HttpFoundation\Response;

class AiClassificationProviderIsConfigured
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (AiProviders::classification() === null) {
            abort(400, __('Classification AI provider not configured or not supported'));
        }

        return $next($request);
    }
}
