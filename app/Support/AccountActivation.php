<?php

namespace App\Support;

use App\Events\UserActivated;
use App\Models\Facility;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Facades\DB;

class AccountActivation
{
    public static function activate(string $code): User
    {
        abort_if($code === '', 404);
        return DB::transaction(function () use ($code) {
            $user = User::where('activation_code', $code)->where('status', 0)->lockForUpdate()->firstOrFail();
            $facility = Facility::create([
                'name' => $user->facility_name ?: $user->name.' workspace',
                'timezone' => $user->timezone ?: 'UTC', 'user_id' => $user->id,
            ]);
            Workgroup::create([
                'name' => $user->workgroup_name ?: 'Default',
                'facility_id' => $facility->id, 'user_id' => $user->id,
            ]);
            $user->facility_id = $facility->id;
            $user->status = 1;
            $user->enabled = 1;
            $user->activation_code = null;
            $user->save();
            event(new UserActivated($user));
            return $user;
        });
    }
}
