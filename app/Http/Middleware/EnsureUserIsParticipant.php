<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsParticipant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard')
                ->with('status', 'La consola de administración es de solo lectura para la plataforma.')
                ->with('status_icon', 'shield')
                ->with('status_tone', 'warning');
        }

        return $next($request);
    }
}
