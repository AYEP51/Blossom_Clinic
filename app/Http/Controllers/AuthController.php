<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Login page: shows the email and password form.
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Login function: validates Gmail format and checks user password.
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
        // Register page: shows the patient registration form.
        return view('auth.register');
    }

    public function showForgotPassword()
    {
        // Forgot password page: asks user email before sending verification code.
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
{
    // Forgot password code: creates a 6-digit reset code for the registered email.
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

    Mail::raw("Your Blossom Clinic password reset code is: {$code}", function ($message) use ($validated) {
        $message->to($validated['email'])
            ->subject('Blossom Clinic Password Reset Code');
    });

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

    public function register(Request $request)
    {
        // Patient registration function: creates user login and patient profile records.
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
            'email.regex' => 'Please insert a valid Gmail address, for example haziq@gmail.com.',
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
