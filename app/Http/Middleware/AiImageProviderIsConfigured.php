<?php

namespace Kami\Cocktail\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Kami\Cocktail\GenAI\AiProviders;
use Symfony\Component\HttpFoundation\Response;

class AiImageProviderIsConfigured
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provider = AiProviders::images();
        if ($provider === null) {
            abort(400, __('Image AI provider not configured or not supported'));
        }

        if (!AiProviders::supports(AiProviders::FEATURE_IMAGES, $provider)) {
            abort(400, sprintf(
                __('AI provider "%s" does not support image generation. Supported providers: %s.'),
                $provider,
                implode(', ', AiProviders::supported(AiProviders::FEATURE_IMAGES))
            ));
        }

        return $next($request);
    }
}
