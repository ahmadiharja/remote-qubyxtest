<?php

namespace App\Http\Controllers;

use App\Services\Products\ProductRegistration;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class ProductRegistrationController extends Controller
{
    private const PRESENTATION = [
        'perfectlum' => [
            'name' => 'PerfectLum',
            'description' => 'Medical display calibration, monitoring, and quality assurance.',
            'audience' => 'Built for medical display teams and quality assurance workflows.',
        ],
        'perfectchroma' => [
            'name' => 'PerfectChroma',
            'description' => 'Professional creative display calibration and color management.',
            'audience' => 'Built for creative professionals who work with precise color.',
        ],
    ];

    public function show(Request $request, string $product)
    {
        $request->session()->put('product_registration_intent', $product);

        if ($request->session()->has('id')) {
            return redirect()->route('product.activation', ['product' => $product]);
        }

        return response()->view('product.remoteqa-register', [
            'product' => $product,
            'presentation' => self::PRESENTATION[$product],
            'emailMethod' => \App\Services\EmailAuthentication::enabled()
                && $request->query('method', $request->session()->getOldInput('auth_method', 'email')) !== 'password',
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, string $product, ProductRegistration $registration)
    {
        if ($request->input('auth_method') === 'email') {
            abort_unless(\App\Services\EmailAuthentication::registrationEnabled(), 403);
            $rules = ProductRegistration::rules();
            unset($rules['password']);
            $data = $request->validate($rules);
            app(\App\Services\EmailAuthentication::class)->issueRegistration($request, $data, $product);
            return redirect()->route('email-auth.registration', $product)
                ->with('email_code_notice', 'If this email is eligible for registration, a verification code has been sent.');
        }
        $data = $request->validate(ProductRegistration::rules());
        $outcome = $registration->register($data, $product);
        if ($outcome === 'username_unavailable') {
            throw ValidationException::withMessages(['username' => 'This username is not available.']);
        }
        $request->session()->put('product_registration_intent', $product);

        $message = 'If this address is new, check your email to activate your QUBYX account. '
            .'If you already have an account, sign in to continue product activation.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'next' => route('product.registration.sent', $product)], 202);
        }

        return redirect()->route('product.registration.sent', $product)->with('registration_notice', $message);
    }

    public function sent(string $product)
    {
        return response()->view('product.remoteqa-registration-sent', [
            'product' => $product,
            'presentation' => self::PRESENTATION[$product],
        ])->header('Cache-Control', 'no-store');
    }
}
