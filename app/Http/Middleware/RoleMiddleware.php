<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Mendukung satu atau beberapa role sekaligus, misal: RoleMiddleware::class . ':admin,resepsionis'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $allowedRoles = [];
        foreach ($roles as $roleGroup) {
            foreach (explode('|', str_replace(',', '|', $roleGroup)) as $r) {
                $r = trim($r);
                if ($r !== '') {
                    $allowedRoles[] = $r;
                }
            }
        }

        $user = $request->user();
        foreach ($allowedRoles as $role) {
            if ($user->hasRole($role)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}
