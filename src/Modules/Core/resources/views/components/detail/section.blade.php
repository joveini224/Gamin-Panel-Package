@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
])

<x-core::ui.card :title="$title" :subtitle="$subtitle" :icon="$icon" {{ $attributes }}>
    <div class="row g-3">
        {{ $slot }}
    </div>
</x-core::ui.card>
