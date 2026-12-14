<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() instanceof Member) {
            return response()->json([
                'message' => 'Acceso solo para cuentas de la app.',
            ], 403);
        }

        return $next($request);
    }
}
