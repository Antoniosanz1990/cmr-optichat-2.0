@extends('layouts.app')

@section('title','Envíos masivos')
@section('page-title','Envíos masivos')
@section('page-subtitle','Carga Excel y envía WhatsApp a todos')

@section('content')
<div class="flex items-center justify-between mb-4">
  <div>
    <h3 class="text-lg font-semibold text-slate-900">Historial</h3>
    <p class="text-xs text-slate-500">Revisa el estado y logs por envío.</p>
  </div>
  <a href="{{ route('envios.create') }}"
     class="px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-semibold">
    + Nuevo envío
  </a>
</div>

<div class="rounded-2xl border border-slate-200 overflow-hidden">
  <table class="w-full text-sm">
    <thead class="bg-slate-50">
      <tr class="text-left">
        <th class="p-3">Nombre</th>
        <th class="p-3">Tipo</th>
        <th class="p-3">Estado</th>
        <th class="p-3">Enviados</th>
        <th class="p-3">Fallidos</th>
        <th class="p-3">Creado</th>
        <th class="p-3"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-200">
      @forelse($envios as $e)
        <tr>
          <td class="p-3 font-medium">{{ $e->nombre ?? ('Envío #'.$e->id) }}</td>
          <td class="p-3">{{ $e->tipo }}</td>
          <td class="p-3">
            <span class="text-xs px-2 py-1 rounded-full border
              {{ $e->estado==='FINALIZADO' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : '' }}
              {{ $e->estado==='EN_PROCESO' ? 'bg-amber-50 text-amber-700 border-amber-100' : '' }}
              {{ $e->estado==='PENDIENTE' ? 'bg-slate-50 text-slate-700 border-slate-200' : '' }}
              {{ $e->estado==='ERROR' ? 'bg-red-50 text-red-700 border-red-100' : '' }}
            ">
              {{ $e->estado }}
            </span>
          </td>
          <td class="p-3">{{ $e->enviados }}</td>
          <td class="p-3">{{ $e->fallidos }}</td>
          <td class="p-3 text-slate-500">{{ $e->created_at->format('d/m/Y H:i') }}</td>
          <td class="p-3 text-right">
            <a href="{{ route('envios.show',$e) }}" class="text-emerald-700 font-semibold hover:underline">Ver</a>
          </td>
        </tr>
      @empty
        <tr><td class="p-6 text-slate-500" colspan="7">Aún no hay envíos.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="mt-4">{{ $envios->links() }}</div>
@endsection
