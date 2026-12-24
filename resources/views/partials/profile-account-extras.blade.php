@php
    $roleLabel = ucfirst(auth()->user()->role ?? 'user');
    $portalHome = match (auth()->user()->role ?? 'patient') {
        'doctor' => route('doctor.dashboard'),
        'admin' => route('admin.dashboard'),
        'staff' => route('staff.dashboard'),
        default => route('patient.dashboard'),
    };
@endphp

<div class="bento-2" style="margin-top:20px;">
    <section class="panel" id="account-settings-preferences">
        <div class="panel-title">
            <div>
                <span class="eyebrow">Account Settings</span>
                <h2>Preferences &amp; Display</h2>
            </div>
            <button class="btn btn-secondary btn-small" type="button" data-theme-toggle><i data-lucide="moon" aria-hidden="true"></i> Toggle Light / Dark</button>
        </div>
        <div class="detail-grid" style="margin-bottom:14px;">
            <div class="detail-item"><span>Portal Language</span><strong>English / Bahasa Melayu</strong></div>
            <div class="detail-item"><span>Clinic Timezone</span><strong>Asia/Kuala_Lumpur (MYT +08:00)</strong></div>
            <div class="detail-item"><span>Account Role</span><strong>{{ $roleLabel }}</strong></div>
            <div class="detail-item"><span>Clinic Operating Hours</span><strong>Mon – Sat · 8:00 AM – 10:00 PM</strong></div>
        </div>
        <div style="display:grid;gap:8px;font-size:.86rem;">
            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;background:var(--sakura-soft, #fff8fb);cursor:pointer;">
                <input type="checkbox" data-pref-key="qr_window_alerts" checked>
                <span><strong>QR Window &amp; Missed Check-In Alerts</strong> — Remind me before my 2-hour booking scan window closes.</span>
            </label>
            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;background:var(--sakura-soft, #fff8fb);cursor:pointer;">
                <input type="checkbox" data-pref-key="followup_reminders" checked>
                <span><strong>Doctor Follow-Up Alerts</strong> — Show scheduled follow-up return dates directly on my dashboard.</span>
            </label>
            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;background:var(--sakura-soft, #fff8fb);cursor:pointer;">
                <input type="checkbox" data-pref-key="fpx_receipt_notice" checked>
                <span><strong>Payment &amp; Report Notifications</strong> — Notify when consultation invoices and PDF reports are ready.</span>
            </label>
        </div>
    </section>

    <section class="panel" id="account-security-overview">
        <div class="panel-title">
            <div>
                <span class="eyebrow">Security</span>
                <h2>Security &amp; Access Controls</h2>
            </div>
            <span class="status-pill success" data-lock-tone="success"><i data-lucide="shield-check" aria-hidden="true"></i> Protected</span>
        </div>
        <div class="detail-grid" style="margin-bottom:14px;">
            <div class="detail-item"><span>Signed-In Email</span><strong>{{ auth()->user()->email }}</strong></div>
            <div class="detail-item"><span>Authentication Method</span><strong>{{ auth()->user()->google_id ? 'Google OAuth + Session Guard' : 'Email & Hashed Password' }}</strong></div>
            <div class="detail-item"><span>Second-Factor Verification</span><strong>{{ auth()->user()->email_verified_at ? 'Verified (' . auth()->user()->email_verified_at->format('d M Y') . ')' : 'Email Code Verification Active' }}</strong></div>
            <div class="detail-item"><span>Password Policy</span><strong>Min 8 chars · Letters, Numbers &amp; Symbol</strong></div>
        </div>
        <p class="muted" style="font-size:.84rem;">For medical safety, account role changes require clinic administration, and Administrator accounts cannot alter or view Doctor passwords. Always log out after using shared clinic reception devices.</p>
        <div class="action-bar" style="margin-top:12px;">
            <a class="btn btn-secondary btn-small" href="{{ $portalHome }}"><i data-lucide="layout-dashboard" aria-hidden="true"></i> Return to Dashboard</a>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button class="btn btn-danger btn-small" type="submit"><i data-lucide="log-out" aria-hidden="true"></i> Sign Out Everywhere</button>
            </form>
        </div>
    </section>
</div>

<div class="bento-2" style="margin-top:20px;">
    <section class="panel" id="clinic-policy-pdpa">
        <div class="panel-title">
            <div>
                <span class="eyebrow">Clinic Policy</span>
                <h2>Privacy Policy, PDPA &amp; Terms</h2>
            </div>
            <span class="status-pill success" data-lock-tone="success">PDPA 2010</span>
        </div>
        <div style="display:grid;gap:10px;font-size:.85rem;line-height:1.55;">
            <div style="padding:11px 14px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;">
                <strong>1. Clinical Screening Confidentiality</strong>
                <p class="muted" style="margin:4px 0 0;">Basic vitals (height, weight, BMI, and body temperature) are visible to patients. Detailed Medical Checkup results—including Blood Pressure, Urine Test, Eyes Test, and Colour Blindness findings—are restricted strictly to attending Doctors and authorized Clinic Administrators.</p>
            </div>
            <div style="padding:11px 14px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;">
                <strong>2. 2-Hour Slot Window &amp; QR Check-In Policy</strong>
                <p class="muted" style="margin:4px 0 0;">Each 2-hour clinic window accommodates a maximum of 10 patients (first-booked, closed once 10/10). Booking QR codes are valid strictly within your selected 2-hour slot window; missed check-ins expire automatically and require booking a new open slot.</p>
            </div>
            <div style="padding:11px 14px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;">
                <strong>3. Personal Data &amp; Billing Policy (Malaysia PDPA)</strong>
                <p class="muted" style="margin:4px 0 0;">Patient identification (IC/MyKad), consultation notes, and FPX transaction receipts are stored securely on Blossom Clinic's encrypted PostgreSQL database solely for clinical care and regulatory record keeping.</p>
            </div>
        </div>
    </section>

    <section class="panel" id="clinic-help-support">
        <div class="panel-title">
            <div>
                <span class="eyebrow">Help Center</span>
                <h2>Help, FAQ &amp; Clinic Support</h2>
            </div>
            <span class="status-pill success" data-lock-tone="success">Mon – Sat Open</span>
        </div>
        <div style="display:grid;gap:8px;margin-bottom:14px;font-size:.85rem;">
            <details style="padding:10px 14px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;background:var(--sakura-soft, #fff8fb);">
                <summary style="cursor:pointer;font-weight:700;">How does the QR check-in time window work?</summary>
                <p class="muted" style="margin:6px 0 0;">Arrive during your booked 2-hour slot (e.g., 08:00 AM – 10:00 AM) and scan your booking QR at reception. Scanning too early or after the window ends will be rejected, and missed slots cancel automatically so you can pick a fresh time.</p>
            </details>
            <details style="padding:10px 14px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;background:var(--sakura-soft, #fff8fb);">
                <summary style="cursor:pointer;font-weight:700;">What is the difference between Outpatient and Medical Checkup?</summary>
                <p class="muted" style="margin:6px 0 0;">Outpatient covers QR check-in, height/weight, and temperature before Doctor consultation. Medical Checkup adds sequential staff screenings (Blood Pressure, Urine Test, Eyes Test, and Colour Blindness) with live green progress tracking.</p>
            </details>
            <details style="padding:10px 14px;border:1px solid var(--sakura-border, #efdee5);border-radius:12px;background:var(--sakura-soft, #fff8fb);">
                <summary style="cursor:pointer;font-weight:700;">How do FPX payments and official clinic reports work?</summary>
                <p class="muted" style="margin:6px 0 0;">After the doctor saves your consultation and fee, complete FPX verification (bank selection, demo login &amp; 6-digit TAC code) to settle your invoice and download your itemized Blossom Clinic report.</p>
            </details>
        </div>
        <div class="detail-grid">
            <div class="detail-item"><span>Reception Hotline</span><strong>+60 3-5510 8820</strong></div>
            <div class="detail-item"><span>Support Email</span><strong>care@blossomclinic.my</strong></div>
            <div class="detail-item"><span>Clinic Address</span><strong>No. 18, Jalan Harmoni, Seksyen 7, Shah Alam</strong></div>
            <div class="detail-item"><span>Operating Hours</span><strong>Mon – Sat, 8:00 AM – 10:00 PM</strong></div>
        </div>
    </section>
</div>

<script>
    document.querySelectorAll('[data-pref-key]').forEach((input) => {
        const key = 'blossom_pref_' + input.dataset.prefKey;
        const saved = localStorage.getItem(key);
        if (saved !== null) input.checked = saved === '1';
        input.addEventListener('change', () => localStorage.setItem(key, input.checked ? '1' : '0'));
    });
</script>
