<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang dalam Perbaikan &mdash; SIRESTEDUH</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f0fdf4; color: #14532d;
               text-align: center; padding: 1.5rem; }
        .card { max-width: 560px; }
        .icon { font-size: 5rem; animation: spin 2.4s linear infinite; }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        h1 { font-size: 1.6rem; margin: 1.2rem 0 .5rem; }
        p { color: #4b5563; line-height: 1.6; }
        .badge { display: inline-block; margin-top: 1.2rem; background: #dcfce7; color: #15803d;
                 font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
                 border-radius: 999px; padding: .4rem 1.1rem; }
        .footer { margin-top: 2rem; font-size: .75rem; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon"><svg class="w-20 h-20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
        <h1>SIRESTEDUH Sedang dalam Perbaikan</h1>
        <p>{{ $message }}</p>
        <span class="badge">Maintenance Mode</span>
        <div class="footer">&copy; {{ date('Y') }} BUMDes Wisata Teduh Glamping — SIRESTEDUH</div>
    </div>
</body>
</html>
