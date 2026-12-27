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

<div class="settings-shell settings-shell-slim" data-no-table-search>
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

                <div class="settings-meta-strip" aria-label="Account summary">
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Full Name</span>
                        <strong class="settings-meta-value" title="{{ $authUser->name }}">{{ $authUser->name }}</strong>
                        <span class="settings-meta-tag">{{ $roleLabel }}</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Display Name</span>
                        <strong class="settings-meta-value">{{ $authUser->preferredDisplayName() }}</strong>
                        <span class="settings-meta-tag">{{ filled($authUser->display_name) ? 'Custom' : 'Auto' }}</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Signed-In Email</span>
                        <strong class="settings-meta-value" title="{{ $authUser->email }}">{{ $authUser->email }}</strong>
                        <span class="settings-meta-tag">{{ $authUser->email_verified_at ? 'Verified' : 'Active' }}</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Workspace</span>
                        <strong class="settings-meta-value">{{ $workspaceLabel }}</strong>
                        <span class="settings-meta-tag">Enabled</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Sign-In Method</span>
                        <strong class="settings-meta-value">{{ $authUser->google_id ? 'Google OAuth 2.0' : 'Password + 6-Digit Code' }}</strong>
                        <span class="settings-meta-tag">Protected</span>
                    </div>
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

                <div class="settings-meta-strip is-four" aria-label="Security summary">
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Signed-In Email</span>
                        <strong class="settings-meta-value" title="{{ $authUser->email }}">{{ $authUser->email }}</strong>
                        <span class="settings-meta-tag">Active</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Authentication</span>
                        <strong class="settings-meta-value">{{ $authUser->google_id ? 'Google OAuth Guard' : 'Password + Email Code' }}</strong>
                        <span class="settings-meta-tag">Enabled</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Email Status</span>
                        <strong class="settings-meta-value">{{ $authUser->email_verified_at ? 'Verified ' . $authUser->email_verified_at->format('d M Y') : 'Clinic-managed' }}</strong>
                        <span class="settings-meta-tag">{{ $authUser->email_verified_at ? 'Verified' : 'Managed' }}</span>
                    </div>
                    <div class="settings-meta-chip">
                        <span class="settings-meta-label">Password Policy</span>
                        <strong class="settings-meta-value">Min 8 chars · A–Z, a–z, 0–9 &amp; symbol</strong>
                        <span class="settings-meta-tag">Enforced</span>
                    </div>
                </div>

                @if ($authUser->google_id)
                    <div class="alert-toast success settings-toast-slim">
                        <i data-lucide="badge-check" aria-hidden="true"></i>
                        <p>This account signs in via Google. Password updates are managed directly inside your Google Account.</p>
                    </div>
                @else
                    <div class="settings-section-divider"></div>
                    <form class="form-stack settings-form-compact" method="POST" action="{{ $pwCodeRoute }}">
                        @csrf
                        <div class="panel-title" style="margin-bottom:4px;">
                            <h3 class="settings-panel-subtitle" style="margin:0;"><i data-lucide="key-round" aria-hidden="true"></i> Step 1 · Verify Current Password &amp; Set New Password</h3>
                            <button type="button" class="tiny-forgot-link" id="toggle-inline-forgot">Forgot password?</button>
                        </div>
                        <div class="form-grid settings-form-grid-3">
                            <div class="field">
                                <label for="sec_current_password">Current Password</label>
                                <input id="sec_current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Enter current password" required>
                                @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="sec_new_password">New Password</label>
                                <input id="sec_new_password" name="password" type="password" autocomplete="new-password" placeholder="e.g. Blossom@1" minlength="8" pattern="^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$" title="Min 8 characters: 1 uppercase, 1 lowercase, 1 number & 1 symbol" required>
                                <small class="field-hint">Min 8 chars: A–Z, a–z, 0–9 &amp; symbol</small>
                                @error('password') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="sec_confirm_password">Confirm New Password</label>
                                <input id="sec_confirm_password" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Re-enter new password" minlength="8" required>
                            </div>
                        </div>
                        <div class="action-bar">
                            <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="mail-check" aria-hidden="true"></i> Verify &amp; Send 6-Digit Code</button>
                        </div>
                    </form>

                    @if ($hasPendingPwCode || $errors->has('verification_code'))
                        <div class="settings-section-divider"></div>
                        <form class="form-stack settings-form-compact settings-code-box" method="POST" action="{{ $pwConfirmRoute }}">
                            @csrf
                            <h3 class="settings-code-title">Enter 6-Digit Email Verification Code</h3>
                            <div class="settings-code-inline">
                                <div class="field" style="flex:1 1 180px;max-width:220px;">
                                    <label for="sec_verification_code">6-Digit Code</label>
                                    <input id="sec_verification_code" name="verification_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="e.g. 482910" required>
                                    @error('verification_code') <span class="field-error">{{ $message }}</span> @enderror
                                </div>
                                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="key-round" aria-hidden="true"></i> Confirm &amp; Save Password</button>
                            </div>
                        </form>
                    @endif

                    <div class="forgot-inline-box settings-forgot-slim" id="inline-forgot-panel" @if(! $inlineForgotOpen) hidden @endif>
                        <div class="panel-title" style="margin-bottom:5px;">
                            <h3 style="margin:0;font-size:.82rem;color:#6d2649;">Reset Password via Email Code</h3>
                            <span class="status-pill pill-compact success" data-lock-tone="success">{{ $authUser->email }}</span>
                        </div>
                        <div class="settings-forgot-bar">
                            <p class="muted" style="margin:0;font-size:.73rem;">Forgot your current password? Request a 6-digit code to reset it directly.</p>
                            <form method="POST" action="{{ $forgotSendRoute }}" style="margin:0;">
                                @csrf
                                <button class="btn btn-secondary btn-compact" type="submit"><i data-lucide="send" aria-hidden="true"></i> Send Reset Code</button>
                            </form>
                        </div>

                        <form class="form-stack settings-form-compact" method="POST" action="{{ $forgotCompleteRoute }}">
                            @csrf
                            <div class="form-grid settings-form-grid-3">
                                <div class="field">
                                    <label for="inline_reset_code">6-Digit Reset Code</label>
                                    <input id="inline_reset_code" name="reset_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6-digit code" required>
                                    @error('reset_code') <span class="field-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="field">
                                    <label for="inline_reset_password">New Password</label>
                                    <input id="inline_reset_password" name="password" type="password" autocomplete="new-password" placeholder="e.g. Blossom@1" minlength="8" pattern="^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$" title="Min 8 characters: 1 uppercase, 1 lowercase, 1 number & 1 symbol" required>
                                    <small class="field-hint">Min 8 chars: A–Z, a–z, 0–9 &amp; symbol</small>
                                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="field">
                                    <label for="inline_reset_confirm">Confirm New Password</label>
                                    <input id="inline_reset_confirm" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Re-enter new password" minlength="8" required>
                                </div>
                            </div>
                            <div>
                                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="check-circle-2" aria-hidden="true"></i> Reset Password</button>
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
                <div class="settings-policy-grid">
                    <article class="settings-policy-card">
                        <div class="settings-policy-head">
                            <h3>Clinical Confidentiality</h3>
                            <span class="status-pill pill-compact success" data-lock-tone="success">Restricted</span>
                        </div>
                        <p>Patients see basic measurements, temperature, and completion checkmarks. Blood Test (FBC, Sugar, Lipid), BP/SpO2/HR/Pulse/Pain Score, Urine Test, and Eye Test findings are restricted to Doctors and Admins.</p>
                    </article>
                    <article class="settings-policy-card">
                        <div class="settings-policy-head">
                            <h3>2-Hour Slot &amp; QR Validity</h3>
                            <span class="status-pill pill-compact success" data-lock-tone="success">Strict Window</span>
                        </div>
                        <p>Each 2-hour clinic window holds up to 10 bookings independently. Booking QR codes are valid strictly on the booked date inside the selected slot window; missed slots cancel automatically.</p>
                    </article>
                    <article class="settings-policy-card">
                        <div class="settings-policy-head">
                            <h3>Malaysia PDPA Protection</h3>
                            <span class="status-pill pill-compact success" data-lock-tone="success">Encrypted</span>
                        </div>
                        <p>Identity documents, clinical records, offline station logs, and FPX receipts are stored securely on Blossom Clinic's encrypted PostgreSQL database strictly for patient care.</p>
                    </article>
                    <article class="settings-policy-card">
                        <div class="settings-policy-head">
                            <h3>Audit &amp; Access Control</h3>
                            <span class="status-pill pill-compact success" data-lock-tone="success">Enforced</span>
                        </div>
                        <p>Role-based isolation confines Staff, Doctor, Patient, and Admin actions strictly to authorized workspaces with session rotation, encrypted route IDs, and login throttling.</p>
                    </article>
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

                <div class="settings-help-grid">
                    <div>
                        <h3 class="settings-panel-subtitle"><i data-lucide="book-open-check" aria-hidden="true"></i> Quick Clinic FAQ</h3>
                        <div class="policy-stack settings-faq-slim">
                            <details class="policy-item" open>
                                <summary>How do 2-hour booking slots &amp; QR check-in work?</summary>
                                <p class="muted">7 daily 2-hour windows hold up to 10 patients each. Scan your QR on your booked date within the selected slot (A001+ Outpatient / B001+ Checkup).</p>
                            </details>
                            <details class="policy-item">
                                <summary>What is the 11-stage Medical Checkup flow?</summary>
                                <p class="muted">Booking, QR Check-In, Measurement, Vital Signs (BP, Temp, SpO2, HR, Pulse, Pain), Blood Test, Urine Test, Eye Test, Consultation, Medication, Payment &amp; Complete.</p>
                            </details>
                            <details class="policy-item">
                                <summary>How does Staff offline sync work when internet drops?</summary>
                                <p class="muted">QR scans, sensor readings, and screening forms save locally on the reception station and auto-sync to Supabase once connectivity resumes.</p>
                            </details>
                        </div>
                    </div>
                    <div>
                        <h3 class="settings-panel-subtitle"><i data-lucide="headset" aria-hidden="true"></i> Clinic Support Directory</h3>
                        <div class="table-wrap">
                            <table class="data-table compact-table table-slim-aligned settings-summary-table" data-no-table-search>
                                <thead>
                                    <tr>
                                        <th>Channel</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="settings-table-label">Hotline</td>
                                        <td><strong>+60 3-5510 8820</strong></td>
                                        <td><span class="status-pill pill-compact success" data-lock-tone="success">Mon–Sat</span></td>
                                    </tr>
                                    <tr>
                                        <td class="settings-table-label">Email</td>
                                        <td><strong>care@blossomclinic.my</strong></td>
                                        <td><span class="status-pill pill-compact success" data-lock-tone="success">Same-Day</span></td>
                                    </tr>
                                    <tr>
                                        <td class="settings-table-label">Address</td>
                                        <td>No. 18, Jalan Harmoni, Shah Alam</td>
                                        <td><span class="status-pill pill-compact success" data-lock-tone="success">Walk-in</span></td>
                                    </tr>
                                    <tr>
                                        <td class="settings-table-label">Hours</td>
                                        <td>8:00 AM – 10:00 PM (7 slots × 10)</td>
                                        <td><span class="status-pill pill-compact success" data-lock-tone="success">Sun Closed</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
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
