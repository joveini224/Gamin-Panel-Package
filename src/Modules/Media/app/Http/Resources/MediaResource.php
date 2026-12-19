<?php

namespace Gamino\Panel\Modules\Media\Http\Resources;

use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Gamino\Panel\Modules\Media\Models\Media;
use Gamino\Panel\Modules\Media\Models\MediaFolder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $encodingEnabled = app(ValueCodec::class)->isEnabled();

        return [
            'id' => $encodingEnabled ? $this->encodedId() : $this->id,
            'uuid' => $this->uuid,
            'folder_id' => $encodingEnabled ? MediaFolder::encodeId($this->folder_id) : $this->folder_id,
            'disk' => $this->disk,
            'visibility' => $this->visibility,
            'original_name' => $this->original_name,
            'alt' => $this->alt,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'size' => $this->size,
            'human_size' => $this->humanSize(),
            'is_image' => $this->isImage(),
            'url' => $this->url(),
            'public_url' => $this->isPublic() ? $this->publicUrl() : null,
            'indirect_url' => $this->indirectUrl(),
            'download_url' => $this->indirectUrl(download: true),
            'temporary_url' => $this->temporaryUrl(),
            'thumb_url' => $this->isImage()
                ? ($this->hasVariant('thumb') ? $this->url('thumb') : $this->url())
                : null,
            'variants' => array_keys($this->variants()),
            'meta' => $this->meta,
            'created_at' => $this->created_at?->format('Y-m-d H:i'),
        ];
    }
}
