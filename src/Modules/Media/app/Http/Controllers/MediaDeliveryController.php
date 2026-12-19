<?php

namespace Gamino\Panel\Modules\Media\Http\Controllers;

use Gamino\Panel\Modules\Media\Models\Media;
use Gamino\Panel\Modules\Media\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaDeliveryController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
    ) {}

    /**
     * Indirect inline proxy URL (/media/{uuid}/{variant?}).
     */
    public function show(Request $request, string $uuid, ?string $variant = null): StreamedResponse
    {
        $media = $this->resolveMedia($uuid);

        if ($media->isPrivate() && $request->user() === null) {
            abort(403);
        }

        return $this->mediaService->stream($media, $variant);
    }

    /**
     * Indirect forced download URL (/media/{uuid}/download/{variant?}).
     */
    public function download(Request $request, string $uuid, ?string $variant = null): StreamedResponse
    {
        $media = $this->resolveMedia($uuid);

        if ($media->isPrivate() && $request->user() === null) {
            abort(403);
        }

        return $this->mediaService->download($media, $variant);
    }

    /**
     * Time-limited signed URL delivery (/media/signed/{uuid}).
     */
    public function signed(Request $request, string $uuid): StreamedResponse
    {
        $media = $this->resolveMedia($uuid);
        $variant = $request->string('variant')->toString() ?: null;

        if ($request->boolean('download')) {
            return $this->mediaService->download($media, $variant);
        }

        return $this->mediaService->stream($media, $variant);
    }

    private function resolveMedia(string $uuid): Media
    {
        return Media::query()
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
