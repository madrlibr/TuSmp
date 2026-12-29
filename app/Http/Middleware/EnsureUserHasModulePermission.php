<?php

namespace App\Http\Middleware;

use App\Services\Rbac\HakAksesService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasModulePermission
{
    /**
     * Handle an incoming request by checking module CRUD permission.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $modul, ?string $aksi = null): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk modul ini.');
        }

        $aksi ??= $this->inferAction($request);
        $daftarModul = explode('|', $modul);
        $daftarAksi = explode('|', $aksi);
        $service = app(HakAksesService::class);

        foreach ($daftarModul as $kodeModul) {
            if ($service->canAny($user, trim($kodeModul), $daftarAksi)) {
                return $next($request);
            }
        }

        abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk modul ini.');
    }

    /**
     * Infer the CRUD action from the HTTP method when not explicitly given.
     */
    private function inferAction(Request $request): string
    {
        return match (true) {
            $request->isMethod('POST') => 'create',
            $request->isMethod('PUT'), $request->isMethod('PATCH') => 'update',
            $request->isMethod('DELETE') => 'delete',
            default => 'view',
        };
    }
}
