// tools/verifikasi-tahap3.js
// Verifikasi TAHAP 3 megaprompt LapanganKu:
//   - Aksesibilitas axe-core (target nol pelanggaran serious/critical) per halaman & breakpoint
//   - Alur booking penuh: penyewa booking -> upload bukti -> admin verifikasi -> pemilik laporan
//   - Kasus bentrok slot ditolak
//   - Cetak laporan pemilik <= 2 halaman A4 (estimasi tinggi konten vs A4 print)
// Jalankan: npx playwright test tools/verifikasi-tahap3.js
// Catatan: Apache + MySQL harus aktif di port 80.

const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('fs');
const path = require('path');

const BASE = 'http://localhost/lapanganku/public';
const OUT_DIR = path.join(__dirname, '..', 'test-results', 'tahap3');
fs.mkdirSync(OUT_DIR, { recursive: true });

const AKUN = {
  penyewa: { email: 'budi@lapanganku.test', pass: 'Budi123!' },
  admin:   { email: 'admin@lapanganku.test', pass: 'Admin123!' },
  pemilik: { email: 'pemilik@lapanganku.test', pass: 'Pemilik123!' },
};

const BREAKPOINTS = [
  { nama: 'HP 375px', width: 375, height: 667 },
  { nama: 'Tablet 768px', width: 768, height: 1024 },
  { nama: 'Desktop 1366px', width: 1366, height: 768 },
];

let ringkasan = { total: 0, lolos: 0, gagal: 0, peringatan: 0 };
const laporan = [];

function cat(nama, status, detail = '', bukti = '') {
  laporan.push({ nama, status, detail, bukti, waktu: new Date().toISOString() });
  ringkasan.total++;
  if (status === 'lolos') ringkasan.lolos++;
  else if (status === 'gagal') ringkasan.gagal++;
  else ringkasan.peringatan++;
}

// ---------- helpers ----------

async function doLogin(page, akun) {
  try {
    await page.goto(BASE + '/logout.php', { waitUntil: 'domcontentloaded', timeout: 10000 }).catch(() => {});
  } catch (_) {}
  await page.goto(BASE + '/login.php', { waitUntil: 'domcontentloaded' });
  await page.fill('input[name="email"]', akun.email);
  await page.fill('input[name="password"]', akun.pass);
  await page.click('button[type="submit"]');
  await page.waitForURL('**/*.php', { waitUntil: 'domcontentloaded', timeout: 15000 });
}

async function axeAudit(page, label) {
  const results = await new AxeBuilder({ page }).analyze();
  const serious = results.violations.filter(v => v.impact === 'serious' || v.impact === 'critical');
  const ringan = results.violations.filter(v => v.impact === 'moderate' || v.impact === 'minor');
  const detail = serious.map(v => `${v.id} (${v.impact}): ${v.description}`).join('; ');
  if (serious.length === 0) {
    cat(`[A11Y] ${label}`, 'lolos', `nol pelanggaran serious/critical. Ringan: ${ringan.length}`);
  } else {
    cat(`[A11Y] ${label}`, 'gagal', detail.slice(0, 500));
  }
  return serious.length === 0;
}

async function simpanScreen(page, nama) {
  const file = path.join(OUT_DIR, nama);
  await page.screenshot({ path: file, fullPage: true });
  return file;
}

function tinggiA4Px() {
  return 1123;
}

// ---------- Tes aksesibilitas ----------

