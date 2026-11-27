<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Notifications\RegistrationNotification;
use DB;
use App\Events\UserActivated;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Support\ClientSurface;
use App\Support\SessionActivity;

class AccountController extends Controller
{
    protected function preferredSurface(Request $request, ?string $fallback = null): string
    {
        return ClientSurface::remember($request, $fallback);
    }

    protected function resolveRoleId(int $userId): string
    {
        $roles = DB::table('model_has_roles as links')->join('roles', 'roles.id', '=', 'links.role_id')
            ->where('links.model_id', $userId)->whereIn('links.model_type', ['App\Models\User', 'App\User'])
            ->pluck('roles.name');

        return $roles->contains('super') ? 'super' : ($roles->contains('admin') ? 'admin' : 'user');
    }

    protected function loadSettings(): array
    {
        if (!Schema::hasTable('settings')) {
            return [];
        }

        return \App\Models\Setting::pluck('value', 'title')->toArray();
    }

    protected function safeIntendedUrl(Request $request, $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $appHost = parse_url(url('/'), PHP_URL_HOST);
        $targetHost = parse_url($url, PHP_URL_HOST);
        if ($targetHost && $appHost && strcasecmp($targetHost, $appHost) !== 0) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $normalizedPath = '/' . ltrim($path, '/');
        $blockedPrefixes = ['/login', '/logout', '/signup', '/forgot-password', '/password/reset', '/reset-password', '/api'];
        foreach ($blockedPrefixes as $prefix) {
            if ($normalizedPath === $prefix || str_starts_with($normalizedPath, $prefix . '/')) {
                return null;
            }
        }

        return $url;
    }

