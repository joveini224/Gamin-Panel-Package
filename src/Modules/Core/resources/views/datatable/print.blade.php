@php
  $locale = app()->getLocale();
  $dir = (string) config("locales.supported.{$locale}.dir", 'rtl');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $title }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Vazirmatn:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: 'Vazirmatn', 'Inter', Tahoma, sans-serif;
      color: #0f172a;
      background: #ffffff;
      margin: 0;
      padding: 24px;
    }
    .print-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 18px;
      padding-bottom: 12px;
      border-bottom: 2px solid #e2e8f0;
    }
    .print-header h1 { margin: 0; font-size: 18px; }
    .print-meta { font-size: 12px; color: #64748b; }
    .print-actions { display: flex; align-items: center; gap: 8px; }
    .btn-print {
      background: #4f46e5;
      color: #fff;
      border: 0;
      border-radius: 8px;
      padding: 8px 16px;
      font-family: inherit;
      font-size: 13px;
      cursor: pointer;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12.5px;
    }
    th, td {
      border: 1px solid #cbd5e1;
      padding: 8px 10px;
      text-align: {{ $dir === 'rtl' ? 'right' : 'left' }};
    }
    th {
      background: #f8fafc;
      font-weight: 700;
    }
    tr:nth-child(even) td { background: #fcfcfd; }
    @media print {
      body { padding: 0; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body>
  <div class="print-header">
    <div>
      <h1>{{ $title }}</h1>
      <div class="print-meta">{{ now()->format('Y-m-d H:i') }} — {{ count($rows) }}</div>
      @if ($isPdfHint)
        <div class="print-meta no-print" style="margin-top: 4px;">{{ __('core::datatable.pdf_hint') }}</div>
      @endif
    </div>
    <div class="print-actions no-print">
      <button type="button" class="btn-print" onclick="window.print()">{{ __('core::datatable.print_now') }}</button>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        @foreach ($headers as $header)
          <th>{{ $header }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $row)
        <tr>
          @foreach ($row as $cell)
            <td>{{ $cell }}</td>
          @endforeach
        </tr>
      @empty
        <tr>
          <td colspan="{{ max(1, count($headers)) }}" style="text-align: center; color: #64748b;">
            {{ __('core::datatable.empty') }}
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>

  @if ($autoPrint)
    <script>
      window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 250);
      });
    </script>
  @endif
</body>
</html>
