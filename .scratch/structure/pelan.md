# Pelan Struktur Folder — Blossom Clinic

- **Tarikh:** 2026-12-08
- **Step:** 1 (sahaja — audit struktur)
- **Status:** Laporan hasil audit. **Tiada fail, folder, atau folder susunan dipindah, diubah, atau dipadam.** Semua sesi Step 1 adalah pemerhatian / penulisan laporan sahaja.
- **Skop:** Seluruh repo kecuali `vendor/`, `node_modules/`, `.git/`, `storage/` dan `bootstrap/cache/`.

---

## 1. Ringkasan eksekutif

Blossom Clinic ialah aplikasi Laravel (runtime PHP 8.3 via `.runtime/php-8.3.36`, framework `composer.lock` Laravel 12.75 tetapi scaffolding gaya Laravel 10: `app/Http/Kernel.php`, aliases di `app/Http/Kernel.php`) dengan portal berperanan (patient / doctor / staff / admin), alur klinik (queue, QR check-in, no-show), pembayaran (Billplz / Hosted gateway), dan bridge IoT untuk ESP32 (camera, height, weight, BMI).

Struktur top-level pada 2026-12-08:

```
Blossom Clinic/
├── .agents/            # definisi skill agent (OpenCode / Claude-style) untuk workflow ini
├── .editorconfig
├── .env                # LOCAL sahaja — di-gitignore; ada credential sebenar (Supabase, Google, Billplz, scanner)
├── .env.example
├── .env.iot.example
├── .env.production.example
├── .env.supabase
├── .git/               # DIKEcualikan dari skop
├── .gitignore / .gitattributes
├── .opencode/          # .opencode/agent, agents, command
├── .phpunit.result.cache
├── .runtime/           # LOCAL sahaja — di-gitignore (PHP 8.3.36, log, screenshot, probe, sqlite outbox)
├── .vscode/            # task start lokal (kebanyakan di-gitignore, beberapa di-track)
├── AGENTS.md
├── app/
├── artisan
├── bootstrap/          # bootstrap/cache DIKEcualikan dari skop
├── composer.json / composer.lock
├── config/
├── database/
├── docs/
├── documentation/
├── iot/
├── node_modules/       # DIKEcualikan dari skop
├── output/
├── package.json / package-lock.json / vite.config.mjs
├── public/
├── resources/
├── routes/
├── storage/            # DIKEcualikan dari skop
├── supabase/
├── tests/
├── tmp/
├── struktur-folder.txt # UNTRACKED — sisa output agent lama, di-root
├── vendor/             # DIKEcualikan dari skop
├── vite.config.mjs
├── README.md / phpunit.xml / opencode.json / skills-lock.json
```

Kekunci dari pemerhatian:
- **App** bercerai: `Console`, `Exceptions`, `Http`, `Mail`, `Models`, `Providers`, `Services`, `Support`.
- **Routes** terbahagi kepada `web.php` (peranan `patient./doctor./admin./staff.` + home/logout/search/vitals), `api.php` (scanner token), `console.php` (scheduler no-show), `channels.php`.
- **Views** di `resources/views/` dengan sub-folder per peranan: `patient/`, `doctor/`, `staff/`, `admin/`, plus `layouts/`, `partials/`, `auth/`, `account/`, `emails/`, `search.blade.php`, `welcome.blade.php`.
- **Frontend** dua tempat: `resources/js/` (Vite entry: `app.js`, `bootstrap.js`, `blossom-experience.js`, `blossom-home.js` + `resources/css/app.css`) dan `public/css/` + `public/js/` (output / asset terus dimuat dengan `asset()`; Vite hanya bundle entry tersebut).
- **Data:** migrations (30), seeders (`DatabaseSeeder`), factories (`UserFactory`).
- **Tests:** `tests/Feature`, `tests/Unit`, `tests/browser`; base `TestCase.php`, `CreatesApplication.php`.
- **Docs:** `docs/` (operational + `agents/`), `documentation/` (release evidence / design notes / FYP report).
- **IoT:** `iot/` (README, `clinic-session/` python bridge, `platformio/` firmware, `camera|height|weight|bmi/` hardware guides), `supabase/functions/blossom-db-heartbeat/`.
- **Artifacts:** `output/` (final reports + `report_assets/`), `tmp/` (build/report helper) — pada root.

