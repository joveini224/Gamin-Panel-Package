@props([
    'name' => 'password',
    'id' => null,
    'label' => null,
    'labelEn' => null,
    'placeholder' => null,
    'placeholderEn' => null,
    'icon' => 'bi-lock',
    'ltr' => true,
    'size' => null,
    'required' => false,
    'showRequiredIndicator' => false,
    'toggleable' => true,
    'hint' => null,
    'hintEn' => null,
    'invalidFeedback' => null,
    'invalidFeedbackEn' => null,
    'wrapperClass' => 'mb-3',
    'labelClass' => null,
    'errorBag' => 'default',
    'autocomplete' => false,
])

<x-core::form.input
    type="password"
    :name="$name"
    :id="$id"
    :label="$label"
    :label-en="$labelEn"
    :placeholder="$placeholder"
    :placeholder-en="$placeholderEn"
    :icon="$icon"
    :ltr="$ltr"
    :size="$size"
    :required="$required"
    :show-required-indicator="$showRequiredIndicator"
    :hint="$hint"
    :hint-en="$hintEn"
    :invalid-feedback="$invalidFeedback"
    :invalid-feedback-en="$invalidFeedbackEn"
    :wrapper-class="$wrapperClass"
    :label-class="$labelClass"
    :error-bag="$errorBag"
    :preserve-old="false"
    :autocomplete="$autocomplete"
    {{ $attributes }}
>
    @isset($labelAction)
        <x-slot:labelAction>
            {{ $labelAction }}
        </x-slot:labelAction>
    @endisset

    @if ($toggleable)
        <x-slot:endAction>
            <button type="button" class="input-icon-end border-0 bg-transparent" data-toggle-password aria-label="{{ __('core::common.show_password') }}">
                <i class="bi bi-eye"></i>
            </button>
        </x-slot:endAction>
    @endif
</x-core::form.input>
