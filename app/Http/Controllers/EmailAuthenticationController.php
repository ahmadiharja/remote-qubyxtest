<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailAuthentication;
use App\Services\Products\ProductLoginRouter;
use App\Support\ClientSurface;
use App\Support\IntegrationSafety;
use App\Support\SessionActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class EmailAuthenticationController extends Controller
{
    public function show(Request $request, EmailAuthentication $codes, ?string $product = null)
    {
        abort_unless(EmailAuthentication::enabled(), 404);
        if ($product) abort_unless(EmailAuthentication::registrationEnabled(), 403);
        if (in_array($request->query('product'), ProductLoginRouter::KEYS, true)) {
            $request->session()->put('product_registration_intent', $request->query('product'));
        }
        if ($request->session()->has('id')) {
            $user = User::findOrFail($request->session()->get('id'));
            return redirect(app(ProductLoginRouter::class)->destination($user, $product ?: $request->session()->get('product_registration_intent')));
        }
        $purpose = $product ? 'register' : 'login';
        return response()->view('auth.email-code', [
            'purpose' => $purpose, 'product' => $product,
            'challenge' => $codes->context($request, $purpose, $product),
        ])->header('Cache-Control', 'no-store');
    }

    public function send(Request $request, EmailAuthentication $codes)
    {
        abort_unless(EmailAuthentication::enabled(), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $codes->issueLogin($request, $data['email']);
        return redirect()->route('email-auth.login')->with('email_code_notice', 'If this email belongs to an active account, a sign-in code has been sent.');
    }

    public function resend(Request $request, EmailAuthentication $codes, ?string $product = null)
    {
        abort_unless(EmailAuthentication::enabled(), 404);
        $codes->resend($request, $product ? 'register' : 'login', $product);
        return redirect()->to($this->challengeUrl($product))->with('email_code_notice', 'If this email is eligible, a new code has been sent.');
    }

    public function verify(Request $request, EmailAuthentication $codes, ?string $product = null)
    {
        abort_unless(EmailAuthentication::enabled(), 404);
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $codes->consume($request, $product ? 'register' : 'login', $data['code'], $product);
        if (!$user) throw ValidationException::withMessages(['code' => 'The code is invalid or expired. Request a new code to continue.']);
        abort_unless(IntegrationSafety::permitsAuthUser($user->id), 403);
        return $this->signIn($request, $user, $product);
    }

    private function challengeUrl(?string $product): string
    {
        return $product ? route('email-auth.registration', $product) : route('email-auth.login');
    }

    private function signIn(Request $request, User $user, ?string $product)
    {
        $intent = $product ?: $request->session()->get('product_registration_intent');
        $surface = ClientSurface::current($request);
        $intended = $request->session()->get('url.intended');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        ClientSurface::remember($request, $surface);
        Auth::login($user);
        SessionActivity::establish($request, $user);
        $request->session()->put('platform', $user->platform === 'perfectchroma' ? 'perfectchroma' : 'perfectlum');
        if (in_array($intent, ProductLoginRouter::KEYS, true)) $request->session()->put('product_registration_intent', $intent);

        return redirect(config('multi_product.enabled')
            ? app(ProductLoginRouter::class)->destination($user, $intent, $intended)
            : ClientSurface::dashboardUrl($request));
    }
}
