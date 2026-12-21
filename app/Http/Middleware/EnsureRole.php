<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Não autenticado.'], 401);
            }

            return redirect()->route('login');
        }

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Acesso restrito ao perfil autorizado.'], 403);
            }

            return redirect(match ($user->role) {
                'ADMIN' => route('admin.index'),
                'PSICOLOGIA' => route('psychology.index'),
                default => route('dashboard'),
            });
        }

        return $next($request);
    }
}
