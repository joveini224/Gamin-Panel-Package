@php
  $flashToasts = [];

  foreach (['success', 'status', 'profile_status', 'password_status', 'media_status'] as $successKey) {
    if (session()->has($successKey) && filled(session($successKey))) {
      $flashToasts[] = [
        'type' => 'success',
        'message' => (string) session($successKey),
      ];
    }
  }

  foreach (['error', 'danger'] as $errorKey) {
    if (session()->has($errorKey) && filled(session($errorKey))) {
      $flashToasts[] = [
        'type' => 'danger',
        'message' => (string) session($errorKey),
      ];
    }
  }

  if (session()->has('warning') && filled(session('warning'))) {
    $flashToasts[] = [
      'type' => 'warning',
      'message' => (string) session('warning'),
    ];
  }

  if (session()->has('info') && filled(session('info'))) {
    $flashToasts[] = [
      'type' => 'info',
      'message' => (string) session('info'),
    ];
  }

  $customToast = session('toast');
  if (is_array($customToast) && filled($customToast['message'] ?? null)) {
    $flashToasts[] = [
      'type' => (string) ($customToast['type'] ?? 'success'),
      'message' => (string) $customToast['message'],
    ];
  }
@endphp

@if ($flashToasts !== [])
  <div id="gaminoFlashToasts" data-flash-toasts="{{ json_encode($flashToasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}" class="d-none" aria-hidden="true"></div>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const holder = document.getElementById('gaminoFlashToasts');
      if (!holder || !window.GaminoApp || typeof window.GaminoApp.toast !== 'function') return;
      try {
        const items = JSON.parse(holder.dataset.flashToasts || '[]');
        items.forEach(function (item, idx) {
          setTimeout(function () {
            window.GaminoApp.toast(item.message, item.type || 'success');
          }, idx * 140);
        });
      } catch (e) {}
    });
  </script>
@endif
