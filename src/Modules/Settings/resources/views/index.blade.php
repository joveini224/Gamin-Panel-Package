@extends('core::layouts.admin')

@section('title', __('core::common.nav_general_settings'))

@php
    $contentLocales = \Gamino\Panel\Support\Panel::contentLocales();
    $defaultLocale = (string) array_key_first($contentLocales);
    $hasTranslatableFields = collect($activeTab->fields)->contains(static fn ($f): bool => $f->translatable);
    $localeScope = 'settings-'.$activeTab->key;
@endphp

@section('content')
    <x-core::ui.page-header
        :title="__('core::common.nav_general_settings')"
        :subtitle="__($activeTab->description ?? 'settings::settings.subtitle')"
    />

    <x-core::ui.tab-layout :tabs="$tabNav">
        <form action="{{ route('settings.general.update', ['tab' => $activeTab->key]) }}" method="POST">
            @csrf
            @method('PUT')

            <x-core::ui.card :title="__($activeTab->label)" :icon="$activeTab->icon">
                @if ($hasTranslatableFields && count($contentLocales) > 1)
                    <x-slot:actions>
                        <x-core::form.locale-switcher :scope="$localeScope" :locales="$contentLocales" />
                    </x-slot:actions>
                @endif

                <div class="row g-3">
                    @foreach ($activeTab->fields as $field)
                        @php
                            $fieldVal = $values[$field->key] ?? null;
                            $fieldLabel = __($field->label);
                            $fieldHint = $field->hint ? __($field->hint) : null;
                            $fieldPlaceholder = $field->placeholder ? __($field->placeholder) : null;
                        @endphp

                        <div class="{{ $field->col }}">
                            @if ($field->translatable)
                                @foreach ($contentLocales as $localeCode => $localeMeta)
                                    @php
                                        $isDefaultPane = $localeCode === $defaultLocale;
                                        $localeVal = is_array($fieldVal) ? ($fieldVal[$localeCode] ?? '') : ($localeCode === config('locales.default', 'fa') ? $fieldVal : '');
                                        $inputName = "{$field->key}[{$localeCode}]";
                                        $isLtr = ($localeMeta['dir'] ?? 'rtl') === 'ltr';
                                        $labelWithLang = count($contentLocales) > 1
                                            ? $fieldLabel.' ('.($localeMeta['code'] ?? strtoupper($localeCode)).')'
                                            : $fieldLabel;
                                    @endphp
                                    <div
                                        data-locale-scope="{{ $localeScope }}"
                                        data-locale-pane="{{ $localeCode }}"
                                        @class(['d-none' => ! $isDefaultPane])
                                    >
                                        @if ($field->type === 'textarea')
                                            <x-core::form.textarea
                                                :name="$inputName"
                                                :label="$labelWithLang"
                                                :value="$localeVal"
                                                :rows="$field->rows"
                                                :ltr="$isLtr"
                                                :hint="$fieldHint"
                                                :placeholder="$fieldPlaceholder"
                                            />
                                        @elseif ($field->type === 'rich_text')
                                            <x-core::form.rich-text
                                                :name="$inputName"
                                                :label="$labelWithLang"
                                                :value="$localeVal"
                                                :dir="$localeMeta['dir'] ?? 'rtl'"
                                                :hint="$fieldHint"
                                            />
                                        @elseif ($field->type === 'tags')
                                            <x-core::form.tags
                                                :name="$inputName"
                                                :label="$labelWithLang"
                                                :value="$localeVal"
                                                :hint="$fieldHint"
                                            />
                                        @else
                                            <x-core::form.input
                                                :name="$inputName"
                                                :label="$labelWithLang"
                                                :value="$localeVal"
                                                :ltr="$isLtr"
                                                :hint="$fieldHint"
                                                :placeholder="$fieldPlaceholder"
                                            />
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                @if ($field->type === 'textarea')
                                    <x-core::form.textarea
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :value="$fieldVal"
                                        :rows="$field->rows"
                                        :ltr="$field->ltr"
                                        :hint="$fieldHint"
                                        :placeholder="$fieldPlaceholder"
                                    />
                                @elseif ($field->type === 'rich_text')
                                    <x-core::form.rich-text
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :value="$fieldVal"
                                        :hint="$fieldHint"
                                    />
                                @elseif ($field->type === 'switch')
                                    <x-core::form.switch
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :checked="(bool) $fieldVal"
                                        :hint="$fieldHint"
                                    />
                                @elseif ($field->type === 'select')
                                    <x-core::form.select
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :options="$field->resolvedOptions()"
                                        :selected="$fieldVal"
                                        :hint="$fieldHint"
                                    />
                                @elseif ($field->type === 'media' && \Gamino\Panel\Support\Panel::moduleEnabled('media'))
                                    <x-media::picker
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :value="$fieldVal"
                                        :preview-url="$mediaPreviews[$field->key]['url'] ?? null"
                                        :file-name="$mediaPreviews[$field->key]['name'] ?? null"
                                        type="image"
                                        :hint="$fieldHint"
                                    />
                                @elseif ($field->type === 'tags')
                                    <x-core::form.tags
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :value="$fieldVal"
                                        :hint="$fieldHint"
                                    />
                                @else
                                    <x-core::form.input
                                        :type="in_array($field->type, ['email', 'url', 'number'], true) ? $field->type : 'text'"
                                        :name="$field->key"
                                        :label="$fieldLabel"
                                        :value="$fieldVal"
                                        :ltr="$field->ltr"
                                        :hint="$fieldHint"
                                        :placeholder="$fieldPlaceholder"
                                    />
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>

                <x-slot:footer>
                    <div class="d-flex justify-content-end">
                        <x-core::ui.button type="submit" variant="primary" icon="bi-check2-circle">
                            {{ __('core::common.save_changes') }}
                        </x-core::ui.button>
                    </div>
                </x-slot:footer>
            </x-core::ui.card>
        </form>
    </x-core::ui.tab-layout>
@endsection
