<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kost Management')</title>
    <style>
        body { margin:0; font-family:system-ui,sans-serif; background:#0f1714; color:#f8f0e1; }
        nav { display:flex; gap:16px; align-items:center; justify-content:space-between; padding:14px 24px; background:#16241e; border-bottom:1px solid #264336; }
        nav a { color:#f8f0e1; text-decoration:none; font-size:14px; }
        .wrap { max-width:1100px; margin:24px auto; padding:0 20px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:20px; }
        .card { background:#16241e; border:1px solid #264336; border-radius:12px; padding:16px; margin-bottom:18px; }
        table { width:100%; border-collapse:collapse; font-size:14px; }
        th, td { padding:10px 8px; border-bottom:1px solid #264336; text-align:left; }
        input, select, button { padding:8px 10px; border-radius:6px; border:1px solid #355848; background:#0f1714; color:#f8f0e1; }
        button { background:#0D6E5D; border:0; cursor:pointer; font-weight:600; }
        .alert-ok { background:#13382e; border:1px solid #1f6b56; padding:10px 14px; border-radius:8px; margin-bottom:14px; }
        .alert-err { background:#3b181c; border:1px solid #8a2c36; padding:10px 14px; border-radius:8px; margin-bottom:14px; }
    </style>
</head>
<body>
    <nav>
        <div style="display:flex;gap:16px;align-items:center;">
            <strong>Kost System</strong>
            @if(auth()->check() && in_array(auth()->user()->role, ['owner','staff'], true))
                <a href="/dashboard">Dashboard</a>
                <a href="/rooms">Kamar</a>
            @elseif(auth()->check())
                <a href="/tenant/invoices">Tagihan Saya</a>
            @endif
        </div>
        @auth
            <form method="POST" action="/logout" style="margin:0;">
                @csrf
                <span style="font-size:13px;margin-right:10px;opacity:.85;">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <button type="submit">Logout</button>
            </form>
        @endauth
    </nav>
    <div class="wrap">
        @if(session('success')) <div class="alert-ok">{{ session('success') }}</div> @endif
        @if($errors->any()) <div class="alert-err">{{ $errors->first() }}</div> @endif
        @yield('content')
    </div>
</body>
</html>