<?php

use App\Http\Middleware\CookiePerangkat;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\WajibPeran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [CookiePerangkat::class, HandleInertiaRequests::class]);
        // Harus sebelum throttle, supaya respons 429 pun memberi cookie perangkat.
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: CookiePerangkat::class);
        $middleware->alias(['peran' => WajibPeran::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->peran->beranda());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            // Pembatas berjalan sebelum HandleInertiaRequests, jadi root view diatur di sini.
            Inertia::setRootView('inertia');

            return Inertia::render('terlalu-banyak', ['detik' => (int) ($e->getHeaders()['Retry-After'] ?? 60)])
                ->toResponse($request)
                ->setStatusCode(429)
                ->withHeaders($e->getHeaders());
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
