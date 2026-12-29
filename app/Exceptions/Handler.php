<?php

namespace Kami\Cocktail\Exceptions;

use Throwable;
use Sentry\Laravel\Integration;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    #[\Override]
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            Integration::captureUnhandledException($e);
        });

        $this->renderable(function (AuthenticationException $e, $request) {
            if (!app()->isLocale('en') && $request->expectsJson()) {
                return response()->json(['message' => __('Unauthenticated.')], 401);
            }
        });

        $this->renderable(function (HttpException $e, $request) {
            $status = $e->getStatusCode();
            if (!app()->isLocale('en') && $request->expectsJson() && in_array($status, [400, 401, 409, 413, 429, 500, 503], true)) {
                $message = $e->getMessage();
                if ($message === '' || $status === 429) {
                    $message = __(Response::$statusTexts[$status]);
                }

                return response()->json(['message' => $message], $status, $e->getHeaders());
            }

            if ($e->getStatusCode() === 403) {
                return response()->json([
                    'type' => 'api_error',
                    'message' => __('You are not authorized for this action.'),
                ], 403);
            }
        });

        $this->renderable(fn (NotFoundHttpException $e, $request) => response()->json([
            'type' => 'api_error',
            'message' => !app()->isLocale('en') && $request->is('api/auth/register') && !config('bar-assistant.allow_registration')
                ? __('Registrations are disabled.')
                : __('Resource not found.'),
        ], 404));

        $this->renderable(fn (MethodNotAllowedHttpException $e, $request) => response()->json([
            'type' => 'api_error',
            'message' => !app()->isLocale('en') ? __('Method Not Allowed') : $e->getMessage(),
        ], 405, $e->getHeaders()));
    }
}
