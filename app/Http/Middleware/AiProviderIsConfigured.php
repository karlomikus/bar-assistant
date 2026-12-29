<?php

namespace Kami\Cocktail\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Kami\Cocktail\GenAI\AiProviders;
use Symfony\Component\HttpFoundation\Response;

class AiProviderIsConfigured
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provider = AiProviders::text();
        if ($provider === null) {
            abort(400, __('AI provider not configured or not supported'));
        }

        if (!AiProviders::supports(AiProviders::FEATURE_TEXT, $provider)) {
            abort(400, sprintf(
                __('AI provider "%s" does not support text generation. Supported providers: %s.'),
                $provider,
                implode(', ', AiProviders::supported(AiProviders::FEATURE_TEXT))
            ));
        }

        return $next($request);
    }
}