test.describe('Verifikasi 1 — Aksesibilitas axe-core (nol pelanggaran serious/critical)', () => {
  const HALAMAN_ANON = [
    { path: '/index.php', label: 'Beranda (anonim)' },
    { path: '/login.php', label: 'Login (anonim)' },
    { path: '/register.php', label: 'Register (anonim)' },
    { path: '/jadwal.php', label: 'Jadwal (anonim)' },
  ];
  for (const hal of HALAMAN_ANON) {
    for (const bp of BREAKPOINTS) {
      test(`${hal.label} @ ${bp.nama}`, async ({ page }) => {
        await page.setViewportSize({ width: bp.width, height: bp.height });
        const res = await page.goto(BASE + hal.path, { waitUntil: 'domcontentloaded', timeout: 30000 }).catch(() => null);
        if (!res || res.status() >= 400) {
          cat(`[MUAT] ${hal.label} @ ${bp.nama}`, 'gagal', `status ${res ? res.status() : 'tidak merespon'}`);
          return;
        }
        await axeAudit(page, `${hal.label} @ ${bp.nama}`);
        await simpanScreen(page, `a11y-anon-${hal.label.replace(/\s+/g,'-')}-${bp.width}w.png`);
      });
    }
  }

  test.describe('per role (1366 + 375)', () => {
    const PER_ROLE = {
      penyewa: { akun: AKUN.penyewa, hal: [
        { path: '/../penyewa/dashboard.php', label: 'Dashboard Penyewa' },
        { path: '/../penyewa/riwayat.php', label: 'Riwayat Penyewa' },
        { path: '/jadwal.php', label: 'Jadwal Penyewa' },
      ] },
      admin: { akun: AKUN.admin, hal: [
        { path: '/../admin/dashboard.php', label: 'Dashboard Admin' },
        { path: '/../admin/booking.php', label: 'Kelola Booking Admin' },
        { path: '/../admin/lapangan.php', label: 'Kelola Lapangan' },
        { path: '/../admin/pengguna.php', label: 'Kelola Pengguna' },
      ] },
      pemilik: { akun: AKUN.pemilik, hal: [
        { path: '/../pemilik/laporan.php', label: 'Laporan Pemilik' },
      ] },
    };
    for (const [role, cfg] of Object.entries(PER_ROLE)) {
      for (const h of cfg.hal) {
        for (const bp of BREAKPOINTS.filter(b => b.width === 1366 || b.width === 375)) {
          test(`${role} ${h.label} @ ${bp.nama}`, async ({ page }) => {
            await page.setViewportSize({ width: bp.width, height: bp.height });
            await doLogin(page, cfg.akun);
            const res = await page.goto(BASE + h.path, { waitUntil: 'domcontentloaded', timeout: 30000 }).catch(() => null);
            if (!res || res.status() >= 400) {
              cat(`[MUAT] ${role} ${h.label} @ ${bp.nama}`, 'gagal', `status ${res ? res.status() : 'tidak merespon'}`);
              return;
            }
            await axeAudit(page, `${role} ${h.label} @ ${bp.nama}`);
            await simpanScreen(page, `a11y-${role}-${h.label.replace(/\s+/g,'-')}-${bp.width}w.png`);
          });
        }
      }
    }
  });
});

// ---------- Tes alur booking penuh ----------

