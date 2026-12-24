@php
    $authUser = auth()->user();
    $roleKey = $authUser->role ?? 'patient';
    $roleLabel = ucfirst($roleKey);
    $portalHome = match ($roleKey) {
        'doctor' => route('doctor.dashboard'),
        'admin' => route('admin.dashboard'),
        'staff' => route('staff.dashboard'),
        default => route('patient.dashboard'),
    };
    $workspaceLabel = match ($roleKey) {
        'doctor' => 'Doctor Workroom',
        'admin' => 'Admin Command Centre',
        'staff' => 'Staff IoT Station',
        default => 'Patient Portal',
    };
    $profileBaseRoute = match ($roleKey) {
        'doctor' => 'doctor.profile',
        'admin' => 'admin.profile',
        'staff' => 'staff.profile',
        default => 'patient.profile',
    };

    $pwCodeRoute = $roleKey === 'staff' ? route('staff.profile.password.code') : route('account.password.code');
    $pwConfirmRoute = $roleKey === 'staff' ? route('staff.profile.password.confirm') : route('account.password.confirm');
    $forgotSendRoute = $roleKey === 'staff' ? route('staff.profile.password.forgot.send') : route('account.password.forgot.send');
    $forgotCompleteRoute = $roleKey === 'staff' ? route('staff.profile.password.forgot.complete') : route('account.password.forgot.complete');

    $allowedSections = ['profile', 'security', 'privacy', 'help'];
    $activeSection = in_array(request()->query('section'), $allowedSections, true)
        ? request()->query('section')
        : 'profile';

    $hasPendingPwCode = session()->has('pending_pw_change_' . $authUser->id);
    $inlineForgotOpen = (bool) session('inline_forgot_open_' . $authUser->id, false) || $errors->has('reset_code');

    $navItems = [
        ['key' => 'profile', 'label' => 'My Profile', 'icon' => 'user-round'],
        ['key' => 'security', 'label' => 'Security & Access Controls', 'icon' => 'shield-check'],
        ['key' => 'privacy', 'label' => 'Privacy Policy, PDPA & Terms', 'icon' => 'file-lock-2'],
        ['key' => 'help', 'label' => 'Help, FAQ & Clinic Support', 'icon' => 'life-buoy'],
    ];
@endphp

