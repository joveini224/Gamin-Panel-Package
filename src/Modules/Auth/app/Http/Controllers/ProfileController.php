<?php

namespace Gamino\Panel\Modules\Auth\Http\Controllers;

use Gamino\Panel\Modules\Auth\Http\Requests\UpdatePasswordRequest;
use Gamino\Panel\Modules\Auth\Http\Requests\UpdateProfileRequest;
use Gamino\Panel\Modules\Media\Services\MediaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProfileController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $avatarMedia = $user?->exists ? $user->getFirstMedia('avatar') : null;

        return view('auth::profile', [
            'user' => $user,
            'avatarUrl' => $avatarMedia?->url('thumb'),
            'avatarMediaId' => $avatarMedia?->getKey(),
            'avatarName' => $avatarMedia?->original_name,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($request->boolean('remove_avatar')) {
            $user->detachMedia(null, 'avatar');
        } elseif ($request->hasFile('avatar')) {
            $uploadedAvatar = $this->mediaService->upload($request->file('avatar'), [
                'visibility' => 'public',
                'uploaded_by' => $user->getKey(),
                'alt' => $user->name,
            ]);

            $user->syncMedia($uploadedAvatar, 'avatar');
        } elseif ($request->has('avatar_media_id')) {
            if ($request->filled('avatar_media_id')) {
                $user->syncMedia($request->integer('avatar_media_id'), 'avatar');
            } else {
                $user->detachMedia(null, 'avatar');
            }
        }

        return redirect()
            ->route('auth.profile.edit')
            ->with('profile_status', __('auth::profile.info_updated'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('auth.profile.edit')
            ->with('password_status', __('auth::profile.password_updated'));
    }
}
