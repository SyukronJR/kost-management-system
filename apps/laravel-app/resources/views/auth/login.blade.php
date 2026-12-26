<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Kost Management</title>
</head>
<body style="background:#0f1714;color:#f8f0e1;font-family:sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;">
    <form method="POST" action="/login" style="width:360px;padding:24px;border:1px solid #264336;border-radius:12px;background:#16241e;">
        @csrf
        <h1 style="margin:0 0 16px;font-size:20px;">Masuk Sistem Kos</h1>

        @if ($errors->any())
            <p style="color:#fca5a5;font-size:14px;">{{ $errors->first() }}</p>
        @endif

        <label style="display:block;margin-bottom:12px;">
            Email
            <input type="email" name="email" value="{{ old('email') }}" required style="width:100%;padding:8px;margin-top:4px;border-radius:6px;border:1px solid #355848;background:#0f1714;color:#fff;">
        </label>

        <label style="display:block;margin-bottom:16px;">
            Password
            <input type="password" name="password" required style="width:100%;padding:8px;margin-top:4px;border-radius:6px;border:1px solid #355848;background:#0f1714;color:#fff;">
        </label>

        <button type="submit" style="width:100%;padding:10px;border:0;border-radius:6px;background:#0D6E5D;color:#f8f0e1;font-weight:600;cursor:pointer;">
            Masuk
        </button>
    </form>
</body>
</html>