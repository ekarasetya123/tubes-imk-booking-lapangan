<?php
/**
 * public/login.php — masuk akun (semua peran). PRG: POST -> redirect -> GET.
 * Layout: flex column min-height:100vh, footer tetap di bawah.
 * Desktop: ilustrasi besar kiri + kartu form kanan (max-width 440px, input 100%).
 * HP: satu kolom, ilustrani di atas, form di bawah.
 * Tiga chip demo (Admin / Pemilik / Penyewa) mengisi form otomatis.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

start_session();

// Jika sudah login, arahkan ke dashboard sesuai peran
if (is_logged_in()) {
    $u = current_user();
    $tujuan = $u['role'] === 'admin' ? '/../admin/dashboard.php'
            : ($u['role'] === 'pemilik' ? '/../pemilik/laporan.php'
            : '/../penyewa/dashboard.php');
    redirect(BASE_URL . $tujuan);
}

$errors = [];
$email = '';
$kembali = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Sesi formulir tidak valid. Silakan muat ulang halaman lalu coba lagi.');
        redirect(BASE_URL . '/login.php');
    }
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $kembali = $_POST['kembali'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if ($password === '') {
        $errors['password'] = 'Masukkan kata sandi Anda.';
    }

    if (!$errors) {
        if (attempt_login($email, $password)) {
            set_flash('success', 'Selamat datang kembali, ' . current_user()['nama'] . '!');
            if ($kembali && str_starts_with($kembali, '/')) {
                redirect(BASE_URL . $kembali);
            }
            $u = current_user();
            $tujuan = $u['role'] === 'admin' ? '/../admin/dashboard.php'
                    : ($u['role'] === 'pemilik' ? '/../pemilik/laporan.php'
                    : '/../penyewa/dashboard.php');
            redirect(BASE_URL . $tujuan);
        }
        $errors['form'] = 'Email atau kata sandi salah. Periksa kembali data Anda.';
    }
}

$kembali = isset($_GET['kembali']) && str_starts_with($_GET['kembali'], '/') ? $_GET['kembali'] : '';
$title = 'Masuk';
$active = 'login';
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-shell">
    <div class="auth-grid">
        <!-- Kolom ilustrasi (hanya desktop) -->
        <div class="auth-ilustrasi d-none d-lg-flex flex-column justify-content-center align-items-center text-center p-4 p-lg-5">
            <img src="<?php echo BASE_URL; ?>/../assets/img/illust-auth.svg" class="auth-img img-fluid" alt="Ilustrasi masuk dan daftar akun" style="max-width: 320px; height: auto;">
            <h2 class="h4 mt-4 mb-0">Main dengan mudah, booking dalam beberapa klik.</h2>
            <p class="text-muted small mt-2">Lapangan futsal &amp; badminton siap dipesan.</p>
        </div>

        <!-- Kolom form -->
        <div class="auth-form-kolom d-flex align-items-center justify-content-center py-4 py-lg-0 px-3 px-lg-0">
            <div class="card auth-card border-0 shadow-sm w-100" style="max-width: 440px;">
                <div class="card-body p-4 p-md-5">
                    <div class="col-md-9 col-lg-8 mx-auto">
                        <h1 class="h4 section-title text-center mb-1">Masuk ke LapanganKu</h1>
                        <p class="text-muted text-center small mb-4">Gunakan akun yang sudah terdaftar.</p>

                        <?php if (!empty($errors['form'])): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                            <div><?php echo e($errors['form']); ?></div>
                        </div>
                        <?php endif; ?>

                        <form method="post" action="login.php" novalidate>
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="kembali" value="<?php echo e($kembali); ?>">
                            <div class="mb-3">
                                <label for="email" class="form-label required">Email</label>
                                <input type="email" id="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                                       value="<?php echo e($email); ?>" autocomplete="email" required aria-describedby="email-error">
                                <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback" id="email-error"><?php echo e($errors['email']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3 position-relative">
                                <label for="password" class="form-label required">Kata sandi</label>
                                <div class="input-group">
                                    <input type="password" id="password" name="password"
                                           class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>"
                                           autocomplete="current-password" required aria-describedby="password-error toggle-password">
                                    <button class="btn btn-outline-secondary" type="button" id="toggle-password" aria-label="Tampilkan kata sandi">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback" id="password-error"><?php echo e($errors['password']); ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Tiga chip demo untuk mengisi form otomatis -->
                            <div class="mb-3">
                                <span class="chip-demo-label d-block text-muted small mb-2"><i class="bi bi-info-circle me-1"></i>Cepat masuk:</span>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-akun flex-fill"
                                            data-email="admin@lapanganku.test" data-password="Admin123!" data-role="Admin"
                                            onclick="isiAkunDemo(this)">
                                        <i class="bi bi-person-badge me-1"></i>Admin
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-akun flex-fill"
                                            data-email="pemilik@lapanganku.test" data-password="Pemilik123!" data-role="Pemilik"
                                            onclick="isiAkunDemo(this)">
                                        <i class="bi bi-building me-1"></i>Pemilik
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-akun flex-fill"
                                            data-email="penyewa@lapanganku.test" data-password="Budi123!" data-role="Penyewa"
                                            onclick="isiAkunDemo(this)">
                                        <i class="bi bi-person me-1"></i>Penyewa
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-aksi w-100 mt-2" id="btn-login">
                                <span class="btn-teks">Masuk</span>
                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                            </button>
                        </form>

                        <p class="text-center mt-4 mb-0 small">Belum punya akun?
                            <a href="<?php echo BASE_URL; ?>/register.php">Daftar di sini</a>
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
/* Isi form login dengan akun demo saat chip demo diklik */
function isiAkunDemo(btn) {
    var email = btn.getAttribute('data-email');
    var pw = btn.getAttribute('data-password');
    var inputEmail = document.getElementById('email');
    var inputPw = document.getElementById('password');
    if (inputEmail) {
        inputEmail.value = email;
        inputEmail.dispatchEvent(new Event('input', { bubbles: true }));
    }
    if (inputPw) {
        inputPw.value = pw;
        inputPw.focus();
    }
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
  border-color: var(--warna-primer) !important;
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
