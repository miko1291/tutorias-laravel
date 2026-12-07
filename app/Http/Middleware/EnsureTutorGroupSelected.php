<?php

namespace App\Http\Middleware;

use App\Models\GrupoMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTutorGroupSelected
{
    public function handle(Request $request, \Closure $next): Response
    {
        $user = Auth::user();
        if (! $user?->hasRole('tutor')) {
            return $next($request);
        }

        $tutorId = $user->tutor?->id;
        $groupId = (int) $request->session()->get('id_grupo');
        $validGroup = $tutorId && $groupId > 0
            ? GrupoMaster::whereKey($groupId)->where('id_tutor', $tutorId)->exists()
            : false;

        if (! $validGroup) {
            $request->session()->forget('id_grupo');

            return redirect('/select-grupo/index')->with('info', 'Selecciona uno de tus grupos para continuar.');
        }

        return $next($request);
    }
}
