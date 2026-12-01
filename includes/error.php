<?php
/**
 * includes/error.php — penanganan error global agar pengguna
 * tidak pernah melihat pesan PHP mentah (Fatal error, Warning, Notice, dsb.).
 * Semua detail ditulis ke logs/error.log; pengguna melihat halaman ramah.
 */

if (!defined('APP_DEBUG')) {
    return;
}

/* --- Halaman ramah (inline, tidak bergantung header/footer karena
       errors bisa terjadi sebelum template siap) ------------------- */

function halaman_error(string $judul, string $pesan, int $kode = 500, bool $tampilkanDetail = false): void
{
    if (headers_sent()) {
        echo "\n";
    } else {
        http_response_code($kode);
    }
    $detail = '';
    if ($tampilkanDetail && isset($_SERVER['argv'])) {
        $detail = '<pre style="background:#fdecea;border:1px solid #c0392b;color:#9b2c20;padding:1rem;overflow:auto">' . e_html($pesan) . '</pre>';
    }
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e_html($judul); ?> — LapanganKu</title>
<style>
  body{font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#fbf8f2;color:#2b3a33;margin:0;display:grid;place-items:center;min-height:100vh;padding:1rem}
  .kard{background:#fff;border:1px solid #b7d8cc;border-radius:14px;padding:2rem 2.5rem;max-width:460px;width:100%;box-shadow:0 14px 30px rgba(14,124,91,0.08)}
  .ikon{font-size:2.5rem;margin-bottom:1rem;display:block}
  h1{margin:0 0 0.5rem;font-size:1.5rem;font-weight:800}
  p{margin:0 0 1.5rem;color:#5c6b62;font-size:1rem;line-height:1.6}
  .btn{display:inline-flex;align-items:center;gap:.5rem;background:#0e7c5b;color:#fff;border:none;border-radius:8px;padding:.65rem 1.25rem;font-weight:700;text-decoration:none;font-size:1rem}
  .btn:hover{background:#0a6a4b}
  .kode{font-size:.875rem;color:#c0392b;background:#fdecea;padding:.25rem .6rem;border-radius:6px;display:inline-block;margin-bottom:1rem}
</style>
</head>
<body>
<div class="kard">
  <span class="ikon" aria-hidden="true">&#128531;</span>
  <span class="kode">Kode <?php echo (int)$kode; ?></span>
  <h1><?php echo e_html($judul); ?></h1>
  <p><?php echo e_html($pesan); ?></p>
  <?php echo $detail; ?>
  <a href="/lapanganku/public/index.php" class="btn"><i class="bi bi-house" aria-hidden="true" style="font-size:1.1rem"></i>Kembali ke Beranda</a>
</div>
<?php
    if (headers_sent()) {
        // output sudah ada, hentikan eksekusi setelah halaman ditulis
    } else {
        // tidak ada output setelah ini
    }
    /* exit dipanggil oleh pemanggil setelah render agar tidak lanjut */
}

function e_html(string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* Tulis detail ke log. */
function catat_error(string $jenis, string $pesan, string $file, int $baris): void
{
    $dirLog = __DIR__ . '/../logs';
    if (!is_dir($dirLog)) {
        @mkdir($dirLog, 0775, true);
    }
    $entri = date('Y-m-d H:i:s') . " [$jenis] $pesan in $file:$baris" . PHP_EOL;
    @file_put_contents($dirLog . '/error.log', $entri, FILE_APPEND | LOCK_EX);
}

/* Handler untuk exception yang tidak tertangani. */
function handler_exception(\Throwable $t): void
{
    catat_error('EXCEPTION', $t->getMessage(), $t->getFile(), $t->getLine());
    if (APP_DEBUG) {
        throw $t;
    }
    halaman_error(
        'Terjadi Kesalahan',
        'Sistem sedang mengalami gangguan. Silakan coba lagi atau kembali ke beranda.',
        500
    );
    exit;
}

/* Handler untuk error PHP (Warning, Notice, Deprecated, dsb.) */
function handler_error(int $kode, string $pesan, string $file, int $baris): bool
{
    if ($kode & error_reporting()) {
        catat_error('ERROR #' . $kode, $pesan, $file, $baris);
        if (APP_DEBUG) {
            return false; // biarkan PHP menampilkan bawaan saat debug
        }
        halaman_error(
            'Terjadi Kesalahan',
            'Sistem sedang mengalami gangguan. Silakan coba lagi atau kembali ke beranda.',
            500
        );
        exit;
    }
    return true;
}

/* Tangkap fatal error (parse, compile, core) melalui shutdown. */
function handler_shutdown(): void
{
    $e = error_get_last();
    if ($e !== null && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_CORE_WARNING, E_COMPILE_ERROR, E_COMPILE_WARNING], true)) {
        catat_error('FATAL #' . $e['type'], $e['message'], $e['file'], $e['line']);
        if (!APP_DEBUG) {
            // Jika output sudah dimulai, coba tulis pesan ringkas; jika belum, render halaman penuh.
            if (headers_sent()) {
                echo "\n<div style='font-family:sans-serif;padding:2rem;background:#fdecea;color:#9b2c20'>
                <strong>Terjadi kesalahan sistem.</strong> Silakan coba lagi atau kembali ke
                <a href='/lapanganku/public/index.php' style='color:#0a6a4b'>beranda</a>.
                Detail telah dicatat ke log.</div>";
            } else {
                http_response_code(500);
                halaman_error(
                    'Terjadi Kesalahan',
                    'Sistem sedang mengalami gangguan. Silakan coba lagi atau kembali ke beranda.',
                    500
                );
                exit;
            }
        }
    }
}

if (!APP_DEBUG) {
    set_exception_handler('handler_exception');
    set_error_handler('handler_error');
    register_shutdown_function('handler_shutdown');
}
