@extends('layouts.app')

@section('content')
<style>
    :root{
        --wa-bg: #f6f7f9;
        --wa-panel: #ffffff;
        --wa-border: #e9ecef;
        --wa-muted: #6b7280;
        --wa-text: #111827;
        --wa-shadow: 0 1px 2px rgba(16,24,40,.06), 0 1px 3px rgba(16,24,40,.08);
        --wa-radius: 16px;

        --wa-green: #22c55e;
        --wa-blue: #0b5ed7;
    }

    .wa-inbox{
        border: 1px solid var(--wa-border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--wa-shadow);
        background: var(--wa-panel);
        min-height: 74vh;
    }

    .wa-topbar{
        padding: 14px 16px;
        border-bottom: 1px solid var(--wa-border);
        display:flex;
        align-items:center;
        justify-content:space-between;
        background: var(--wa-panel);
    }

    .wa-topbar h3{
        margin:0;
        font-weight: 800;
        letter-spacing: -.2px;
    }

    .wa-live{
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:6px 10px;
        border: 1px solid var(--wa-border);
        border-radius: 999px;
        color: var(--wa-muted);
        font-size: .85rem;
        background:#fff;
        user-select:none;
    }
    .wa-dot{
        width: 8px; height: 8px; border-radius: 999px;
        background: var(--wa-green);
        box-shadow: 0 0 0 4px rgba(34,197,94,.15);
    }

    .wa-body{
        display:flex;
        min-height: calc(74vh - 56px);
        background: var(--wa-bg);
    }

    .wa-list{
        width: 380px;
        max-width: 100%;
        border-right: 1px solid var(--wa-border);
        background:#fbfbfc;
        display:flex;
        flex-direction:column;
    }

    .wa-search{
        padding: 12px 12px;
        border-bottom: 1px solid var(--wa-border);
        background:#fbfbfc;
    }

    .wa-search input{
        border-radius: 999px;
        padding: 10px 12px;
    }

    .wa-list-scroll{
        overflow:auto;
        flex: 1 1 auto;
    }

    .wa-item{
        display:flex;
        gap: 12px;
        padding: 12px 12px;
        border-bottom: 1px solid rgba(0,0,0,.04);
        text-decoration:none;
        color: inherit;
        background: #fbfbfc;
        transition: background .15s ease;
    }
    .wa-item:hover{ background:#f5f6f8; }
    .wa-item.active{ background:#eef2ff; }

    .wa-avatar{
        width: 44px; height: 44px; border-radius: 999px;
        background: #e5e7eb;
        display:grid;
        place-items:center;
        font-weight: 800;
        color:#374151;
        flex: 0 0 auto;
    }

    .wa-item-main{
        min-width:0;
        flex: 1 1 auto;
    }

    .wa-item-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap: 10px;
    }

    .wa-name{
        font-weight: 800;
        color: var(--wa-text);
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
        max-width: 220px;
    }

    .wa-time{
        font-size: .82rem;
        color: var(--wa-muted);
        white-space:nowrap;
        flex: 0 0 auto;
    }

    .wa-sub{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap: 10px;
        margin-top: 4px;
    }

    .wa-preview{
        font-size: .90rem;
        color: #4b5563;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
        min-width:0;
    }

    .wa-badges{
        display:flex;
        align-items:center;
        gap: 8px;
        flex: 0 0 auto;
    }

    .wa-pill{
        font-size: .75rem;
        padding: 3px 8px;
        border-radius: 999px;
        border: 1px solid rgba(0,0,0,.08);
        background:#fff;
        color: #374151;
    }

    .wa-unread{
        min-width: 22px;
        height: 22px;
        padding: 0 7px;
        border-radius: 999px;
        background: var(--wa-green);
        color:#fff;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        font-size: .78rem;
        font-weight: 800;
    }

    .wa-right{
        flex: 1 1 auto;
        display:flex;
        align-items:center;
        justify-content:center;
        padding: 24px;
    }
    .wa-placeholder{
        width: min(520px, 100%);
        background: rgba(255,255,255,.75);
        border: 1px dashed rgba(0,0,0,.12);
        border-radius: 18px;
        padding: 20px;
        text-align:center;
        color: var(--wa-muted);
    }

    .wa-placeholder h5{
        color: #111827;
        margin-bottom: 8px;
        font-weight: 800;
    }

    @media (max-width: 991px){
        .wa-list{ width: 100%; border-right:0; }
        .wa-right{ display:none; }
    }
</style>

<div class="container py-4">
    <div class="wa-inbox">
        <div class="wa-topbar">
            <h3>Inbox</h3>
            <div class="wa-live">
                <span class="wa-dot" id="rtDot"></span>
                <span id="rtStatus">Conectando…</span>
            </div>
        </div>

        <div class="wa-body">
            <div class="wa-list">
                <div class="wa-search">
                    <input class="form-control" id="q" placeholder="Buscar contacto o teléfono…">
                </div>

                <div class="wa-list-scroll" id="convList">
                    @foreach($conversaciones as $c)
                        @php
                            $nombre = $c->contacto->nombre ?? 'Sin nombre';
                            $tel = $c->contacto->telefono_e164 ?? '';
                            $inicial = mb_strtoupper(mb_substr($nombre, 0, 1));
                            $lastIso = optional($c->ultimo_mensaje_at)->toISOString() ?? '';
                            $preview = '';
                            $timeLabel = optional($c->ultimo_mensaje_at)->format('H:i') ?? '';
                        @endphp

                        <a class="wa-item"
                           href="{{ route('conversaciones.show', $c) }}"
                           data-id="{{ $c->id }}"
                           data-last="{{ $lastIso }}"
                           data-name="{{ e($nombre) }}"
                           data-tel="{{ e($tel) }}"
                           data-preview="{{ e($preview) }}"
                           data-unread="0">
                            <div class="wa-avatar">{{ $inicial }}</div>

                            <div class="wa-item-main">
                                <div class="wa-item-top">
                                    <div class="wa-name">{{ $nombre }}</div>
                                    <div class="wa-time">{{ $timeLabel }}</div>
                                </div>

                                <div class="wa-sub">
                                    <div class="wa-preview text-muted">{{ $preview ?: ($tel ?: '—') }}</div>
                                    <div class="wa-badges">
                                        <span class="wa-pill">{{ $c->estado }}</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="wa-right">
                <div class="wa-placeholder">
                    <h5>Selecciona una conversación</h5>
                    <div>Verás los mensajes entrantes y salientes en tiempo real dentro del detalle.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const FEED_URL = @json(route('conversaciones.feed'));
    const listEl = document.getElementById('convList');
    const statusEl = document.getElementById('rtStatus');
    const dotEl = document.getElementById('rtDot');
    const qEl = document.getElementById('q');

    let lastServerTime = null;
    let inFlight = false;

    const known = new Map();

    listEl.querySelectorAll('.wa-item[data-id]').forEach(a => {
        const id = String(a.dataset.id);
        known.set(id, {
            lastIso: a.dataset.last || '',
            name: a.dataset.name || '',
            tel: a.dataset.tel || '',
            preview: a.dataset.preview || '',
            unread: parseInt(a.dataset.unread || '0', 10) || 0,
        });
    });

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

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({
            '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
        }[s]));
    }

    function initials(name){
        const t = (name || '').trim();
        if (!t) return '•';
        return t[0].toUpperCase();
    }

    function formatTime(iso){
        if (!iso) return '';
        try {
            const d = new Date(iso);
            return d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        } catch(e){ return ''; }
    }

    function upsertRow(c){
        const id = String(c.id);
        const name = c.contacto?.nombre || 'Sin nombre';
        const tel = c.contacto?.telefono || c.contacto?.telefono_e164 || '';
        const lastIso = c.ultimo_mensaje_at || '';
        const timeLabel = formatTime(lastIso);

        let preview = '';
        if (c.last_message?.body_text) {
            const prefix = (c.last_message.direction === 'outbound') ? 'Tú: ' : '';
            preview = prefix + c.last_message.body_text;
        } else if (c.preview) {
            preview = c.preview;
        } else {
            preview = tel || '—';
        }

        const unread = parseInt(c.unread_count || 0, 10) || 0;
        const estado = c.estado || '';

        let a = listEl.querySelector(`.wa-item[data-id="${CSS.escape(id)}"]`);
        if (!a) {
            a = document.createElement('a');
            a.className = 'wa-item';
            a.href = `/conversaciones/${id}`;
            a.dataset.id = id;
            listEl.prepend(a);
        }

        a.dataset.last = lastIso || '';
        a.dataset.name = name;
        a.dataset.tel = tel;
        a.dataset.preview = preview;
        a.dataset.unread = String(unread);

        a.innerHTML = `
            <div class="wa-avatar">${escapeHtml(initials(name))}</div>
            <div class="wa-item-main">
                <div class="wa-item-top">
                    <div class="wa-name">${escapeHtml(name)}</div>
                    <div class="wa-time">${escapeHtml(timeLabel)}</div>
                </div>
                <div class="wa-sub">
                    <div class="wa-preview">${escapeHtml(preview)}</div>
                    <div class="wa-badges">
                        ${unread > 0 ? `<span class="wa-unread">${unread}</span>` : ``}
                        ${estado ? `<span class="wa-pill">${escapeHtml(estado)}</span>` : ``}
                    </div>
                </div>
            </div>
        `;
    }

    function reorder(){
        const rows = [...listEl.querySelectorAll('.wa-item[data-id]')];
        rows.sort((a,b) => {
            const al = a.dataset.last || '';
            const bl = b.dataset.last || '';
            if (!al && !bl) return 0;
            if (!al) return 1;
            if (!bl) return -1;
            return (al < bl) ? 1 : (al > bl) ? -1 : 0;
        });

        const frag = document.createDocumentFragment();
        rows.forEach(r => frag.appendChild(r));
        listEl.appendChild(frag);
    }

    function matchesFilter(a, q){
        if (!q) return true;
        q = q.toLowerCase();
        const name = (a.dataset.name || '').toLowerCase();
        const tel = (a.dataset.tel || '').toLowerCase();
        const prev = (a.dataset.preview || '').toLowerCase();
        return name.includes(q) || tel.includes(q) || prev.includes(q);
    }

    function applySearch(){
        const q = (qEl.value || '').trim();
        listEl.querySelectorAll('.wa-item[data-id]').forEach(a => {
            a.style.display = matchesFilter(a, q) ? '' : 'none';
        });
    }
    qEl.addEventListener('input', applySearch);

    async function tick() {
        if (inFlight) return; // evita solapamiento si el request dura > 1s
        inFlight = true;

        try {
            setLive('Actualizando…');

            // anti-cache: agrega ts
            const base = lastServerTime
                ? `${FEED_URL}?since=${encodeURIComponent(lastServerTime)}`
                : `${FEED_URL}`;
            const url = `${base}${base.includes('?') ? '&' : '?'}_ts=${Date.now()}`;

            const res = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);

            const data = await res.json();
            lastServerTime = data.server_time || new Date().toISOString();

            const items = data.items || [];
            if (items.length) {
                items.forEach(c => {
                    const id = String(c.id);
                    const current = known.get(id);
                    const nextLast = c.ultimo_mensaje_at || '';

                    // Importante: también actualiza si cambia preview/unread/estado
                    const nextPreview = c.last_message?.body_text || c.preview || '';
                    const nextUnread = parseInt(c.unread_count || 0, 10) || 0;
                    const nextEstado = c.estado || '';

                    const changed =
                        !current ||
                        (current.lastIso !== nextLast) ||
                        (current.preview !== nextPreview) ||
                        (current.unread !== nextUnread) ||
                        (current.estado !== nextEstado);

                    if (!current) {
                        known.set(id, { lastIso: nextLast, preview: nextPreview, unread: nextUnread, estado: nextEstado });
                        upsertRow(c);
                        return;
                    }

                    if (changed) {
                        known.set(id, { lastIso: nextLast, preview: nextPreview, unread: nextUnread, estado: nextEstado });
                        upsertRow(c);
                    }
                });

                reorder();
                applySearch();
            }

            setLive('En vivo');
        } catch (e) {
            setLive('Sin conexión');
        } finally {
            inFlight = false;
        }
    }

    tick();
    setInterval(tick, 1000); // 1 segundo
})();
</script>
@endsection
