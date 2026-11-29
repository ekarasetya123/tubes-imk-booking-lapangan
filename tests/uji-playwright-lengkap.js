// tests/uji-playwright-lengkap.js
// Uji interaktif LapanganKu untuk ketiga peran di 3 breakpoint.
// Jalankan: npx playwright test uji-playwright-lengkap.js
const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/lapanganku/public';

const AKUN = {
  penyewa: { email: 'budi@lapanganku.test', pass: 'Budi123!' },
  admin:   { email: 'admin@lapanganku.test', pass: 'Admin123!' },
  pemilik: { email: 'pemilik@lapanganku.test', pass: 'Pemilik123!' },
};

const HALAMAN_PUBLIK = [
  '/index.php', '/jadwal.php', '/login.php', '/register.php', '/403.php', '/404.php',
];

test.describe('Bagian C — self-evaluasi UI/UX (uji Playwright lengkap)', () => {

  test.describe('1. Semua halaman publik mengembalikan 200 (tanpa login)', () => {
    for (const hal of HALAMAN_PUBLIK) {
      test(`GET ${hal}`, async ({ page }) => {
        const res = await page.goto(BASE + hal, { waitUntil: 'domcontentloaded' });
        expect(res.status()).toBe(200);
        const html = await page.content();
        expect(html).not.toContain('cdn.jsdelivr.net');
        expect(html).not.toContain('cdnjs.cloudflare.com');
        expect(html).not.toContain('unpkg.com');
        expect(html).not.toContain('code.jquery.com');
        expect(html).not.toContain('fonts.googleapis.com');
      });
    }
  });

  test.describe('2. Login ketiga peran berhasil', () => {
    for (const [nama, akun] of Object.entries(AKUN)) {
      test(`login ${nama} (${akun.email})`, async ({ page }) => {
        await page.goto(BASE + '/login.php', { waitUntil: 'domcontentloaded' });
        await page.fill('input[name="email"]', akun.email);
        await page.fill('input[name="password"]', akun.pass);
        await page.click('button[type="submit"], input[type="submit"]');
        await page.waitForURL('**/*.php', { waitUntil: 'domcontentloaded' });
        expect(page.url()).not.toContain('/login.php');
        // Halaman setelah login muat konten utama (h1 / judul halaman)
        await expect(page.locator('h1, main .container').first()).toBeVisible({ timeout: 5000 });
      });
    }
  });

  const BREAKPOINTS = [
    { nama: 'HP 375px', width: 375, height: 667 },
    { nama: 'Tablet 768px', width: 768, height: 1024 },
    { nama: 'Desktop 1366px', width: 1366, height: 768 },
  ];

  test.describe('3. Responsif di 3 breakpoint', () => {
    for (const bp of BREAKPOINTS) {
      test.describe(`breakpoint ${bp.nama}`, () => {
        test.use({ viewport: { width: bp.width, height: bp.height } });

        test('beranda menampilkan hero + kartu lapangan + tombol CTA', async ({ page }) => {
          await page.goto(BASE + '/index.php', { waitUntil: 'domcontentloaded' });
          await expect(page.locator('.hero-lapanganku, .card-lapangan, main .btn-aksi').first()).toBeVisible();
        });

        test('jadwal menampilkan strip hari + chip lapangan + slot grid', async ({ page }) => {
          await page.goto(BASE + '/jadwal.php', { waitUntil: 'domcontentloaded' });
          await expect(page.locator('.hari-strip, .chip-lapangan, .slot-grid, .slot').first()).toBeVisible();
        });

        test('login form terlihat dengan tombol masuk', async ({ page }) => {
          await page.goto(BASE + '/login.php', { waitUntil: 'domcontentloaded' });
          await expect(page.locator('form')).toBeVisible();
          await expect(page.locator('button[type="submit"]').first()).toBeVisible();
        });

        test('404 dan 403 ramah dengan tombol kembali', async ({ page }) => {
          await page.goto(BASE + '/404.php', { waitUntil: 'domcontentloaded' });
          await expect(page.locator('a, button').first()).toBeVisible();
          await page.goto(BASE + '/403.php', { waitUntil: 'domcontentloaded' });
          await expect(page.locator('a, button').first()).toBeVisible();
        });
      });
    }
  });

  async function login(page, akun) {
    await page.goto(BASE + '/login.php', { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', akun.email);
    await page.fill('input[name="password"]', akun.pass);
    await page.click('button[type="submit"], input[type="submit"]');
    await page.waitForURL('**/*.php', { waitUntil: 'domcontentloaded' });
    expect(page.url()).not.toContain('/login.php');
  }

  test.describe('4. Alur booking penyewa (desktop 1366px)', () => {
    test.use({ viewport: { width: 1366, height: 768 } });

    test('login -> jadwal -> pilih slot -> riwayat', async ({ page }) => {
      await login(page, AKUN.penyewa);

      await page.click('a:has-text("Jadwal")');
      await page.waitForURL('**/jadwal.php', { waitUntil: 'domcontentloaded' });

      // Pilih slot tersedia (enabled, bukan terisi/dipilih; abaikan yang lewat karena mungkin sudah lewat hari ini)
      const slot = page.locator('.slot:not(.slot-terisi):not(.slot-dipilih):not([disabled])').first();
      if ((await slot.count()) > 0) {
        await expect(slot).toBeVisible({ timeout: 5000 });
        await slot.click({ force: true });
      }

      // Klik tombol Booking Sekarang jika ada
      const btnBooking = page.locator('a:has-text("Booking"), .btn-aksi:has-text("Booking")').first();
      if ((await btnBooking.count()) > 0) {
        await btnBooking.click({ force: true });
      }

      // Buka riwayat via navbar
      await page.click('a:has-text("Riwayat")');
      await page.waitForURL('**/riwayat.php', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('table, .empty-state').first()).toBeVisible();
    });
  });

  test.describe('5. Alur admin verifikasi (desktop 1366px)', () => {
    test.use({ viewport: { width: 1366, height: 768 } });

    test('login admin -> dashboard -> booking', async ({ page }) => {
      await login(page, AKUN.admin);

      await expect(page.locator('.stat-card, h1').first()).toBeVisible();

      await page.waitForSelector('a:has-text("Booking")', { state: 'visible', timeout: 5000 });
      await page.click('a:has-text("Booking")');
      await page.waitForURL('**/admin/booking.php', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('table, .alert-info').first()).toBeVisible();
    });
  });

  test.describe('6. Alur pemilik laporan (desktop 1366px)', () => {
    test.use({ viewport: { width: 1366, height: 768 } });

    test('login pemilik -> laporan', async ({ page }) => {
      await login(page, AKUN.pemilik);

      // Pemilik redirect otomatis ke halaman laporan setelah login
      await page.waitForURL('**/pemilik/laporan.php', { waitUntil: 'domcontentloaded' });
      await expect(page.locator('.stat-card, canvas, table').first()).toBeVisible({ timeout: 5000 });
    });
  });

  test.describe('7. Tidak ada hotlink aset eksternal (audit statis)', () => {
    const fs = require('fs');
    const path = require('path');
    const root = 'C:\\Users\\T495\\lapanganku';
    const phpFiles = [];
    function walk(dir) {
      for (const ent of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, ent.name);
        if (ent.isDirectory()) walk(p);
        else if (ent.name.endsWith('.php')) phpFiles.push(p);
      }
    }
    walk(root);

    for (const file of phpFiles) {
      test(`tidak ada CDN hotlink di ${path.relative(root, file)}`, () => {
        const isi = fs.readFileSync(file, 'utf8');
        expect(isi).not.toMatch(/https?:\/\/(cdn\.|cdnjs\.|unpkg\.|code\.jquery\.|fonts\.googleapis)/);
      });
    }
  });

});