---

## 2. Pokok folder semasa — darama atas ke bawah

### 2.1 Root

```
/
├── .agents/            # skill definitions untuk agent workflow (sub-folder: <skill>/)
├── .editorconfig
├── .env                 # LOCAL, di-gitignore
├── .env.example / .env.iot.example / .env.production.example / .env.supabase
├── .git/                # DIKEcualikan
├── .gitignore / .gitattributes
├── .opencode/           # agent/, agents/, command/
├── .phpunit.result.cache
├── .runtime/            # LOCAL, di-gitignore
├── .vscode/
├── AGENTS.md
├── app/
├── artisan
├── bootstrap/           # bootstrap/cache DIKEcualikan
├── composer.json / composer.lock
├── config/
├── database/
├── docs/
├── documentation/
├── iot/
├── node_modules/        # DIKEcualikan
├── output/
├── package.json / package-lock.json / vite.config.mjs
├── public/
├── resources/
├── routes/
├── storage/             # DIKEcualikan
├── supabase/
├── tests/
├── tmp/
├── struktur-folder.txt  # UNTRACKED
├── vendor/              # DIKEcualikan
├── vite.config.mjs
├── README.md / phpunit.xml / opencode.json / skills-lock.json
```

### 2.2 `app/`

```
app/
├── Console/
│   ├── Kernel.php
│   └── Commands/
│       ├── DeploymentCheck.php
│       ├── ImportMysqlToSupabase.php
│       └── ProvisionStaff.php
├── Exceptions/
│   └── Handler.php
├── Http/
│   ├── Kernel.php
│   ├── Controllers/
│   │   ├── Controller.php                  # base controller
│   │   ├── AccountSettingsController.php  # /account/* settings + second factor
│   │   ├── AdminController.php            # /admin/* (appointments, doctors, patients, payments, queue, reports, staff, expenses, profile, dashboard)
│   │   ├── AuthController.php             # /auth/*, /account challenge, home
│   │   ├── ClinicActivityController.php  # /clinic/vitals/latest, activity
│   │   ├── ClinicCheckInController.php   # QR scan check-in -> queue number
│   │   ├── ClinicSearchController.php    # /search
│   │   ├── DoctorController.php          # /doctor/*
│   │   ├── PatientController.php         # /patient/*
│   │   ├── PaymentController.php         # /patient/payment..., billplz callback
│   │   └── StaffStationController.php   # /staff + staff IoT station
│   └── Middleware/
│       ├── AccountSecondFactor.php
│       ├── Authenticate.php
│       ├── AuthenticateClinicScanner.php
│       ├── ClinicSecurityHeaders.php
│       ├── EncryptCookies.php
│       ├── PreventRequestsDuringMaintenance.php
│       ├── RedirectIfAuthenticated.php
│       ├── StaffOnlyArea.php
│       ├── TrimStrings.php
│       ├── TrustHosts.php
│       ├── TrustProxies.php
│       ├── ValidateSignature.php
│       └── VerifyCsrfToken.php
├── Mail/                       # (kosong / belum digunakan)
├── Models/
│   ├── AdminProfile.php
│   ├── Appointment.php
│   ├── ClinicExpense.php
│   ├── ClinicQueue.php
│   ├── Doctor.php
│   ├── MedicalRecord.php
│   ├── Patient.php
│   ├── PatientQrCode.php
│   ├── Payment.php
│   └── User.php
├── Providers/
│   ├── AppServiceProvider.php
│   ├── AuthServiceProvider.php
│   ├── BroadcastServiceProvider.php
│   ├── EventServiceProvider.php
│   └── RouteServiceProvider.php
├── Services/
│   ├── AppointmentPaymentService.php
│   ├── ClinicNoShowService.php
│   ├── ClinicStationMaintenance.php
│   ├── GoogleClinicMail.php
│   └── HostedPaymentGateway.php
└── Support/
    ├── BillplzSignature.php
    ├── ClinicCodes.php
    ├── ClinicHours.php
    ├── ClinicInputRules.php
    ├── ClinicProfile.php
    ├── ClinicSearch.php
    ├── LocalCameraBridge.php
    ├── PrototypeHeight.php
    ├── QrCodeImage.php
    └── QueueProgress.php
```

