<?php

namespace App\Services\Products;

use App\Models\User;
use App\Notifications\RegistrationNotification;
use App\Support\AccountActivation;
use App\Support\PasswordPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProductRegistration
{
    public static function rules(): array
    {
        return [
            'fullname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', ...PasswordPolicy::rules()],
            'facility_name' => ['required', 'string', 'max:100'],
            'workgroup_name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all', 'max:100'],
            'tos' => ['accepted'],
        ];
    }

    /** Returns an internal outcome only; the public response is identical. */
    public function register(array $data, string $productKey, bool $emailVerified = false): string
    {
        $email = mb_strtolower(trim($data['email']));
        $username = trim($data['username']);
        abort_if(\App\Support\IntegrationSafety::enabled()
            && !\App\Services\EmailAuthentication::permitsEmail($email), 403, 'Use an approved test email in this staging environment.');

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return 'existing_account';
        }
        if (User::where('name', $username)->orWhere('sync_user', $username)->exists()) {
            return 'username_unavailable';
        }

        DB::transaction(function () use ($data, $email, $username, $productKey, $emailVerified): void {
            $user = User::create([
                'name' => $username,
                'email' => $email,
                'password' => $data['password'],
                'fullname' => trim($data['fullname']),
                'facility_name' => trim($data['facility_name']),
                'workgroup_name' => trim($data['workgroup_name']),
                'timezone' => $data['timezone'],
                'registration_product' => $productKey,
                'activation_code' => Str::random(30).time(),
                'status' => 0,
                'last_password_changed' => now(),
            ]);
            if (\App\Support\IntegrationSafety::openProductTesting()) {
                // The staging account can use either product. Give PerfectLum its own native secret.
                $password = Str::random(24);
                $user->forceFill([
                    'sync_user' => 'lumstg-'.Str::lower(Str::random(20)),
                    'sync_password' => md5($password),
                    'sync_password_raw' => $password,
                ])->save();
            }
            $user->assignRole('admin');

            if ($emailVerified || config('app.offline')) {
                AccountActivation::activate($user->activation_code);
            } else {
                $user->notify(new RegistrationNotification($user));
            }
        });

        return 'created';
    }
}
