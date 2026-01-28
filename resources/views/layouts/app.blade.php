<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>@yield('title', 'Optichat CRM')</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  {{-- Tailwind vía CDN (dev) --}}
  <script src="https://cdn.tailwindcss.com"></script>

  {{-- Inter --}}
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
  </style>
</head>

<body class="bg-slate-100 text-slate-900">
  <div class="min-h-screen flex">

    {{-- Sidebar --}}
    <aside class="w-72 bg-[#0b141a] text-slate-100 flex flex-col border-r border-white/10">
      <div class="px-5 py-4 border-b border-white/10">
        <div class="flex items-center gap-3">
          <div class="h-10 w-10 rounded-xl bg-white/10 grid place-items-center text-lg">🟢</div>
          <div class="min-w-0">
            <h1 class="text-lg font-semibold leading-5 truncate">Optichat CRM</h1>
            <p class="text-xs text-slate-300/80 truncate">WhatsApp Inbox</p>
          </div>
        </div>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-2 text-sm">
        <div class="px-2 text-[11px] uppercase tracking-wider text-slate-300/70">General</div>

        <a href="{{ route('conversaciones.index') }}"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition
                  {{ request()->routeIs('conversaciones.*') ? 'bg-white/10 ring-1 ring-white/10' : '' }}">
          <span class="h-9 w-9 rounded-xl bg-white/5 grid place-items-center">💬</span>
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">Conversaciones</div>
            <div class="text-xs text-slate-300/70 truncate">Inbox y mensajes</div>
          </div>
          <span class="text-slate-300/60 group-hover:text-slate-100/80">›</span>
        </a>

        <a href="{{ route('contactos.index') }}"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition
                  {{ request()->routeIs('contactos.*') ? 'bg-white/10 ring-1 ring-white/10' : '' }}">
          <span class="h-9 w-9 rounded-xl bg-white/5 grid place-items-center">👤</span>
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">Contactos</div>
            <div class="text-xs text-slate-300/70 truncate">Clientes y leads</div>
          </div>
          <span class="text-slate-300/60 group-hover:text-slate-100/80">›</span>
        </a>

        <a href="{{ route('opticas.index') }}"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition
                  {{ request()->routeIs('opticas.*') ? 'bg-white/10 ring-1 ring-white/10' : '' }}">
          <span class="h-9 w-9 rounded-xl bg-white/5 grid place-items-center">🏥</span>
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">Ópticas</div>
            <div class="text-xs text-slate-300/70 truncate">Configuración y sedes</div>
          </div>
          <span class="text-slate-300/60 group-hover:text-slate-100/80">›</span>
        </a>

        <div class="pt-3 px-2 text-[11px] uppercase tracking-wider text-slate-300/70">WhatsApp</div>

        {{-- Plantillas aprobadas / listado --}}
        <a href="{{ route('plantillas.index') }}"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition
                  {{ request()->routeIs('plantillas.index') ? 'bg-white/10 ring-1 ring-white/10' : '' }}">
          <span class="h-9 w-9 rounded-xl bg-emerald-500/15 text-emerald-300 grid place-items-center">📨</span>
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">Plantillas aprobadas</div>
            <div class="text-xs text-slate-300/70 truncate">Aprobadas y estado</div>
          </div>
          <span class="text-slate-300/60 group-hover:text-slate-100/80">›</span>
        </a>

        {{-- Crear plantilla --}}
        <a href="{{ route('plantillas.create') }}"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition
                  {{ request()->routeIs('plantillas.create') ? 'bg-white/10 ring-1 ring-white/10' : '' }}">
          <span class="h-9 w-9 rounded-xl bg-emerald-500/15 text-emerald-300 grid place-items-center">➕</span>
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">Crear plantilla</div>
            <div class="text-xs text-slate-300/70 truncate">Diseñar y enviar a aprobación</div>
          </div>
          <span class="text-slate-300/60 group-hover:text-slate-100/80">›</span>
        </a>

        <div class="pt-3 px-2 text-[11px] uppercase tracking-wider text-slate-300/70">Campañas</div>

        {{-- Envíos masivos --}}
        <a href="{{ route('envios.index') }}"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-white/5 transition
                  {{ request()->routeIs('envios.*') ? 'bg-white/10 ring-1 ring-white/10' : '' }}">
          <span class="h-9 w-9 rounded-xl bg-white/5 grid place-items-center">📤</span>
          <div class="flex-1 min-w-0">
            <div class="font-medium truncate">Envíos masivos</div>
            <div class="text-xs text-slate-300/70 truncate">Cargar Excel y enviar</div>
          </div>
          <span class="text-slate-300/60 group-hover:text-slate-100/80">›</span>
        </a>
      </nav>

      {{-- Usuario + Logout --}}
      <div class="px-5 py-4 border-t border-white/10">
        @auth
          <div class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-xl bg-white/10 grid place-items-center font-semibold">
              {{ mb_strtoupper(mb_substr(auth()->user()->nombre ?? (auth()->user()->email ?? 'U'), 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-sm font-semibold truncate">
                {{ auth()->user()->nombre ?? auth()->user()->email ?? 'Usuario' }}
              </p>
              <p class="text-xs text-slate-300/70 truncate">Conectado</p>
            </div>

            <form action="{{ route('logout') }}" method="POST">
              @csrf
              <button class="text-xs px-3 py-1.5 rounded-xl border border-red-400/40 text-red-200 hover:text-white hover:bg-red-500/15 transition">
                Salir
              </button>
            </form>
          </div>
        @endauth
      </div>
    </aside>

    {{-- Contenido principal --}}
    <main class="flex-1 flex flex-col">

      {{-- Header --}}
      <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6">
        <div class="flex items-center gap-3 min-w-0">
          <div class="h-10 w-10 rounded-xl bg-emerald-500/10 text-emerald-700 grid place-items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 16 16">
              <path d="M13.601 2.326A7.854 7.854 0 0 0 8.007 0C3.58 0 .047 3.535.047 7.962c0 1.404.366 2.772 1.06 3.982L0 16l4.187-1.095a7.935 7.935 0 0 0 3.82.97h.003c4.427 0 7.96-3.535 7.96-7.962a7.9 7.9 0 0 0-2.369-5.587zM8.01 14.53h-.003a6.59 6.59 0 0 1-3.356-.93l-.24-.144-2.485.65.663-2.424-.156-.25a6.56 6.56 0 0 1-1.012-3.47c0-3.63 2.956-6.59 6.59-6.59a6.56 6.56 0 0 1 4.66 1.93 6.57 6.57 0 0 1 1.93 4.66c0 3.63-2.956 6.59-6.59 6.59z"/>
              <path d="M11.268 9.77c-.146-.073-.864-.426-1-.475-.137-.05-.236-.073-.335.073-.1.146-.385.475-.472.573-.09.098-.18.11-.327.037-.146-.073-.617-.228-1.175-.726-.434-.387-.726-.864-.812-1.01-.087-.146-.01-.225.063-.298.066-.066.146-.172.22-.258.073-.086.098-.146.146-.245.05-.098.025-.184-.012-.258-.037-.073-.335-.804-.46-1.1-.12-.29-.243-.25-.335-.255h-.286c-.098 0-.258.037-.393.184-.136.146-.516.504-.516 1.23 0 .726.53 1.43.603 1.53.073.098 1.04 1.59 2.52 2.23.352.152.626.243.84.31.353.112.675.096.93.058.284-.042.864-.353.986-.694.123-.34.123-.633.086-.694-.037-.06-.135-.098-.282-.172z"/>
            </svg>
          </div>

          <div class="min-w-0">
            <h2 class="text-base md:text-lg font-semibold truncate">@yield('page-title', 'Panel')</h2>
            <p class="text-xs text-slate-500 truncate">@yield('page-subtitle')</p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <div class="hidden md:flex items-center gap-2 text-xs text-slate-500 bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            <span>En línea</span>
            <span class="text-slate-300">•</span>
            <span>{{ now()->format('d/m/Y H:i') }}</span>
          </div>

          {{-- Acción rápida: Crear plantilla --}}
          <a href="{{ route('plantillas.create') }}"
             class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition">
            <span class="text-base leading-none">➕</span>
            <span class="hidden sm:inline">Crear plantilla</span>
          </a>

          {{-- Acción rápida: Envío masivo --}}
          <a href="{{ route('envios.create') }}"
             class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800 transition">
            <span class="text-base leading-none">📤</span>
            <span class="hidden sm:inline">Envío masivo</span>
          </a>
        </div>
      </header>

      {{-- Contenido --}}
      <section class="flex-1 p-6 overflow-y-auto">
        {{-- Flash messages --}}
        @if (session('success'))
          <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-900">
            {{ session('success') }}
          </div>
        @endif

        @if (session('error'))
          <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
            {{ session('error') }}
          </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="p-4 md:p-6">
            @yield('content')
          </div>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