**Fungsi setiap folder `app/`:**
- `app/Console` — artisan commands (scheduler entry, deployment check, staff provisioning, MySQL import) + Kernel.
- `app/Exceptions` — handler global Laravel.
- `app/Http/Controllers` — semua request handling; dikategorikan per peranan + klinik-flow + auth.
- `app/Http/Middleware` — auth, guest, staff-only (`StaffOnlyArea`), clinic scanner, security headers, CSRF, trust proxies, signature.
- `app/Models` — Eloquent models (User, Patient, Doctor, AdminProfile, Appointment, ClinicQueue, MedicalRecord, Payment, ClinicExpense, PatientQrCode).
- `app/Services` — kerja berat / workflow (payment, no-show, station maintenance, Google mail, hosted gateway).
- `app/Support` — pembantu klinik (kode, jam klinik, input rules, search, QR, queue progress, kamera lokal, prototype height, signature Billplz).
- `app/Providers` — service provider Laravel.
- `app/Mail` — masih kosong / belum digunakan.

### 2.3 `routes/`

```
routes/
├── api.php        # /api/clinic/* diproteksi CLINIC_SCANNER_TOKEN
├── channels.php
├── console.php     # clinic:expire-missed-check-ins setiap minit
└── web.php        # /, /logout, /patient..., /doctor..., /admin..., /staff..., /clinic/vitals/latest, /search
```

**Fungsi:** `web.php` = laluan page per peranan + home + logout; `api.php` = hardware scanner; `console.php` = scheduler; `channels.php` = broadcast (belum semestinya aktif).

### 2.4 `resources/`

```
resources/
├── css/
│   └── app.css                        # Vite entry CSS
├── js/
│   ├── app.js
│   ├── bootstrap.js
│   ├── blossom-experience.js
│   └── blossom-home.js
└── views/
    ├── layouts/        (app.blade.php, guest.blade.php)
    ├── partials/       (avatar-picker.blade.php, visit-vitals.blade.php)
    ├── patient/        (dashboard, history, menu, appointments/, payment(s)/, profile, queue/, records/)
    ├── doctor/         (dashboard, profile, appointments/, queue/, records/)
    ├── staff/          (dashboard, profile)
    ├── admin/          (appointments/, dashboard, doctors/, expenses/, patients/, payments/, profile, queue/, reports/, staff/)
    ├── auth/           (login, register, forgot-password, reset-password, verify-*, verify-registration)
    ├── account/        (settings, challenge)
    ├── emails/         # (senarai blade belum dijumpai / belum digunakan)
    ├── search.blade.php
    └── welcome.blade.php
```

**Fungsi:** `resources/views/{peranan}/` = skrin per peranan; `layouts/` + `partials/` = struktur / komponen kongsi; `auth/` + `account/` = auth & settings; `emails/` = (kosong/placeholder).

### 2.5 `public/`

```
public/
├── .htaccess
├── favicon.ico
├── index.php
├── robots.txt
├── build/            # Vite output — DIKEcualikan (gitignored)
├── css/              # blossom*.css, clinic-*.css, staff-station.css + *.svg/*.png
├── js/               # admin-flow.js, blossom-ui.js, clinic-*.js, live-search.js, staff-station.js + ../vendor/lucide/lucide.min.js
├── images/           # blossom-logo.svg, blossom-corner.svg, clinic-reception-bg.png
├── uploads/          # DIKEcualikan (gitignored) — fail upload klinik/rakaman
└── vendor/lucide/lucide.min.js
```

