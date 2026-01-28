@extends('layouts.app')

@section('title','Detalle envío masivo')
@section('page-title','Envío masivo')
@section('page-subtitle', ($envio->nombre ?? ('Envío #'.$envio->id)).' • '.$envio->estado)

@section('content')
<div class="flex items-start justify-between gap-4 mb-4">
  <div>
    <div class="text-sm text-slate-500">Tipo: <b>{{ $envio->tipo }}</b></div>
    <div class="text-sm text-slate-500">Enviados: <b>{{ $envio->enviados }}</b> • Fallidos: <b>{{ $envio->fallidos }}</b></div>
    @if($envio->error)
      <div class="mt-2 text-sm text-red-700 bg-red-50 border border-red-100 rounded-xl p-3">{{ $envio->error }}</div>
    @endif
  </div>
  <a href="{{ route('envios.index') }}" class="text-xs px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50">Volver</a>
</div>

<div class="rounded-2xl border border-slate-200 overflow-hidden">
  <table class="w-full text-sm">
    <thead class="bg-slate-50">
      <tr class="text-left">
        <th class="p-3">Teléfono</th>
        <th class="p-3">Nombre</th>
        <th class="p-3">Status</th>
        <th class="p-3">Respuesta</th>
        <th class="p-3">Fecha</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-200">
      @forelse($logs as $l)
        <tr>
          <td class="p-3 font-medium">{{ $l->telefono }}</td>
          <td class="p-3">{{ $l->nombre ?? '-' }}</td>
          <td class="p-3">
            <span class="text-xs px-2 py-1 rounded-full border
              {{ $l->status==='OK' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-red-50 text-red-700 border-red-100' }}">
              {{ $l->status }}
            </span>
          </td>
          <td class="p-3 text-slate-600">
            <div class="line-clamp-2">{{ $l->respuesta }}</div>
          </td>
          <td class="p-3 text-slate-500">{{ $l->created_at->format('d/m/Y H:i') }}</td>
        </tr>
      @empty
        <tr><td class="p-6 text-slate-500" colspan="5">Sin logs aún.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
