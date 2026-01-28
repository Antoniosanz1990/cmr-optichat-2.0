@extends('layouts.app')

@section('title', 'Crear plantilla WA')
@section('page-title', 'Plantillas WA')
@section('page-subtitle', 'Crea y envía plantillas a Meta (WhatsApp Cloud API)')

@section('content')
<div class="max-w-7xl mx-auto">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    {{-- IZQUIERDA: FORM --}}
    <div class="lg:col-span-8 space-y-6">

      {{-- BLOQUE 1: Nombre + Idioma --}}
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
          <h3 class="text-sm font-semibold text-slate-900">Nombre e idioma de la plantilla</h3>
          <p class="text-xs text-slate-500 mt-1">Asigna un nombre y selecciona el idioma.</p>
        </div>

        <div class="p-5">
          <form id="tplForm" method="POST" action="{{ route('plantillas.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
              <div class="md:col-span-8">
                <div class="flex items-center justify-between">
                  <label class="text-xs font-semibold text-slate-700">Asigna un nombre a la plantilla</label>
                  <div class="text-[11px] text-slate-500"><span id="nameCount">0</span>/512</div>
                </div>

                <input id="nameInput" name="name" value="{{ old('name') }}"
                       class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
                       placeholder="promo_enero_2026" maxlength="512" required>

                <p class="mt-1 text-[11px] text-slate-500">
                  Recomendado: minúsculas, números y guiones bajos (sin espacios).
                </p>

                @error('name')
                  <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
              </div>

              <div class="md:col-span-4">
                <label class="text-xs font-semibold text-slate-700">Selecciona un idioma</label>
                <select id="langSelect" name="language"
                        class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
                  <option value="es" @selected(old('language','es')==='es')>Español</option>
                  <option value="es_CO" @selected(old('language')==='es_CO')>Español (Colombia)</option>
                  <option value="en_US" @selected(old('language')==='en_US')>English (US)</option>
                </select>
              </div>
            </div>
          </form>
        </div>
      </div>

      {{-- BLOQUE 2: Contenido --}}
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
          <h3 class="text-sm font-semibold text-slate-900">Contenido</h3>
          <p class="text-xs text-slate-500 mt-1">
            Agrega un encabezado, cuerpo y pie de página a tu plantilla. Meta revisará el contenido y variables.
          </p>
        </div>

        <div class="p-5 space-y-6">

          <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-4">
              <label class="text-xs font-semibold text-slate-700 flex items-center gap-1">
                Tipo de variable
                <span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-slate-100 text-slate-600 text-[10px]">i</span>
              </label>
              <select id="varType" name="variable_type" form="tplForm"
                      class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
                <option value="NUMBER" @selected(old('variable_type','NUMBER')==='NUMBER')>Número</option>
                <option value="NAME" @selected(old('variable_type')==='NAME')>Nombre</option>
                <option value="TEXT" @selected(old('variable_type')==='TEXT')>Texto</option>
              </select>
            </div>

            <div class="md:col-span-4">
              <label class="text-xs font-semibold text-slate-700">Categoría</label>
              <select name="category" form="tplForm"
                      class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
                <option value="MARKETING" @selected(old('category','MARKETING')==='MARKETING')>MARKETING</option>
                <option value="UTILITY" @selected(old('category')==='UTILITY')>UTILITY</option>
                <option value="AUTHENTICATION" @selected(old('category')==='AUTHENTICATION')>AUTHENTICATION</option>
              </select>
            </div>

            <div class="md:col-span-4">
              <label class="text-xs font-semibold text-slate-700">Tipo de header</label>
              <select id="headerType" name="header_type" form="tplForm"
                      class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
                <option value="NONE" @selected(old('header_type','NONE')==='NONE')>Encabezado (opcional)</option>
                <option value="TEXT" @selected(old('header_type')==='TEXT')>Texto</option>
                <option value="IMAGE" @selected(old('header_type')==='IMAGE')>Imagen</option>
                <option value="VIDEO" @selected(old('header_type')==='VIDEO')>Video</option>
                <option value="DOCUMENT" @selected(old('header_type')==='DOCUMENT')>Documento</option>
              </select>
            </div>
          </div>

          {{-- Muestra multimedia (opcional) --}}
          <div class="border border-slate-200 rounded-2xl p-4">
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="text-sm font-semibold text-slate-900">Muestra de contenido multimedia <span class="text-slate-500 font-medium">• Opcional</span></div>
                <div class="text-[11px] text-slate-500 mt-1">
                  Si tu header es multimedia (imagen/video/documento), normalmente Meta exige un ejemplo (sample).
                </div>
              </div>

              <div class="w-44">
                <select id="mediaType" name="media_type" form="tplForm"
                        class="w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200 text-sm">
                  <option value="NONE" @selected(old('media_type','NONE')==='NONE')>Sin muestra</option>
                  <option value="IMAGE" @selected(old('media_type')==='IMAGE')>Imagen</option>
                  <option value="VIDEO" @selected(old('media_type')==='VIDEO')>Video</option>
                  <option value="DOCUMENT" @selected(old('media_type')==='DOCUMENT')>Documento</option>
                </select>
              </div>
            </div>

            <div id="dropzoneWrap" class="mt-4 hidden">
              <label class="block">
                <input id="mediaFile" type="file" name="media_example" form="tplForm" class="hidden">
                <div id="dropzone"
                     class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 hover:bg-slate-100 transition p-6 text-center cursor-pointer">
                  <div class="text-sm font-semibold text-slate-800">Arrastra y suelta un archivo para subirlo</div>
                  <div class="text-xs text-slate-500 mt-1">o <span class="text-emerald-700 font-semibold">elige archivos de tu dispositivo</span></div>
                  <div id="fileName" class="mt-3 text-[11px] text-slate-600"></div>
                </div>
              </label>
            </div>
          </div>

          {{-- Header text (solo si TEXT) --}}
          <div id="headerTextWrap" class="hidden">
            <div class="flex items-center justify-between">
              <label class="text-xs font-semibold text-slate-700">Encabezado <span class="text-slate-500 font-medium">• Opcional</span></label>
              <div class="text-[11px] text-slate-500"><span id="headerCount">0</span>/60</div>
            </div>
            <input id="headerText" name="header_text" form="tplForm" value="{{ old('header_text') }}"
                   class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
                   placeholder="Oferta exclusiva" maxlength="60">
          </div>

          {{-- Body --}}
          <div>
            <div class="flex items-center justify-between">
              <label class="text-xs font-semibold text-slate-700">Cuerpo</label>
              <div class="text-[11px] text-slate-500"><span id="bodyCount">0</span>/1024</div>
            </div>

            <div class="mt-2 rounded-2xl border border-slate-200 overflow-hidden">
              {{-- Barra de acciones estilo Meta (solo UI) --}}
              <div class="flex items-center justify-between px-3 py-2 bg-slate-50 border-b border-slate-200">
                <div class="flex items-center gap-2 text-slate-600">
                  <button type="button" class="h-8 w-8 rounded-lg hover:bg-white border border-transparent hover:border-slate-200">🙂</button>
                  <button type="button" class="h-8 w-8 rounded-lg hover:bg-white border border-transparent hover:border-slate-200 font-bold">B</button>
                  <button type="button" class="h-8 w-8 rounded-lg hover:bg-white border border-transparent hover:border-slate-200 italic">I</button>
                  <button type="button" class="h-8 w-8 rounded-lg hover:bg-white border border-transparent hover:border-slate-200">S</button>
                  <button type="button" class="h-8 w-8 rounded-lg hover:bg-white border border-transparent hover:border-slate-200">{ }</button>
                </div>

                <button type="button" id="addVarBtn"
                        class="text-xs px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50">
                  + Agregar variable
                </button>
              </div>

              <textarea id="bodyTpl" name="body" form="tplForm" rows="7"
                        class="w-full border-0 focus:ring-0 resize-none p-4 text-sm"
                        placeholder="Hola @{{1}}, tenemos una promo para ti..."
                        maxlength="1024"
                        required>{{ old('body') }}</textarea>
            </div>

            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
              <span>Variables: usa @{{1}}, @{{2}}, @{{3}}… (según tu contenido)</span>
              <span class="text-slate-400">Meta validará variables y formato</span>
            </div>
          </div>

          {{-- Footer --}}
          <div>
            <div class="flex items-center justify-between">
              <label class="text-xs font-semibold text-slate-700">Pie de página <span class="text-slate-500 font-medium">• Opcional</span></label>
              <div class="text-[11px] text-slate-500"><span id="footerCount">0</span>/60</div>
            </div>
            <input id="footerInput" name="footer" form="tplForm" value="{{ old('footer') }}"
                   class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
                   placeholder="Escribe el texto" maxlength="60">
          </div>

        </div>
      </div>

      {{-- BLOQUE 3: Botones --}}
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
          <h3 class="text-sm font-semibold text-slate-900">Botones <span class="text-slate-500 font-medium">• Opcional</span></h3>
          <p class="text-xs text-slate-500 mt-1">Puedes agregar hasta 10 botones. Si agregas más de 3, aparecerán en lista.</p>
        </div>

        <div class="p-5">
          <div class="flex items-center justify-between">
            <button type="button" id="addBtn"
                    class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-900 text-white text-sm hover:bg-slate-800">
              <span class="text-base leading-none">+</span>
              Agregar botón
            </button>

            <div class="text-[11px] text-slate-500">
              <span id="btnCount">0</span>/10
            </div>
          </div>

          <div id="btnList" class="mt-4 space-y-3"></div>

          <div class="mt-5 flex items-center justify-end gap-2">
            <a href="{{ route('plantillas.index') }}"
               class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-sm">
              Cancelar
            </a>
            <button form="tplForm"
                    class="px-4 py-2 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-semibold">
              Crear y enviar a Meta
            </button>
          </div>
        </div>
      </div>

    </div>

    {{-- DERECHA: PREVIEW + LISTADO --}}
    <div class="lg:col-span-4 space-y-6">

      {{-- PREVIEW --}}
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
          <h3 class="text-sm font-semibold text-slate-900">Vista previa de la plantilla</h3>
        </div>

        <div class="p-5 bg-[#efeae2]">
          <div class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
            {{-- Header chat --}}
            <div class="px-4 py-3 border-b border-black/5 bg-white/80">
              <div class="text-xs font-semibold text-slate-800 truncate">Optichat</div>
              <div class="text-[11px] text-slate-500 truncate">Plantilla</div>
            </div>

            {{-- Media preview --}}
            <div id="pvMedia" class="hidden bg-slate-100 border-b border-black/5 p-4">
              <div class="h-32 rounded-xl bg-slate-200 grid place-items-center text-slate-500">
                <span class="text-2xl">🖼️</span>
              </div>
            </div>

            {{-- Body preview --}}
            <div class="p-4 space-y-2">
              <div id="pvHeader" class="hidden text-sm font-semibold text-slate-900"></div>
              <div id="pvBody" class="text-sm text-slate-800 whitespace-pre-wrap"></div>
              <div id="pvFooter" class="text-[11px] text-slate-500"></div>
              <div class="flex justify-end">
                <div class="text-[10px] text-slate-400">5:13 p. m.</div>
              </div>
            </div>

            {{-- Buttons preview --}}
            <div id="pvBtns" class="hidden border-t border-black/5 bg-white">
              <div id="pvBtnsInner" class="divide-y divide-black/5"></div>
            </div>
          </div>
        </div>
      </div>

      {{-- LISTADO (placeholder) --}}
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
          <div>
            <h3 class="text-sm font-semibold text-slate-900">Plantillas aprobadas</h3>
            <p class="text-xs text-slate-500 mt-1">Listado (UI). Conéctalo a tu endpoint cuando quieras.</p>
          </div>
          <a href="{{ route('plantillas.index') }}"
             class="text-xs px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50">
            Ver todas
          </a>
        </div>

        <div class="p-4">
          <div class="text-xs text-slate-500">
            Aquí puedes renderizar tu listado real desde <code class="px-1 py-0.5 bg-slate-50 border rounded">TemplateController@index</code>.
          </div>

          <div class="mt-4 space-y-2">
            <div class="rounded-xl border border-slate-200 p-3">
              <div class="flex items-center justify-between">
                <div class="min-w-0">
                  <div class="text-sm font-semibold text-slate-900 truncate">promo_enero_2026</div>
                  <div class="text-[11px] text-slate-500">Estado: APPROVED • Idioma: es_CO</div>
                </div>
                <span class="text-[10px] px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">Aprobada</span>
              </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-3">
              <div class="flex items-center justify-between">
                <div class="min-w-0">
                  <div class="text-sm font-semibold text-slate-900 truncate">seguimiento_postventa</div>
                  <div class="text-[11px] text-slate-500">Estado: PENDING • Idioma: es</div>
                </div>
                <span class="text-[10px] px-2 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-100">En revisión</span>
              </div>
            </div>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>

