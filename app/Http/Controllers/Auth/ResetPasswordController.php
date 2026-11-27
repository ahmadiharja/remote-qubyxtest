<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use DB;
use Illuminate\Support\Facades\Hash;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    /**
     * Get the password reset validation rules.
     *
     * @return array
     */
    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', ...\App\Support\PasswordPolicy::rules()],
        ];
    }

    /**
     * Get the password reset validation error messages.
     *
     * @return array
     */
    protected function validationErrorMessages()
    {
        return [
            'password.regex' => 'Password must contain at least 12 characters.'
        ];
    }

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    public function showResetForm(Request $request, $token = null)
    {
        $setting=\App\Models\Setting::pluck('value', 'title')->toArray();

        return view('account.reset_password')->with(
            ['token' => $token, 'email' => $request->email, 'settings'=>$setting]
        );
    }

    public function reset(Request $request)
    {
        $data=array();
        $data['success']=0;
        $request->validate([
            'email' => 'required|email',
            'password' => ['required', 'confirmed', ...\App\Support\PasswordPolicy::rules()],
            'token' => 'required'
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => $password,
                    'last_password_changed' => now(),
                    'remember_token' => \Illuminate\Support\Str::random(60),
                ])->save();

                // Optional: Log the user in after resetting the password
                // Auth::login($user);
            }
        );

        // Unknown account and invalid/expired token must have the same public response.
        if ($status !== Password::PASSWORD_RESET && $status !== Password::RESET_THROTTLED) $status = Password::INVALID_TOKEN;
        return response()->json([
            'success' => $status === Password::PASSWORD_RESET,
            'status' => $status,
            'message' => __($status),
        ], $status === Password::PASSWORD_RESET ? 200 : 422);
    }
}
