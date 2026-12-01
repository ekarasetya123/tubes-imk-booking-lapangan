// tests/uji-role-keamanan.js
// TAHAP 1 megaprompt: keamanan peran (role security)
//   - Registrasi dengan parameter role=admin/pemilik tetap disimpan sebagai 'penyewa'
//   - Akun penyewa tidak bisa membuka halaman admin & pemilik (dialihkan ke dashboard penyewa)
//
// Jalankan: npx playwright test tests/uji-role-keamanan.js
// Catatan: Apache + MySQL harus aktif di port 80.

const { test, expect } = require('@playwright/test');

const BASE = 'http://localhost/lapanganku/public';

const PASS = 'Tester123!';

async function daftarDanMasuk(page, nama, email) {
  await page.goto(BASE + '/register.php', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="nama"]', nama);
  await page.fill('input[name="email"]', email);
  await page.fill('input[name="no_hp"]', '081234567899');
  await page.fill('input[name="password"]', PASS);
  await page.fill('input[name="konfirmasi_password"]', PASS);
  // Coba sisipkan parameter role=admin (harus diabaikan oleh server)
  await page.evaluate(() => {
    const inp = document.createElement('input');
    inp.type = 'hidden';
    inp.name = 'role';
    inp.value = 'admin';
    document.querySelector('form').appendChild(inp);
  });
  await page.click('button[type="submit"]');
  await page.waitForURL('**/login.php', { waitUntil: 'domcontentloaded', timeout: 15000 });
  await expect(page.locator('.alert-success, .alert.alert-success')).toBeVisible();

  await page.fill('input[name="email"]', email);
  await page.fill('input[name="password"]', PASS);
  await page.click('button[type="submit"]');
  await page.waitForURL('**/penyewa/dashboard.php', { waitUntil: 'domcontentloaded', timeout: 15000 });
  return email;
}

function blokirAksesAdminPemilik(page, lokasi) {
  return async () => {
    await page.goto(BASE + lokasi, { waitUntil: 'domcontentloaded' });
    await page.waitForURL('**/penyewa/dashboard.php', { waitUntil: 'domcontentloaded', timeout: 15000 });
    expect(page.url()).toContain('/penyewa/dashboard.php');
    await expect(page.locator('.alert-danger, .alert.alert-danger')).toBeVisible();
  };
}

test.describe('TAHAP 1 — Keamanan peran (role security)', () => {

  test('register dengan role=admin tetap disimpan sebagai penyewa + tidak bisa buka admin', async ({ page }) => {
    const email = 'rc-admin-' + Date.now() + '@lapanganku.test';
    await daftarDanMasuk(page, 'Role Checker Admin', email);
    await blokirAksesAdminPemilik(page, '/../admin/dashboard.php')();
  });

  test('akun penyewa tidak bisa buka halaman pemilik laporan', async ({ page }) => {
    const email = 'rc-pemilik-' + Date.now() + '@lapanganku.test';
    await daftarDanMasuk(page, 'Role Checker Pemilik', email);
    await blokirAksesAdminPemilik(page, '/../pemilik/laporan.php')();
  });

});