@verbatim
<script>
(() => {
  // Inputs
  const nameInput = document.getElementById('nameInput');
  const langSelect = document.getElementById('langSelect');
  const headerType = document.getElementById('headerType');
  const headerText = document.getElementById('headerText');
  const headerTextWrap = document.getElementById('headerTextWrap');

  const mediaType = document.getElementById('mediaType');
  const dropzoneWrap = document.getElementById('dropzoneWrap');
  const dropzone = document.getElementById('dropzone');
  const mediaFile = document.getElementById('mediaFile');
  const fileName = document.getElementById('fileName');

  const bodyTpl = document.getElementById('bodyTpl');
  const footerInput = document.getElementById('footerInput');

  // Counters
  const nameCount = document.getElementById('nameCount');
  const headerCount = document.getElementById('headerCount');
  const bodyCount = document.getElementById('bodyCount');
  const footerCount = document.getElementById('footerCount');

  // Preview
  const pvHeader = document.getElementById('pvHeader');
  const pvBody = document.getElementById('pvBody');
  const pvFooter = document.getElementById('pvFooter');
  const pvMedia = document.getElementById('pvMedia');
  const pvBtns = document.getElementById('pvBtns');
  const pvBtnsInner = document.getElementById('pvBtnsInner');

  // Buttons builder
  const addBtn = document.getElementById('addBtn');
  const btnList = document.getElementById('btnList');
  const btnCount = document.getElementById('btnCount');

  // Variable button
  const addVarBtn = document.getElementById('addVarBtn');

  // Helpers
  const esc = (s) => String(s || '').replace(/[&<>"']/g, m => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  }[m]));

  function setCount(el, input, max) {
    el.textContent = String((input.value || '').length);
    if ((input.value || '').length > max) el.textContent = String(max);
  }

  function normalizePreviewVars(text) {
    // reemplaza {{1}} {{2}}... por valores de ejemplo en preview
    return String(text || '').replace(/\{\{\s*(\d+)\s*\}\}/g, (_, n) => {
      if (n === '1') return 'Cliente';
      if (n === '2') return 'Barranquilla';
      return '';
    });
  }

  function syncHeader() {
    const ht = headerType.value;
    if (ht === 'TEXT') {
      headerTextWrap.classList.remove('hidden');
      pvHeader.classList.remove('hidden');
      pvHeader.textContent = headerText?.value || '';
    } else {
      headerTextWrap.classList.add('hidden');
      pvHeader.classList.add('hidden');
      pvHeader.textContent = '';
    }

    // Media preview visible si mediaType != NONE
    if ((mediaType.value || 'NONE') !== 'NONE') {
      pvMedia.classList.remove('hidden');
    } else {
      pvMedia.classList.add('hidden');
    }
  }

  function syncPreview() {
    syncHeader();

    pvBody.textContent = normalizePreviewVars(bodyTpl.value);
    pvFooter.textContent = footerInput.value || '';

    // botones preview
    const rows = Array.from(btnList.querySelectorAll('[data-btn-row="1"]'));
    const items = rows
      .map(r => {
        const type = r.querySelector('[data-field="type"]')?.value || '';
        const text = (r.querySelector('[data-field="text"]')?.value || '').trim();
        const url = (r.querySelector('[data-field="url"]')?.value || '').trim();
        const phone = (r.querySelector('[data-field="phone"]')?.value || '').trim();
        if (!text) return null;
        return { type, text, url, phone };
      })
      .filter(Boolean);

    pvBtnsInner.innerHTML = '';
    if (items.length) {
      pvBtns.classList.remove('hidden');
      items.forEach(it => {
        const sub = it.type === 'URL' ? it.url : it.type === 'PHONE_NUMBER' ? it.phone : '';
        const row = document.createElement('button');
        row.type = 'button';
        row.className = 'w-full py-3 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 text-center';
        row.innerHTML = `${esc(it.text)}${sub ? `<div class="text-[11px] font-medium text-slate-500">${esc(sub)}</div>` : ''}`;
        pvBtnsInner.appendChild(row);
      });
    } else {
      pvBtns.classList.add('hidden');
    }
  }

  function syncCounters() {
    setCount(nameCount, nameInput, 512);
    if (headerText) setCount(headerCount, headerText, 60);
    setCount(bodyCount, bodyTpl, 1024);
    setCount(footerCount, footerInput, 60);
  }

  // Dropzone
  function showFileName() {
    const f = mediaFile.files && mediaFile.files[0];
    fileName.textContent = f ? `Archivo: ${f.name}` : '';
  }

  dropzone?.addEventListener('click', () => mediaFile.click());
  mediaFile?.addEventListener('change', () => {
    showFileName();
    syncPreview();
  });

  ['dragenter','dragover'].forEach(evt => dropzone?.addEventListener(evt, (e) => {
    e.preventDefault();
    dropzone.classList.add('ring-2','ring-emerald-300');
  }));

  ['dragleave','drop'].forEach(evt => dropzone?.addEventListener(evt, (e) => {
    e.preventDefault();
    dropzone.classList.remove('ring-2','ring-emerald-300');
  }));

  dropzone?.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    if (dt && dt.files && dt.files[0]) {
      mediaFile.files = dt.files;
      showFileName();
      syncPreview();
    }
  });

  mediaType.addEventListener('change', () => {
    const show = mediaType.value !== 'NONE';
    dropzoneWrap.classList.toggle('hidden', !show);
    syncPreview();
  });

  headerType.addEventListener('change', () => {
    // si header es multimedia, sugerimos activar mediaType
    if (['IMAGE','VIDEO','DOCUMENT'].includes(headerType.value)) {
      if (mediaType.value === 'NONE') mediaType.value = headerType.value;
      dropzoneWrap.classList.remove('hidden');
    }
    if (headerType.value === 'NONE') {
      // no tocar mediaType automáticamente (por si el usuario quiere ejemplo igual)
    }
    syncPreview();
  });

  // Insert variable
  function nextVarIndex(text) {
    const nums = Array.from(String(text||'').matchAll(/\{\{\s*(\d+)\s*\}\}/g)).map(m => parseInt(m[1],10));
    if (!nums.length) return 1;
    return Math.max(...nums) + 1;
  }

  addVarBtn.addEventListener('click', () => {
    const n = nextVarIndex(bodyTpl.value);
    const insert = `{{${n}}}`;
    const v = bodyTpl.value || '';
    const needsSpace = v.length && !v.endsWith(' ') && !v.endsWith('\n');
    bodyTpl.value = v + (needsSpace ? ' ' : '') + insert;
    syncCounters();
    syncPreview();
    bodyTpl.focus();
  });

  // Buttons builder
  function renderBtnRow(index) {
    const wrap = document.createElement('div');
    wrap.setAttribute('data-btn-row','1');
    wrap.className = 'rounded-2xl border border-slate-200 p-4';

    wrap.innerHTML = `
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="text-sm font-semibold text-slate-900">Botón ${index}</div>
          <div class="text-[11px] text-slate-500">Define el tipo y la acción.</div>
        </div>
        <button type="button" data-remove="1"
          class="text-xs px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50">
          Quitar
        </button>
      </div>

      <div class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-3">
        <div class="md:col-span-6">
          <label class="text-xs font-semibold text-slate-700">Texto</label>
          <input data-field="text" name="buttons[${index}][text]" form="tplForm"
            class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
            placeholder="Agendar cita" maxlength="25">
          <div class="mt-1 text-[11px] text-slate-500">Máx. 25 caracteres (recomendado).</div>
        </div>

        <div class="md:col-span-6">
          <label class="text-xs font-semibold text-slate-700">Tipo</label>
          <select data-field="type" name="buttons[${index}][type]" form="tplForm"
            class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200">
            <option value="QUICK_REPLY">Respuesta rápida</option>
            <option value="URL">URL</option>
            <option value="PHONE_NUMBER">Teléfono</option>
          </select>
        </div>

        <div class="md:col-span-12 hidden" data-extra="url">
          <label class="text-xs font-semibold text-slate-700">URL</label>
          <input data-field="url" name="buttons[${index}][url]" form="tplForm"
            class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
            placeholder="https://optichat.co/">
        </div>

        <div class="md:col-span-12 hidden" data-extra="phone">
          <label class="text-xs font-semibold text-slate-700">Número de teléfono</label>
          <input data-field="phone" name="buttons[${index}][phone]" form="tplForm"
            class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"
            placeholder="+57 3000000000">
        </div>
      </div>
    `;

    const typeSel = wrap.querySelector('[data-field="type"]');
    const urlExtra = wrap.querySelector('[data-extra="url"]');
    const phoneExtra = wrap.querySelector('[data-extra="phone"]');
    const removeBtn = wrap.querySelector('[data-remove="1"]');

    function toggleExtras() {
      const t = typeSel.value;
      urlExtra.classList.toggle('hidden', t !== 'URL');
      phoneExtra.classList.toggle('hidden', t !== 'PHONE_NUMBER');
      syncPreview();
    }

    typeSel.addEventListener('change', toggleExtras);
    removeBtn.addEventListener('click', () => {
      wrap.remove();
      syncBtnCount();
      syncPreview();
    });

    wrap.addEventListener('input', syncPreview);

    toggleExtras();
    return wrap;
  }

  function syncBtnCount() {
    const rows = btnList.querySelectorAll('[data-btn-row="1"]').length;
    btnCount.textContent = String(rows);
    addBtn.disabled = rows >= 10;
    addBtn.classList.toggle('opacity-50', rows >= 10);
    addBtn.classList.toggle('cursor-not-allowed', rows >= 10);
  }

  addBtn.addEventListener('click', () => {
    const rows = btnList.querySelectorAll('[data-btn-row="1"]').length;
    if (rows >= 10) return;
    const next = rows + 1;
    btnList.appendChild(renderBtnRow(next));
    syncBtnCount();
    syncPreview();
  });

  // Global listeners
  document.addEventListener('input', (e) => {
    if (e.target.closest('#tplForm') || e.target.closest('#btnList')) {
      syncCounters();
      syncPreview();
    }
  });

  // Init
  syncCounters();
  syncBtnCount();
  // media initial state
  dropzoneWrap.classList.toggle('hidden', (mediaType.value || 'NONE') === 'NONE');
  showFileName();
  syncPreview();
})();
</script>
@endverbatim
@endsection