    public function login (Request $request)
    {
        if (config('multi_product.enabled') && in_array($request->query('product'), \App\Services\Products\ProductLoginRouter::KEYS, true)) {
            $request->session()->put('product_registration_intent', $request->query('product'));
        }
        $preferredSurface = $this->preferredSurface($request);
        $user_id=$request->session()->get('id');
        //$request->session()->put('id', '64');
        //$request->session()->put('id', '32');
        if($user_id!=NULL AND $user_id!='' AND $request->input('email')=='') {
            if (config('multi_product.enabled')) {
                $currentUser = \App\Models\User::find($user_id);
                if ($currentUser) {
                    return redirect(app(\App\Services\Products\ProductLoginRouter::class)->destination(
                        $currentUser, $request->session()->get('product_registration_intent')
                    ));
                }
            }
            return redirect(ClientSurface::dashboardUrl($request));
        }

        if ($request->isMethod('post'))
        {
            $request->validate(['email' => 'required|string|max:255', 'password' => 'required|string|max:255']);
            $response=array();
            $response['success']=0;
            $response['next']='';
            $intendedUrl = $this->safeIntendedUrl($request, $request->session()->get('url.intended'));
            $productIntent = config('multi_product.enabled')
                ? $request->session()->get('product_registration_intent') : null;
            $email=$request->input('email');
            $pass=$request->input('password');
            $remember=$request->input('remember');
            
            $check=\App\Models\User::where('email',$email)
                ->orWhere('name', $email)
                ->orWhere('sync_user',$email)->first();
            $validPassword = Hash::check($pass, $check?->password ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if($check && $validPassword)
            {
                if (!$check->status)
                {
                    //$response['msg']='Your account is not activated yet. Please check your email for activation link or <a href=\"/auth/resend\" >resend</a> it.';
                    $response['msg']='Your account is not activated yet. Please check your email for activation link.';
                    return response()->json($response);
                }
                if (!$check->enabled) {
                    // Get super admin user
                    $response['msg']='Your account is disabled. Please contact your administrator.';
                    return response()->json($response);
                }

                if($remember=='1') config(['session.lifetime' => 43200]);

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                ClientSurface::remember($request, $preferredSurface);
                $request->session()->regenerate();
                if (in_array($productIntent, \App\Services\Products\ProductLoginRouter::KEYS, true)) {
                    $request->session()->put('product_registration_intent', $productIntent);
                }
                if ($intendedUrl) {
                    $request->session()->put('url.intended', $intendedUrl);
                }

                Auth::login($check);
                SessionActivity::establish($request, $check);
                $request->session()->put('id',$check->id);
                $request->session()->put('role', $this->resolveRoleId((int) $check->id));
                SessionActivity::touch($request);
                
                // Set default platform session based on user DB column
                if ($check->platform == 'perfectchroma') {
                    $request->session()->put('platform', 'perfectchroma');
                } else {
                    // Defaults to perfectlum even if 'both' (will be overridden if they choose later)
                    $request->session()->put('platform', 'perfectlum');
                }
                
                $response['success']=1;
                $response['msg']='Successfully Loggedin, redirecting...';
                
                if (config('multi_product.enabled')) {
                    $response['next'] = app(\App\Services\Products\ProductLoginRouter::class)
                        ->destination($check, $productIntent, $intendedUrl);
                } elseif ($check->platform == 'both') {
                    $response['next']=ClientSurface::choosePlatformUrl($request);
                } else {
                    $response['next']=$intendedUrl ?: ClientSurface::dashboardUrl($request);
                }
            }
            else{
                $response['msg']='Invalid Email or Password.';
            }
            return response()->json($response);
        }

        if (
            in_array($request->method(), ['GET', 'HEAD'], true) &&
            !$request->ajax() &&
            !$request->expectsJson() &&
            $request->query('surface') === ClientSurface::DESKTOP
        ) {
            return redirect()->route('login');
        }

        if (
            $request->isMethod('get') &&
            !$request->ajax() &&
            !$request->expectsJson() &&
            $preferredSurface === ClientSurface::MOBILE
        ) {
            return redirect()->route('mobile.login', ['surface' => ClientSurface::MOBILE]);
        }

        $setting=$this->loadSettings();
        return response()
            ->view(config('multi_product.enabled') ? 'auth.remoteqa-login' : 'account.login', ['title'=>'Login', 'settings'=>$setting, 'authMode' => 'login'])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function signup(Request $request)
    {
        if (config('multi_product.enabled')) {
            return response()->view('product.registration_choice')->header('Cache-Control', 'no-store');
        }
        $setting=$this->loadSettings();
        return response()
            ->view('account.login', ['title'=>'Signup', 'settings'=>$setting, 'authMode' => 'register'])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function choose_platform(Request $request)
    {
        $this->preferredSurface($request, ClientSurface::DESKTOP);
        $user_id=$request->session()->get('id');
        if(!$user_id) return redirect(ClientSurface::loginUrl($request));
        if (config('multi_product.enabled')) {
            return redirect()->route('product.workspaces');
        }
        
        return view('account.choose_platform', ['title'=>'Choose Platform']);
    }

    public function select_platform(Request $request, $platform)
    {
        $this->preferredSurface($request, ClientSurface::DESKTOP);
        $user_id=$request->session()->get('id');
        if(!$user_id) return redirect(ClientSurface::loginUrl($request));
        if (config('multi_product.enabled')) {
            abort_unless(in_array($platform, \App\Services\Products\ProductLoginRouter::KEYS, true), 404);
            $user = \App\Models\User::findOrFail($user_id);
            $router = app(\App\Services\Products\ProductLoginRouter::class);
            if ($platform === 'perfectlum' && $router->isUnmappedLegacy($user)) {
                return redirect(ClientSurface::dashboardUrl($request));
            }
            abort_unless(app(\App\Services\Products\ProductAuthorization::class)
                ->decide($user, $platform, 'workspace:view')->allowed, 403);
            return redirect()->route('product.workspace', $platform);
        }
        
        if (in_array($platform, ['perfectlum', 'perfectchroma'])) {
            $request->session()->put('platform', $platform);
        }
        return redirect(ClientSurface::dashboardUrl($request));
    }

    public function create_account(Request $request)
    {
        $data=array();
        $data['success']=0;
        $data['msg']='';
        $surface = ClientSurface::current($request);

        $validator = Validator::make($request->all(), [
            'fullname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', ...\App\Support\PasswordPolicy::rules()],
            'password_confirmation' => ['required', 'string'],
            'facility_name' => ['required', 'string', 'max:100'],
            'workgroup_name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            $data['msg'] = $validator->errors()->first();
            return response()->json($data, 422);
        }

        $pass1=$request->input('password');
        $pass2=$request->input('password_confirmation');
        if($pass1!=$pass2)
        {
            $data['msg']="Passwords did not match!";
            return response()->json($data);
        }

        $email=$request->input('email');
        $check=\App\Models\User::where('email', $email)->exists();
        if($check)
        {
            $data['msg']="Email already associated to another account!";
            return response()->json($data);
        }

        if (!in_array((string) $request->input('timezone'), timezone_identifiers_list(), true)) {
            $data['msg'] = "Selected timezone is invalid.";
            return response()->json($data, 422);
        }

        $username=$request->input('username');
        $check=\App\Models\User::where('name', $username)->exists();
        if($check)
        {
            $data['msg']="Username already taken! Please choose another one.";
            return response()->json($data);
        }

        DB::beginTransaction();
        try {
            $hashed_random_password = Str::random(8);
            $user = \App\Models\User::create([
                'name' => trim((string) $request->input('username')),
                'email' => trim((string) $request->input('email')),
                'password' => $request->input('password'),
                'fullname' => trim((string) $request->input('fullname')),
                'sync_user' => trim((string) $request->input('username')),
                'sync_password' => md5($hashed_random_password),
                'sync_password_raw' => $hashed_random_password,
                'activation_code' => STR::random(30).time(),
                'status' => 0,
                'facility_name' => trim((string) $request->input('facility_name')),
                'timezone' => trim((string) $request->input('timezone')),
                'workgroup_name' => trim((string) $request->input('workgroup_name')),
                'registration_product' => config('multi_product.enabled') ? 'perfectlum' : null,
                'last_password_changed' => \Carbon\Carbon::now()
            ]);
            $user->save();

            $user->assignRole('admin');

            if (!config('app.offline')) {
                try {
                    $user->notify(new RegistrationNotification($user));
                } catch (\Throwable $notificationException) {
                    DB::rollBack();
                    logger()->error('Registration email failed during account creation.', [
                        'email' => $user->email,
                        'username' => $user->name,
                        'exception' => $notificationException,
                    ]);

                    return response()->json([
                        'success' => 0,
                        'msg' => 'We could not send the activation email right now, so your account was not created. Please try again in a few minutes or contact support.',
                    ], 500);
                }
            } else {
                // if offline mode then autoa activate
                \App\Support\AccountActivation::activate($user->activation_code);
            }

            DB::commit();

            $request->session()->forget([
                'id',
                'role',
                'platform',
                SessionActivity::LAST_ACTIVITY_KEY,
                'idle_logout_notice',
            ]);
            ClientSurface::remember($request, $surface);

            $data['success']=1;
            $data['activation_required'] = !config('app.offline');
            $data['email'] = $user->email;
            $data['msg'] = !config('app.offline')
                ? 'Account created successfully. Please check your email, including the spam folder, and follow the activation link before signing in.'
                : (config('multi_product.enabled')
                    ? 'Account created. Product access is pending verification.'
                    : 'Account created successfully. Your workspace is ready to use.');
        } catch (\Throwable $exception) {
            DB::rollBack();
            logger()->error($exception);

            $data['success'] = 0;
            $data['msg'] = 'Unable to create account right now. Please try again in a few minutes.';

            return response()->json($data, 500);
        }

        return response()->json($data);
        //return $user;
    
    
    }

    public function check_username(Request $request)
    {
        $username = trim((string) $request->input('username', ''));

        if ($username === '') {
            return response()->json([
                'success' => 0,
                'available' => false,
                'msg' => 'Username is required.',
            ], 422);
        }

        if (mb_strlen($username) > 100) {
            return response()->json([
                'success' => 0,
                'available' => false,
                'msg' => 'Username must not exceed 100 characters.',
            ], 422);
        }

        $taken = \App\Models\User::where('name', $username)->exists();

        return response()->json([
            'success' => 1,
            'available' => !$taken,
            'msg' => $taken
                ? 'Username already taken! Please choose another one.'
                : 'Username is available.',
        ]);
    }

    public function check_email(Request $request)
    {
        $email = trim((string) $request->input('email', ''));

        if ($email === '') {
            return response()->json([
                'success' => 0,
                'available' => false,
                'msg' => 'Email is required.',
            ], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => 0,
                'available' => false,
                'msg' => 'Please enter a valid email address, e.g. example@mail.com.',
            ], 422);
        }

        if (mb_strlen($email) > 150) {
            return response()->json([
                'success' => 0,
                'available' => false,
                'msg' => 'Email must not exceed 150 characters.',
            ], 422);
        }

        $taken = \App\Models\User::where('email', $email)->exists();

        return response()->json([
            'success' => 1,
            'available' => !$taken,
            'msg' => $taken
                ? 'Email already associated to another account.'
                : 'Email is available.',
        ]);
    }

    public function forgot_password(Request $request)
    {
        $setting=$this->loadSettings();
        return view('account.forgot_password', ['title'=>'Forgot Password', 'settings'=>$setting]);
    }

    public function activateUser(Request $request, string $activationCode)
    {
        $user = \App\Support\AccountActivation::activate($activationCode);
        $surface = ClientSurface::current($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        ClientSurface::remember($request, $surface);
        Auth::login($user);
        SessionActivity::establish($request, $user);
        $request->session()->put('platform', $user->platform === 'perfectchroma' ? 'perfectchroma' : 'perfectlum');
        $redirectUrl = config('multi_product.enabled')
            ? app(\App\Services\Products\ProductLoginRouter::class)->destination($user)
            : ($user->platform === 'both' ? ClientSurface::choosePlatformUrl($request) : ClientSurface::dashboardUrl($request));
        return response()->view('account.activation_success', [
            'title' => 'Account activated', 'redirectUrl' => $redirectUrl,
            'redirectLabel' => config('multi_product.enabled') ? 'Continue to QUBYX Remote'
                : ($user->platform === 'both' ? 'Choose workspace' : 'Open dashboard'),
            'redirectSeconds' => 3,
        ])->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request)
    {
        $surface = ClientSurface::current($request);
        if ($request->isMethod('GET')) {
            if (!$request->session()->has('id')) return redirect(ClientSurface::loginUrl($request));
            return response()->view('auth.confirm-logout')->header('Cache-Control', 'no-store');
        }
        $reason = (string) $request->query('reason', '');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        ClientSurface::remember($request, $surface);

        if ($reason === 'inactive') {
            $request->session()->flash('idle_logout_notice', 'Your session expired due to inactivity. Please sign in again.');
        }

        return redirect(ClientSurface::loginUrl($request));
    }

    public function heartbeat(Request $request)
    {
        SessionActivity::touch($request);

        return response()->json([
            'success' => 1,
            'last_activity_at' => $request->session()->get(SessionActivity::LAST_ACTIVITY_KEY),
        ]);
    }
}

 
