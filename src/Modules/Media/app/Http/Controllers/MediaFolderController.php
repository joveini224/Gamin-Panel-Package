<?php

namespace Gamino\Panel\Modules\Media\Http\Controllers;

use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Gamino\Panel\Modules\Media\Http\Requests\StoreFolderRequest;
use Gamino\Panel\Modules\Media\Models\MediaFolder;
use Gamino\Panel\Modules\Media\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MediaFolderController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
    ) {}

    public function store(StoreFolderRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorizeMediaPermission($request, 'media.create');

        $folder = $this->mediaService->createFolder(
            name: $request->string('name')->toString(),
            parentId: $request->filled('parent_id') ? $request->integer('parent_id') : null,
            userId: $request->user()?->getKey(),
        );

        if ($request->expectsJson()) {
            $encodingEnabled = app(ValueCodec::class)->isEnabled();

            return response()->json([
                'message' => __('media::media.messages.folder_created'),
                'data' => [
                    'id' => $encodingEnabled ? $folder->encodedId() : $folder->id,
                    'parent_id' => $encodingEnabled ? MediaFolder::encodeId($folder->parent_id) : $folder->parent_id,
                    'name' => $folder->name,
                    'slug' => $folder->slug,
                ],
            ], 201);
        }

        return back()->with('media_status', __('media::media.messages.folder_created'));
    }

    public function destroy(Request $request, MediaFolder $folder): JsonResponse|RedirectResponse
    {
        $this->authorizeMediaPermission($request, 'media.delete');

        $folder->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('media::media.messages.folder_deleted'),
            ]);
        }

        return back()->with('media_status', __('media::media.messages.folder_deleted'));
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
