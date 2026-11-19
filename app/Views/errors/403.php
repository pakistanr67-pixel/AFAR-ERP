<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 &mdash; Access Denied | AFAR</title>
    <script>
    (function () {
        var stored = null;
        try { stored = window.localStorage.getItem('afar-theme'); } catch (e) { stored = null; }
        document.documentElement.setAttribute('data-theme', stored === 'dark' ? 'dark' : 'light');
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(url('/css/app.css')) ?>">
</head>
<body>
<div class="app-shell" style="display:grid; place-items:center; min-height:100vh;">
    <div style="text-align:center; max-width:480px; padding:40px;">
        <img src="<?= htmlspecialchars(url('/images/du-logo.png')) ?>" alt="Dhofar University" style="height:56px; width:auto; margin-bottom:20px; opacity:0.8;">
        <div style="font-family:'Playfair Display',Georgia,serif; font-size:72px; font-weight:700; color:var(--danger); line-height:1; margin-bottom:16px;">403</div>
        <h1 style="font-size:1.5rem; margin-bottom:12px;">Access Denied</h1>
        <p style="color:var(--surface-muted); margin-bottom:28px; font-size:15px; line-height:1.6;">You do not have sufficient permissions to access this resource. Please contact your administrator if you believe this is an error.</p>
        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
            <a href="<?= htmlspecialchars(url('/dashboard')) ?>" class="btn">Go to Dashboard</a>
            <a href="javascript:history.back()" class="btn ghost">Go Back</a>
        </div>
    </div>
</div>
</body>
</html>
