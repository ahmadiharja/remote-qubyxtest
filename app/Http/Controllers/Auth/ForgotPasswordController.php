<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $data = $request->validate(['email' => 'required|string|max:255']);
        $login = mb_strtolower(trim($data['email']));
        // Match the OTP delivery flow: do not reveal account existence or mail timing.
        app()->terminating(function () use ($login) {
            try {
                $users = User::query()->where(fn ($q) => $q->whereRaw('LOWER(email) = ?', [$login])
                    ->orWhereRaw('LOWER(name) = ?', [$login]))->limit(2)->get();
                $user = $users->count() === 1 ? $users->first() : null;
                if ($user && $user->status && $user->enabled && \App\Support\IntegrationSafety::permitsAuthUser((int) $user->id)) Password::sendResetLink(['email' => $user->email]);
            } catch (\Throwable $e) {
                Log::warning('password_reset.delivery_failed', ['type' => get_class($e)]);
            }
        });
        return response()->json(['success' => Password::RESET_LINK_SENT,
            'msg' => 'If this account is eligible, a password reset link will be sent. Check your inbox.']);
    }
}
