<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance badge · {{ $employee->full_name }}</title>
    @vite(['resources/css/app.css'])
    <style>
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { background: #0b0b0c; color: #e5e5e5; font-family: 'DM Sans', system-ui, sans-serif; }
        .badge-actions { max-width: 480px; margin: 2rem auto; display: flex; gap: .75rem; justify-content: center; }
        .badge-actions button, .badge-actions a {
            padding: .7rem 1.4rem; border-radius: .6rem; font-size: .75rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .1em; cursor: pointer; text-decoration: none; border: 1px solid rgba(229,166,56,.4);
        }
        .badge-actions .print { background: #E5A638; color: #15120d; border: none; }
        .badge-actions a { color: #e5e5e5; }
        .badge {
            width: 420px; margin: 1.5rem auto; background: linear-gradient(160deg,#151517,#0f0f11);
            border: 1px solid rgba(229,166,56,.35); border-radius: 1.1rem; overflow: hidden;
            font-family: 'Playfair Display', 'DM Sans', serif;
        }
        .badge-head { display: flex; align-items: center; gap: .8rem; padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,.08); }
        .badge-head .mark { width: 2.2rem; height: 2.2rem; border-radius: 999px; border: 1px solid rgba(229,166,56,.5); display: grid; place-items: center; color: #E5A638; font-size: 1rem; }
        .badge-head .brand { font-size: .8rem; font-weight: 700; letter-spacing: .28em; }
        .badge-head .sub { font-size: .55rem; letter-spacing: .18em; color: #9a9a9a; text-transform: uppercase; }
        .badge-photo { text-align: center; padding-top: 1.5rem; }
        .badge-photo .qrbox { display: inline-block; background: #fff; padding: .9rem; border-radius: .8rem; }
        .badge-photo img.qr { width: 150px; height: 150px; display: block; }
        .badge-name { text-align: center; font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 600; margin-top: 1rem; }
        .badge-meta { text-align: center; font-size: .7rem; letter-spacing: .12em; color: #9a9a9a; text-transform: uppercase; margin-top: .25rem; }
        .badge-emp { text-align: center; margin-top: .9rem; font-size: .7rem; font-weight: 700; letter-spacing: .18em; color: #E5A638; }
        .badge-foot { margin-top: 1.4rem; padding: .9rem 1.5rem; border-top: 1px solid rgba(255,255,255,.08); display: flex; justify-content: space-between; font-size: .55rem; letter-spacing: .15em; color: #7a7a7a; text-transform: uppercase; }
        @media print {
            body { background: #fff; color: #111; }
            .badge { margin: 0; border-color: #222; box-shadow: none; }
            .badge-actions { display: none; }
            .badge-head .mark { color: #0b0b0c; border-color: #222; }
            .badge-emp, .badge-name { color: #111; }
            .badge-meta, .badge-foot { color: #555; }
        }
    </style>
</head>
<body>
    <div class="badge-actions">
        <button class="print" onclick="window.print()">Print card</button>
        <a href="{{ route('admin.employees.show', $employee) }}" target="_blank">Back to profile</a>
    </div>
    <div class="badge">
        <div class="badge-head">
            <span class="mark">✦</span>
            <div>
                <div class="brand">{{ $siteSettings['logo_text'] ?? 'RESTFOOD' }}</div>
                <div class="sub">Attendance badge</div>
            </div>
        </div>
        <div class="badge-photo">
            <div class="qrbox"><img class="qr" src="{{ route('admin.employees.qr', $employee) }}" alt="QR code"></div>
        </div>
        <div class="badge-name">{{ $employee->full_name }}</div>
        <div class="badge-meta">{{ $employee->position?->name ?? 'Team member' }} · {{ $employee->department?->name ?? '' }}</div>
        <div class="badge-emp">{{ $employee->employee_id }}</div>
        <div class="badge-foot">
            <span>Present your card</span>
            <span>{{ strtoupper($employee->employee_id) }}</span>
        </div>
    </div>
</body>
</html>
