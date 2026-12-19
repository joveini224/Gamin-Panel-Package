<?php

namespace Gamino\Panel\Modules\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResizeMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'width' => ['required', 'integer', 'min:16', 'max:4096'],
            'height' => ['required', 'integer', 'min:16', 'max:4096'],
            'mode' => ['nullable', Rule::in(['contain', 'cover'])],
            'variant' => ['nullable', 'string', 'max:50', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'quality' => ['nullable', 'integer', 'min:10', 'max:100'],
            'format' => ['nullable', Rule::in(['jpg', 'jpeg', 'png', 'webp', 'gif'])],
        ];
    }
}