**Fungsi:** web document root; semua asset terkini dimuat `asset()`; Vite hanya bundle `resources/{css,js}` entry.

### 2.6 `database/`

```
database/
├── .gitignore
├── factories/        (UserFactory.php)
├── migrations/       (30 file, ~2026_*)
└── seeders/          (DatabaseSeeder.php)
```

**Fungsi:** schema + seed data (demo).

### 2.7 `tests/`

```
tests/
├── browser/          (navigation-loader.cjs)
├── Feature/          (BlossomClinicFlowTest, BrowserRateLimitTest, ClinicBookingHoursTest, DeploymentSecurityTest, HomepageTest, PostConsultationFlowTest)
├── Unit/             (BillplzSignatureTest)
├── CreatesApplication.php
└── TestCase.php
```

### 2.8 Lain-lain

- `config/` — 17 fail konfigurasi (app, auth, broadcasting, cache, clinic, cors, database, deployment, filesystems, hashing, logging, mail, queue, sanctum, services, session, view).
- `docs/` — CLINIC-UPGRADE.md, cron-job-org-heartbeat.md, PANDUAN-LENGKAP-BLOSSOM-CLINIC.md, supabase-deployment.md, SUPABASE-SINGAPORE.md, TESTING-WORKFLOW.md, agents/ (domain.md, issue-tracker.md, triage-labels.md).
- `documentation/` — deployment-readiness.txt, homepage-design-notes.txt, portal-visual-refresh.txt, chapter4/, final-report/.
- `iot/` — README.md, bmi/, camera/, clinic-session/, height/, platformio/, weight/.
- `supabase/` — config.toml, functions/blossom-db-heartbeat/index.ts.
- `output/` — Blossom_Clinic_Final_Report*.{docx,pdf}, report_assets/{screenshots,diagrams}.
- `tmp/` — build_updated_report.py, final-report/, immersive-preview-*.log, pdfs/, rendered_report/, report_capture_screenshots.cjs, server/.
- `.agents/`, `.opencode/`, `.vscode/`, `.runtime/` — tooling lokal / agent workspace.

---

## 3. Cadangan susunan baru (disarankan untuk Step 2 — belum diterapkan)

1. **Pembahagian controller mengikut peranan (opsional, cadangan):**
   ```
   app/Http/Controllers/
   ├── Auth/            (Auth, AccountSettings, ClinicActivity?, ClinicSearch? — ikut keperluan)
   ├── Patient/
   ├── Doctor/
   ├── Staff/
   ├── Admin/
   ├── Clinic/          (ClinicCheckIn, ClinicActivity, ClinicSearch — klinik-flow)
   ├── Payment/
   └── ...
   ```
   Cadangan awal: pindahkan `ClinicCheckInController`, `ClinicActivityController`, `ClinicSearchController` ke subfolder `Clinic/` atau namespace klinik supaya `StaffOnlyArea` / alur klinik tidak bercampur dengan peranan.

2. **Pemisahan alur klinik:** pertimbangkan `app/Services/ClinicCheckInService.php` (kebanyakkan logik check-in) supaya controllers kecil.

3. **Views:** pertimbangkan pemindahan `search.blade.php` dan `welcome.blade.php` ke folder yang lebih spesifik (cth. `patient/` atau `auth/`), atau ke `resources/views/shared/`. Pertahankan strukturnya yang sudah mengikut peranan untuk mengurangkan perubahan besar.

4. **Artifact:** pindahkan / kunci folder `output/` dan `tmp/` ke lokasi bukti (cth. `docs/release-evidence/` atau `documentation/`) atau tambah `.gitignore` yang lebih ketat; hapus `struktur-folder.txt`.

5. **Direktori kosong/tidak digunakan:** `app/Mail/` (kosong) — boleh dibuang pada Step 2.

6. **Nama & namespace:** pastikan konsisten `App\Http\Controllers\Patient\PatientController` atau satu set naming yang sama untuk semua peranan.

---

## 4. Fail dan folder tak guna / perlu semakan lanjut

