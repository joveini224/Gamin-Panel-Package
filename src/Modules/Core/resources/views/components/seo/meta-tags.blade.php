@props([
    'seo' => [],
    'title' => null,
    'description' => null,
])

@php
    $settings = app()->bound(\Gamino\Panel\Modules\Settings\Services\SettingsService::class)
        ? app(\Gamino\Panel\Modules\Settings\Services\SettingsService::class)
        : null;

    $siteName = $settings?->get('general.site_name') ?: config('app.name');
    $resolvedTitle = $title ?: ($seo['title'] ?? $settings?->get('seo.default_meta_title') ?: $siteName);
    $resolvedDesc = $description ?: ($seo['description'] ?? $settings?->get('seo.default_meta_description'));
    $resolvedKeywords = $seo['keywords'] ?? $settings?->get('seo.default_meta_keywords');
    $resolvedCanonical = $seo['canonical'] ?? url()->current();
    $resolvedRobots = $seo['robots'] ?? 'index, follow';
    $resolvedOgImage = $seo['og_image'] ?? null;
    $schema = $seo['schema'] ?? null;
@endphp

<title>{{ $resolvedTitle }}@if ($siteName && $resolvedTitle !== $siteName) | {{ $siteName }}@endif</title>
@if ($resolvedDesc)
<meta name="description" content="{{ $resolvedDesc }}" />
@endif
@if ($resolvedKeywords)
<meta name="keywords" content="{{ $resolvedKeywords }}" />
@endif
<meta name="robots" content="{{ $resolvedRobots }}" />
<link rel="canonical" href="{{ $resolvedCanonical }}" />

<meta property="og:title" content="{{ $resolvedTitle }}" />
@if ($resolvedDesc)
<meta property="og:description" content="{{ $resolvedDesc }}" />
@endif
<meta property="og:url" content="{{ $resolvedCanonical }}" />
<meta property="og:type" content="website" />
@if ($resolvedOgImage)
<meta property="og:image" content="{{ $resolvedOgImage }}" />
@endif
<meta name="twitter:card" content="{{ $resolvedOgImage ? 'summary_large_image' : 'summary' }}" />

@if (is_array($schema) && $schema !== [])
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endif
