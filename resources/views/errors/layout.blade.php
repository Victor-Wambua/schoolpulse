<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>@yield('title') · SchoolPulse</title>
<style>
:root{--paper:#FBF7EE;--surface:#fff;--ink:#1B2340;--ink-2:#4A5170;--brand:#2B3F9E;--on-brand:#fff;--rule:#D9D0BC;--hl:#F2B632}
@media (prefers-color-scheme:dark){:root{--paper:#12162B;--surface:#1B2140;--ink:#F1EEE4;--ink-2:#B9BDD6;--brand:#9DB0FF;--on-brand:#10173F;--rule:#343C66}}
body{margin:0;background:var(--paper);color:var(--ink);font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.note{background:var(--hl);color:#1B2340;font-size:.8rem;font-weight:600;padding:6px 12px}
main{max-width:520px;margin:48px auto;padding:0 16px}
.card{background:var(--surface);border:1px solid var(--rule);border-radius:12px;padding:20px}
h1{font:700 1.5rem/1.2 Georgia,serif;margin:0 0 12px}
p{margin:0 0 12px}.muted{color:var(--ink-2)}
a.btn{display:inline-flex;align-items:center;min-height:48px;padding:0 18px;border-radius:6px;background:var(--brand);color:var(--on-brand);font-weight:600;text-decoration:none}
a:focus-visible{outline:3px solid var(--ink);outline-offset:2px}
</style>
</head>
<body>
<div class="note" role="region" aria-label="Demonstration data notice">Synthetic demonstration data · Fictional school · Not for real children's records</div>
<main id="main">
<div class="card">
<h1>@yield('heading')</h1>
@yield('body')
<p><a class="btn" href="/">Go to your home page</a></p>
</div>
<p class="muted">Error {{ $code ?? '' }}</p>
</main>
</body>
</html>
