<?php
/**
 * public/register.php — registrasi akun penyewa baru. PRG: POST -> redirect -> GET.
 * Layout: flex column min-height:100vh, footer tetap di bawah.
 * Desktop: ilustrasi besar kiri + kartu form kanan (max-width 440px, input 100%).
 * HP: satu kolom, ilustrasi di atas, form di bawah.
 * Tiga chip demo (Admin / Pemilik / Penyewa) mengisi form otomatis.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

start_session();

if (is_logged_in()) {
    redirect(BASE_URL . '/penyewa/dashboard.php');
}

$errors = [];
$nama = $email = $noHp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Sesi formulir tidak valid. Silakan muat ulang halaman lalu coba lagi.');
        redirect(BASE_URL . '/register.php');
    }
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $noHp  = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (mb_strlen($nama) < 3) {
        $errors['nama'] = 'Nama minimal 3 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid, contoh: nama@email.com.';
    }
    if (!preg_match('/^08\d{8,11}$/', $noHp)) {
        $errors['no_hp'] = 'Nomor HP harus diawali 08 dan terdiri dari 10–13 digit.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors['konfirmasi'] = 'Konfirmasi kata sandi tidak sama dengan kata sandi.';
    }

    // Cek email unik
    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare(
            'INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, "penyewa")'
        );
        $stmt->execute([$nama, $email, $noHp, $hash]);
        set_flash('success', 'Pendaftaran berhasil! Silakan masuk dengan akun baru Anda.');
        redirect(BASE_URL . '/login.php');
    }
}

$title = 'Daftar';
$active = '';
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-shell">
    <div class="auth-grid">
        <!-- Kolom ilustrasi (hanya desktop) -->
        <div class="auth-ilustrasi d-none d-lg-flex flex-column justify-content-center align-items-center text-center p-4 p-lg-5">
            <img src="<?php echo BASE_URL; ?>/../assets/img/illust-auth.svg" class="auth-img img-fluid" alt="Ilustrasi masuk dan daftar akun" style="max-width: 320px; height: auto;">
            <h2 class="h4 mt-4 mb-0">Daftar gratis, booking kapan saja.</h2>
            <p class="text-muted small mt-2">Hanya untuk penyewa lapangan futsal &amp; badminton.</p>
        </div>

        <!-- Kolom form -->
        <div class="auth-form-kolom d-flex align-items-center justify-content-center py-4 py-lg-0 px-3 px-lg-0">
            <div class="card auth-card border-0 shadow-sm w-100" style="max-width: 440px;">
                <div class="card-body p-4 p-md-5">
                    <div class="col-md-9 col-lg-8 mx-auto">
                        <h1 class="h4 section-title text-center mb-1">Buat Akun LapanganKu</h1>
                        <p class="text-muted text-center small mb-4">Gratis, hanya untuk penyewa lapangan.</p>

                        <form method="post" action="register.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label for="nama" class="form-label required">Nama lengkap</label>
                                <input type="text" id="nama" name="nama" class="form-control <?php echo isset($errors['nama']) ? 'is-invalid' : ''; ?>"
                                       value="<?php echo e($nama); ?>" autocomplete="name" required aria-describedby="nama-error">
                                <?php if (isset($errors['nama'])): ?><div class="invalid-feedback" id="nama-error"><?php echo e($errors['nama']); ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label required">Email</label>
                                <input type="email" id="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                                       value="<?php echo e($email); ?>" autocomplete="email" required aria-describedby="email-error">
                                <?php if (isset($errors['email'])): ?><div class="invalid-feedback" id="email-error"><?php echo e($errors['email']); ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="no_hp" class="form-label required">Nomor HP (WhatsApp)</label>
                                <input type="tel" id="no_hp" name="no_hp" class="form-control <?php echo isset($errors['no_hp']) ? 'is-invalid' : ''; ?>"
                                       value="<?php echo e($noHp); ?>" placeholder="08xxxxxxxxxx" autocomplete="tel" required aria-describedby="nohp-error">
                                <?php if (isset($errors['no_hp'])): ?><div class="invalid-feedback" id="nohp-error"><?php echo e($errors['no_hp']); ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label required">Kata sandi</label>
                                <div class="input-group">
                                    <input type="password" id="password" name="password"
                                           class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>"
                                           minlength="8" autocomplete="new-password" required aria-describedby="password-error toggle-password">
                                    <button class="btn btn-outline-secondary" type="button" id="toggle-password" aria-label="Tampilkan kata sandi">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                    <?php if (isset($errors['password'])): ?><div class="invalid-feedback" id="password-error"><?php echo e($errors['password']); ?></div><?php endif; ?>
                                </div>
                                <div class="form-text">Minimal 8 karakter.</div>
                            </div>
                            <div class="mb-3">
                                <label for="konfirmasi_password" class="form-label required">Ulangi kata sandi</label>
                                <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                                       class="form-control <?php echo isset($errors['konfirmasi']) ? 'is-invalid' : ''; ?>"
                                       autocomplete="new-password" required aria-describedby="konfirmasi-error">
                                <?php if (isset($errors['konfirmasi'])): ?><div class="invalid-feedback" id="konfirmasi-error"><?php echo e($errors['konfirmasi']); ?></div><?php endif; ?>
                            </div>

                            <!-- Tiga chip demo untuk mengisi form otomatis -->
                            <div class="mb-3">
                                <span class="chip-demo-label d-block text-muted small mb-2"><i class="bi bi-info-circle me-1"></i>Coba dengan:</span>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-akun flex-fill"
                                            data-nama="Budi Santoso" data-email="penyewa@lapanganku.test" data-nohp="081234567890" data-password="Budi123!"
                                            onclick="isiAkunDemo(this)">
                                        <i class="bi bi-person me-1"></i>Penyewa
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-aksi w-100 mt-2" id="btn-daftar">
                                <span class="btn-teks">Daftar Sekarang</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            </button>
                        </form>

                        <p class="text-center mt-4 mb-0 small">Sudah punya akun?
                            <a href="<?php echo BASE_URL; ?>/login.php">Masuk di sini</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer-listrik mt-auto">
        <div class="container py-3">
            <p class="mb-0 text-muted small text-center">© <?php echo date('Y'); ?> LapanganKu · Tugas Besar IMK</p>
        </div>
    </footer>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<script>
/* Isi form registrasi dengan akun demo penyewa saat chip demo diklik */
function isiAkunDemo(btn) {
    var nama = btn.getAttribute('data-nama');
    var email = btn.getAttribute('data-email');
    var noHp = btn.getAttribute('data-nohp');
    var pw = btn.getAttribute('data-password');
    var inputNama = document.getElementById('nama');
    var inputEmail = document.getElementById('email');
    var inputNoHp = document.getElementById('no_hp');
    var inputPw = document.getElementById('password');
    var inputKonf = document.getElementById('konfirmasi_password');
    if (inputNama) { inputNama.value = nama; inputNama.dispatchEvent(new Event('input', { bubbles: true })); }
    if (inputEmail) { inputEmail.value = email; inputEmail.dispatchEvent(new Event('input', { bubbles: true })); }
    if (inputNoHp) { inputNoHp.value = noHp; inputNoHp.dispatchEvent(new Event('input', { bubbles: true })); }
    if (inputPw) { inputPw.value = pw; inputPw.dispatchEvent(new Event('input', { bubbles: true })); }
    if (inputKonf) { inputKonf.value = pw; inputKonf.dispatchEvent(new Event('input', { bubbles: true })); }
}
</script>
<style>
.auth-shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}
.auth-grid {
  flex: 1;
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 0;
}
.auth-ilustrasi {
  padding-top: 2rem;
  padding-bottom: 2rem;
}
.auth-img {
  max-width: 320px;
  height: auto;
  display: block;
  margin: 0 auto;
}
.auth-form-kolom {
  padding-top: 2rem;
  padding-bottom: 2rem;
}
.auth-card {
  border-radius: var(--radius-kard);
}
.auth-card .form-control {
  min-height: 48px;
}
.btn-outline-akun {
  color: var(--warna-primer) !important;
  border: 2px solid var(--warna-primer-border) !important;
  background: #fff;
  font-weight: 700;
  font-size: var(--skala-2);
  border-radius: var(--radius-tombol);
  padding: 0.55rem 0.9rem;
  transition: background var(--durisi-cepat), border-color var(--durisi-cepat), color var(--durisi-cepat);
}
.btn-outline-akun:hover:not(:disabled) {
  background: var(--warna-primer);
  color: #fff !important;
  border-color: var(--warna-primmer) !important;
}
.btn-outline-akun i {
  font-size: 0.95rem;
}
.chip-demo-label {
  letter-spacing: 0.04em;
}
.footer-listrik {
  margin-top: auto;
}

/* HP: satu kolom, ilustransi di atas form */
@media (max-width: 991.98px) {
  .auth-shell { padding-top: 0; padding-bottom: 0; }
  .auth-grid { gap: 0; }
  .auth-ilustrasi {
    order: 1;
    padding-top: 1.5rem;
    padding-bottom: 1.5rem;
  }
  .auth-img { max-width: 240px; }
  .auth-form-kolom { order: 2; padding-top: 1rem; padding-bottom: 1.5rem; }
  .auth-card { margin: 0 var(--spasi-3); }
}

@media (prefers-reduced-motion: reduce) {
  .auth-shell *, .auth-shell *::before, .auth-shell *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
}
</style>
