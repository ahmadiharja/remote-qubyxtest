<?php

namespace App\Services;

use App\Mail\EmailAuthenticationCode;
use App\Models\User;
use App\Services\Administration\Settings;
use App\Services\Products\ProductRegistration;
use App\Support\IntegrationSafety;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EmailAuthentication
{
    public static function enabled(): bool
    {
        if (!config('email_otp.enabled')) return false;
        $settings = app(Settings::class);
        return !$settings->enabled() || in_array($settings->read()['login_mode'], ['both', 'otp'], true);
    }

    public static function registrationEnabled(): bool
    {
        return self::enabled() && config('multi_product.enabled')
            && app(Settings::class)->read()['signup']
            && (!IntegrationSafety::enabled() || config('email_otp.test_registration'));
    }

    public static function permitsEmail(string $email): bool
    {
        return !IntegrationSafety::enabled() || IntegrationSafety::openProductTesting() || in_array(
            mb_strtolower(trim($email)), config('email_otp.test_recipients', []), true
        );
    }

    public function issueLogin(Request $request, string $email): void
    {
        $this->issue($request, 'login', ['email' => $email]);
    }

    public function issueRegistration(Request $request, array $data, string $product): void
    {
        abort_unless(self::registrationEnabled(), 403, 'Account registration is unavailable.');
        if (User::where('name', trim($data['username']))->orWhere('sync_user', trim($data['username']))->exists()) {
            throw ValidationException::withMessages(['username' => 'This username is not available.']);
        }
        $this->issue($request, 'register', $data, $product);
    }

    public function context(Request $request, string $purpose, ?string $product = null): ?array
    {
        $context = $request->session()->get('email_auth.'.$purpose);
        return is_array($context) && ($context['product'] ?? null) === $product ? $context : null;
    }

    public function resend(Request $request, string $purpose, ?string $product = null): void
    {
        $context = $this->context($request, $purpose, $product);
        $row = $context ? DB::table('email_auth_challenges')->where('id', $context['id'])->first() : null;
        if (!$row || $row->consumed_at || !$row->payload
            || !hash_equals($row->session_hash, $this->sessionHash($request))) {
            throw ValidationException::withMessages(['code' => 'Start again to request a new code.']);
        }
        $this->issue($request, $purpose, json_decode(Crypt::decryptString($row->payload), true, 512, JSON_THROW_ON_ERROR), $product);
    }

    public function consume(Request $request, string $purpose, string $code, ?string $product = null): ?User
    {
        $context = $this->context($request, $purpose, $product);
        if (!$context) return null;
        $this->limit('verify-ip:'.$request->ip(), 40, 900);

        return DB::transaction(function () use ($request, $purpose, $product, $code, $context) {
            $query = DB::table('email_auth_challenges')->where('id', $context['id']);
            $row = $query->lockForUpdate()->first();
            if (!$row || $row->purpose !== $purpose || $row->product !== $product || $row->consumed_at
                || !$row->delivered_at || $row->attempts >= config('email_otp.max_attempts')
                || now()->gte($row->expires_at)
                || !hash_equals($row->session_hash, $this->sessionHash($request))) return null;

            $this->limit('verify-email:'.$row->email_key, 20, 900);
            $query->update(['attempts' => $row->attempts + 1]);
            if (!hash_equals($row->code_hash, $this->codeHash($row->id, $purpose, $code))) return null;

            $data = json_decode(Crypt::decryptString($row->payload), true, 512, JSON_THROW_ON_ERROR);
            $user = null;
            if ($purpose === 'login') {
                $users = User::whereRaw('LOWER(email) = ?', [$data['email']])->limit(2)->get();
                $candidate = $users->count() === 1 ? $users->first() : null;
                if ($candidate && $candidate->id === (int) $row->user_id
                    && $candidate->status && $candidate->enabled
                    && self::permitsEmail($candidate->email) && IntegrationSafety::permitsAuthUser($candidate->id)) {
                    $user = $candidate;
                }
            } elseif (self::registrationEnabled() && self::permitsEmail($data['email'])) {
                // A random, undisclosed web password is separate from PC sync credentials.
                $data['password'] = Str::random(64);
                $outcome = app(ProductRegistration::class)->register($data, $product, true);
                if ($outcome === 'created') $user = User::whereRaw('LOWER(email) = ?', [$data['email']])->first();
            }

            $query->update(['consumed_at' => now(), 'code_hash' => null, 'payload' => null]);
            $request->session()->forget('email_auth.'.$purpose);
            return $user;
        });
    }

    private function issue(Request $request, string $purpose, array $data, ?string $product = null): void
    {
        abort_unless(self::enabled(), 404);
        $email = mb_strtolower(trim($data['email']));
        $data['email'] = $email;
        $emailKey = $this->digest($email);
        $this->limit('send-ip:'.$request->ip(), 10, 600);
        $this->limit('send-email:'.$emailKey, 1, (int) config('email_otp.resend_seconds'));
        $this->limit('send-hour:'.$emailKey, (int) config('email_otp.requests_per_hour'), 3600);

        $id = bin2hex(random_bytes(32));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $users = User::whereRaw('LOWER(email) = ?', [$email])->limit(2)->get();
        $user = $users->count() === 1 ? $users->first() : null;
        $eligible = self::permitsEmail($email) && ($purpose === 'login'
            ? $user && $user->status && $user->enabled && IntegrationSafety::permitsAuthUser($user->id)
            : $users->isEmpty() && self::registrationEnabled());
        $sessionHash = $this->sessionHash($request);
        $expires = now()->addMinutes((int) config('email_otp.ttl_minutes'));

        DB::transaction(function () use ($id, $purpose, $product, $emailKey, $user, $code, $data, $sessionHash, $expires) {
            DB::table('email_auth_challenges')->where('session_hash', $sessionHash)->where('purpose', $purpose)
                ->whereNull('consumed_at')->update(['consumed_at' => now(), 'payload' => null, 'code_hash' => null]);
            DB::table('email_auth_challenges')->insert([
                'id' => $id, 'purpose' => $purpose, 'product' => $product, 'email_key' => $emailKey,
                'user_id' => $user?->id, 'session_hash' => $sessionHash,
                'code_hash' => $this->codeHash($id, $purpose, $code),
                'payload' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
                'expires_at' => $expires, 'created_at' => now(),
            ]);
        });
        $request->session()->put('email_auth.'.$purpose, [
            'id' => $id, 'product' => $product, 'email' => $email,
            'expires_at' => $expires->timestamp,
            'resend_at' => now()->addSeconds((int) config('email_otp.resend_seconds'))->timestamp,
        ]);

        $deliver = function () use ($eligible, $email, $code, $purpose, $id): void {
            if (!$eligible) return;
            try {
                $sent = Mail::to($email)->send(new EmailAuthenticationCode($code, $purpose, (int) config('email_otp.ttl_minutes')));
                if (!$sent) throw new \RuntimeException('Transport did not send the authentication email.');
                DB::table('email_auth_challenges')->where('id', $id)->whereNull('consumed_at')->update(['delivered_at' => now()]);
            } catch (\Throwable $exception) {
                DB::table('email_auth_challenges')->where('id', $id)->update(['code_hash' => null]);
                // Never log the OTP, registration details, or transport credentials.
                Log::warning('email_auth.delivery_failed', ['type' => get_class($exception)]);
            }
        };
        // SMTP work starts after the HTTP response, so delivery does not reveal account existence.
        if (config('email_otp.defer_delivery')) app()->terminating($deliver);
        else $deliver();
        if (\Illuminate\Support\Facades\Cache::add('email-auth-prune', true, 3600)) {
            DB::table('email_auth_challenges')->where('expires_at', '<', now()->subDay())->limit(200)->delete();
        }
    }

    private function limit(string $suffix, int $max, int $seconds): void
    {
        $key = 'email-auth:'.$this->digest($suffix);
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $retry = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['email' => 'Please wait '.$retry.' seconds before trying again.'])->status(429);
        }
        RateLimiter::hit($key, $seconds);
    }

    private function digest(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }

    private function sessionHash(Request $request): string
    {
        return $this->digest($request->session()->getId());
    }

    private function codeHash(string $id, string $purpose, string $code): string
    {
        return $this->digest($id.'|'.$purpose.'|'.$code);
    }
}
