<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileUpdate
{
    public static function apply(Request $request, User $user): void
    {
        $remote = $request->has('remote_user');
        $rules = $remote ? [
            'remote_user' => ['required', 'string', 'max:150', Rule::unique('users', 'sync_user')->ignore($user->id)],
            'remote_password' => ['required', ...PasswordPolicy::rules()],
        ] : [
            'username' => ['required', 'string', 'max:150', Rule::unique('users', 'name')->ignore($user->id)],
            'fname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'same:password2', ...PasswordPolicy::rules()],
            'timezone' => ['nullable', 'timezone'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'extensions:jpg,jpeg,png,gif,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
        ];
        $request->validate($rules);
        $sensitive = $remote || $request->filled('password')
            || (string) $request->input('email') !== (string) $user->email
            || (string) $request->input('username') !== (string) $user->name;
        if ($sensitive && !Hash::check((string) $request->input('current_password'), $user->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => 'Enter your current password to change account credentials.']);
        }

        if ($remote) {
            $user->sync_user = $request->input('remote_user');
            $user->sync_password_raw = $request->input('remote_password');
            $user->sync_password = md5($request->input('remote_password'));
        } else {
            $user->name = $request->input('username');
            $user->fullname = $request->input('fname');
            $user->email = $request->input('email');
            if ($request->filled('timezone')) {
                $user->timezone = $request->input('timezone');
            }
            if ($request->filled('password')) {
                $user->password = $request->input('password');
                $user->last_password_changed = now();
                $user->setRememberToken(\Illuminate\Support\Str::random(60));
            }
            if ($request->hasFile('profile_image')) {
                $oldImage = $user->profile_image;
                $user->profile_image = SafeUploads::image($request->file('profile_image'), 'assets/images/profile-images', 'profile_image');
            }
        }
        $user->save();
        if (isset($oldImage)) {
            SafeUploads::removeProfileImage($oldImage);
        }
        // Keep the verified current session; other sessions retain the old fingerprint.
        SessionActivity::establish($request, $user->fresh());
    }
}
