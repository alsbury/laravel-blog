<?php

namespace Alsbury\Blog\Http\Controllers\Settings;

use Alsbury\Blog\Actions\StoreAuthorPhoto;
use Alsbury\Blog\Http\Requests\AuthorProfileUpdateRequest;
use Alsbury\Blog\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The Author profile a Staff User edits on the site's own profile settings
 * page. Each action redirects back to that page.
 */
class AuthorProfileController
{
    /**
     * Create or update the signed-in User's Author profile.
     */
    public function update(AuthorProfileUpdateRequest $request, StoreAuthorPhoto $storePhoto): RedirectResponse
    {
        $author = $request->user()->authorProfile()->firstOrNew();
        $author->fill($request->profileAttributes())->save();

        if ($request->hasFile('photo')) {
            $storePhoto->handle($author, $request->file('photo'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Author profile updated.')]);

        return back();
    }

    /**
     * Remove the signed-in User's Author photo.
     */
    public function destroyPhoto(Request $request): RedirectResponse
    {
        Gate::authorize('create', Post::class);

        $author = $request->user()->authorProfile;

        if ($author?->photo_uuid !== null) {
            $author->deletePhotoFiles();
            $author->photo_uuid = null;
            $author->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photo removed.')]);

        return back();
    }
}