<div class="settings-shell">
    <aside class="settings-nav" aria-label="Account sections">
        <a class="settings-back-btn" href="{{ $portalHome }}">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Back to Dashboard</span>
        </a>
        @foreach ($navItems as $nav)
            <a class="settings-nav-link {{ $activeSection === $nav['key'] ? 'is-active' : '' }}" href="{{ route($profileBaseRoute, ['section' => $nav['key']]) }}">
                <i data-lucide="{{ $nav['icon'] }}" aria-hidden="true"></i>
                <span>{{ $nav['label'] }}</span>
            </a>
        @endforeach
        @if ($roleKey === 'admin')
            <a class="settings-nav-link" href="{{ route('account.settings') }}">
                <i data-lucide="mail-check" aria-hidden="true"></i>
                <span>Clinic Email &amp; ID Desk</span>
            </a>
        @endif
    </aside>

    <div class="settings-stage">
        @if ($activeSection === 'profile')
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Personal Information</span>
                        <h2>My Profile</h2>
                    </div>
                    <span class="status-pill pill-compact success" data-lock-tone="success">{{ $roleLabel }} Account</span>
                </div>

                <div class="table-wrap" style="margin-bottom:14px;">
                    <table class="data-table compact-table table-slim-aligned settings-summary-table" data-no-table-search>
                        <thead>
                            <tr>
                                <th>Account Field</th>
                                <th>Current Value</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="settings-table-label">Full Name (Official)</td>
                                <td><strong>{{ $authUser->name }}</strong></td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">{{ $roleLabel }}</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Display Name (Website)</td>
                                <td><strong>{{ $authUser->preferredDisplayName() }}</strong></td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">{{ filled($authUser->display_name) ? 'Custom' : 'Auto' }}</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Signed-In Email</td>
                                <td>{{ $authUser->email }}</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">{{ $authUser->email_verified_at ? 'Verified' : 'Active' }}</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Assigned Workspace</td>
                                <td>{{ $workspaceLabel }}</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Enabled</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Sign-In Method</td>
                                <td>{{ $authUser->google_id ? 'Google OAuth 2.0' : 'Email & Password + 6-Digit Code' }}</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Protected</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="settings-section-divider"></div>
                <h3 class="settings-panel-subtitle"><i data-lucide="user-pen" aria-hidden="true"></i> Update Profile Details</h3>
                {!! $profileFormHtml !!}
            </section>
        @elseif ($activeSection === 'security')
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Account Protection</span>
                        <h2>Security &amp; Access Controls</h2>
                    </div>
                    <span class="status-pill pill-compact success" data-lock-tone="success"><i data-lucide="shield-check" aria-hidden="true"></i> 2-Step Verified</span>
                </div>

                <div class="table-wrap" style="margin-bottom:14px;">
                    <table class="data-table compact-table table-slim-aligned settings-summary-table" data-no-table-search>
                        <thead>
                            <tr>
                                <th>Security Control</th>
                                <th>Configuration</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="settings-table-label">Signed-In Email</td>
                                <td><strong>{{ $authUser->email }}</strong></td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Active</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Authentication Mode</td>
                                <td>{{ $authUser->google_id ? 'Google OAuth Guard' : 'Hashed Password + Email Code' }}</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Enabled</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Email Verification</td>
                                <td>{{ $authUser->email_verified_at ? 'Verified on ' . $authUser->email_verified_at->format('d M Y') : 'Clinic-managed account' }}</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">{{ $authUser->email_verified_at ? 'Verified' : 'Managed' }}</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Password Policy</td>
                                <td>Minimum 8 chars · letters, numbers &amp; symbol</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Enforced</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if ($authUser->google_id)
                    <div class="alert-toast success">
                        <i data-lucide="badge-check" aria-hidden="true"></i>
                        <p>This account signs in via Google. Password updates are managed directly inside your Google Account.</p>
                    </div>
                @else
                    <div class="settings-section-divider"></div>
                    <form class="form-stack" method="POST" action="{{ $pwCodeRoute }}">
                        @csrf
                        <div class="panel-title" style="margin-bottom:6px;">
                            <h3 class="settings-panel-subtitle" style="margin:0;"><i data-lucide="key-round" aria-hidden="true"></i> Step 1 · Verify Current Password &amp; Set New Password</h3>
                            <button type="button" class="tiny-forgot-link" id="toggle-inline-forgot">Forgot password?</button>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="sec_current_password">Current Password</label>
                                <input id="sec_current_password" name="current_password" type="password" autocomplete="current-password" required>
                            </div>
                            <div class="field">
                                <label for="sec_new_password">New Password</label>
                                <input id="sec_new_password" name="password" type="password" autocomplete="new-password" required minlength="8">
                            </div>
                            <div class="field">
                                <label for="sec_confirm_password">Confirm New Password</label>
                                <input id="sec_confirm_password" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
                            </div>
                        </div>
                        <div class="action-bar">
                            <button class="btn btn-primary" type="submit"><i data-lucide="mail-check" aria-hidden="true"></i> Verify &amp; Send 6-Digit Code</button>
                        </div>
                    </form>

                    @if ($hasPendingPwCode || session('pw_change_demo_code') || $errors->has('verification_code'))
                        <div class="settings-section-divider"></div>
                        <form class="form-stack" method="POST" action="{{ $pwConfirmRoute }}" style="padding:14px;border-radius:14px;border:1px solid #86efac;background:#f4fbf6;">
                            @csrf
                            <h3 style="margin:0 0 6px;color:#14532d;font-size:.92rem;">Step 2 · Enter 6-Digit Email Verification Code</h3>
                            @if (session('pw_change_demo_code'))
                                <p class="muted" style="margin:0 0 8px;">Local verification code: <strong>{{ session('pw_change_demo_code') }}</strong></p>
                            @endif
                            <div class="form-grid">
                                <div class="field">
                                    <label for="sec_verification_code">6-Digit Verification Code</label>
                                    <input id="sec_verification_code" name="verification_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="e.g. 482910" required>
                                </div>
                            </div>
                            <div>
                                <button class="btn btn-primary" type="submit"><i data-lucide="key-round" aria-hidden="true"></i> Confirm Code &amp; Save New Password</button>
                            </div>
                        </form>
                    @endif

                    <div class="forgot-inline-box" id="inline-forgot-panel" @if(! $inlineForgotOpen) hidden @endif>
                        <div class="panel-title" style="margin-bottom:8px;">
                            <h3 style="margin:0;font-size:.95rem;color:#6d2649;">Reset Password via Email Code</h3>
                            <span class="status-pill pill-compact success" data-lock-tone="success">{{ $authUser->email }}</span>
                        </div>
                        <p class="muted" style="margin:0 0 10px;font-size:.83rem;">Cannot remember your current password? Request a 6-digit verification code to reset it directly.</p>
                        <form method="POST" action="{{ $forgotSendRoute }}" style="margin-bottom:12px;">
                            @csrf
                            <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="send" aria-hidden="true"></i> Send 6-Digit Reset Code</button>
                        </form>

                        @if (session('inline_forgot_demo_code'))
                            <p class="muted" style="margin:0 0 8px;">Reset code: <strong>{{ session('inline_forgot_demo_code') }}</strong></p>
                        @endif

                        <form class="form-stack" method="POST" action="{{ $forgotCompleteRoute }}">
                            @csrf
                            <div class="form-grid">
                                <div class="field">
                                    <label for="inline_reset_code">6-Digit Reset Code</label>
                                    <input id="inline_reset_code" name="reset_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6-digit code" required>
                                </div>
                                <div class="field">
                                    <label for="inline_reset_password">New Password</label>
                                    <input id="inline_reset_password" name="password" type="password" autocomplete="new-password" required minlength="8">
                                </div>
                                <div class="field">
                                    <label for="inline_reset_confirm">Confirm New Password</label>
                                    <input id="inline_reset_confirm" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
                                </div>
                            </div>
                            <div>
                                <button class="btn btn-primary btn-small" type="submit"><i data-lucide="check-circle-2" aria-hidden="true"></i> Reset Password</button>
                            </div>
                        </form>
                    </div>
                @endif
            </section>
        @elseif ($activeSection === 'privacy')
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Clinic Policy</span>
                        <h2>Privacy Policy, PDPA &amp; Terms</h2>
                    </div>
                    <span class="status-pill pill-compact success" data-lock-tone="success">PDPA 2010</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned settings-summary-table" data-no-table-search>
                        <thead>
                            <tr>
                                <th>Policy Area</th>
                                <th>Coverage &amp; Rules</th>
                                <th>Compliance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="settings-table-label">Clinical Confidentiality</td>
                                <td>Patients see basic measurements, temperature, and completion checkmarks. Blood Test (FBC, Blood Sugar Profile, Lipid Profile), BP/SpO2/HR/Pulse/Pain Score, Urine Test (Kidney Function), and Eye Test findings are restricted to Doctors and Admins.</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Restricted</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">2-Hour Slot &amp; QR Validity</td>
                                <td>Each 2-hour clinic window accommodates up to 10 bookings independently. Booking QR codes must be scanned on the booked date strictly within the selected slot window, or they automatically cancel and require rebooking.</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Strict Window</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Malaysia PDPA Protection</td>
                                <td>Identity documents, clinical records, offline station logs, and FPX receipts are stored securely on Blossom Clinic's encrypted PostgreSQL database strictly for patient care.</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Encrypted</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Audit &amp; Access Control</td>
                                <td>Role-based isolation confines Staff, Doctor, Patient, and Admin actions strictly to authorized workspaces with session rotation and login attempt throttling.</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Enforced</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @elseif ($activeSection === 'help')
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Help Center</span>
                        <h2>Help, FAQ &amp; Clinic Support</h2>
                    </div>
                    <span class="status-pill pill-compact success" data-lock-tone="success">Mon – Sat Open</span>
                </div>

                <h3 class="settings-panel-subtitle"><i data-lucide="book-open-check" aria-hidden="true"></i> Quick Clinic FAQ</h3>
                <div class="policy-stack" style="margin-bottom:14px;">
                    <details class="policy-item">
                        <summary style="cursor:pointer;font-weight:700;color:#6d2649;">How do 2-hour booking slots &amp; QR check-in work?</summary>
                        <p class="muted" style="margin-top:4px;">All 7 daily 2-hour windows hold up to 10 patients independently. Arrive on your booked date inside your selected slot window to scan QR (A001+ Outpatient / B001+ Medical Checkup).</p>
                    </details>
                    <details class="policy-item">
                        <summary style="cursor:pointer;font-weight:700;color:#6d2649;">What is the 11-stage Medical Checkup flow?</summary>
                        <p class="muted" style="margin-top:4px;">Booking, QR Check-In, Measurement (Height, Weight, BMI), Vital Signs (BP, Temp, SpO2, HR, Pulse, Pain), Blood Test (FBC, Blood Sugar Profile, Lipid Profile), Urine Test (Kidney Function), Eye Test, Consultation, Medication, Payment &amp; Complete.</p>
                    </details>
                    <details class="policy-item">
                        <summary style="cursor:pointer;font-weight:700;color:#6d2649;">How does Staff offline sync work when internet drops?</summary>
                        <p class="muted" style="margin-top:4px;">QR scans, height/weight sensor readings, and screening forms are automatically saved locally on the reception station and auto-sync to Supabase once internet connectivity resumes.</p>
                    </details>
                </div>

                <div class="settings-section-divider"></div>
                <h3 class="settings-panel-subtitle"><i data-lucide="headset" aria-hidden="true"></i> Clinic Support Directory</h3>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned settings-summary-table" data-no-table-search>
                        <thead>
                            <tr>
                                <th>Support Channel</th>
                                <th>Contact Details</th>
                                <th>Availability</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="settings-table-label">Reception Hotline</td>
                                <td><strong>+60 3-5510 8820</strong></td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Mon – Sat</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Support Email</td>
                                <td><strong>care@blossomclinic.my</strong></td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Same-Day Reply</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Clinic Address</td>
                                <td>No. 18, Jalan Harmoni, Shah Alam</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Walk-in Desk</span></td>
                            </tr>
                            <tr>
                                <td class="settings-table-label">Operating Hours</td>
                                <td>8:00 AM – 10:00 PM (7 slots × 10 patients)</td>
                                <td><span class="status-pill pill-compact success" data-lock-tone="success">Closed Sunday</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</div>

<script>
    (() => {
        const toggleBtn = document.getElementById('toggle-inline-forgot');
        const forgotBox = document.getElementById('inline-forgot-panel');
        toggleBtn?.addEventListener('click', () => {
            if (!forgotBox) return;
            forgotBox.hidden = !forgotBox.hidden;
            if (!forgotBox.hidden) forgotBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    })();
</script>
