<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Optichat – Inbox</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <style>
    :root{
      --bg-main:#0a1014;
      --bg-sidebar:#111827;
      --bg-chat:#0b141a;
      --bg-bubble-in:#202c33;
      --bg-bubble-out:#005c4b;
      --bg-panel:#111827;
      --accent:#00a884;
      --border:#1e293b;
      --text:#e5e7eb;
      --muted:#9ca3af;
    }
    *{box-sizing:border-box;}
    body{
      margin:0;
      font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;
      background:#020617;
      color:var(--text);
    }
    .chat-shell{
      display:flex;
      height:100vh;
      width:100%;
      overflow:hidden;
      background: radial-gradient(circle at top left, #1f2937, #020617);
    }

    /* SIDEBAR IZQUIERDO */
    .chat-sidebar{
      width:260px;
      min-width:240px;
      background:var(--bg-sidebar);
      border-right:1px solid var(--border);
      display:flex;
      flex-direction:column;
    }
    .chat-sidebar-header{
      padding:14px 16px;
      border-bottom:1px solid var(--border);
      display:flex;
      align-items:center;
      justify-content:space-between;
    }
    .logo-mini{
      font-weight:700;
      font-size:17px;
      letter-spacing:.03em;
    }
    .chat-sidebar-nav{
      padding:12px 10px;
    }
    .nav-btn{
      width:100%;
      text-align:left;
      padding:8px 10px;
      border-radius:10px;
      border:none;
      background:transparent;
      color:var(--muted);
      cursor:pointer;
      font-size:14px;
      display:flex;
      align-items:center;
      gap:8px;
      margin-bottom:4px;
    }
    .nav-btn.active{
      background:rgba(148,163,184,0.18);
      color:var(--text);
    }
    .nav-btn span.icon{
      width:18px;
      text-align:center;
      opacity:.8;
    }
    .chat-sidebar-footer{
      margin-top:auto;
      padding:10px 12px;
      border-top:1px solid var(--border);
      font-size:12px;
      color:var(--muted);
      display:flex;
      justify-content:space-between;
      align-items:center;
    }

    /* PANEL CENTRAL (CHAT) */
    .chat-main{
      flex:1;
      display:flex;
      flex-direction:column;
      background:var(--bg-chat);
    }
    .chat-main-header{
      padding:10px 14px;
      border-bottom:1px solid var(--border);
      display:flex;
      align-items:center;
      justify-content:space-between;
    }
    .chat-contact-name{
      font-weight:600;
      font-size:15px;
    }
    .chat-contact-meta{
      font-size:12px;
      color:var(--muted);
    }
    .chip{
      display:inline-flex;
      align-items:center;
      padding:2px 8px;
      border-radius:999px;
      border:1px solid var(--border);
      font-size:11px;
      margin-left:6px;
      color:var(--muted);
    }
    .chat-messages{
      flex:1;
      overflow-y:auto;
      padding:18px 20px;
      background-image:linear-gradient(rgba(15,23,42,.6),rgba(15,23,42,.8));
    }
    .bubble-row{
      display:flex;
      margin-bottom:6px;
    }
    .bubble-row.inbound{justify-content:flex-start;}
    .bubble-row.outbound{justify-content:flex-end;}

    .bubble{
      max-width:65%;
      padding:7px 10px;
      border-radius:12px;
      font-size:14px;
      line-height:1.35;
      position:relative;
      color:#e5e7eb;
    }
    .bubble.inbound{
      background:var(--bg-bubble-in);
      border-bottom-left-radius:2px;
    }
    .bubble.outbound{
      background:var(--bg-bubble-out);
      border-bottom-right-radius:2px;
    }
    .bubble-meta{
      font-size:11px;
      color:var(--muted);
      margin-top:3px;
      text-align:right;
    }

    .chat-input-bar{
      padding:10px 12px;
      border-top:1px solid var(--border);
      display:flex;
      gap:8px;
      align-items:flex-end;
    }
    .chat-input-textarea{
      flex:1;
      background:#111827;
      border:1px solid #1f2933;
      border-radius:999px;
      padding:10px 14px;
      color:var(--text);
      resize:none;
      font-size:14px;
      max-height:90px;
      min-height:40px;
    }
    .chat-input-textarea:focus{
      outline:none;
      border-color:var(--accent);
      box-shadow:0 0 0 1px rgba(34,197,94,.2);
    }
    .btn-send{
      border:none;
      border-radius:999px;
      padding:10px 14px;
      background:var(--accent);
      color:#022c22;
      font-weight:600;
      cursor:pointer;
      font-size:14px;
      display:flex;
      align-items:center;
      gap:4px;
      white-space:nowrap;
    }

    /* PANEL DERECHO (TEMPLATES) */
    .chat-right-panel{
      width:270px;
      min-width:240px;
      background:var(--bg-panel);
      border-left:1px solid var(--border);
      display:flex;
      flex-direction:column;
    }
    .right-header{
      padding:10px 12px;
      border-bottom:1px solid var(--border);
      font-size:13px;
      font-weight:600;
      display:flex;
      justify-content:space-between;
      align-items:center;
    }
    .right-body{
      padding:10px 12px;
      font-size:13px;
      overflow-y:auto;
    }
    .right-body label{
      display:block;
      margin-bottom:4px;
      color:var(--muted);
      font-size:12px;
    }
    select, textarea, input{
      font-family:inherit;
      font-size:13px;
      background:#020617;
      border-radius:10px;
      border:1px solid #1f2937;
      padding:7px 9px;
      color:var(--text);
      width:100%;
    }
    select:focus, textarea:focus{
      outline:none;
      border-color:var(--accent);
    }
    .btn-secondary{
      border-radius:999px;
      border:1px solid var(--accent);
      background:transparent;
      color:var(--accent);
      padding:7px 10px;
      font-size:12px;
      cursor:pointer;
      width:100%;
      margin-top:8px;
    }
    .template-pill{
      font-size:11px;
      padding:3px 7px;
      border-radius:999px;
      background:#020617;
      border:1px solid #1e293b;
      display:inline-block;
      margin:2px 3px 2px 0;
      color:var(--muted);
    }

    @media (max-width: 980px){
      .chat-right-panel{display:none;}
      .chat-sidebar{display:none;}
      .chat-main{flex:1;}
    }
  </style>
</head>
<body>

<div class="chat-shell">
  @yield('content')
</div>

</body>
</html>