| Path | Status | Nota |
|---|---|---|
| `struktur-folder.txt` (root) | **Untracked** | Sisa output agent lewat; bukan fail projek, perlu dibuang / di-gitignore. |
| `tmp/` (kecuali `tmp/final-report/` yang di-gitignore) | **Aktif / sementara** | Helper laporan (`build_updated_report.py`, `report_capture_screenshots.cjs`, dll.) dan output sementara. |
| `output/` | **Aktif / bukti** | Laporan akhir FYP + `report_assets/` (screenshots + diagrams). Semak keperluan sebelum simpan. |
| `app/Mail/` | **Kosong** | Direktori tidak mengandungi fail; tidak di-track oleh git (empty dir). |
| `public/uploads/` | **Di-gitignore** | Direktori upload; belum ada fail aktif. |
| `.runtime/` | **Local / di-gitignore** | Banyak log, screenshot, probe, binary; bukan sebahagian repo. |
| `iot/clinic-session/.venv/`, `logs/`, `__pycache__/`, `iot/platformio/*/.pio/` | **Di-gitignore** | Persekitaran lokal / firmware build cache. |
| `tests/browser/navigation-loader.cjs` | **Diperlu** | Perlu disemak sama ada ada role/flow test lain yang hilang. |
| `resources/views/emails/` | **Perlu semak** | Tiada fail blade terdetik dalam pemerhatian. |

Cadangan Step 2: audit usage blade (`view()` / route name) untuk tandakan view terpakai / terbiar; tandakan migration + model yang belum digunakan.

---

## 5. Isu privasi

1. `.env` wujud di root dan **di-gitignore** (`.gitignore` baris 17) — OK dari segi git, tetapi ia mengandungi credential sebenar (Supabase PostgreSQL production, Google OAuth / Gmail, Billplz, `CLINIC_SCANNER_TOKEN`) dan wujud **lokal sahaja**. Jangan di-commit; jangan salin ke checkout testing.
2. `.env.example`, `.env.iot.example`, `.env.production.example`, `.env.supabase` — **di-track** (contoh kosong); `.env.supabase` tidak kena di-track berdasarkan `.gitignore` (perlu semak status git).
3. `iot/platformio/{clinic-station,esp32-cam}/include/secrets.h` — **di-gitignore** ✓ (scanner / kamera credentials).
4. `CLINIC_SCANNER_TOKEN` disimpan di `.env` dan dipakai di `routes/api.php` + middleware `AuthenticateClinicScanner` — device secret; perlu rotate jika pernah bocor.
5. `storage/` **dikecualikan dari skop** tetapi menimbulkan isu privasi: `storage/logs` boleh mengandungi maklumat log yang sensitif; jangan expose / commite.
6. `output/report_assets/screenshots/` dan laporan akhir — screenshot perjalanan klinik; semak sama ada ada maklumat peribadi / rekod pesakit sebelum berkongsi awam.
7. `public/uploads/` (di-gitignore) — direktori upload mesti hanya boleh diakses selepas auth; asset upload tidak patut berada berdaya di web root tanpa kawal selia.
8. Data pesakit sebenar disimpan di Supabase PostgreSQL (di luar repo); belum semak RLS / akses di sini — catat untuk audit keselamatan Step seterusnya.
9. `phpunit.xml` memaksa SQLite `:memory:` dan `tests/TestCase.php` + `RefreshDatabase` — OK untuk test, tetapi test seeder (demo) hanya aktif bila app `testing` / `BLOSSOM_ALLOW_DEMO_SEEDING=true`.

---

## 6. Nota pengumpulan

- Pemerhatian dilakukan dengan `Get-ChildItem` / `Select-String` di checkout ini; output adalah snapshot pada 2026-12-08.
- Skop dikekalkan seperti arahan pengguna: `vendor/`, `node_modules/`, `.git/`, `storage/`, `bootstrap/cache/` dikekalkan **dari laporan pokok ini**.
- Tiada perubahan pada fail atau susunan folder lain dijalankan dalam Step 1.
