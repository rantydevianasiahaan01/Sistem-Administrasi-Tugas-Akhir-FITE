<?php

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\Reason;
use App\Shared\Http\Middleware\ForceHttps;
use App\Shared\Http\Middleware\SecurityHeaders;
use App\Shared\Http\Middleware\WaktuPermintaanLokal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // K-04 (ANALISIS-KRIPTOGRAFI): di belakang reverse proxy yang mengakhiri TLS, header X-Forwarded-* dari
        // proxy tepercaya dipakai agar $request->secure() benar (ForceHttps tidak berputar, signed URL ber-skema https).
        // TRUSTED_PROXIES: kosong = tidak ada; "*" = semua (hanya bila app tidak terjangkau langsung); atau daftar IP/CIDR.
        $proxies = trim((string) env('TRUSTED_PROXIES', ''));
        if ($proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Global, paling awal (Route API §18.1 langkah 1). Nonaktif sampai S6.
        $middleware->prepend(ForceHttps::class);
        // Header keamanan dasar untuk semua respons (NFR-06).
        $middleware->append(SecurityHeaders::class);
        // Waktu proses per permintaan di server lokal saja (Server-Timing + baris terminal).
        $middleware->append(WaktuPermintaanLokal::class);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kesalahan aturan bisnis dari kontrak (Spesifikasi Kontrak §2.3–2.4)
        $exceptions->render(function (ContractException $e, Request $request) {
            if (! $request->expectsJson()) {
                $titles = [403 => 'Akses ditolak', 404 => 'Tidak ditemukan', 409 => 'Konflik data', 422 => 'Data tidak valid'];

                return response()->view('errors.layout', [
                    'code' => (string) $e->httpStatus(),
                    'title' => $titles[$e->httpStatus()] ?? 'Terjadi kesalahan',
                    'message' => $e->getMessage(),
                ], $e->httpStatus());
            }

            return response()->json([
                'message' => $e->getMessage(),
                'reasons' => array_map(
                    fn (Reason $r) => ['code' => $r->code, 'message' => $r->message, 'student_id' => $r->studentId],
                    $e->reasons,
                ),
            ], $e->httpStatus());
        });

        // Halaman 403 web: pastikan pesan abort(403, $msg) selalu tampil (DEF-M04-001)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 403 || $request->expectsJson()) {
                return null;
            }

            return response()->view('errors.403', ['exception' => $e], 403, $e->getHeaders());
        });

        // Constraint database tidak boleh menjadi 500 (architect.md §6.3)
        $exceptions->render(function (QueryException $e, Request $request) {
            $status = match ($e->errorInfo[0] ?? null) {
                '23505' => 409,   // unique_violation
                '23503' => 409,   // foreign_key_violation (RESTRICT: data masih dipakai)
                '23514' => 422,   // check_violation
                default => null,
            };

            if ($status === null) {
                return null;      // biarkan handler bawaan
            }

            $message = match ($e->errorInfo[0]) {
                '23505' => 'Data bentrok dengan data yang sudah ada.',
                '23503' => 'Data masih dipakai oleh data lain sehingga tidak dapat diubah atau dihapus.',
                default => 'Data tidak memenuhi aturan.',
            };

            return $request->expectsJson()
                ? response()->json(['message' => $message], $status)
                : back()->withErrors(['database' => $message])->withInput();
        });
    })
    ->create();
