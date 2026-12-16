<?php

namespace App\Http\Controllers;

use App\Models\ClinicFeedback;
use App\Models\Patient;
use App\Models\User;
use App\Support\ClinicProfile;
use App\Support\ClinicInputRules;
use App\Services\GoogleClinicMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showHome()
    {
        $feedbacks = ClinicFeedback::latest('id')->take(24)->get();
        if ($feedbacks->isEmpty()) {
            $feedbacks = collect([
                new ClinicFeedback(['reviewer_name' => 'Aisyah Binti Rahman', 'visit_type' => 'medical_checkup', 'rating' => 5, 'comment' => 'The 12-step medical checkup tracking is super clear. Every test from QR scan to colour blindness turned green live on my phone!']),
                new ClinicFeedback(['reviewer_name' => 'Muhammad Amirul', 'visit_type' => 'outpatient', 'rating' => 5, 'comment' => 'Booked the 10-12 slot, scanned QR at reception, did height, weight & temperature in minutes, and Dr. Arif was really thorough.']),
                new ClinicFeedback(['reviewer_name' => 'Nur Maisarah', 'visit_type' => 'medical_checkup', 'rating' => 5, 'comment' => 'Love how fast and clean the clinic is. Dr. Ilyana explained everything well and my Blossom invoice report downloaded neatly.']),
                new ClinicFeedback(['reviewer_name' => 'Daniel Tan', 'visit_type' => 'outpatient', 'rating' => 5, 'comment' => 'Zero messy queues. Knowing the exact doctor room, FPX payment verification, and follow-up date on the dashboard feels truly modern.']),
            ]);
        }

        $totalReviews = ClinicFeedback::count();
        $averageRating = $totalReviews > 0
            ? number_format((float) ClinicFeedback::avg('rating'), 1)
            : '5.0';

        return view('welcome', [
            'clinicInfo' => ClinicProfile::details(),
            'services' => config('clinic.services'),
            'mapEmbedUrl' => ClinicProfile::mapEmbedUrl(),
            'directionsUrl' => ClinicProfile::directionsUrl(),
            'feedbacks' => $feedbacks,
            'averageRating' => $averageRating,
            'reviewCount' => $totalReviews > 0 ? $totalReviews : $feedbacks->count(),
        ]);
    }

    public function storeFeedback(Request $request)
    {
        $validated = $request->validate([
            'reviewer_name' => ['required', 'string', 'max:80'],
            'visit_type' => ['required', Rule::in(['outpatient', 'medical_checkup', 'general'])],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:5', 'max:600'],
        ]);

        ClinicFeedback::create([
            'user_id' => Auth::id(),
            'reviewer_name' => trim($validated['reviewer_name']),
            'visit_type' => $validated['visit_type'],
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
        ]);

        return redirect(route('home') . '#reviews')
            ->with('feedback_status', 'Thank you! Your feedback has been published on Blossom Clinic.');
    }

    public function showLogin()
    {
        // Login page: shows the email and password form.
        return view('auth.login');
    }

    public function redirectToGoogle(Request $request)
    {
        if (! filled(config('services.google.client_id'))
            || ! filled(config('services.google.client_secret'))
            || ! filled(config('services.google.redirect'))) {
            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in is not configured yet. Add the Google OAuth credentials to the .env file.',
            ]);
        }

        $request->session()->forget('google_signup');

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'google' => 'Google sign-in could not be completed. Please try again or use your email and password.',
            ]);
        }

        $googleProfile = $googleUser->getRaw();
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $googleId = trim((string) $googleUser->getId());
        $emailVerified = filter_var(
            $googleProfile['email_verified'] ?? $googleProfile['verified_email'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $emailVerified || ! preg_match('/^[A-Za-z0-9._%+\-]+@gmail\.com$/i', $email) || $googleId === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Use a verified Google account with a Gmail address to continue.',
            ]);
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($user->google_id && ! hash_equals($user->google_id, $googleId)) {
                return redirect()->route('login')->withErrors([
                    'google' => 'This Gmail address is already linked to another Google account. Sign in with your password or contact the clinic.',
                ]);
            }

            if (! $user->google_id) {
                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }

            if (($user->role === 'patient' && ! $user->patient)
                || ($user->role === 'doctor' && ! $user->doctor)
                || ($user->role === 'admin' && ! $user->adminProfile)) {
                return redirect()->route('login')->withErrors([
                    'google' => 'This account needs a clinic profile before it can sign in. Please contact the clinic administrator.',
                ]);
            }

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended($this->homeRouteFor($user));
        }

        $request->session()->put('google_signup', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => trim((string) $googleUser->getName()) ?: Str::before($email, '@'),
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return redirect()->route('register')->with('status', 'Your Google account is verified. Complete the patient details below to create your Blossom Clinic account.');
    }

    public function login(Request $request)
    {
        // Normalize Gmail addresses before validation and lookup so case or
        // accidental surrounding spaces do not prevent a valid sign-in.
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255', 'email:rfc', 'not_regex:/[\x00-\x1F\x7F]/'],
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

    public function showRegister(Request $request)
    {
        // Register page: shows the patient registration form.
        $googleSignup = $request->session()->get('google_signup');

        if ($googleSignup && ($googleSignup['expires_at'] ?? 0) < now()->timestamp) {
            $request->session()->forget('google_signup');
            $googleSignup = null;
        }

        return view('auth.register', compact('googleSignup'));
    }

    public function showForgotPassword()
    {
        // Forgot password page: asks user email before sending verification code.
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
{
    $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
    // Forgot password code: creates a 6-digit reset code for the registered email.
    $validated = $request->validate([
        'email' => ['required', 'string', 'email:rfc', 'not_regex:/[\x00-\x1F\x7F]/', 'exists:users,email'],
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
        app(\App\Services\GoogleClinicMail::class)->send($validated['email'], 'Blossom Clinic Password Reset Code', "Your password reset code is {$code}. It expires in 15 minutes.");
    } catch (\Throwable $e) {
        return back()->withErrors(['email' => 'Email delivery is unavailable. Please contact the clinic to reconnect its Gmail sender.']);
    }

    $request->session()->put('password_reset_email', $validated['email']);
    $request->session()->forget('password_reset_verified');

    return redirect()->route('password.verify')->with([
        'status' => 'Verification code has been sent to your email.',
    ]);
}

    public function showPasswordVerification(Request $request)
    {
        // Reset verification page: user enters the 6-digit code here.
        if (! $request->session()->has('password_reset_email')) {
            return redirect()->route('password.request');
        }

        return view('auth.verify-password-code', [
            'email' => $request->session()->get('password_reset_email'),
            'localCode' => $request->session()->get('local_verification_code'),
        ]);
    }

    public function verifyPasswordCode(Request $request)
    {
        // Reset verification function: checks code validity before new password page.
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
        // New password page: only opens after successful code verification.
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
        // Reset password function: saves the new password for the verified email.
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
        $request->session()->forget(['password_reset_email', 'password_reset_verified', 'local_verification_code']);

        return redirect()->route('login')->with('status', 'Password updated. Please sign in with your new password.');
    }

    public function register(Request $request, GoogleClinicMail $mail)
    {
        // Patient registration function: creates user login and patient profile records.
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
        $googleSignup = $request->session()->get('google_signup');
        $isGoogleSignup = is_array($googleSignup)
            && ($googleSignup['expires_at'] ?? 0) >= now()->timestamp
            && filled($googleSignup['google_id'] ?? null)
            && filled($googleSignup['email'] ?? null);

        if (! $isGoogleSignup) {
            $request->session()->forget('google_signup');
            $googleSignup = null;
        }

        $rules = [
            'name' => ['required', ...ClinicInputRules::fullName()],
            'ic_number' => ['required', ...ClinicInputRules::myKad(), 'unique:patients,ic_number'],
            'phone_number' => ['required', ...ClinicInputRules::phone()],
            'email' => ['required', 'string', 'max:255', $this->emailFormatRule(), 'not_regex:/[\x00-\x1F\x7F]/', 'unique:users,email', 'unique:patients,email'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
        $rules['password'] = $isGoogleSignup
            ? ['nullable', 'string']
            : ['required', 'confirmed', $this->strongPasswordRule()];
        $validated = $request->validate($rules, $this->validationMessages());

        if ($isGoogleSignup && ! hash_equals($googleSignup['email'], Str::lower(trim($validated['email'])))) {
            return back()->withErrors(['email' => 'Use the Gmail address verified by Google to finish this registration.']);
        }

        if (! $isGoogleSignup) {
            if (! $mail->connected()) {
                return back()->withErrors(['email' => 'Gmail verification is temporarily unavailable. Ask the clinic to connect its Gmail sender, or use Sign in with Google.'])->onlyInput('name', 'ic_number', 'phone_number', 'email', 'gender', 'date_of_birth', 'address');
            }
            $code = (string) random_int(100000, 999999);
            try {
                $mail->send($validated['email'], 'Blossom Clinic registration code', "Your Blossom Clinic registration code is {$code}. It expires in 10 minutes.");
            } catch (\Throwable $exception) {
                report($exception);
                return back()->withErrors(['email' => 'We could not send a code to this Gmail address. Check the address or use Sign in with Google.'])->onlyInput('name', 'ic_number', 'phone_number', 'email', 'gender', 'date_of_birth', 'address');
            }
            $request->session()->put('pending_registration', [
                'details' => collect($validated)->except(['password', 'password_confirmation'])->all(),
                'password_hash' => Hash::make($validated['password']),
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(10)->timestamp,
                'attempts' => 0,
            ]);
            return redirect()->route('register.verify')->with('status', 'We sent a code to '.$validated['email'].'. Your account will be created after verification.');
        }

        $user = DB::transaction(function () use ($validated, $isGoogleSignup, $googleSignup) {
            $email = Str::lower(trim($validated['email']));
            $user = User::create([
                'name' => $validated['name'],
                'email' => $email,
                'google_id' => $isGoogleSignup ? $googleSignup['google_id'] : null,
                'email_verified_at' => $isGoogleSignup ? now() : null,
                'role' => 'patient',
                'password' => $isGoogleSignup ? Str::random(64) : $validated['password'],
            ]);

            Patient::create([
                'user_id' => $user->id,
                'patient_name' => $validated['name'],
                'ic_number' => $validated['ic_number'],
                'phone_number' => $validated['phone_number'],
                'email' => $email,
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            return $user;
        });

        $request->session()->forget('google_signup');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('patient.dashboard');
    }

    public function showRegistrationVerification(Request $request)
    {
        $pending = $request->session()->get('pending_registration');
        if (! is_array($pending)) return redirect()->route('register');
        return view('auth.verify-registration', ['email' => $pending['details']['email']]);
    }

    public function verifyRegistration(Request $request)
    {
        $validated = $request->validate(['code' => ['required', 'digits:6']]);
        $pending = $request->session()->get('pending_registration');
        if (! is_array($pending)) return redirect()->route('register')->withErrors(['email' => 'Start registration again to receive a new code.']);
        if (($pending['expires_at'] ?? 0) < now()->timestamp || ($pending['attempts'] ?? 0) >= 5) {
            $request->session()->forget('pending_registration');
            return redirect()->route('register')->withErrors(['email' => 'Registration code expired. Please register again.']);
        }
        $pending['attempts']++;
        $request->session()->put('pending_registration', $pending);
        if (! Hash::check($validated['code'], $pending['code_hash'])) {
            return back()->withErrors(['code' => 'Incorrect verification code.']);
        }
        $details = $pending['details'];
        if (User::where('email', $details['email'])->exists()
            || Patient::where('email', $details['email'])->orWhere('ic_number', $details['ic_number'])->exists()) {
            $request->session()->forget('pending_registration');
            return redirect()->route('register')->withErrors(['email' => 'This account or IC was registered while you were verifying. Please sign in or contact the clinic.']);
        }
        $user = DB::transaction(function () use ($details, $pending) {
            $user = User::create([
                'name' => $details['name'], 'email' => $details['email'],
                'email_verified_at' => now(), 'role' => 'patient',
                'password' => $pending['password_hash'],
            ]);
            Patient::create([
                'user_id' => $user->id, 'patient_name' => $details['name'],
                'ic_number' => $details['ic_number'], 'phone_number' => $details['phone_number'],
                'email' => $details['email'], 'gender' => $details['gender'],
                'date_of_birth' => $details['date_of_birth'] ?? null,
                'address' => $details['address'] ?? null,
            ]);
            return $user;
        });
        $request->session()->forget('pending_registration');
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('patient.dashboard')->with('status', 'Gmail verified. Your Blossom Clinic account is ready.');
    }

    public function resendRegistrationCode(Request $request, GoogleClinicMail $mail)
    {
        $pending = $request->session()->get('pending_registration');
        if (! is_array($pending)) return redirect()->route('register');
        $code = (string) random_int(100000, 999999);
        try {
            $mail->send($pending['details']['email'], 'Blossom Clinic registration code', "Your new Blossom Clinic registration code is {$code}. It expires in 10 minutes.");
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['code' => 'Code delivery is unavailable. Please try again later.']);
        }
        $pending['code_hash'] = Hash::make($code);
        $pending['expires_at'] = now()->addMinutes(10)->timestamp;
        $pending['attempts'] = 0;
        $request->session()->put('pending_registration', $pending);
        return back()->with('status', 'A new code was sent to '.$pending['details']['email'].'.');
    }

    public function logout(Request $request)
    {
        // Logout function: removes current session and returns user to login page.
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function homeRouteFor(User $user): string
    {
        // Role redirect: sends patient, doctor, or admin to their own dashboard.
        return match ($user->role) {
            'doctor' => route('doctor.dashboard'),
            'admin' => route('admin.dashboard'),
            'staff' => route('staff.dashboard'),
            default => route('patient.dashboard'),
        };
    }

    private function emailFormatRule(): string
    {
        // Email rule: this system only accepts Gmail addresses.
        return 'regex:/^[A-Za-z0-9._%+\-]+@gmail\.com$/i';
    }

    private function strongPasswordRule(): Password
    {
        // Password rule: at least 8 characters with letters, numbers, and symbols.
        return Password::min(8)->letters()->numbers()->symbols();
    }

    private function validationMessages(): array
    {
        return [
            'email.email' => 'Please insert a valid email address.',
            'email.regex' => 'Please insert a valid Gmail address, for example haziq@gmail.com.',
            'email.exists' => 'This email is not registered in Blossom Clinic.',
            ...ClinicInputRules::messages(),
            'password.min' => 'Password must have at least 8 characters.',
            'password.letters' => 'Password must include alphabet letters.',
            'password.numbers' => 'Password must include at least one number.',
            'password.symbols' => 'Password must include at least one symbol, for example @, #, or !.',
            'password.confirmed' => 'Confirm password must match the new password.',
            'code.digits' => 'Please insert the 6-digit verification code.',
        ];
    }
}
