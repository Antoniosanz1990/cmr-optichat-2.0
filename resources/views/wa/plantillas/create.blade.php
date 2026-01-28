@extends('layouts.app')

@section('title', 'Nueva plantilla WhatsApp')
@section('page-title', 'Nueva plantilla WhatsApp')

@section('content')
    <div class="max-w-xl bg-white rounded-xl shadow-sm border border-slate-200 p-5 text-sm">
        <form action="{{ route('wa.plantillas.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Nombre interno</label>
                <input type="text" name="nombre"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500"
                       required>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Template name (Meta)</label>
                <input type="text" name="template_name"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500"
                       required>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Idioma</label>
                    <input type="text" name="language" placeholder="es_ES"
                           class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Categoría</label>
                    <select name="category"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="MARKETING">Marketing</option>
                        <option value="UTILITY">Utility</option>
                        <option value="AUTHENTICATION">Authentication</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">JSON / cuerpo de la plantilla (opcional)</label>
                <textarea name="raw_payload" rows="4"
                          class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-sky-500"
                          placeholder="Estructura opcional para guardar el payload de la plantilla"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('wa.plantillas.index') }}"
                   class="text-xs px-3 py-2 rounded-md border border-slate-300 text-slate-600 hover:bg-slate-50">
                    Cancelar
                </a>
                <button
                    class="text-xs px-4 py-2 rounded-md bg-sky-600 text-white font-semibold hover:bg-sky-700">
                    Guardar plantilla
                </button>
            </div>
        </form>
    </div>
@endsection
