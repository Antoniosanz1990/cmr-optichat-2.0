@extends('layouts.app')

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Plantillas en Meta</h4>
    <a class="btn btn-primary" href="{{ route('plantillas.create') }}">Crear plantilla</a>
  </div>

  @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead>
          <tr>
            <th>Nombre</th>
            <th>Idioma</th>
            <th>Categoría</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody>
          @forelse($items as $t)
            <tr>
              <td class="fw-semibold">{{ $t['name'] ?? '' }}</td>
              <td>{{ $t['language'] ?? '' }}</td>
              <td>{{ $t['category'] ?? '' }}</td>
              <td>
                <span class="badge bg-light text-dark border">{{ $t['status'] ?? '' }}</span>
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-muted p-4">No hay plantillas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
