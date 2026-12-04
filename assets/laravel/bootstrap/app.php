<?php

use App\Http\Middleware\CheckModulePermission;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
        $middleware->alias(['module' => CheckModulePermission::class]);
        $middleware->redirectUsersTo('/home');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $e, $request) {
            $status = $response->getStatusCode();
            $custom = in_array($status, [403, 404, 419, 503], true)
                || ($status === 500 && ! config('app.debug'));

            if ($custom && ! $request->expectsJson()) {
                return Inertia::render('Error', [
                    'status'   => $status,
                    'path'     => '/'.ltrim($request->path(), '/'),
                    'loggedIn' => (bool) $request->user(),
                ])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
