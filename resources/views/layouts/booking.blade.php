<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Book Appointment') — {{ $brandName ?? 'Trimly' }}</title>
    <style>
        :root {
            --bg: #f6f7fb;
            --surface: #ffffff;
            --text: #171a2b;
            --muted: #6f7487;
            --border: #e7e8ef;
            --primary: #5b4bff;
            --primary-dark: #4939e8;
            --primary-soft: #efedff;
            --danger: #d64545;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; font-family: Inter, ui-sans-serif, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: var(--text); background: var(--bg); }
        .booking-shell { min-height: 100vh; display: flex; flex-direction: column; }
        .booking-header { background: #17152f; color: white; padding: 20px 32px; display: flex; align-items: center; justify-content: space-between; }
        .booking-header .logo { font-size: 20px; font-weight: 800; letter-spacing: -1px; display: flex; align-items: center; gap: 10px; }
        .booking-header .logo-mark { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 9px; background: var(--primary); font-size: 15px; }
        .booking-main { flex: 1; padding: 32px; max-width: 900px; margin: 0 auto; width: 100%; }
        .booking-card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 28px; box-shadow: 0 5px 20px rgba(30,34,60,.025); }
        .booking-card h1 { margin: 0 0 6px; font-size: 22px; letter-spacing: -1px; }
        .booking-card p { margin: 0 0 20px; color: var(--muted); font-size: 13px; }
        .service-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
        .service-card { border: 1px solid var(--border); border-radius: 12px; padding: 18px; cursor: pointer; transition: border-color .15s, box-shadow .15s; background: var(--surface); text-decoration: none; color: inherit; display: block; }
        .service-card:hover { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(91,75,255,.08); }
        .service-card.selected { border-color: var(--primary); background: var(--primary-soft); }
        .service-card strong { display: block; font-size: 13px; margin-bottom: 4px; }
        .service-card small { color: var(--muted); font-size: 11px; }
        .service-card .price { margin-top: 8px; font-size: 13px; font-weight: 700; color: var(--primary); }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 0 16px; min-height: 42px; border-radius: 10px; font-size: 12px; font-weight: 700; cursor: pointer; border: 0; text-decoration: none; }
        .btn-primary { color: white; background: var(--primary); box-shadow: 0 8px 18px rgba(91,75,255,.18); }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { color: #65697a; background: white; border: 1px solid #e1e2e9; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .field { margin-bottom: 16px; }
        .field label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 650; }
        .field input, .field select { width: 100%; height: 44px; padding: 0 14px; border: 1px solid var(--border); border-radius: 10px; outline: none; background: var(--surface); color: var(--text); font: inherit; }
        .field input:focus, .field select:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(91,75,255,.1); }
        .time-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; }
        .time-slot { padding: 10px; border: 1px solid var(--border); border-radius: 10px; text-align: center; cursor: pointer; font-size: 12px; font-weight: 600; background: var(--surface); }
        .time-slot:hover { border-color: var(--primary); }
        .time-slot.selected { background: var(--primary); color: white; border-color: var(--primary); }
        .time-slot.unavailable { opacity: .4; cursor: not-allowed; text-decoration: line-through; }
        .steps { display: flex; gap: 8px; margin-bottom: 20px; }
        .step { flex: 1; height: 4px; border-radius: 2px; background: #e7e8ef; }
        .step.active { background: var(--primary); }
        .error { padding: 12px 14px; border-radius: 10px; background: #fff0f0; border: 1px solid #ffd3d3; color: var(--danger); font-size: 12px; margin-bottom: 16px; }
        .success-panel { text-align: center; padding: 40px 20px; }
        .success-panel .check { width: 56px; height: 56px; border-radius: 50%; background: #e4f6eb; color: #2caa68; display: grid; place-items: center; margin: 0 auto 16px; font-size: 24px; }
        @media (max-width: 600px) { .booking-main { padding: 20px; } .service-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="booking-shell">
        <header class="booking-header">
            <div class="logo">
                <div class="logo-mark">T</div>
                <span>{{ $brandName ?? 'Trimly' }}</span>
            </div>
        </header>
        <main class="booking-main">
            @yield('content')
        </main>
    </div>
</body>
</html>
