<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

// Account settings. Accounts are deactivated by admins, not deleted, because orders reference them.
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('pages.settings', [
            'user' => $request->user(),
            'governorates' => config('wishly.governorates'),
        ]);
    }

    public function editVendor(Request $request): View
    {
        $user = $request->user();
        $store = $user->store;
        abort_unless($user->is_active && $store, 403);

        return view('pages.vendor.settings', compact('user', 'store'));
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $vendorSettings = $request->routeIs('vendor.settings.update');
        abort_if($vendorSettings && (! $user->is_active || ! $user->store), 403);

        $section = $vendorSettings ? 'vendor_account' : ($user->isPersonal() ? $request->validated('settings_section') : null);
        $user->fill($request->safe()->except(['avatar', 'remove_avatar', 'cover', 'remove_cover', 'settings_section', 'occasion_reminders']));
        if ($section === null || $section === 'privacy') {
            $user->occasion_reminders = $request->boolean('occasion_reminders');
        }
        $oldAvatar = $user->avatar_path;
        if (($section === null || in_array($section, ['avatar', 'vendor_account'], true)) && $request->hasFile('avatar')) {
            $user->avatar_path = ImageStore::replace($request->file('avatar'), null, 'avatars');
            abort_unless($user->avatar_path, 500);
        } elseif ($user->isPersonal() && ($section === null || $section === 'avatar') && $request->boolean('remove_avatar')) {
            $user->avatar_path = null;
        }

        $oldCover = $user->cover_path;
        if ($user->isPersonal() && ($section === null || $section === 'cover') && $request->hasFile('cover')) {
            $user->cover_path = ImageStore::replace($request->file('cover'), null, 'covers');
            abort_unless($user->cover_path, 500);
        } elseif ($user->isPersonal() && ($section === null || $section === 'cover') && $request->boolean('remove_cover')) {
            $user->cover_path = null;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($oldAvatar && $oldAvatar !== $user->avatar_path && ! str_starts_with($oldAvatar, 'demo/')) {
            Storage::disk('public')->delete($oldAvatar);
        }

        if ($oldCover && $oldCover !== $user->cover_path) {
            Storage::disk('public')->delete($oldCover);
        }

        if ($user->isPersonal() && in_array($section, ['avatar', 'cover'], true) && $request->boolean('return_to_profile')) {
            return redirect()->route('profiles.show', $user)->with('success', __('Settings saved.'));
        }

        return redirect()->route($vendorSettings ? 'vendor.settings.edit' : 'profile.edit')->with('success', __('Settings saved.'));
    }
}
