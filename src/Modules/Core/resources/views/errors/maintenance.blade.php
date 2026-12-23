@php
    $isFa = app()->getLocale() === 'fa';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isFa ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $isFa ? 'سایت در حال بروزرسانی است' : 'Under Maintenance' }}</title>
    <style>
        body { font-family: Tahoma, system-ui, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 24px; text-align: center; }
        .card { max-width: 520px; background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 36px; }
        h1 { margin: 0 0 12px; font-size: 24px; }
        p { margin: 0; color: #cbd5e1; line-height: 1.8; }
    </style>
</head>
<body>
    <div class="card">
        <h1>{{ $isFa ? 'سایت موقتاً در حال بروزرسانی است' : 'We Will Be Back Soon' }}</h1>
        <p>{{ $message ?: ($isFa ? 'در حال انجام بروزرسانی و بهبود سیستم هستیم. لطفاً دقایقی دیگر مجدداً مراجعه کنید.' : 'We are currently performing scheduled maintenance. Please check back shortly.') }}</p>
    </div>
</body>
</html>
