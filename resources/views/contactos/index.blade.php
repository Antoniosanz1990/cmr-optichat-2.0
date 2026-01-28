@extends('layouts.app')

@section('title', 'Contactos')
@section('page-title', 'Contactos')
@section('page-subtitle', 'Agenda de contactos de la óptica')

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-slate-200">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-800">Contactos</h3>
            <a href="{{ route('contactos.create') }}"
               class="text-xs inline-flex items-center px-3 py-2 rounded-md bg-sky-600 text-white hover:bg-sky-700">
                + Nuevo contacto
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2 text-left">Nombre</th>
                        <th class="px-4 py-2 text-left">Teléfono</th>
                        <th class="px-4 py-2 text-left">Email</th>
                        <th class="px-4 py-2 text-left">Óptica</th>
                        <th class="px-4 py-2 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($contactos as $contacto)
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap">
                                {{ $contacto->nombre }} {{ $contacto->apellido }}
                            </td>
                            <td class="px-4 py-2">
                                {{ $contacto->telefono_e164 }}
                            </td>
                            <td class="px-4 py-2">
                                {{ $contacto->email }}
                            </td>
                            <td class="px-4 py-2">
                                {{ $contacto->optica->nombre ?? '-' }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                <a href="{{ route('contactos.edit', $contacto) }}"
                                   class="text-xs text-sky-600 hover:underline">
                                    Editar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-center text-xs text-slate-500">
                                No hay contactos registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
