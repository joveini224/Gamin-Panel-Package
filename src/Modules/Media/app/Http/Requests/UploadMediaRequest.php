<?php

namespace Gamino\Panel\Modules\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadMediaRequest extends FormRequest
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
        $maxKb = (int) config('media.max_file_size_kb', 20480);

        return [
            'file' => ['required_without_all:files,upload', 'file', "max:{$maxKb}"],
            'upload' => ['required_without_all:file,files', 'file', "max:{$maxKb}"],
            'files' => ['required_without_all:file,upload', 'array', 'max:20'],
            'files.*' => ['file', "max:{$maxKb}"],
            'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
            'visibility' => ['nullable', Rule::in(['public', 'private'])],
            'type' => ['nullable', Rule::in(['image', 'video', 'audio', 'document'])],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required_without_all' => __('media::media.errors.file_required'),
            'file.max' => __('media::media.errors.max_size', ['max' => (int) config('media.max_file_size_kb', 20480)]),
            'files.*.max' => __('media::media.errors.max_size', ['max' => (int) config('media.max_file_size_kb', 20480)]),
        ];
    }
}
