<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureOrganization;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

        $middleware->alias([
            'role' => CheckRole::class,
            'org' => EnsureOrganization::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Aksi Inertia yang ditolak aturan domain (konflik status, batas waktu, dsb.) kembali ke
        // halaman asal dengan pesan error yang tampil sebagai toast, seperti perilaku referensi.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->header('X-Inertia') && ! $request->isMethod('GET')
                && in_array($e->getStatusCode(), [409, 422, 429], true) && $e->getMessage() !== '') {
                // Aksi dari hook useMutation menampilkan error lewat callback komponennya sendiri.
                return back()->with($request->header('X-Koneksa-Action') ? 'actionError' : 'error', $e->getMessage());
            }

            return null;
        });
    })->create();
