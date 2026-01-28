@extends('layouts.app')

@section('title', 'Plantillas WhatsApp')
@section('page-title', 'Plantillas WhatsApp')
@section('page-subtitle', 'Templates conectadas con Meta')

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-slate-200">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-800">Plantillas registradas</h3>
            <a href="{{ route('wa.plantillas.create') }}"
               class="text-xs inline-flex items-center px-3 py-2 rounded-md bg-sky-600 text-white hover:bg-sky-700">
                + Nueva plantilla
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2 text-left">Nombre interno</th>
                        <th class="px-4 py-2 text-left">Template name Meta</th>
                        <th class="px-4 py-2 text-left">Idioma</th>
                        <th class="px-4 py-2 text-left">Categoría</th>
                        <th class="px-4 py-2 text-left">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($plantillas as $plantilla)
                        <tr>
                            <td class="px-4 py-2">
                                {{ $plantilla->nombre ?? '-' }}
                            </td>
                            <td class="px-4 py-2">
                                {{ $plantilla->template_name ?? '-' }}
                            </td>
                            <td class="px-4 py-2">
                                {{ $plantilla->language ?? '-' }}
                            </td>
                            <td class="px-4 py-2">
                                {{ $plantilla->category ?? '-' }}
                            </td>
                            <td class="px-4 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold
                                    @if(($plantilla->status ?? '') === 'APPROVED') bg-emerald-50 text-emerald-700
                                    @else bg-slate-100 text-slate-700 @endif">
                                    {{ $plantilla->status ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-center text-xs text-slate-500">
                                No hay plantillas registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
