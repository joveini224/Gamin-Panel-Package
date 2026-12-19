<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $dir }}">
<head>
  <meta charset="UTF-8" />
  <title>{{ $title }}</title>
  <style>
    table { border-collapse: collapse; width: 100%; font-family: Tahoma, Arial, sans-serif; font-size: 13px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 10px; text-align: {{ $dir === 'rtl' ? 'right' : 'left' }}; }
    th { background-color: #f1f5f9; font-weight: bold; }
  </style>
</head>
<body>
  <table>
    <thead>
      <tr>
        @foreach ($headers as $header)
          <th>{{ $header }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($rows as $row)
        <tr>
          @foreach ($row as $cell)
            <td>{{ $cell }}</td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
