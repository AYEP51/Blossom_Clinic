<?php

namespace App\Http\Controllers;

use App\Models\ClinicFeedback;
use App\Models\Patient;
use App\Models\User;
use App\Support\ClinicProfile;
use App\Support\ClinicHours;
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
        $feedbacks = ClinicFeedback::latest('id')->take(40)->get();
        if ($feedbacks->isEmpty()) {
            $samples = [
                ['Aisyah Binti Rahman', 'medical_checkup', 5.0, 'Seronok sangat datang Blossom Clinic! Step medical checkup dari scan QR sampai colour blindness siap menyala hijau satu per satu dekat telefon 😍'],
                ['Muhammad Amirul', 'outpatient', 5.0, 'Booking slot 10-12 memang smooth gila. Sampai je terus scan QR, check tinggi berat & suhu, kejap je terus jumpa Dr. Arif!'],
                ['Nur Maisarah', 'medical_checkup', 5.0, 'Suka interface pink lembut dia, tak rasa stress langsung macam klinik biasa. Dr. Ilyana pun friendly sangat explain semua result 💚'],
                ['Daniel Tan Wei Jie', 'outpatient', 5.0, 'Zero messy queues! Knowing the exact doctor room, FPX login verification, and follow-up date right on my dashboard feels truly modern.'],
                ['Siti Khadijah', 'medical_checkup', 4.5, 'Staff semua laju & mesra. Urine test dengan eyes test terus update live. Cuma parking Seksyen 7 agak penuh sikit waktu lunch, tapi klinik memang tip-top!'],
                ['Yep Zi Hao', 'outpatient', 5.0, 'Best smart clinic system I have ever tried! The QR check-in countdown reminded me before my window closed, and consultation took under 15 mins.'],
                ['Sarah Nadia', 'outpatient', 5.0, 'Bayar guna Maybank2u FPX pun rasa secure sebab ada username, password & TAC code. Resit dengan cop bunga Blossom terus boleh print!'],
                ['Hakim Iskandar', 'medical_checkup', 5.0, 'Capping 10 patients per 2-hour window is genius! Klinik tenang, tak sesak, and staff reception check BP & temperature dengan penuh teliti.'],
                ['Farahiyah Zulkifli', 'outpatient', 5.0, 'Datang demam pagi-pagi, 8-10 AM terus dapat turn cepat. Harga ubat dengan consultation Dr. Batrisya pun berpatutan sangat.'],
                ['Jason Lim Kah Seng', 'medical_checkup', 4.5, 'Brought my dad for annual screening. Loved that the patient portal hides sensitive blood/urine values while Doctor gets the full table!'],
                ['Aina Farhana', 'medical_checkup', 5.0, 'Kali pertama nampak website klinik yang tunjuk progress warna merah -> kuning -> hijau masa checkup. Rasa macam VIP haha 🌸'],
                ['Imran Hakim', 'outpatient', 4.0, 'Overall sangat bagus & moden. Cuma harap nanti boleh tambah pilihan slot hari Ahad juga untuk yang kerja Isnin-Sabtu. Keep it up Blossom!'],
                ['Nurin Qistina', 'medical_checkup', 5.0, 'Medical checkup untuk masuk kerja jadi senang gila. Semua test siap dalam satu pusingan, lepas bayar terus dapat PDF invoice lengkap.'],
                ['Kevin Rajendran', 'outpatient', 5.0, 'Super clean UI and super attentive team! Dr. Arif took time to answer every question and set my next week follow-up reminder automatically.'],
                ['Hana Sofea', 'outpatient', 5.0, 'Sangat membantu untuk ibu-ibu yang bawa anak, tak perlu tunggu lama kat kaunter. Tengok je queue number live dari rumah dulu!'],
                ['Zainab Al-Habsyi', 'medical_checkup', 4.5, 'Eyes test dengan colour blindness siap ada notes lengkap untuk doctor review. Recommended untuk executive checkup hujung tahun!'],
                ['Aiman Syafiq', 'outpatient', 5.0, 'Paling best bila terlepas QR slot pagi tadi, sistem terus bagitau suruh rebook slot petang yang masih kosong. Tak payah beratur tanya kaunter!'],
                ['Mei Ling Chong', 'medical_checkup', 5.0, 'Everything feels effortless—from Google sign-in to QR check-in, IoT height sensor, and instant billing. Truly deserves 5 stars!'],
                ['Firdaus Mansor', 'outpatient', 4.0, 'Laju, kemas, dan staff sangat sopan. Ada 5 minit tunggu giliran masa peak hour 10-12 tapi still jauh lebih cepat daripada klinik lain.'],
                ['Puteri Balqis', 'medical_checkup', 5.0, 'Dr. Ilyana lemah lembut sangat, segala checkup dari temperature ke blood pressure rasa selesa. Dashboard pun comel macam app kesihatan premium!'],
                ['Rachel Ng Siew Mei', 'outpatient', 5.0, 'Love the follow-up calendar alert on my dashboard! Never forgot my review visit with Dr. Batrisya. Best clinic in Shah Alam!'],
                ['Khairul Anuar', 'medical_checkup', 5.0, 'Report invoice ada tanda tangan bunga Blossom Clinic memang kemas macam hospital swasta. Mantap team Blossom! ✿'],
            ];

            $feedbacks = collect($samples)->map(fn ($row) => new ClinicFeedback([
                'reviewer_name' => $row[0],
                'visit_type' => $row[1],
                'rating' => $row[2],
                'comment' => $row[3],
            ]));
            $totalReviews = $feedbacks->count();
            $averageRating = '5.0';
            $count5 = $feedbacks->where('rating', 5.0)->count();
            $count45 = $feedbacks->where('rating', 4.5)->count();
            $count4 = $feedbacks->where('rating', 4.0)->count();
        } else {
            $allRatings = ClinicFeedback::pluck('rating')->map(fn ($r) => (float) $r);
            $totalReviews = $allRatings->count();
            $averageRating = $totalReviews > 0 ? number_format((float) $allRatings->avg(), 1) : '5.0';
            $count5 = $allRatings->filter(fn ($r) => $r >= 4.8)->count();
            $count45 = $allRatings->filter(fn ($r) => $r >= 4.3 && $r < 4.8)->count();
            $count4 = $allRatings->filter(fn ($r) => $r < 4.3)->count();
        }

        return view('welcome', [
            'clinicInfo' => ClinicProfile::details(),
            'services' => config('clinic.services'),
            'mapEmbedUrl' => ClinicProfile::mapEmbedUrl(),
            'directionsUrl' => ClinicProfile::directionsUrl(),
            'todaySlots' => ClinicHours::slotWindowSummary(today()->toDateString()),
            'feedbacks' => $feedbacks,
            'averageRating' => $averageRating,
            'reviewCount' => $totalReviews,
            'ratingBreakdown' => [
                '5.0' => $count5,
                '4.5' => $count45,
                '4.0' => $count4,
            ],
        ]);
    }

    public function storeFeedback(Request $request)
    {
        $validated = $request->validate([
            'reviewer_name' => ['required', 'string', 'max:80'],
            'visit_type' => ['required', Rule::in(['outpatient', 'medical_checkup', 'general'])],
            'rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:600'],
        ]);

        $normalizedRating = round(((float) $validated['rating']) * 2) / 2;

        ClinicFeedback::create([
            'user_id' => Auth::id(),
            'reviewer_name' => trim($validated['reviewer_name']),
            'visit_type' => $validated['visit_type'],
            'rating' => $normalizedRating,
            'comment' => trim($validated['comment']),
        ]);

        return redirect(route('home') . '#reviews')
            ->with('feedback_status', 'Thank you! Terima kasih atas maklum balas anda — ulasan anda telah dipaparkan.');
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
        $email = Str::lower(trim((string) $request->input('email')));
        $request->merge(['email' => $email]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255', 'email:rfc', 'not_regex:/[\x00-\x1F\x7F]/'],
        ], $this->validationMessages());

        if (! preg_match('/^[A-Za-z0-9._%+\-]+@gmail\.com$/i', $validated['email'])) {
            return back()
                ->withErrors(['email' => 'This email is not a valid Google Gmail address (@gmail.com) and is not registered with Blossom Clinic. Password reset cannot proceed.'])
                ->onlyInput('email');
        }

        if (! User::where('email', $validated['email'])->exists()) {
            return back()
                ->withErrors(['email' => 'This Gmail address is not registered or has not signed in to Blossom Clinic yet, so password reset is not available.'])
                ->onlyInput('email');
        }

        $code = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $validated['email']],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        $deliveredByMail = false;
        try {
            app(\App\Services\GoogleClinicMail::class)->send($validated['email'], 'Blossom Clinic Password Reset Code', "Your password reset code is {$code}. It expires in 15 minutes.");
            $deliveredByMail = true;
        } catch (\Throwable $e) {
            report($e);
        }

        $allowDemoFallback = app()->environment(['local', 'testing']) || config('deployment.mode') === 'fyp';
        if (! $deliveredByMail && ! $allowDemoFallback) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return back()
                ->withErrors(['email' => 'Email delivery is unavailable. Please contact the clinic to reconnect its Gmail sender.'])
                ->onlyInput('email');
        }

        $request->session()->put('password_reset_email', $validated['email']);
        $request->session()->forget(['password_reset_verified', 'password_reset_attempts']);

        if ($deliveredByMail) {
            $request->session()->forget('local_verification_code');
            $status = 'Verification code has been sent to your Gmail address.';
        } else {
            $request->session()->put('local_verification_code', $code);
            $status = 'Verification code generated for ' . $validated['email'] . '. Enter the 6-digit code below.';
        }

        return redirect()->route('password.verify')->with(['status' => $status]);
    }

    public function resendPasswordCode(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        if (! $email || ! User::where('email', $email)->exists()) {
            return redirect()->route('password.request');
        }

        $code = (string) random_int(100000, 999999);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        $deliveredByMail = false;
        try {
            app(\App\Services\GoogleClinicMail::class)->send($email, 'Blossom Clinic Password Reset Code', "Your new password reset code is {$code}. It expires in 15 minutes.");
            $deliveredByMail = true;
        } catch (\Throwable $e) {
            report($e);
        }

        $allowDemoFallback = app()->environment(['local', 'testing']) || config('deployment.mode') === 'fyp';
        if (! $deliveredByMail && ! $allowDemoFallback) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return back()->withErrors(['code' => 'Email delivery is unavailable. Please contact the clinic administrator.']);
        }

        $request->session()->forget('password_reset_attempts');
        if ($deliveredByMail) {
            $request->session()->forget('local_verification_code');
            $status = 'A new 6-digit verification code has been sent to your Gmail address.';
        } else {
            $request->session()->put('local_verification_code', $code);
            $status = 'A new 6-digit verification code has been generated below.';
        }

        return redirect()->route('password.verify')->with('status', $status);
    }

    public function showPasswordVerification(Request $request)
    {
        // Reset verification page: user enters the 6-digit code here.
        if (! $request->session()->has('password_reset_email')) {
            return redirect()->route('password.request');
        }

        $showLocalCode = app()->environment(['local', 'testing']) || config('deployment.mode') === 'fyp';

        return view('auth.verify-password-code', [
            'email' => $request->session()->get('password_reset_email'),
            'localCode' => $showLocalCode ? $request->session()->get('local_verification_code') : null,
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

        $attempts = (int) $request->session()->get('password_reset_attempts', 0);
        $reset = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($attempts >= 5 || ! $reset || \Carbon\Carbon::parse($reset->created_at)->addMinutes(15)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            $request->session()->forget(['password_reset_verified', 'password_reset_attempts']);

            return back()->withErrors(['code' => 'The verification code is invalid or expired. Please request a new code.']);
        }

        if (! Hash::check($validated['code'], $reset->token)) {
            $attempts++;
            $request->session()->put('password_reset_attempts', $attempts);
            if ($attempts >= 5) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                return back()->withErrors(['code' => 'Too many incorrect verification attempts. Please request a new code.']);
            }

            return back()->withErrors(['code' => 'The verification code is invalid or expired.']);
        }

        $request->session()->forget('password_reset_attempts');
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
            'remember_token' => Str::random(60),
        ]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $request->session()->forget(['password_reset_email', 'password_reset_verified', 'password_reset_attempts', 'local_verification_code']);
        $request->session()->regenerateToken();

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
            'ic_number' => ['required', ...ClinicInputRules::myKad()],
            'phone_number' => ['required', ...ClinicInputRules::phone()],
            'email' => ['required', 'string', 'max:255', $this->emailFormatRule(), 'not_regex:/[\x00-\x1F\x7F]/', 'unique:users,email', 'unique:patients,email'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ClinicInputRules::address(),
        ];
        $rules['password'] = $isGoogleSignup
            ? ['nullable', 'string']
            : ['required', 'confirmed', $this->strongPasswordRule()];
        $validated = $request->validate($rules, array_merge(ClinicInputRules::messages(), $this->validationMessages()));

        $icDigits = ClinicInputRules::normalizeDigits($validated['ic_number']);
        $icFormatted = ClinicInputRules::formatMyKad($icDigits);
        $icExists = Patient::whereIn('ic_number', [$icDigits, $icFormatted])->exists();
        if ($icExists) {
            return back()->withErrors(['ic_number' => 'This IC number is already registered with Blossom Clinic.'])->withInput();
        }
        $validated['ic_number'] = $icFormatted;
        $validated['phone_number'] = ClinicInputRules::formatPhone($validated['phone_number']);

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
