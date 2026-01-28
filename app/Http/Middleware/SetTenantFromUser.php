<?php

namespace App\Http\MIddleware;

use App\Models\Optica;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SetTenantFromUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Usuario no autenticado
        if (!$user) {
            return redirect()->route('login');
        }

        // Usuario sin óptica
        if (!$user->optica_id) {
            abort(403, 'El usuario no tiene una óptica asignada.');
        }

        // Buscar óptica
        $optica = Optica::find($user->optica_id);

        if (!$optica) {
            abort(403, 'La óptica asociada no existe.');
        }

        // Guardar tenant en toda la aplicación
        app()->instance('currentOptica', $optica);

        // Compartir tenant en Blade
        View::share('currentOptica', $optica);

        return $next($request);
    }
}
