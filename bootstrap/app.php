<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 1. Percayai proxy (Nginx/Apache/Cloudflare) untuk mendeteksi HTTPS & IP asli
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        // 2. Kecualikan webhook Midtrans dari pemeriksaan CSRF token
        $middleware->validateCsrfTokens(except: [
            'midtrans/callback',
        ]);

        // 3. Daftarkan alias middleware role admin dan status akun aktif
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'active' => EnsureActiveUser::class,
        ]);

        // 4. Arahkan tamu yang belum login ke halaman login Admin atau Pelanggan sesuai prefix URL
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });

        // 5. Arahkan pengguna yang sudah login ketika mengakses rute guest sesuai perannya
        $middleware->redirectUsersTo(function (Request $request): string {
            if ($request->user()?->isAdmin()) {
                return route('admin.dashboard');
            }

            return route('dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $message = 'Ukuran foto atau berkas yang diunggah melebihi batas maksimal server. Gunakan gambar dengan ukuran lebih kecil.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return redirect()->to(url()->previous() ?: route('home'))
                ->with('error', $message);
        });
    })->create();
