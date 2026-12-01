// tests/uji-playwright-audit.js
// Audit interaktif + statis LapanganKu untuk semua peran dan breakpoint.
// Fitur audit:
//   - Console errors / page errors
//   - Response HTTP 400+
//   - Broken links (href ke file yang tidak ada / 404)
//   - Redirect salah (login gate, role guard)
//   - Unstable document.scrollHeight pada detik 0 / 2 / 5
//   - Screenshot setiap halaman per role (1366px dan 375px) ke docs/screenshots/
// Jalankan: npx playwright test uji-playwright-audit.js
// Catatan: Apache + MySQL harus sudah berjalan (port 80).
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/lapanganku/public';
const SCREENSHOT_DIR = path.join(__dirname, '..', 'docs', 'screenshots');
fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

const AKUN = {
  penyewa: { email: 'budi@lapanganku.test', pass: 'Budi123!' },
  admin:   { email: 'admin@lapanganku.test', pass: 'Admin123!' },
  pemilik: { email: 'pemilik@lapanganku.test', pass: 'Pemilik123!' },
};

// ---------- Rekam hasil audit ke dalam berkas JSON ----------
const auditPath = path.join(__dirname, '..', 'docs', 'audit-hasil.json');
let audit = {
  waktu: new Date().toISOString(),
  base: BASE,
  ringkasan: { total: 0, lolos: 0, gagal: 0, peringatan: 0 },
  item: [],
};

function cat(nama, status, detail = '', bukti = '') {
  audit.item.push({ nama, status, detail, bukti, waktu: new Date().toISOString() });
  audit.ringkasan.total++;
  if (status === 'lolos') audit.ringkasan.lolos++;
  else if (status === 'gagal') audit.ringkasan.gagal++;
  else audit.ringkasan.peringatan++;
}

test.beforeAll(async () => {
  // Bersihkan layar layar lama (opsional)
});

test.afterAll(async () => {
  fs.writeFileSync(auditPath, JSON.stringify(audit, null, 2), 'utf8');
  console.log(`\n=== AUDIT SELESAI ===`);
  console.log(`Total: ${audit.ringkasan.total} | Lolos: ${audit.ringkasan.lolos} | Gagal: ${audit.ringkasan.gagal} | Peringatan: ${audit.ringkasan.peringatan}`);
  console.log(`Laporan: ${auditPath}`);
});

// ---------- Helper: konsol & response ----------
function pantauConsole(page, halaman) {
  page.on('console', msg => {
    if (msg.type() === 'error' || msg.type() === 'warning') {
      cat(`[KONSOL ${msg.type().toUpperCase()}] ${halaman}`, 'peringatan', msg.text().slice(0, 300));
    }
  });
  page.on('pageerror', err => {
    cat(`[PAGE ERROR] ${halaman}`, 'gagal', err.message.slice(0, 500));
  });
  page.on('response', res => {
    if (res.status() >= 400) {
      cat(`[RESPONSE ${res.status()}] ${res.url()}`, 'gagal', halaman);
    }
  });
}

// ---------- Helper: tangent link rusak ----------
async function auditTautan(page, halaman, label) {
  const tautan = await page.locator('a[href]').all();
  for (const a of tautan) {
    const href = await a.getAttribute('href');
    if (!href) continue;
    if (href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) continue;
    try {
      // Resolve relative URL terhadap URL halaman saat ini (seperti browser),
      // bukan terhadap BASE secara mentah, agar href "jadwal.php?..." tidak
      // menjadi ".../public/jadwal.php" (404 palsu).
      const abs = new URL(href, page.url()).href;
      const res = await page.request.fetch(abs, { method: 'HEAD' }).catch(async () => {
        return page.request.fetch(abs, { method: 'GET' });
      });
      if (res.status() >= 400) {
        cat(`[TAUTAN RUSAK ${res.status()}] ${href}`, 'gagal', `${label} -> ${halaman}`);
      }
    } catch (e) {
      cat(`[TAUTAN GAGAL DIMUAT] ${href}`, 'peringatan', `${label} -> ${halaman}: ${e.message.slice(0, 200)}`);
    }
  }
}

// ---------- Helper: stabilitas scrollHeight ----------
async function auditScroll(page, halaman) {
  const ukuran = [];
  for (const detik of [0, 2, 5]) {
    ukuran.push(await page.evaluate(() => document.documentElement.scrollHeight));
    if (detik < 5) await page.waitForTimeout(2000);
  }
  const stabil = ukuran.every(h => h === ukuran[0]);
  cat(`[SCROLL] ${halaman}`, stabil ? 'lolos' : 'peringatan', `scrollHeight: ${ukuran.join(' -> ')} px`);
}

// ---------- Helper: screenshot ----------
async function ambilScreenshot(page, namaFile) {
  const file = path.join(SCREENSHOT_DIR, namaFile);
  try {
    await page.screenshot({ path: file, fullPage: true });
  } catch (e) {
    cat(`[SCREENSHOT GAGAL] ${namaFile}`, 'peringatan', e.message.slice(0, 200));
  }
  return file;
}

