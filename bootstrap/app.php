<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureOrganization;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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

        // Halaman error bermerek (Inertia). 500/503 tetap memakai halaman debug saat lokal/testing.
        $exceptions->respond(function ($response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            $branded = in_array($status, [403, 404, 405, 419, 429], true)
                || (in_array($status, [500, 503], true) && ! app()->environment(['local', 'testing']));

            if (! $branded || $request->expectsJson() || $request->is('api/*')) {
                return $response;
            }

            // Pesan eksplisit dari abort(403, '...') ditampilkan; pesan bawaan framework (Inggris) dan 404/5xx memakai teks default halaman.
            $message = '';
            if ($status === 403 && $e instanceof HttpExceptionInterface) {
                $custom = trim($e->getMessage());
                $message = $custom !== '' && $custom !== 'This action is unauthorized.' ? $custom : '';
            }

            return Inertia::render('Error', ['status' => $status, 'message' => $message])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
