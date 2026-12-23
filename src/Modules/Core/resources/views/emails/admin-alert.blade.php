<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8" />
    <title>{{ $alertTitle }}</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; background: #f8fafc; padding: 24px; color: #1e293b;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <h2 style="margin: 0 0 12px; font-size: 18px; color: #0f172a;">{{ $alertTitle }}</h2>
        @if ($alertBody)
            <p style="margin: 0 0 20px; line-height: 1.7; color: #475569;">{{ $alertBody }}</p>
        @endif
        @if ($actionUrl)
            <p style="margin: 0;">
                <a href="{{ $actionUrl }}" style="display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 14px;">
                    {{ app()->getLocale() === 'fa' ? 'مشاهده در پنل مدیریت' : 'View in Admin Panel' }}
                </a>
            </p>
        @endif
    </div>
</body>
</html>