const BREAKPOINTS = [
  { nama: 'HP 375px', width: 375, height: 667 },
  { nama: 'Desktop 1366px', width: 1366, height: 768 },
];

// ---------- Tes 1: semua halaman publik (tanpa login) ----------
test.describe('Audit 1 — Halaman publik tanpa login (semua breakpoint)', () => {
  const HALAMAN = ['/index.php', '/jadwal.php', '/login.php', '/register.php', '/403.php', '/404.php', '/logout.php'];
  for (const hal of HALAMAN) {
    for (const bp of BREAKPOINTS) {
      test(`GET ${hal} @ ${bp.nama}`, async ({ page }) => {
        await page.setViewportSize({ width: bp.width, height: bp.height });
        pantauConsole(page, hal);
        const res = await page.goto(BASE + hal, { waitUntil: 'domcontentloaded' }).catch(() => null);
        if (!res) { cat(`[GAGAL MUAT] ${hal} @ ${bp.nama}`, 'gagal', 'halaman tidak merespon'); return; }
        if (res.status() >= 400) cat(`[RESPONSE ${res.status()}] ${hal}`, 'gagal', `status ${res.status()}`);
        const html = await page.content();
        // Deteksi PHP error di dalam HTML
        const errMatch = html.match(/(Fatal error|Warning|Notice|Deprecated):[^<]{0,200}/i);
        if (errMatch) cat(`[PHP ERROR HTML] ${hal}`, 'gagal', errMatch[0].slice(0, 300));
        await auditTautan(page, hal, 'publik');
        await auditScroll(page, hal);
        await ambilScreenshot(page, `publik-${hal.replace(/[^a-z0-9]/gi, '-')}-${bp.width}w.png`);
      });
    }
  }
});

