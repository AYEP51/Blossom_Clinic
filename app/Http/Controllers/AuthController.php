<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetCodeMail;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255', $this->emailFormatRule()],
            'password' => ['required'],
        ], $this->validationMessages());

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'The email or password is not correct.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->homeRouteFor(Auth::user()));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function redirectToGoogle()
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.redirect'))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google login is not configured yet. Add GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, and GOOGLE_REDIRECT_URI in .env.',
            ]);
        }

        session(['google_oauth_state' => $state = Str::random(40)]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function handleGoogleCallback(Request $request)
    {
        if ($request->query('state') !== session('google_oauth_state')) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in session expired. Please try again.']);
        }

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.redirect'),
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
        ]);

        if (! $tokenResponse->successful()) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in failed. Please try again.']);
        }

        $googleUser = Http::withToken($tokenResponse->json('access_token'))
            ->get('https://openidconnect.googleapis.com/v1/userinfo')
            ->json();

        if (empty($googleUser['email']) || empty($googleUser['sub'])) {
            return redirect()->route('login')->withErrors(['email' => 'Google did not return a verified account email.']);
        }

        $user = User::where('google_id', $googleUser['sub'])
            ->orWhere('email', $googleUser['email'])
            ->first();

        if (! $user) {
            $user = User::create([
                'name' => $googleUser['name'] ?? Str::before($googleUser['email'], '@'),
                'email' => $googleUser['email'],
                'google_id' => $googleUser['sub'],
                'role' => 'patient',
                'password' => Hash::make(Str::random(32)),
            ]);

            Patient::create([
                'user_id' => $user->id,
                'patient_name' => $user->name,
                'ic_number' => 'GOOGLE-' . Str::upper(Str::random(8)),
                'phone_number' => 'Pending update',
                'email' => $user->email,
                'gender' => 'Other',
                'address' => 'Pending update',
                'avatar' => $googleUser['picture'] ?? null,
            ]);
        }

        $user->update(['google_id' => $googleUser['sub']]);
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended($this->homeRouteFor($user));
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', $this->emailFormatRule(), 'exists:users,email'],
        ], $this->validationMessages());

        $code = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $validated['email']],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        try {
            Mail::to($validated['email'])->send(new PasswordResetCodeMail($code));
        } catch (\Throwable $exception) {
            report($exception);
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return back()
                ->withErrors(['email' => 'Unable to send the verification code. Please configure real SMTP email in .env, then try again.'])
                ->onlyInput('email');
        }

        $request->session()->put('password_reset_email', $validated['email']);
        $request->session()->forget('password_reset_verified');

        return redirect()->route('password.verify')->with([
            'status' => 'Verification code sent to your registered email. Enter the 6-digit code to continue.',
        ]);
    }

    public function showPasswordVerification(Request $request)
    {
        if (! $request->session()->has('password_reset_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-password-code', [
            'email' => $request->session()->get('password_reset_email'),
        ]);
    }

    public function verifyPasswordCode(Request $request)
    {
        $email = $request->session()->get('password_reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], $this->validationMessages());

        $reset = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $reset || now()->diffInMinutes($reset->created_at) > 15 || ! Hash::check($validated['code'], $reset->token)) {
            return back()->withErrors(['code' => 'The verification code is invalid or expired.']);
        }

        $request->session()->put('password_reset_verified', true);

        return redirect()->route('password.new')->with('status', 'Verification successful. Create your new password.');
    }

    public function showNewPassword(Request $request)
    {
        if (! $request->session()->get('password_reset_verified')) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password', [
            'email' => $request->session()->get('password_reset_email'),
        ]);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return redirect()->route('password.request')->with('status', 'Please verify your email before creating a new password.');
    }

    public function resetPassword(Request $request)
    {
        if (! $request->session()->get('password_reset_verified')) {
            return redirect()->route('password.request');
        }

        $email = $request->session()->get('password_reset_email');

        $validated = $request->validate([
            'password' => ['required', 'confirmed', $this->strongPasswordRule()],
        ], $this->validationMessages());

        User::where('email', $email)->update([
            'password' => Hash::make($validated['password']),
        ]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $request->session()->forget(['password_reset_email', 'password_reset_verified']);

        return redirect()->route('login')->with('status', 'Password updated. Please sign in with your new password.');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z][A-Za-z .\'-]*$/'],
            'ic_number' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]{6,30}$/', 'unique:patients,ic_number'],
            'phone_number' => ['required', 'string', 'max:30', 'regex:/^(?:\+?60|0)[0-9 -]{8,15}$/'],
            'email' => ['required', 'string', 'max:255', $this->emailFormatRule(), 'unique:users,email', 'unique:patients,email'],
            'password' => ['required', 'confirmed', $this->strongPasswordRule()],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
        ], $this->validationMessages());

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => 'patient',
            'password' => $validated['password'],
        ]);

        Patient::create([
            'user_id' => $user->id,
            'patient_name' => $validated['name'],
            'ic_number' => $validated['ic_number'],
            'phone_number' => $validated['phone_number'],
            'email' => $validated['email'],
            'gender' => $validated['gender'],
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        Auth::login($user);

        return redirect()->route('patient.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function homeRouteFor(User $user): string
    {
        return match ($user->role) {
            'doctor' => route('doctor.dashboard'),
            'admin' => route('admin.dashboard'),
            default => route('patient.dashboard'),
        };
    }

    private function emailFormatRule(): string
    {
        return 'regex:/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/';
    }

    private function strongPasswordRule(): Password
    {
        return Password::min(8)->letters()->numbers()->symbols();
    }

    private function validationMessages(): array
    {
        return [
            'email.regex' => 'Please insert email using correct format, for example haziq@gmail.com.',
            'email.exists' => 'This email is not registered in Blossom Clinic.',
            'name.regex' => 'Please insert full name using alphabet characters only, for example Nur Aisyah.',
            'ic_number.regex' => 'Please insert IC/passport using letters, numbers, or dash only.',
            'phone_number.regex' => 'Please insert phone number using Malaysia format, for example 0123456789 or +60123456789.',
            'password.min' => 'Password must have at least 8 characters.',
            'password.letters' => 'Password must include alphabet letters.',
            'password.numbers' => 'Password must include at least one number.',
            'password.symbols' => 'Password must include at least one symbol, for example @, #, or !.',
            'password.confirmed' => 'Confirm password must match the new password.',
            'code.digits' => 'Please insert the 6-digit verification code.',
        ];
    }
}
