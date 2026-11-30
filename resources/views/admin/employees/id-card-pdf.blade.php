<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 0;
            background: #FFFFFF;
            color: #333333;
            text-align: center;
        }
        .header {
            background-color: #2E7D32;
            color: #FFFFFF;
            padding: 16px 10px;
        }
        .brand { font-size: 16px; font-weight: bold; margin: 0; }
        .sub { font-size: 9px; margin: 2px 0 0; opacity: 0.9; }
        .body { padding: 16px 14px; }
        .photo {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #2E7D32;
            margin-bottom: 10px;
        }
        .name { font-size: 15px; font-weight: bold; margin: 4px 0 2px; }
        .position { font-size: 11px; color: #1565C0; font-weight: bold; margin: 0 0 14px; }
        .qr-box {
            display: inline-block;
            padding: 8px;
            border: 1px solid #E0E0E0;
            border-radius: 8px;
        }
        .code { font-size: 10px; color: #666666; margin-top: 8px; }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #F5F7FA;
            border-top: 2px solid #2E7D32;
            padding: 8px;
            font-size: 9px;
            color: #555555;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">WangjeeTime</p>
        <p class="sub">WANGJEE AGRIBIOTECH — EMPLOYEE ID</p>
    </div>

    <div class="body">
        @if($employee->photo_path && file_exists(storage_path('app/public/' . $employee->photo_path)))
            <img src="{{ storage_path('app/public/' . $employee->photo_path) }}" class="photo">
        @endif

        <p class="name">{{ $employee->full_name }}</p>
        <p class="position">{{ $employee->position }}</p>

        <div class="qr-box">
            <img src="data:image/svg+xml;base64,{{ $qrSvg }}" width="135" height="135">
        </div>

        <p class="code">ID: {{ $employee->qr_code }}</p>
    </div>

    <div class="footer">
        Scan QR code upon arrival &amp; departure.
    </div>
</body>
</html>