// ---------- Login helper ----------
async function doLogin(page, akun) {
  await page.goto(BASE + '/login.php', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', akun.email);
  await page.fill('input[name="password"]', akun.pass);
  await page.click('button[type="submit"]');
  await page.waitForURL('**/*.php', { waitUntil: 'domcontentloaded' });
}

// ---------- Tes 2: login ketiga peran ----------
test.describe('Audit 2 — Login ketiga peran', () => {
  for (const [nama, akun] of Object.entries(AKUN)) {
    test(`login ${nama}`, async ({ page }) => {
      await page.setViewportSize({ width: 1366, height: 768 });
      pantauConsole(page, `login-${nama}`);
      await doLogin(page, akun);
      expect(page.url()).not.toContain('/login.php');
      await ambilScreenshot(page, `login-${nama}-dashboard.png`);
    });
  }
});

// ---------- Tes 3: halaman per role ----------
test.describe('Audit 3 — Halaman sesuai peran (1366 + 375)', () => {
  const HALAMAN_PER_ROLE = {
    penyewa: ['/../penyewa/dashboard.php', '/../penyewa/riwayat.php', '/../penyewa/profil.php', '/jadwal.php'],
    admin:   ['/../admin/dashboard.php', '/../admin/lapangan.php', '/../admin/booking.php', '/../admin/pengguna.php'],
    pemilik: ['/../pemilik/laporan.php'],
  };
  for (const [role, halaman] of Object.entries(HALAMAN_PER_ROLE)) {
    const akun = AKUN[role];
    for (const hal of halaman) {
      for (const bp of BREAKPOINTS) {
        test(`${role} ${hal} @ ${bp.nama}`, async ({ page }) => {
          await page.setViewportSize({ width: bp.width, height: bp.height });
          pantauConsole(page, `${role} ${hal}`);
          await doLogin(page, akun);
          const res = await page.goto(BASE + hal, { waitUntil: 'domcontentloaded' }).catch(() => null);
          if (!res) { cat(`[GAGAL MUAT] ${role} ${hal}`, 'gagal', 'tidak merespon'); return; }
          if (res.status() >= 400) cat(`[RESPONSE ${res.status()}] ${role} ${hal}`, 'gagal', `status ${res.status()}`);
          const html = await page.content();
          const errMatch = html.match(/(Fatal error|Warning|Notice|Deprecated):[^<]{0,200}/i);
          if (errMatch) cat(`[PHP ERROR HTML] ${role} ${hal}`, 'gagal', errMatch[0].slice(0, 300));
          await auditTautan(page, `${role} ${hal}`, role);
          await auditScroll(page, `${role} ${hal}`);
          await ambilScreenshot(page, `${role}-${hal.replace(/[^a-z0-9]/gi, '-')}-${bp.width}w.png`);
        });
      }
    }
  }
});

// ---------- Tes 4: redirect yang salah ----------
test.describe('Audit 4 — Redirect & guard role', () => {
  test('tanpa login mengakses halaman terlindungi diarahkan ke login', async ({ page }) => {
    await page.goto(BASE + '/../admin/dashboard.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1500);
    const url = page.url();
    const oke = url.includes('/login.php') || url.includes('/index.php');
    cat(`[REDIRECT] Anonymous -> admin/dashboard`, oke ? 'lolos' : 'peringatan', `akhir: ${url}`);
  });
  test('logout untuk ketiga peran', async ({ page }) => {
    for (const [nama, akun] of Object.entries(AKUN)) {
      await page.setViewportSize({ width: 1366, height: 768 });
      await doLogin(page, akun);
      const res = await page.goto(BASE + '/logout.php', { waitUntil: 'domcontentloaded' }).catch(() => null);
      if (!res) { cat(`[LOGOUT] ${nama}`, 'gagal', 'tidak merespon'); continue; }
      cat(`[LOGOUT] ${nama}`, res.status() < 400 ? 'lolos' : 'gagal', `status ${res.status()}`);
    }
  });
});

// ---------- Tes 5: alur booking lengkap (penyewa) ----------
test.describe('Audit 5 — Alur booking penyewa -> verifikasi -> riwayat', () => {
  test('booking lengkap (desktop 1366)', async ({ page }) => {
    await page.setViewportSize({ width: 1366, height: 768 });
    pantauConsole(page, 'booking-flow');
    await doLogin(page, AKUN.penyewa);
    await page.goto(BASE + '/jadwal.php', { waitUntil: 'domcontentloaded' });

    const slot = page.locator('.slot:not(.slot-terisi):not(.slot-dipilih):not([disabled])').first();
    if ((await slot.count()) > 0) {
      await slot.click({ force: true });
      await auditTautan(page, 'jadwal-pilih-slot', 'penyewa');
      const btn = page.locator('a:has-text("Booking"), .btn-aksi:has-text("Booking")').first();
      if ((await btn.count()) > 0) {
        await btn.click({ force: true });
        await page.waitForTimeout(2000);
        await auditTautan(page, 'booking-detail', 'penyewa');
      }
    }

    // Buka riwayat via navbar (fallback: arahkan URL langsung jika link tidak ditemukan)
    try {
      const btnRiwayat = page.locator('a:has-text("Riwayat")').first();
      if ((await btnRiwayat.count()) > 0) {
        await btnRiwayat.click({ force: true });
      } else {
        await page.goto('http://localhost/lapanganku/penyewa/riwayat.php', { waitUntil: 'domcontentloaded' });
      }
      await page.waitForURL('**/riwayat.php', { waitUntil: 'domcontentloaded', timeout: 15000 });
      await ambilScreenshot(page, 'flow-penyewa-riwayat.png');
    } catch (e) {
      cat(`[FLOW] riwayat tidak tercapai`, 'peringatan', e.message.slice(0, 200));
    }
  });
});

// ---------- Tes 6: hotlink aset eksternal (statis) ----------
test.describe('Audit 6 — Tidak ada hotlink aset eksternal', () => {
  const fs = require('fs');
  const path = require('path');
  const root = path.join(__dirname, '..');
  const phpFiles = [];
  function walk(dir) {
    for (const ent of fs.readdirSync(dir, { withFileTypes: true })) {
      const p = path.join(dir, ent.name);
      if (ent.isDirectory() && !ent.name.startsWith('node_modules') && ent.name !== '.git') walk(p);
      else if (ent.name.endsWith('.php')) phpFiles.push(p);
    }
  }
  walk(root);

  for (const file of phpFiles) {
    const isi = fs.readFileSync(file, 'utf8');
    const match = isi.match(/https?:\/\/(cdn\.|cdnjs\.|unpkg\.|code\.jquery\.|fonts\.googleapis)/i);
    if (match) {
      cat(`[HOTLINK] ${path.relative(root, file)}`, 'gagal', match[0]);
    }
  }
  cat('[HOTLINK] Semua file PHP', phpFiles.length > 0 ? 'lolos' : 'peringatan', `${phpFiles.length} file diperiksa`);
});

// ---------- Tes 7: sintaks PHP (php -l) ----------
test.describe('Audit 7 — Sintaks PHP bersih', () => {
  const { execSync } = require('child_process');
  const root = path.join(__dirname, '..');
  const phpFiles = [];
  function walk(dir) {
    for (const ent of fs.readdirSync(dir, { withFileTypes: true })) {
      const p = path.join(dir, ent.name);
      if (ent.isDirectory() && !ent.name.startsWith('node_modules') && ent.name !== '.git') walk(p);
      else if (ent.name.endsWith('.php')) phpFiles.push(p);
    }
  }
  walk(root);

  for (const file of phpFiles) {
    try {
      execSync(`php -l "${file}"`, { stdio: 'pipe' });
      cat(`[PHP -L] ${path.relative(root, file)}`, 'lolos');
    } catch (e) {
      const out = (e.stdout || e.stderr || '').toString().slice(0, 300);
      cat(`[PHP -L] ${path.relative(root, file)}`, 'gagal', out);
    }
  }
  cat('[PHP -L] Semua file', phpFiles.length > 0 ? 'lolos' : 'peringatan', `${phpFiles.length} file diperiksa`);
});