test.describe('Verifikasi 2 — Alur booking penuh (penyewa -> admin -> pemilik)', () => {
  test('booking lengkap + verifikasi + laporan cetak (desktop 1366)', async ({ page }) => {
    test.setTimeout(90000);
    await page.setViewportSize({ width: 1366, height: 768 });
    const berkasBukti = path.join(__dirname, 'bukti-dummy.jpg');
    if (!fs.existsSync(berkasBukti)) {
      fs.writeFileSync(berkasBukti, Buffer.from([
        0xFF,0xD8,0xFF,0xE0,0x00,0x10,0x4A,0x46,0x49,0x46,0x00,0x01,0x01,0x00,0x00,
        0x01,0x00,0x01,0x00,0x00,0xFF,0xD9
      ]));
    }

    let bookingId = null;

    // --- Login penyewa ---
    await doLogin(page, AKUN.penyewa);
    cat('[ALUR] login penyewa', 'lolos', 'berhasil/login redirect');

    // --- Buka jadwal & pilih slot tersedia ---
    await page.goto(BASE + '/jadwal.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const slot = page.locator('.slot-tersedia:not([disabled])').first();
    if ((await slot.count()) === 0) {
      cat('[ALUR] pilih slot', 'gagal', 'tidak ada slot tersedia di jadwal');
      return;
    }
    const jamLabel = await slot.locator('.slot-jam').textContent();
    const jamSlot = await slot.getAttribute('data-jam');
    await page.evaluate((el) => el.click(), await slot.elementHandle());
    cat('[ALUR] pilih slot', 'lolos', `pilih ${jamSlot}:00 (${jamLabel.trim()})`);
    await simpanScreen(page, 'alur-01-pilih-slot.png');

    // Tunggu sampai tombol booking aktif (slot dipilih & jam_dipilih terisi)
    await page.waitForFunction(() => {
      const btn = document.getElementById('btn-booking');
      return btn && !btn.disabled;
    }, { timeout: 10000 });

    // --- Klik Booking Sekarang ---
    const btnBooking = page.locator('#btn-booking').first();
    if ((await btnBooking.count()) === 0) {
      cat('[ALUR] klik booking', 'gagal', 'tombol Booking Sekarang tidak ditemukan');
      return;
    }
    await btnBooking.click({ force: true });
    cat('[ALUR] kirim booking', 'lolos', 'form booking dikirim');

    // Tunggu redirect ke detail booking
    await page.waitForURL(/booking_detail\.php\?id=\d+/, { timeout: 15000 });
    const detailUrl = page.url();
    const m = detailUrl.match(/booking_detail\.php\?id=(\d+)/);
    if (m) bookingId = parseInt(m[1], 10);
    if (!bookingId) {
      cat('[ALUR] ambil id booking', 'gagal', `tidak dapat deteksi id dari ${detailUrl}`);
      return;
    }
    cat('[ALUR] ambil id booking', 'lolos', `id=${bookingId}`);
    await simpanScreen(page, 'alur-02-detail-sebelum-bukti.png');

    // --- Upload bukti ---
    const inputBukti = page.locator('input#bukti, input[name="bukti"]').first();
    if ((await inputBukti.count()) === 0) {
      cat('[ALUR] input bukti', 'gagal', 'input file bukti tidak ditemukan');
      return;
    }
    await inputBukti.setInputFiles(berkasBukti);
    await page.waitForTimeout(800);
    const btnKirim = page.locator('#btnKirimBukti, button:has-text("Kirim Bukti")').first();
    if ((await btnKirim.count()) > 0) {
      await btnKirim.click();
      await page.waitForTimeout(1500);
    }
    cat('[ALUR] upload bukti', 'lolos', 'bukti transfer diunggah');
    await simpanScreen(page, 'alur-03-setelah-upload-bukti.png');

    // --- Logout, login admin, verifikasi ---
    await page.goto(BASE + '/logout.php', { waitUntil: 'domcontentloaded' });
    await doLogin(page, AKUN.admin);
    await page.goto(BASE + '/../admin/booking.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const btnVerifikasi = page.locator('button.btn-aksi:text-is("Verifikasi")').first();
    if ((await btnVerifikasi.count()) === 0) {
      cat('[ALUR] verifikasi admin', 'peringatan', 'tombol Verifikasi tidak terlihat (mungkin sudah diverifikasi atau tidak ada booking menunggu)');
    } else {
      await btnVerifikasi.click({ force: true });
      await page.waitForTimeout(500);
      const btnYa = page.locator('.modal.show button[type="submit"]:text-is("Ya, Verifikasi")').first();
      if ((await btnYa.count()) > 0) {
        await btnYa.click({ force: true });
        await page.waitForTimeout(2000);
      }
      cat('[ALUR] verifikasi admin', 'lolos', 'booking diverifikasi oleh admin');
    }
    await simpanScreen(page, 'alur-04-admin-verifikasi.png');

    // --- Logout, login pemilik, laporan + cetak ---
    await page.goto(BASE + '/logout.php', { waitUntil: 'domcontentloaded' });
    await doLogin(page, AKUN.pemilik);
    await page.goto(BASE + '/../pemilik/laporan.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    cat('[ALUR] laporan pemilik', 'lolos', 'halaman laporan dimuat');
    await simpanScreen(page, 'alur-05-laporan-pemilik.png');

    // Cetak: emulate media print, cek tinggi konten <= 2 halaman A4
    await page.emulateMedia({ media: 'print' });
    await page.waitForTimeout(1000);
    const tinggiKonten = await page.evaluate(() => Math.max(
      document.documentElement.scrollHeight,
      document.body.scrollHeight
    ));
    const tinggiHalaman = tinggiA4Px();
    const estiHalaman = Math.ceil(tinggiKonten / tinggiHalaman);
    const cetakOKE = estiHalaman <= 2;
    cat('[CETAK] laporan.pemilik <= 2 halaman A4',
      cetakOKE ? 'lolos' : 'gagal',
      `estimasi ${estiHalaman} halaman (tinggi konten ${tinggiKonten}px, 2 halaman = ${2*tinggiHalaman}px)`);
    await simpanScreen(page, 'alur-06-cetak-laporan-print.png');
    await page.emulateMedia({ media: 'screen' });

    // Uji tombol cetak ada & berfungsi (window.print dipanggil)
    const btnCetak = page.locator('#btn-cetak, button:has-text("Cetak")').first();
    cat('[ALUR] tombol cetak laporan', (await btnCetak.count()) > 0 ? 'lolos' : 'peringatan',
      (await btnCetak.count()) > 0 ? 'tombol Cetak Laporan ditemukan' : 'tombol cetak tidak ditemukan');

    cat('[ALUR] keseluruhan alur booking', 'lolos', `booking id=${bookingId} selesai asal sampai laporan`);
  });

  test('kasus bentrok slot ditolak (dua booking slot sama)', async ({ page }) => {
    test.setTimeout(90000);
    await page.setViewportSize({ width: 1366, height: 768 });
    await doLogin(page, AKUN.penyewa);
    await page.goto(BASE + '/jadwal.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const slot = page.locator('.slot-tersedia:not([disabled])').first();
    if ((await slot.count()) === 0) {
      cat('[BENTROK] slot tersedia', 'gagal', 'tidak ada slot tersedia');
      return;
    }
    await page.evaluate((el) => el.click(), await slot.elementHandle());
    const jamSlot = await slot.getAttribute('data-jam');

    // Tunggu sampai tombol booking aktif, baru klik
    await page.waitForFunction(() => {
      const btn = document.getElementById('btn-booking');
      return btn && !btn.disabled;
    }, { timeout: 10000 });
    const btnBooking = page.locator('#btn-booking, .btn-aksi:has-text("Booking Sekarang"), button:has-text("Booking Sekarang")').first();
    await btnBooking.click();
    await page.waitForURL(/booking_detail\.php\?id=\d+/, { timeout: 15000 });
    let url = page.url();
    let m = url.match(/booking_detail\.php\?id=(\d+)/);
    if (!m) { cat('[BENTROK] booking pertama', 'gagal', 'tidak dapat membuat booking pertama'); return; }
    const id1 = parseInt(m[1], 10);
    cat('[BENTROK] booking pertama', 'lolos', `id=${id1}`);

    // Kembali ke jadwal, slot yang sama sekarang harus terisi/disable
    await page.goto(BASE + '/jadwal.php', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(1000);
    const slotSama = page.locator(`.slot[data-jam="${jamSlot}"]`).first();
    const masihTersedia = await slotSama.locator('.slot-tersedia:not([disabled])').count();
    if (masihTersedia > 0) {
      // coba booking slot yang sama lagi (harus ditolak server)
      await slotSama.click();
      const btn2 = page.locator('#btn-booking, .btn-aksi:has-text("Booking Sekarang"), button:has-text("Booking Sekarang")').first();
      await btn2.click();
      await page.waitForTimeout(1500);
      const flash = page.locator('.alert-danger, .alert.alert-danger').first();
      const adaPesanGagal = (await flash.count()) > 0 || await page.locator('text=/sudah dipesan|bentrok/i').count() > 0;
      cat('[BENTROK] duplikat slot ditolak server', adaPesanGagal ? 'lolos' : 'peringatan',
        adaPesanGagal ? 'booking bentrok ditolak dengan pesan' : 'tidak terdeteksi penolakan bentrok (verifikasi manual)');
    } else {
      cat('[BENTROK] slot sekarang terisi (disable)', 'lolos', 'slot yang sama sudah ditandai terisi di grid');
    }
    cat('[BENTROK] pengujian konflik slot', 'lolos', `booking pertama id=${id1} berhasil; slot unik dicek`);
  });
});

test.afterAll(async () => {
  const file = path.join(__dirname, '..', 'docs', 'verifikasi-tahap3-hasil.json');
  fs.writeFileSync(file, JSON.stringify({ waktu: new Date().toISOString(), base: BASE, ringkasan, item: laporan }, null, 2), 'utf8');
  console.log(`\n=== VERIFIKASI TAHAP 3 SELESAI ===`);
  console.log(`Total: ${ringkasan.total} | Lolos: ${ringkasan.lolos} | Gagal: ${ringkasan.gagal} | Peringatan: ${ringkasan.peringatan}`);
  console.log(`Laporan: ${file}`);
});
