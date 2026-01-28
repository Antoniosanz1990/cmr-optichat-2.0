@extends('layouts.app')

@section('title', 'Editar contacto')
@section('page-title', 'Editar contacto')

@section('content')
    <div class="max-w-xl bg-white rounded-xl shadow-sm border border-slate-200 p-5">
        <form action="{{ route('contactos.update', $contacto) }}" method="POST" class="space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nombre</label>
                    <input type="text" name="nombre" value="{{ old('nombre', $contacto->nombre) }}"
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500"
                           required>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Apellido</label>
                    <input type="text" name="apellido" value="{{ old('apellido', $contacto->apellido) }}"
                           class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Teléfono (E.164)</label>
                <input type="text" name="telefono_e164" value="{{ old('telefono_e164', $contacto->telefono_e164) }}"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $contacto->email) }}"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Óptica</label>
                <select name="optica_id"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                    @foreach ($opticas as $optica)
                        <option value="{{ $optica->id }}"
                            {{ $contacto->optica_id == $optica->id ? 'selected' : '' }}>
                            {{ $optica->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('contactos.index') }}"
                   class="text-xs px-3 py-2 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-50">
                    Cancelar
                </a>
                <button
                    class="text-xs px-4 py-2 rounded-md bg-sky-600 text-white font-semibold hover:bg-sky-700">
                    Actualizar
                </button>
            </div>
        </form>
    </div>
@endsection
