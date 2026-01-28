@extends('layouts.app')

@section('content')
<style>
    :root{
        --wa-bg: #efeae2;
        --wa-panel: #ffffff;
        --wa-border: #e9ecef;
        --wa-muted: #6c757d;

        --wa-in: #ffffff;
        --wa-out: #d9fdd3;

        --wa-shadow: 0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08);
        --wa-radius: 16px;
    }

    .wa-card{
        border: 1px solid var(--wa-border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--wa-shadow);
        background: var(--wa-panel);
    }

    .wa-chat{
        display: flex;
        flex-direction: column;
        height: 74vh;
        min-height: 520px;
    }

    .wa-chat-header{
        position: sticky;
        top: 0;
        z-index: 5;
        background: var(--wa-panel);
        border-bottom: 1px solid var(--wa-border);
        padding: 14px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .wa-avatar{
        width: 42px;
        height: 42px;
        border-radius: 999px;
        background: #e9ecef;
        display: grid;
        place-items: center;
        font-weight: 700;
        color: #495057;
        flex: 0 0 auto;
    }

    .wa-title{ line-height: 1.1; min-width: 0; }
    .wa-title h6{
        margin: 0;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    .wa-title .sub{
        color: var(--wa-muted);
        font-size: .9rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }

    .wa-live{
        margin-left: auto;
        font-size: .85rem;
        color: var(--wa-muted);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 10px;
        border: 1px solid var(--wa-border);
        border-radius: 999px;
        background: #fff;
    }
    .wa-dot{
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: #22c55e;
        box-shadow: 0 0 0 4px rgba(34,197,94,.15);
    }

    .wa-chat-body{
        flex: 1 1 auto;
        overflow: auto;
        padding: 16px 16px 10px 16px;
        background: var(--wa-bg);
        position: relative;
    }

    .wa-chat-body:before{
        content: "";
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(0,0,0,.04) 1px, transparent 1px);
        background-size: 18px 18px;
        opacity: .35;
        pointer-events: none;
    }

    .wa-msg-list{ position: relative; z-index: 1; }

    .wa-row{ display: flex; margin-bottom: 10px; }
    .wa-row.in{ justify-content: flex-start; }
    .wa-row.out{ justify-content: flex-end; }

    .wa-bubble{
        max-width: 78%;
        border-radius: var(--wa-radius);
        padding: 10px 12px 8px 12px;
        box-shadow: var(--wa-shadow);
        border: 1px solid rgba(0,0,0,.04);
        background: var(--wa-in);
    }
    .wa-row.out .wa-bubble{ background: var(--wa-out); }

    .wa-text{
        font-size: .95rem;
        color: #111827;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .wa-meta{
        margin-top: 6px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        font-size: .78rem;
        color: rgba(0,0,0,.55);
    }
    .wa-status{ text-transform: lowercase; letter-spacing: .2px; }

    .wa-empty{
        background: rgba(255,255,255,.7);
        border: 1px dashed rgba(0,0,0,.12);
        border-radius: 14px;
        padding: 18px;
        text-align: center;
        color: var(--wa-muted);
    }

    .wa-chat-footer{
        position: sticky;
        bottom: 0;
        z-index: 5;
        border-top: 1px solid var(--wa-border);
        background: var(--wa-panel);
        padding: 12px 12px;
    }

    .wa-composer{ display: flex; gap: 10px; align-items: center; }
    .wa-input{ border-radius: 999px; padding: 12px 14px; }

    .wa-send{
        width: 44px;
        height: 44px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        flex: 0 0 auto;
    }
    .wa-send[disabled]{ opacity: .7; cursor: not-allowed; }

    /* Panel plantillas */
    .wa-right{
        height: 74vh;
        min-height: 520px;
        border-left: 1px solid var(--wa-border);
        background: #fbfbfc;
        display: flex;
        flex-direction: column;
    }
    .wa-right-head{
        padding: 14px 14px;
        border-bottom: 1px solid var(--wa-border);
        background: #fff;
        position: sticky;
        top: 0;
        z-index: 3;
    }
    .wa-right-body{
        padding: 12px 12px;
        overflow: auto;
        flex: 1 1 auto;
    }
    .tpl-item{
        background:#fff;
        border: 1px solid rgba(0,0,0,.06);
        border-radius: 14px;
        padding: 12px;
        margin-bottom: 10px;
        box-shadow: var(--wa-shadow);
    }
    .tpl-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap: 10px;
        margin-bottom: 8px;
    }
    .tpl-name{ font-weight: 800; }
    .tpl-meta{ font-size: .82rem; color: var(--wa-muted); }

    .wa-banner{
        border: 1px solid rgba(245,158,11,.35);
        background: rgba(245,158,11,.12);
        color: #7c4a03;
        border-radius: 14px;
        padding: 10px 12px;
        margin: 12px;
        margin-bottom: 0;
        font-size: .92rem;
    }

    /* Builder simple */
    .tpl-builder{
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed rgba(0,0,0,.12);
        display: none;
    }
    .tpl-builder.show{ display:block; }
    .tpl-builder label{ font-size: .8rem; color: var(--wa-muted); margin-bottom: 6px; }
    .tpl-builder input, .tpl-builder select{
        border-radius: 12px;
    }

    /* Toast */
    .wa-toast{
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 9999;
        min-width: 280px;
        max-width: 420px;
        padding: 12px 14px;
        border-radius: 14px;
        box-shadow: var(--wa-shadow);
        border: 1px solid rgba(0,0,0,.08);
        background: #fff;
        display: none;
        gap: 10px;
        align-items: flex-start;
    }
    .wa-toast.show{ display:flex; }
    .wa-toast .t-title{ font-weight: 700; margin-bottom: 2px; }
    .wa-toast .t-body{ color: #374151; font-size: .92rem; }
    .wa-toast .t-close{
        margin-left: auto;
        border: 0;
        background: transparent;
        font-size: 18px;
        line-height: 1;
        color: #6b7280;
    }
    .wa-toast.error{ border-color: rgba(239,68,68,.25); }
    .wa-toast.success{ border-color: rgba(34,197,94,.25); }

    @media (max-width: 991px){
        .wa-right{ display:none; }
    }
</style>

<div class="container py-4">
    <div class="wa-card">
        <div class="row g-0">
            {{-- CHAT --}}
            <div class="col-lg-8">
                <div class="wa-chat">

                    @if(!empty($outside24h) && $outside24h)
                        <div class="wa-banner">
                            Esta conversación está fuera de la ventana de 24 horas.
                            No puedes enviar mensajes libres. Usa una plantilla para iniciar la conversación.
                        </div>
                    @endif

                    <div class="wa-chat-header">
                        @php
                            $nombre = $conversacion->contacto->nombre ?? 'Sin nombre';
                            $inicial = mb_strtoupper(mb_substr($nombre, 0, 1));
                        @endphp

                        <div class="wa-avatar">{{ $inicial }}</div>

                        <div class="wa-title">
                            <h6 class="mb-0">{{ $nombre }}</h6>
                            <div class="sub">{{ $conversacion->contacto->telefono_e164 ?? '' }}</div>
                        </div>

                        <div class="wa-live">
                            <span class="wa-dot" id="rtDot"></span>
                            <span id="rtStatus">En vivo</span>
                        </div>
                    </div>

                    <div class="wa-chat-body" id="chatBox">
                        <div class="wa-msg-list" id="msgList">
                            @forelse($mensajes as $m)
                                <div class="wa-row {{ $m->direction === 'outbound' ? 'out' : 'in' }}"
                                     data-mid="{{ $m->id }}">
                                    <div class="wa-bubble">
                                        <div class="wa-text">{{ $m->body_text }}</div>
                                        <div class="wa-meta">
                                            <span>{{ optional($m->created_at)->format('H:i') }}</span>
                                            <span class="wa-status">{{ $m->status }}</span>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="wa-empty" id="emptyState">
                                    No hay mensajes en esta conversación.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="wa-chat-footer">
                        <form id="sendForm"
                              method="POST"
                              action="{{ route('mensajes.store', $conversacion) }}"
                              class="wa-composer"
                              enctype="multipart/form-data">
                            @csrf

                            <input type="text"
                                   name="body"
                                   id="body"
                                   class="form-control wa-input"
                                   placeholder="{{ (!empty($outside24h) && $outside24h) ? 'Fuera de ventana 24h: usa plantilla…' : 'Escribe un mensaje…' }}"
                                   maxlength="4096"
                                   autocomplete="off"
                                   required>

                            <button class="btn btn-primary wa-send" id="sendBtn" type="submit" aria-label="Enviar">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M15.854.146a.5.5 0 0 1 .11.54l-5.5 14a.5.5 0 0 1-.93.02L7.694 9.73 1.294 7.89a.5.5 0 0 1-.02-.93l14-5.5a.5.5 0 0 1 .58.686zM6.99 8.99l1.56 4.06 4.06-10.33-10.33 4.06 4.71 1.21z"/>
                                </svg>
                            </button>
                        </form>
                    </div>

                </div>
            </div>

            {{-- PANEL DERECHO: PLANTILLAS --}}
            <div class="col-lg-4">
                <div class="wa-right">
                    <div class="wa-right-head">
                        <div class="fw-bold">Plantillas para iniciar</div>
                        <div class="small text-muted">Si el template tiene HEADER media, adjunta el archivo antes de enviar.</div>
                    </div>

                    <div class="wa-right-body" id="tplList">
                        <div class="wa-empty" id="tplLoading">Cargando plantillas aprobadas…</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- Toast --}}
