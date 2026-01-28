<?php

namespace App\Http\Controllers;

use App\Models\Contacto;
use App\Models\Optica;
use Illuminate\Http\Request;

class ContactoController extends Controller
{
    /**
     * Listado de contactos.
     */
    public function index(Request $request)
    {
        $query = Contacto::query()->with('optica');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellido', 'like', "%{$search}%")
                  ->orWhere('telefono_e164', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $contactos = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('contactos.index', compact('contactos'));
    }

    /**
     * Formulario de creación de contacto.
     */
    public function create()
    {
        $opticas = Optica::orderBy('nombre')->get();

        return view('contactos.create', compact('opticas'));
    }

    /**
     * Guardar un nuevo contacto.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'optica_id'     => ['required', 'exists:opticas,id'],
            'nombre'        => ['required', 'string', 'max:191'],
            'apellido'      => ['nullable', 'string', 'max:191'],
            'telefono_e164' => ['required', 'string', 'max:50'],
            'email'         => ['nullable', 'email', 'max:191'],
        ]);

        // Normalizamos el teléfono para asegurar formato +E164 si no viene
        if ($data['telefono_e164'][0] !== '+') {
            $data['telefono_e164'] = '+' . $data['telefono_e164'];
        }

        Contacto::create($data);

        return redirect()
            ->route('contactos.index')
            ->with('success', 'Contacto creado correctamente.');
    }

    /**
     * Formulario de edición de contacto.
     */
    public function edit(Contacto $contacto)
    {
        $opticas = Optica::orderBy('nombre')->get();

        return view('contactos.edit', compact('contacto', 'opticas'));
    }

    /**
     * Actualizar un contacto.
     */
    public function update(Request $request, Contacto $contacto)
    {
        $data = $request->validate([
            'optica_id'     => ['required', 'exists:opticas,id'],
            'nombre'        => ['required', 'string', 'max:191'],
            'apellido'      => ['nullable', 'string', 'max:191'],
            'telefono_e164' => ['required', 'string', 'max:50'],
            'email'         => ['nullable', 'email', 'max:191'],
        ]);

        if ($data['telefono_e164'][0] !== '+') {
            $data['telefono_e164'] = '+' . $data['telefono_e164'];
        }

        $contacto->update($data);

        return redirect()
            ->route('contactos.index')
            ->with('success', 'Contacto actualizado correctamente.');
    }
}
