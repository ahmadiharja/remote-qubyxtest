<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\RegistrationNotification;
use App\Support\AccountActivation;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class API extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:150|unique:users,name',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', ...PasswordPolicy::rules()],
            'fullname' => 'nullable|string|max:255', 'facility_name' => 'nullable|string|max:100',
            'timezone' => 'nullable|timezone', 'workgroup_name' => 'nullable|string|max:100',
        ]);
        DB::transaction(function () use ($data) {
            $syncPassword = Str::random(24);
            $user = User::create([
                'name' => $data['username'], 'email' => $data['email'], 'password' => $data['password'],
                'fullname' => $data['fullname'] ?? $data['username'],
                'sync_user' => $data['username'], 'sync_password' => md5($syncPassword),
                'sync_password_raw' => $syncPassword, 'activation_code' => Str::random(60), 'status' => 0,
                'facility_name' => $data['facility_name'] ?? $data['username'].' workspace',
                'timezone' => $data['timezone'] ?? 'UTC', 'workgroup_name' => $data['workgroup_name'] ?? 'Default',
                'registration_product' => config('multi_product.enabled') ? 'perfectlum' : null,
                'last_password_changed' => now(),
            ]);
            $user->assignRole('admin');
            if (config('app.offline')) {
                AccountActivation::activate($user->activation_code);
            } else {
                $user->notify(new RegistrationNotification($user));
            }
        });
        return response()->json(['success' => true, 'message' => config('app.offline')
            ? (config('multi_product.enabled') ? 'Account created. Product access is pending verification.' : 'Your workspace is ready to use.')
            : 'Check your email to activate your account.'], 201);
    }

    public function unregister(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->getAuthPassword())) {
            return response()->json(['success' => false, 'message' => 'Invalid details.'], 401);
        }
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });
        return response()->json(['success' => true, 'message' => 'Account deleted successfully.']);
    }
}
