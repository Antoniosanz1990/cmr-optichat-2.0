<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Login - Optichat CRM</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>

  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
  </style>
</head>

<body class="min-h-screen bg-[#0b141a] text-slate-100">
  <div class="min-h-screen grid lg:grid-cols-2">
    <!-- Lado izquierdo: branding -->
    <div class="hidden lg:flex flex-col justify-between p-10 border-r border-white/10">
      <div class="flex items-center gap-3">
        <div class="h-12 w-12 rounded-2xl bg-emerald-500/15 grid place-items-center">
          <!-- ícono tipo WA -->
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-emerald-300" fill="currentColor" viewBox="0 0 16 16">
            <path d="M13.601 2.326A7.854 7.854 0 0 0 8.007 0C3.58 0 .047 3.535.047 7.962c0 1.404.366 2.772 1.06 3.982L0 16l4.187-1.095a7.935 7.935 0 0 0 3.82.97h.003c4.427 0 7.96-3.535 7.96-7.962a7.9 7.9 0 0 0-2.369-5.587zM8.01 14.53h-.003a6.59 6.59 0 0 1-3.356-.93l-.24-.144-2.485.65.663-2.424-.156-.25a6.56 6.56 0 0 1-1.012-3.47c0-3.63 2.956-6.59 6.59-6.59a6.56 6.56 0 0 1 4.66 1.93 6.57 6.57 0 0 1 1.93 4.66c0 3.63-2.956 6.59-6.59 6.59z"/>
            <path d="M11.268 9.77c-.146-.073-.864-.426-1-.475-.137-.05-.236-.073-.335.073-.1.146-.385.475-.472.573-.09.098-.18.11-.327.037-.146-.073-.617-.228-1.175-.726-.434-.387-.726-.864-.812-1.01-.087-.146-.01-.225.063-.298.066-.066.146-.172.22-.258.073-.086.098-.146.146-.245.05-.098.025-.184-.012-.258-.037-.073-.335-.804-.46-1.1-.12-.29-.243-.25-.335-.255h-.286c-.098 0-.258.037-.393.184-.136.146-.516.504-.516 1.23 0 .726.53 1.43.603 1.53.073.098 1.04 1.59 2.52 2.23.352.152.626.243.84.31.353.112.675.096.93.058.284-.042.864-.353.986-.694.123-.34.123-.633.086-.694-.037-.06-.135-.098-.282-.172z"/>
          </svg>
        </div>

        <div>
          <div class="text-lg font-semibold leading-5">Optichat CRM</div>
          <div class="text-xs text-slate-300/80">WhatsApp Inbox • Mensajería</div>
        </div>
      </div>

      <div class="max-w-md">
        <h1 class="text-3xl font-semibold tracking-tight">Accede al inbox de WhatsApp</h1>
        <p class="mt-3 text-sm text-slate-300/80 leading-6">
          Inicia sesión con tu <b>usuario</b> y contraseña para administrar conversaciones, plantillas y envíos masivos.
        </p>

        <div class="mt-8 grid grid-cols-2 gap-3 text-xs text-slate-300/80">
          <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
            <div class="font-semibold text-slate-100">Plantillas</div>
            <div class="mt-1">Aprobadas en Meta</div>
          </div>
          <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
            <div class="font-semibold text-slate-100">Campañas</div>
            <div class="mt-1">Envíos masivos</div>
          </div>
        </div>
      </div>

      <div class="text-xs text-slate-400/70">
        © {{ date('Y') }} Optichat. Todos los derechos reservados.
      </div>
    </div>

    <!-- Lado derecho: card login -->
    <div class="flex items-center justify-center p-6">
      <div class="w-full max-w-md">
        <div class="lg:hidden mb-6 flex items-center gap-3">
          <div class="h-11 w-11 rounded-2xl bg-emerald-500/15 grid place-items-center">
            <span class="text-emerald-300 font-semibold">OC</span>
          </div>
          <div>
            <div class="text-lg font-semibold">Optichat CRM</div>
            <div class="text-xs text-slate-300/80">WhatsApp Inbox</div>
          </div>
        </div>

        <div class="rounded-3xl border border-white/10 bg-white/5 shadow-[0_20px_60px_rgba(0,0,0,.35)] backdrop-blur p-6">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="text-xl font-semibold tracking-tight">Iniciar sesión</h2>
              <p class="mt-1 text-xs text-slate-300/80">Usa tu usuario asignado</p>
            </div>
            <div class="h-10 w-10 rounded-2xl bg-emerald-500/15 grid place-items-center">
              <span class="text-emerald-300 font-semibold">✓</span>
            </div>
          </div>

          @if ($errors->any())
            <div class="mt-5 rounded-2xl border border-red-400/20 bg-red-500/10 px-4 py-3 text-sm text-red-100">
              <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <form action="{{ route('login.post') }}" method="POST" class="mt-5 space-y-4">
            @csrf

            <div>
              <label class="block text-[11px] font-semibold text-slate-200/90 mb-1">Usuario</label>
              <input type="text" name="usuario" value="{{ old('usuario') }}"
                     class="w-full rounded-2xl bg-white/5 border border-white/10 px-4 py-3 text-sm text-slate-100
                            placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500/40"
                     placeholder="admin / asesor" required autofocus>
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-200/90 mb-1">Contraseña</label>
              <div class="relative">
                <input id="password" type="password" name="password"
                       class="w-full rounded-2xl bg-white/5 border border-white/10 px-4 py-3 pr-12 text-sm text-slate-100
                              placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500/40"
                       placeholder="••••••••" required>
                <button type="button" id="togglePwd"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-xs px-2 py-1 rounded-lg
                               border border-white/10 bg-white/5 text-slate-200 hover:bg-white/10">
                  Ver
                </button>
              </div>
            </div>

            <button type="submit"
                    class="w-full rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-3 transition">
              Entrar
            </button>

            <div class="text-[11px] text-slate-300/70 leading-5">
              Si no tienes credenciales, solicita acceso al administrador de tu óptica.
            </div>
          </form>
        </div>

        <div class="mt-5 text-center text-xs text-slate-400/70">
          Conexión segura • Sesión protegida
        </div>
      </div>
    </div>
  </div>

  <script>
    (() => {
      const btn = document.getElementById('togglePwd');
      const input = document.getElementById('password');
      if (!btn || !input) return;

      btn.addEventListener('click', () => {
        const isPwd = input.type === 'password';
        input.type = isPwd ? 'text' : 'password';
        btn.textContent = isPwd ? 'Ocultar' : 'Ver';
      });
    })();
  </script>
</body>
</html>
