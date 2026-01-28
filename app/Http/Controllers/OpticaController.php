<?php

namespace App\Http\Controllers;

use App\Models\Optica;
use Illuminate\Http\Request;

class OpticaController extends Controller
{
    /**
     * Listado de ópticas.
     */
    public function index()
    {
        $opticas = Optica::orderBy('id', 'desc')->paginate(15);

        // Vista sugerida: resources/views/opticas/index.blade.php
        return view('opticas.index', compact('opticas'));
    }

    /**
     * Formulario de creación.
     */
    public function create()
    {
        // Vista sugerida: resources/views/opticas/create.blade.php
        return view('opticas.create');
    }

    /**
     * Guarda una nueva óptica en la BD.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre'                   => 'required|string|max:191',
            'whatsapp_phone_number_id' => 'nullable|string|max:191',
            'whatsapp_token'           => 'nullable|string',
        ]);

        Optica::create($data);

        return redirect()
            ->route('opticas.index')
            ->with('ok', 'Óptica creada correctamente.');
    }

    /**
     * Formulario de edición.
     */
    public function edit(Optica $optica)
    {
        // Vista sugerida: resources/views/opticas/edit.blade.php
        return view('opticas.edit', compact('optica'));
    }

    /**
     * Actualiza una óptica existente.
     */
    public function update(Request $request, Optica $optica)
    {
        $data = $request->validate([
            'nombre'                   => 'required|string|max:191',
            'whatsapp_phone_number_id' => 'nullable|string|max:191',
            'whatsapp_token'           => 'nullable|string',
        ]);

        $optica->update($data);

        return redirect()
            ->route('opticas.index')
            ->with('ok', 'Óptica actualizada correctamente.');
    }

    /**
     * Elimina una óptica (si quieres borrado definitivo).
     * Si prefieres softDeletes, añade la columna en la migración y el trait en el modelo.
     */
    public function destroy(Optica $optica)
    {
        $optica->delete();

        return redirect()
            ->route('opticas.index')
            ->with('ok', 'Óptica eliminada correctamente.');
    }
}