<div class="wa-toast" id="toast">
    <div>
        <div class="t-title" id="toastTitle">Aviso</div>
        <div class="t-body" id="toastBody"></div>
    </div>
    <button class="t-close" id="toastClose" type="button">&times;</button>
</div>

<script>
(function () {
    const FEED_URL = @json(route('conversaciones.mensajesFeed', $conversacion));
    const TEMPLATE_URL = @json(route('mensajes.sendTemplate', $conversacion));
    const TEMPLATES_LIST_URL = @json(route('mensajes.templatesApproved', $conversacion));
    const OUTSIDE_24H = @json(!empty($outside24h) && $outside24h);
    const CSRF = @json(csrf_token());

    const form = document.getElementById('sendForm');
    const input = document.getElementById('body');
    const btn = document.getElementById('sendBtn');

    const msgList = document.getElementById('msgList');
    const chatBox = document.getElementById('chatBox');

    const statusEl = document.getElementById('rtStatus');
    const dotEl = document.getElementById('rtDot');
    const emptyState = document.getElementById('emptyState');

    const toast = document.getElementById('toast');
    const toastTitle = document.getElementById('toastTitle');
    const toastBody = document.getElementById('toastBody');
    const toastClose = document.getElementById('toastClose');

    const tplList = document.getElementById('tplList');

    let lastId = 0;
    let pollInFlight = false;
    let sending = false;
    let pollTimer = null;
    let toastTimer = null;

    // Estado inicial
    msgList.querySelectorAll('[data-mid]').forEach(n => {
        const id = parseInt(n.dataset.mid, 10) || 0;
        if (id > lastId) lastId = id;
    });

    // Si está fuera de 24h: bloquear UI de texto
    if (OUTSIDE_24H) {
        input.readOnly = true;
        btn.disabled = true;
    }

    function showToast(type, title, body){
        toast.classList.remove('error','success');
        toast.classList.add(type);
        toastTitle.textContent = title || 'Aviso';
        toastBody.textContent = body || '';
        toast.classList.add('show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('show'), 3500);
    }
    toastClose.addEventListener('click', () => toast.classList.remove('show'));

    function scrollToBottom(force=false) {
        if (force) { chatBox.scrollTop = chatBox.scrollHeight; return; }
        const threshold = 120;
        const nearBottom = (chatBox.scrollHeight - (chatBox.scrollTop + chatBox.clientHeight)) < threshold;
        if (nearBottom) chatBox.scrollTop = chatBox.scrollHeight;
    }
    scrollToBottom(true);

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({
            '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
        }[s]));
    }

    function existsMsg(id){
        return !!msgList.querySelector(`[data-mid="${id}"]`);
    }

    function renderMsg(m) {
        const isOut = m.direction === 'outbound';
        const time = m.created_at ? new Date(m.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) : '';
        return `
          <div class="wa-row ${isOut ? 'out' : 'in'}" data-mid="${escapeHtml(m.id)}">
            <div class="wa-bubble">
              <div class="wa-text">${escapeHtml(m.body_text || '')}</div>
              <div class="wa-meta">
                <span>${escapeHtml(time)}</span>
                <span class="wa-status">${escapeHtml(m.status || '')}</span>
              </div>
            </div>
          </div>
        `;
    }

    function setLive(status){
        statusEl.textContent = status;
        if (status === 'En vivo') {
            dotEl.style.background = '#22c55e';
            dotEl.style.boxShadow = '0 0 0 4px rgba(34,197,94,.15)';
        } else if (status === 'Actualizando…') {
            dotEl.style.background = '#f59e0b';
            dotEl.style.boxShadow = '0 0 0 4px rgba(245,158,11,.15)';
        } else {
            dotEl.style.background = '#ef4444';
            dotEl.style.boxShadow = '0 0 0 4px rgba(239,68,68,.15)';
        }
    }

    async function poll() {
        if (pollInFlight) return;
        pollInFlight = true;

        try {
            setLive('Actualizando…');
            const url = `${FEED_URL}?after_id=${encodeURIComponent(lastId)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Feed HTTP ' + res.status);

            const data = await res.json();
            const mensajes = data.mensajes || [];

            if (mensajes.length) {
                if (emptyState) emptyState.remove();
                mensajes.forEach(m => {
                    if (!m?.id) return;
                    if (existsMsg(m.id)) {
                        lastId = Math.max(lastId, m.id);
                        return;
                    }
                    msgList.insertAdjacentHTML('beforeend', renderMsg(m));
                    lastId = Math.max(lastId, m.id);
                });
                scrollToBottom();
            }

            setLive('En vivo');
        } catch (e) {
            setLive('Sin conexión');
        } finally {
            pollInFlight = false;
            pollTimer = setTimeout(poll, 2000);
        }
    }

    function lockSend(lock){
        sending = lock;
        btn.disabled = lock || OUTSIDE_24H;
        input.readOnly = lock || OUTSIDE_24H;
    }

    if (!OUTSIDE_24H) {
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                form.requestSubmit();
            }
        });
    }

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();

        if (OUTSIDE_24H) {
            showToast('error', 'No se pudo enviar', 'Fuera de ventana 24h. Usa una plantilla para iniciar conversación.');
            return;
        }

        if (sending) return;

        const body = input.value.trim();
        if (!body) return;

        lockSend(true);
        if (pollTimer) clearTimeout(pollTimer);

        const fd = new FormData(form);

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            });

            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                showToast('error', 'Error', 'Respuesta inesperada del servidor (no JSON).');
                return;
            }

            const json = await res.json();

            if (!res.ok) {
                if (json?.requires_template) {
                    showToast('error', 'No se pudo enviar', 'Fuera de ventana 24h. Usa una plantilla para iniciar conversación.');
                    return;
                }
                showToast('error', 'No se pudo enviar', json?.message || 'Error enviando el mensaje.');
                return;
            }

            if (json?.ok && json?.mensaje) {
                if (emptyState) emptyState.remove();
                if (!existsMsg(json.mensaje.id)) {
                    msgList.insertAdjacentHTML('beforeend', renderMsg(json.mensaje));
                }
                lastId = Math.max(lastId, json.mensaje.id || 0);
                input.value = '';
                scrollToBottom(true);
                showToast('success', 'Enviado', 'Mensaje enviado correctamente.');
                return;
            }

            showToast('success', 'En proceso', 'Sincronizando…');
        } catch (e) {
            showToast('error', 'Error de red', 'No se pudo conectar con el servidor.');
        } finally {
            lockSend(false);
            poll();
        }
    });

    // =======================
    // Plantillas (AJAX) + compat con nuevo controller:
    // - Si el template trae HEADER media, el controller exigirá:
    //   header_mode=upload + header_file, o header_mode=template si tiene example
    // - En la lista NO sabemos cuál requiere media (Meta no siempre lo devuelve como flag simple),
    //   así que damos un selector simple por tarjeta.
    // =======================
    function tplItemHtml(t){
        const name = t?.name || 'template';
        const category = t?.category || 'template';
        const language = t?.language || 'es';

        return `
            <div class="tpl-item" data-template="${escapeHtml(name)}" data-lang="${escapeHtml(language)}">
                <div class="tpl-top">
                    <div class="tpl-name">${escapeHtml(name)}</div>
                    <span class="badge bg-light text-dark border">${escapeHtml(category)}</span>
                </div>
                <div class="tpl-meta">Idioma: ${escapeHtml(language)}</div>

                <div class="mt-2 d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary tplToggleBtn">Opciones</button>
                    <button type="button" class="btn btn-sm btn-primary tplSendBtn">Enviar</button>
                </div>

                <div class="tpl-builder">
                    <div class="mb-2">
                        <label class="d-block">Header mode</label>
                        <select class="form-select form-select-sm tplHeaderMode">
                            <option value="auto" selected>Auto (sube si adjuntas archivo, si no usa ejemplo)</option>
                            <option value="upload">Upload (obliga adjuntar archivo)</option>
                            <option value="template">Template example (si existe)</option>
                            <option value="none">None (solo si template no requiere media)</option>
                        </select>
                        <div class="form-text small text-muted">Si el template exige IMAGE/VIDEO/DOCUMENT y envías “none”, Meta fallará.</div>
                    </div>

                    <div class="mb-1">
                        <label class="d-block">Archivo para header (opcional)</label>
                        <input type="file" class="form-control form-control-sm tplHeaderFile" />
                        <div class="form-text small text-muted">Usa imagen/video/pdf según el header real del template.</div>
                    </div>
                </div>
            </div>
        `;
    }

    function bindTplEvents(){
        tplList.querySelectorAll('.tplToggleBtn').forEach(btn => {
            btn.addEventListener('click', (ev) => {
                const card = ev.target.closest('.tpl-item');
                const builder = card?.querySelector('.tpl-builder');
                if (!builder) return;
                builder.classList.toggle('show');
            });
        });

        tplList.querySelectorAll('.tplSendBtn').forEach(btnTpl => {
            btnTpl.addEventListener('click', async (ev) => {
                const card = ev.target.closest('.tpl-item');
                if (!card) return;

                const template_name = card.dataset.template;
                const language = card.dataset.lang || 'es';

                const header_mode = card.querySelector('.tplHeaderMode')?.value || 'auto';
                const fileInput = card.querySelector('.tplHeaderFile');
                const header_file = fileInput?.files?.[0] || null;

                try {
                    btnTpl.disabled = true;

                    // Importante:
                    // - Si hay archivo, enviamos multipart (FormData) para que el controller pueda subir /media
                    // - Si NO hay archivo, enviamos JSON simple
                    let res2;

                    if (header_file) {
                        const fd = new FormData();
                        fd.append('template_name', template_name);
                        fd.append('language', language);
                        fd.append('header_mode', header_mode);
                        fd.append('header_file', header_file);

                        res2 = await fetch(TEMPLATE_URL, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF,
                            },
                            body: fd
                        });
                    } else {
                        res2 = await fetch(TEMPLATE_URL, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': CSRF,
                            },
                            body: JSON.stringify({ template_name, language, header_mode })
                        });
                    }

                    const out = await res2.json().catch(() => ({}));

                    if (!res2.ok || !out?.ok) {
                        showToast('error', 'No se pudo enviar', out?.message || 'Error enviando plantilla.');
                        return;
                    }

                    showToast('success', 'Plantilla enviada', 'La conversación se reabrió con plantilla.');

                    if (out?.mensaje?.id && !existsMsg(out.mensaje.id)) {
                        if (emptyState) emptyState.remove();
                        msgList.insertAdjacentHTML('beforeend', renderMsg(out.mensaje));
                        lastId = Math.max(lastId, out.mensaje.id || 0);
                        scrollToBottom(true);
                    }

                    poll();
                } catch (e) {
                    showToast('error', 'Error', 'No se pudo conectar con el servidor.');
                } finally {
                    btnTpl.disabled = false;
                }
            });
        });
    }

    async function loadTemplates(){
        if (!tplList) return;

        tplList.innerHTML = `<div class="wa-empty" id="tplLoading">Cargando plantillas aprobadas…</div>`;

        try{
            const res = await fetch(TEMPLATES_LIST_URL, { headers: { 'Accept': 'application/json' }});
            const json = await res.json().catch(() => ({}));

            if (!res.ok || !json?.ok) {
                tplList.innerHTML = `<div class="wa-empty">No se pudieron cargar plantillas.</div>`;
                return;
            }

            const items = json.items || [];
            if (!items.length){
                tplList.innerHTML = `<div class="wa-empty">No hay plantillas aprobadas disponibles.</div>`;
                return;
            }

            tplList.innerHTML = items.map(tplItemHtml).join('');
            bindTplEvents();

        } catch(e){
            tplList.innerHTML = `<div class="wa-empty">Error de red cargando plantillas.</div>`;
        }
    }

    // Init
    poll();
    loadTemplates();
})();
</script>
@endsection
@