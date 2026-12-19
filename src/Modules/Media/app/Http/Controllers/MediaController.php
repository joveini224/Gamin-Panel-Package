<?php

namespace Gamino\Panel\Modules\Media\Http\Controllers;

use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Gamino\Panel\Modules\Core\Support\SelectOptions;
use Gamino\Panel\Modules\Media\Http\Requests\ResizeMediaRequest;
use Gamino\Panel\Modules\Media\Http\Requests\UpdateMediaRequest;
use Gamino\Panel\Modules\Media\Http\Requests\UploadMediaRequest;
use Gamino\Panel\Modules\Media\Http\Resources\MediaResource;
use Gamino\Panel\Modules\Media\Models\Media;
use Gamino\Panel\Modules\Media\Models\MediaFolder;
use Gamino\Panel\Modules\Media\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MediaController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeMediaPermission($request, 'media.view');

        $encodingEnabled = app(ValueCodec::class)->isEnabled();
        $folderId = $request->encodedId('folder_id', MediaFolder::class);

        $search = $request->string('search')->toString();
        $type = $request->string('type')->toString();
        $visibility = $request->string('visibility')->toString();

        $query = Media::query()
            ->when($folderId !== null, fn ($q) => $q->where('folder_id', $folderId))
            ->when($search !== '', fn ($q) => $q->search($search))
            ->when($type !== '', fn ($q) => $q->ofType($type))
            ->when(in_array($visibility, ['public', 'private'], true), fn ($q) => $q->where('visibility', $visibility))
            ->latest();

        $media = $query->paginate((int) config('media.per_page', 24))->withQueryString();
        $folders = MediaFolder::query()->orderBy('name')->get();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => MediaResource::collection($media->items())->resolve($request),
                'folders' => $folders->map(fn (MediaFolder $folder): array => [
                    'id' => $encodingEnabled ? $folder->encodedId() : $folder->id,
                    'parent_id' => $encodingEnabled ? MediaFolder::encodeId($folder->parent_id) : $folder->parent_id,
                    'name' => $folder->name,
                    'slug' => $folder->slug,
                ])->values(),
                'meta' => [
                    'current_page' => $media->currentPage(),
                    'last_page' => $media->lastPage(),
                    'total' => $media->total(),
                ],
            ]);
        }

        return view('media::index', [
            'mediaItems' => $media,
            'folders' => $folders,
            'folderOptions' => SelectOptions::fromModels($folders, 'name'),
            'currentFolderId' => $folderId,
            'encodedCurrentFolderId' => MediaFolder::encodeId($folderId),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'visibility' => $visibility,
            ],
        ]);
    }

    public function store(UploadMediaRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorizeMediaPermission($request, 'media.create');

        $options = [
            'folder_id' => $request->filled('folder_id') ? $request->integer('folder_id') : null,
            'visibility' => $request->string('visibility', 'public')->toString(),
            'type' => $request->string('type')->toString() ?: null,
            'alt' => $request->string('alt')->toString() ?: null,
            'uploaded_by' => $request->user()?->getKey(),
        ];

        // CKEditor SimpleUploadAdapter compatibility (`upload` field)
        if ($request->hasFile('upload')) {
            $uploaded = $this->mediaService->upload($request->file('upload'), [
                ...$options,
                'visibility' => 'public',
            ]);

            return response()->json([
                'url' => $uploaded->publicUrl(),
                'media' => (new MediaResource($uploaded))->resolve($request),
            ], 201);
        }

        $files = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        $uploadedItems = [];

        foreach ($files as $file) {
            if ($file !== null) {
                $uploadedItems[] = $this->mediaService->upload($file, $options);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('media::media.messages.uploaded'),
                'data' => MediaResource::collection($uploadedItems)->resolve($request),
            ], 201);
        }

        return redirect()
            ->route('media.index', array_filter(['folder_id' => MediaFolder::encodeId($options['folder_id'])]))
            ->with('media_status', __('media::media.messages.uploaded'));
    }

    public function update(UpdateMediaRequest $request, Media $media): JsonResponse|RedirectResponse
    {
        $this->authorizeMediaPermission($request, 'media.update');

        $media->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('media::media.messages.updated'),
                'data' => (new MediaResource($media->fresh()))->resolve($request),
            ]);
        }

        return back()->with('media_status', __('media::media.messages.updated'));
    }

    public function resize(ResizeMediaRequest $request, Media $media): JsonResponse|RedirectResponse
    {
        $this->authorizeMediaPermission($request, 'media.update');

        $validated = $request->validated();

        $updated = $this->mediaService->resize(
            media: $media,
            width: (int) $validated['width'],
            height: (int) $validated['height'],
            mode: (string) ($validated['mode'] ?? 'contain'),
            variantName: $validated['variant'] ?? null,
            quality: isset($validated['quality']) ? (int) $validated['quality'] : null,
            format: $validated['format'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('media::media.messages.resized'),
                'data' => (new MediaResource($updated))->resolve($request),
            ]);
        }

        return back()->with('media_status', __('media::media.messages.resized'));
    }

    public function temporaryLink(Request $request, Media $media): JsonResponse
    {
        $this->authorizeMediaPermission($request, 'media.view');

        $minutes = max(1, min(1440, $request->integer('minutes', (int) config('media.temporary_url_minutes', 15))));
        $variant = $request->string('variant')->toString() ?: null;
        $download = $request->boolean('download');

        return response()->json([
            'url' => $this->mediaService->temporaryUrl($media, $minutes, $variant, $download),
            'expires_at' => now()->addMinutes($minutes)->toIso8601String(),
        ]);
    }

    public function destroy(Request $request, Media $media): JsonResponse|RedirectResponse
    {
        $this->authorizeMediaPermission($request, 'media.delete');

        $force = $request->boolean('force');
        $this->mediaService->delete($media, $force);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('media::media.messages.deleted'),
            ]);
        }

        return back()->with('media_status', __('media::media.messages.deleted'));
    }

    private function authorizeMediaPermission(Request $request, string $permission): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
            return;
        }

        if (! method_exists($user, 'can') || ! $user->can($permission)) {
            abort(403);
        }
    }
}
