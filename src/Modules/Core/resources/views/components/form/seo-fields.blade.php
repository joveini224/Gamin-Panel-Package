@props([
    'model' => null,
    'prefix' => 'seo',
    'scope' => null,
])

@php
    $seo = $model?->seoMeta;
    $contentLocales = \Gamino\Panel\Support\Panel::contentLocales();
    $defaultLocale = (string) array_key_first($contentLocales);
    $localeScope = $scope ?? 'seo-'.$prefix;
    $robotsOptions = [
        'index, follow' => 'index, follow',
        'noindex, follow' => 'noindex, follow',
        'index, nofollow' => 'index, nofollow',
        'noindex, nofollow' => 'noindex, nofollow',
    ];
    $ogPreviewUrl = null;
    $ogFileName = null;
    if ($seo?->og_image_id && class_exists(\Gamino\Panel\Modules\Media\Models\Media::class)) {
        $media = \Gamino\Panel\Modules\Media\Models\Media::query()->find($seo->og_image_id);
        if ($media !== null) {
            $ogPreviewUrl = method_exists($media, 'url') ? $media->url('thumb') : null;
            $ogFileName = $media->original_name ?? $media->file_name ?? null;
        }
    }
@endphp

<x-core::ui.card :title="__('core::common.seo_section_title')" icon="bi-search">
    @if (count($contentLocales) > 1 && $scope === null)
        <x-slot:actions>
            <x-core::form.locale-switcher :scope="$localeScope" :locales="$contentLocales" />
        </x-slot:actions>
    @endif

    @foreach ($contentLocales as $localeCode => $localeMeta)
        @php
            $isDefaultPane = $localeCode === $defaultLocale;
            $isLtr = ($localeMeta['dir'] ?? 'rtl') === 'ltr';
            $suffix = count($contentLocales) > 1 ? ' ('.($localeMeta['code'] ?? strtoupper($localeCode)).')' : '';
        @endphp
        <div
            data-locale-scope="{{ $localeScope }}"
            data-locale-pane="{{ $localeCode }}"
            @class(['d-none' => ! $isDefaultPane])
        >
            <x-core::form.input
                :name="$prefix.'[meta_title]['.$localeCode.']'"
                :label="__('core::common.seo_meta_title').$suffix"
                :value="$seo?->getTranslation('meta_title', $localeCode, false)"
                :ltr="$isLtr"
            />

            <x-core::form.textarea
                :name="$prefix.'[meta_description]['.$localeCode.']'"
                :label="__('core::common.seo_meta_description').$suffix"
                :value="$seo?->getTranslation('meta_description', $localeCode, false)"
                :rows="3"
                :ltr="$isLtr"
            />

            <x-core::form.tags
                :name="$prefix.'[meta_keywords]['.$localeCode.']'"
                :label="__('core::common.seo_meta_keywords').$suffix"
                :value="$seo?->getTranslation('meta_keywords', $localeCode, false)"
            />
        </div>
    @endforeach

    <div class="row g-3">
        <div class="col-md-6">
            <x-core::form.input
                type="url"
                :name="$prefix.'[canonical_url]'"
                :label="__('core::common.seo_canonical_url')"
                :value="$seo?->canonical_url"
                :ltr="true"
                placeholder="https://example.com/..."
            />
        </div>

        <div class="col-md-6">
            <x-core::form.select
                :name="$prefix.'[robots]'"
                :label="__('core::common.seo_robots')"
                :options="$robotsOptions"
                :selected="$seo?->robots ?? 'index, follow'"
            />
        </div>

        @if (\Gamino\Panel\Support\Panel::moduleEnabled('media'))
            <div class="col-12">
                <x-media::picker
                    :name="$prefix.'[og_image_id]'"
                    :label="__('core::common.seo_og_image')"
                    :value="$seo?->og_image_id"
                    :preview-url="$ogPreviewUrl"
                    :file-name="$ogFileName"
                    type="image"
                />
            </div>
        @endif
    </div>
</x-core::ui.card>
