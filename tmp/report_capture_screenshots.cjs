const fs = require('fs');
const http = require('http');
const path = require('path');
const { spawn } = require('child_process');
const { createRequire } = require('module');

const workspace = 'C:\\Users\\HP\\Documents\\Blossom Clinic';
const bundledRequire = createRequire('C:\\Users\\HP\\.cache\\codex-runtimes\\codex-primary-runtime\\dependencies\\node\\node_modules\\.pnpm\\playwright@1.61.0\\node_modules\\playwright\\package.json');
const { chromium } = bundledRequire('playwright');

const php = 'C:\\laragon\\bin\\php\\php-8.1.10-Win32-vs16-x64\\php.exe';
const port = 8002;
const baseUrl = `http://127.0.0.1:${port}`;
const outputDir = path.join(workspace, 'output', 'report_assets', 'screenshots');

function waitForServer(url, timeoutMs = 45000) {
  const start = Date.now();
  return new Promise((resolve, reject) => {
    const attempt = () => {
      const req = http.get(url, (res) => {
        res.resume();
        resolve();
      });
      req.on('error', () => {
        if (Date.now() - start > timeoutMs) {
          reject(new Error(`Server did not respond within ${timeoutMs}ms`));
          return;
        }
        setTimeout(attempt, 750);
      });
      req.setTimeout(2500, () => {
        req.destroy();
      });
    };
    attempt();
  });
}

async function setupPage(context) {
  const page = await context.newPage();
  await page.route('https://unpkg.com/**', (route) => route.abort());
  await page.addInitScript(() => {
    window.lucide = { createIcons() {} };
  });
  return page;
}

async function capture(page, name, url, options = {}) {
  await page.goto(`${baseUrl}${url}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForTimeout(options.wait || 900);
  await page.screenshot({
    path: path.join(outputDir, `${name}.png`),
    fullPage: false,
  });
  console.log(`captured ${name}`);
}

async function login(browser, email) {
  const context = await browser.newContext({
    viewport: { width: 1440, height: 1000 },
    deviceScaleFactor: 1,
  });
  const page = await setupPage(context);
  await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('domcontentloaded');
  await page.waitForTimeout(900);
  return { context, page };
}

async function main() {
  fs.mkdirSync(outputDir, { recursive: true });

  const server = spawn(php, ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
    cwd: workspace,
    stdio: ['ignore', 'pipe', 'pipe'],
    windowsHide: true,
  });

  let serverOutput = '';
  server.stdout.on('data', (chunk) => { serverOutput += chunk.toString(); });
  server.stderr.on('data', (chunk) => { serverOutput += chunk.toString(); });

  try {
    await waitForServer(`${baseUrl}/login`);
    const browser = await chromium.launch({
      headless: true,
      executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    });

    const publicContext = await browser.newContext({
      viewport: { width: 1440, height: 1000 },
      deviceScaleFactor: 1,
    });
    const publicPage = await setupPage(publicContext);
    await capture(publicPage, '00-login', '/login');
    await capture(publicPage, '01-register', '/register');
    await capture(publicPage, '02-forgot-password', '/forgot-password');
    await publicContext.close();

    const patient = await login(browser, 'patient.blossom@gmail.com');
    await capture(patient.page, 'patient-01-dashboard', '/patient/dashboard');
    await capture(patient.page, 'patient-02-clinic-menu', '/patient/clinic-menu');
    await capture(patient.page, 'patient-03-book-appointment', '/patient/appointments/create');
    await capture(patient.page, 'patient-04-appointment-list', '/patient/appointments');
    await capture(patient.page, 'patient-05-payment-summary', '/patient/appointments/12/payment');
    await capture(patient.page, 'patient-06-payment-checkout', '/patient/payments/5/checkout');
    await patient.page.selectOption('select[name="bank"]', { label: 'Maybank2u' });
    await patient.page.getByRole('button', { name: /Pay RM 80\.00/i }).click();
    await patient.page.waitForTimeout(1800);
    if (!patient.page.url().includes('/checkout/confirm')) {
      await patient.page.goto(`${baseUrl}/patient/payments/5/checkout/confirm`, { waitUntil: 'domcontentloaded', timeout: 30000 });
      await patient.page.waitForTimeout(800);
    }
    await patient.page.screenshot({ path: path.join(outputDir, 'patient-07-payment-verification.png'), fullPage: false });
    console.log('captured patient-07-payment-verification');
    await capture(patient.page, 'patient-08-payments', '/patient/payments');
    await capture(patient.page, 'patient-09-receipt', '/patient/payments/3/receipt');
    await capture(patient.page, 'patient-10-queue', '/patient/queue');
    await capture(patient.page, 'patient-11-queue-status', '/patient/appointments/3/queue/status');
    await capture(patient.page, 'patient-12-history', '/patient/history');
    await capture(patient.page, 'patient-13-records', '/patient/records');
    await capture(patient.page, 'patient-14-consultation-report', '/patient/records/13/report');
    await capture(patient.page, 'patient-15-profile', '/patient/profile');
    await patient.context.close();

    const doctor = await login(browser, 'doctor.blossom@gmail.com');
    await capture(doctor.page, 'doctor-01-dashboard', '/doctor/dashboard');
    await capture(doctor.page, 'doctor-02-appointments', '/doctor/appointments');
    await capture(doctor.page, 'doctor-03-queue', '/doctor/queue');
    await capture(doctor.page, 'doctor-04-queue-detail', '/doctor/queue/3');
    await capture(doctor.page, 'doctor-05-records', '/doctor/records');
    await capture(doctor.page, 'doctor-06-profile', '/doctor/profile');
    await doctor.context.close();

    const admin = await login(browser, 'admin.blossom@gmail.com');
    await capture(admin.page, 'admin-01-dashboard', '/admin/dashboard');
    await capture(admin.page, 'admin-02-patients', '/admin/patients');
    await capture(admin.page, 'admin-03-doctors', '/admin/doctors');
    await capture(admin.page, 'admin-04-appointments', '/admin/appointments');
    await capture(admin.page, 'admin-05-queue', '/admin/queue');
    await capture(admin.page, 'admin-06-payments', '/admin/payments');
    await capture(admin.page, 'admin-07-reports', '/admin/reports');
    await capture(admin.page, 'admin-08-profile', '/admin/profile');
    await admin.context.close();

    await browser.close();
  } finally {
    server.kill();
    fs.writeFileSync(path.join(outputDir, '..', 'screenshot-server.log'), serverOutput);
  }
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
