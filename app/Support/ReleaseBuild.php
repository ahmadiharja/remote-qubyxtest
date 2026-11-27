<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Validator;

class ReleaseBuild
{
    public static function validate($version, $comment, ?User $user = null): array
    {
        if ($user !== null) {
            $user = $user->fresh();
            abort_unless($user && $user->enabled && $user->status && $user->hasRole('super'), 403);
        }
        return Validator::make(['version' => $version, 'comment' => $comment], [
            'version' => ['required', 'string', 'max:64', 'regex:/\A\d+\.\d+\.\d+(?:-[0-9A-Za-z]+(?:[.-][0-9A-Za-z]+)*)?\z/'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ])->validate();
    }
}
