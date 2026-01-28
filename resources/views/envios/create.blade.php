@extends('layouts.app')

@section('title','Nuevo envío masivo')
@section('page-title','Envíos masivos')
@section('page-subtitle','Carga un Excel y envía a todos los contactos')

@section('content')
<div class="max-w-5xl mx-auto">
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
      <div>
        <h3 class="text-base font-semibold text-slate-900">Nuevo envío</h3>
        <p class="text-xs text-slate-500">Excel debe incluir columna <b>telefono</b> (opcional: <b>nombre</b>).</p>
      </div>
      <a href="{{ route('envios.index') }}" class="text-xs px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50">Volver</a>
    </div>

    {{-- Errors --}}
    @if ($errors->any())
      <div class="px-5 pt-4">
        <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
          <div class="font-semibold mb-1">Revisa los campos:</div>
          <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $e)
              <li>{{ $e }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    <form method="POST" action="{{ route('envios.store') }}" enctype="multipart/form-data" class="p-5 space-y-5">
      @csrf

      <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
        <div class="md:col-span-8">
          <label class="text-xs font-semibold text-slate-700">Nombre (opcional)</label>
          <input name="nombre" value="{{ old('nombre') }}"
                 class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
                 placeholder="Campaña promo enero">
        </div>

        <div class="md:col-span-4">
          <label class="text-xs font-semibold text-slate-700">Tipo</label>
          <select id="tipo" name="tipo"
                  class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
            <option value="TEXT" @selected(old('tipo','TEXT')==='TEXT')>Texto</option>
            <option value="TEMPLATE" @selected(old('tipo')==='TEMPLATE')>Plantilla aprobada</option>
          </select>
        </div>
      </div>

      <div id="wrapText">
        <label class="text-xs font-semibold text-slate-700">Mensaje</label>
        <textarea name="texto" rows="5"
                  class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
                  placeholder="Hola {{1}}, tenemos una promo..."
        >{{ old('texto') }}</textarea>
      </div>

      <div id="wrapTpl" class="hidden">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <div class="md:col-span-8">
            <label class="text-xs font-semibold text-slate-700">Plantilla aprobada (Meta)</label>
            <select id="tplSelect" class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
              <option value="">Cargando plantillas aprobadas...</option>
            </select>

            {{-- hidden real fields enviados al backend --}}
            <input type="hidden" name="template_name" id="template_name" value="{{ old('template_name') }}">
          </div>

          <div class="md:col-span-4">
            <label class="text-xs font-semibold text-slate-700">Idioma</label>
            <select id="tplLangSelect" class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
              <option value="">{{ old('template_language','es_CO') }}</option>
            </select>
            <input type="hidden" name="template_language" id="template_language" value="{{ old('template_language','es_CO') }}">
          </div>
        </div>

        <p class="mt-2 text-[11px] text-slate-500">
          Se cargan automáticamente las plantillas con estado <b>APPROVED</b> desde Meta (WABA).
        </p>
      </div>

      <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50">
        <label class="text-xs font-semibold text-slate-700">Archivo Excel</label>
        <input type="file" name="archivo"
               class="mt-2 block w-full text-sm"
               accept=".xlsx,.csv,.txt" required>
        <p class="mt-2 text-[11px] text-slate-500">
          Columnas esperadas: <b>telefono</b> (obligatoria), <b>nombre</b> (opcional).
        </p>
      </div>

      <div class="flex items-center justify-end gap-2">
        <a href="{{ route('envios.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-sm">Cancelar</a>
        <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-semibold">
          Enviar a todos
        </button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  const tipo = document.getElementById('tipo');
  const wrapText = document.getElementById('wrapText');
  const wrapTpl = document.getElementById('wrapTpl');

  const tplSelect = document.getElementById('tplSelect');
  const tplLangSelect = document.getElementById('tplLangSelect');

  const hiddenName = document.getElementById('template_name');
  const hiddenLang = document.getElementById('template_language');

  const ENDPOINT = "{{ route('api.meta.templates.approved') }}"; // debes crear esta ruta (ver nota abajo)

  function sync(){
    const v = tipo.value;
    wrapText.classList.toggle('hidden', v !== 'TEXT');
    wrapTpl.classList.toggle('hidden', v !== 'TEMPLATE');

    if (v === 'TEMPLATE') {
      loadTemplatesIfNeeded();
    }
  }

  let loaded = false;
  let templates = [];

  async function loadTemplatesIfNeeded(){
    if (loaded) return;
    loaded = true;

    try {
      const res = await fetch(ENDPOINT, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });

      const json = await res.json();

      if (!res.ok || !json.ok) {
        tplSelect.innerHTML = `<option value="">No se pudo cargar (revisa token/WABA)</option>`;
        return;
      }

      templates = json.templates || [];
      if (!templates.length) {
        tplSelect.innerHTML = `<option value="">No hay plantillas APPROVED</option>`;
        return;
      }

      tplSelect.innerHTML = `<option value="">Selecciona una plantilla...</option>` +
        templates.map(t => {
          const name = t.name || '';
          const lang = t.language || '';
          const cat  = t.category ? ` • ${t.category}` : '';
          return `<option value="${escapeHtml(name)}" data-lang="${escapeHtml(lang)}">${escapeHtml(name)} (${escapeHtml(lang)}${escapeHtml(cat)})</option>`;
        }).join('');

      // Si venías con old('template_name'), intenta seleccionar
      if (hiddenName.value) {
        const opt = Array.from(tplSelect.options).find(o => o.value === hiddenName.value);
        if (opt) tplSelect.value = hiddenName.value;
      }

      // Dispara actualización de idioma
      onTplChange();

    } catch (e) {
      tplSelect.innerHTML = `<option value="">Error cargando plantillas</option>`;
    }
  }

  function onTplChange(){
    const opt = tplSelect.selectedOptions[0];
    const name = opt ? opt.value : '';
    const lang = opt ? (opt.getAttribute('data-lang') || '') : '';

    hiddenName.value = name || '';
    // Meta devuelve language a veces como "es" o "es_CO" o "en_US"
    // Usamos el que venga en el template. Si no hay, dejamos el actual.
    const finalLang = lang || hiddenLang.value || '';

    // refrescar selector idioma (simple: 1 opción)
    tplLangSelect.innerHTML = finalLang
      ? `<option value="${escapeHtml(finalLang)}" selected>${escapeHtml(finalLang)}</option>`
      : `<option value="">Selecciona plantilla primero</option>`;

    hiddenLang.value = finalLang;
  }

  function escapeHtml(str){
    return String(str)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  tplSelect.addEventListener('change', onTplChange);
  tipo.addEventListener('change', sync);
  sync();
})();
</script>

{{-- 
NOTA IMPORTANTE (backend):
1) Crea una ruta que devuelva JSON con las plantillas aprobadas:

Route::get('/api/meta/templates/approved', [EnvioMasivoController::class, 'approvedTemplates'])
  ->name('api.meta.templates.approved')
  ->middleware(['web','auth']);

2) En el controller implementa:

public function approvedTemplates(\App\Services\WhatsAppCloudApi $wa) {
  $opticaId = auth()->user()->optica_id; // o como lo estés resolviendo
  return response()->json($wa->listApprovedTemplates($opticaId));
}

--}}
@endsection
