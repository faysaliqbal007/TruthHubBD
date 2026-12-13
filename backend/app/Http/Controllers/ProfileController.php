<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\PublicUpload;
use Illuminate\Http\JsonResponse;

/**
 * Controller handling user profile management.
 */
class ProfileController extends Controller
{
    /**
     * Update the authenticated user's profile information.
     */
    public function update(ProfileUpdateRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            $avatarUrl = PublicUpload::image($request->file('avatar'), 'avatars', 'avatar');
            if ($user->avatar_url && str_starts_with($user->avatar_url, '/uploads/avatars/')) {
                @unlink(public_path(ltrim($user->avatar_url, '/')));
            }
            $validated['avatar_url'] = $avatarUrl;
        }

        $user->update($validated);

        return response()->json([
            'user' => $user->fresh(),
        ]);
    }
}
