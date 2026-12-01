<?php
/**
 * public/jadwal.php — pilih tanggal & lapangan, lihat grid slot per jam.
 * Slot: hijau = tersedia, abu/merah = terisi, biru = dipilih.
 * Poles UI/UX: strip hari horizontal, chip lapangan, legenda slot,
 * panel total harga sticky (desktop) / bottom sheet (HP).
 *
 * Jika semua slot tanggal yang diminta sudah lewat/terisi, otomatis
 * menampilkan hari berikutnya yang masih punya slot kosong, dengan
 * keterangan jelas di halaman.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

start_session();
auto_batalkan_lewat_batas_bayar();

// Daftar 14 hari ke depan untuk strip hari
$hariStrip = [];
for ($i = 0; $i < 14; $i++) {
    $t = date('Y-m-d', strtotime("+$i days"));
    $hariStrip[] = [
        'tanggal' => $t,
        'nama'    => date('l', strtotime($t)),
        'angka'   => (int)date('d', strtotime($t)),
        'bulan'   => date('M', strtotime($t)),
        'ini'     => $t === date('Y-m-d'),
    ];
}

// Nama hari Bahasa Indonesia
$namaHariId = [
    'Monday'    => 'Senin', 'Tuesday'   => 'Selasa', 'Wednesday' => 'Rabu',
    'Thursday'  => 'Kamis', 'Friday'    => 'Jumat', 'Saturday'    => 'Sabtu',
    'Sunday'    => 'Minggu',
];
foreach ($hariStrip as &$h) {
    $h['nama_id'] = $namaHariId[$h['nama']] ?? $h['nama'];
}
unset($h);

// Pilihan dari query string
$lapanganId = isset($_GET['lapangan']) ? (int)$_GET['lapangan'] : 0;
$tanggalDiinput = $_GET['tanggal'] ?? '';
$minTanggal = date('Y-m-d');
$maksTanggal = date('Y-m-d', strtotime('+30 days'));

if ($tanggalDiinput !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalDiinput)) {
    $tsCoba = strtotime($tanggalDiinput);
    if ($tsCoba && $tanggalDiinput >= $minTanggal && $tanggalDiinput <= $maksTanggal) {
        $tanggal = $tanggalDiinput;
    } else {
        $tanggal = $minTanggal;
    }
} else {
    $tanggal = $minTanggal;
}
$ts = strtotime($tanggal);

// Default ke lapangan aktif pertama jika tidak ada atau tidak valid
$lapanganAktif = db()->query(
    "SELECT * FROM lapangan WHERE status='aktif' ORDER BY jenis, nama"
)->fetchAll();

$lapangan = null;
foreach ($lapanganAktif as $l) {
    if ((int)$l['id'] === $lapanganId) { $lapangan = $l; break; }
}
if (!$lapangan && $lapanganAktif) {
    $lapangan = $lapanganAktif[0];
    $lapanganId = (int)$lapangan['id'];
}

/** Daftar jam yang masih tersedia (belum terisi, belum lewat) untuk tanggal & lapangan. */
function jamTersedia(int $lapanganId, string $tanggal, int $jamBuka, int $jamTutup): array
{
    $slotTerisi = [];
    $stmt = db()->prepare(
        "SELECT jam_mulai, jam_selesai FROM booking
         WHERE lapangan_id = ? AND tanggal = ?
           AND status IN ('menunggu_pembayaran','menunggu_verifikasi','dikonfirmasi')
         ORDER BY jam_mulai"
    );
    $stmt->execute([$lapanganId, $tanggal]);
    foreach ($stmt->fetchAll() as $b) {
        $mulai = (int)substr($b['jam_mulai'], 0, 2);
        $selesai = (int)substr($b['jam_selesai'], 0, 2);
        for ($j = $mulai; $j < $selesai; $j++) {
            $slotTerisi[$j] = true;
        }
    }
    $hariIni = date('Y-m-d');
    $jamSekarang = (int)date('H');
    $tersedia = [];
    for ($j = $jamBuka; $j < $jamTutup; $j++) {
        if (!isset($slotTerisi[$j]) && !($tanggal === $hariIni && $j <= $jamSekarang)) {
            $tersedia[] = $j;
        }
    }
    return $tersedia;
}

// Jika semua slot tanggal yang diminta sudah lewat/terisi, cari hari berikutnya yang masih kosong
$tanggalDipindahkan = false;
$keteranganPindahan = '';

if ($lapangan) {
    $buka = (int)substr($lapangan['jam_buka'], 0, 2);
    $tutup = (int)substr($lapangan['jam_tutup'], 0, 2);

    $tersedia = jamTersedia($lapanganId, $tanggal, $buka, $tutup);

    if (empty($tersedia)) {
        for ($i = 1; $i <= 30; $i++) {
            $tglCoba = date('Y-m-d', strtotime("+$i days", $ts));
            if ($tglCoba > $maksTanggal) {
                break;
            }
            $tersediaCoba = jamTersedia($lapanganId, $tglCoba, $buka, $tutup);
            if (!empty($tersediaCoba)) {
                $tanggal = $tglCoba;
                $ts = strtotime($tanggal);
                $tanggalDipindahkan = true;
                $keteranganPindahan = 'Semua slot pada tanggal sebelumnya sudah lewat atau terisi penuh. Kami menampilkan hari berikutnya yang masih memiliki slot kosong: <strong>' . e(format_tanggal($tanggal)) . '</strong>.';
                $tersedia = $tersediaCoba;
                break;
            }
        }
        if (!$tanggalDipindahkan) {
            $keteranganPindahan = 'Maaf, tidak ada slot kosong tersedia untuk lapangan ini dalam 30 hari ke depan.';
        }
    }
}

// Ambil booking aktif pada tanggal & lapangan terpilih
$slotTerisi = [];
if ($lapangan) {
    $stmt = db()->prepare(
        "SELECT jam_mulai, jam_selesai, status FROM booking
         WHERE lapangan_id = ? AND tanggal = ?
           AND status IN ('menunggu_pembayaran','menunggu_verifikasi','dikonfirmasi')
           ORDER BY jam_mulai"
    );
    $stmt->execute([$lapanganId, $tanggal]);
    foreach ($stmt->fetchAll() as $b) {
        $mulai = (int)substr($b['jam_mulai'], 0, 2);
        $selesai = (int)substr($b['jam_selesai'], 0, 2);
        for ($j = $mulai; $j < $selesai; $j++) {
            $slotTerisi[$j] = $b['status'];
        }
    }
}

// Bangun daftar slot jam dari jam buka sampai jam tutup
$slotJam = [];
if ($lapangan) {
    $buka = (int)substr($lapangan['jam_buka'], 0, 2);
    $tutup = (int)substr($lapangan['jam_tutup'], 0, 2);
    for ($j = $buka; $j < $tutup; $j++) {
        $slotJam[] = $j;
    }
}

$title = 'Jadwal Lapangan';
$active = 'jadwal';
$body_class = 'page-jadwal';
require __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/index.php">Beranda</a></li>
        <li class="breadcrumb-item active" aria-current="page">Jadwal</li>
    </ol>
</nav>

<?php if ($tanggalDipindahkan): ?>
<div class="alert alert-info text-center mb-3" role="alert">
    <?php echo $keteranganPindahan; ?>
</div>
<?php endif; ?>

<?php if ($keteranganPindahan && !$tanggalDipindahkan): ?>
<div class="alert alert-warning text-center mb-3" role="alert">
    <?php echo $keteranganPindahan; ?>
</div>
<?php endif; ?>

<h1 class="section-title mb-1">Jadwal Ketersediaan</h1>
<p class="text-muted mb-4">Pilih tanggal dan lapangan, lalu klik slot hijau untuk memilih jam main (maksimal 3 jam berurutan). Total harga dihitung langsung.</p>

<!-- FILTER: tanggal & lapangan -->
<form method="get" action="jadwal.php" class="row g-2 align-items-end mb-4 filtri-jadwal" aria-label="Filter jadwal">
    <div class="col-md-5">
        <label for="lapangan" class="form-label required">Lapangan</label>
        <select id="lapangan" name="lapangan" class="form-select" onchange="this.form.submit()">
            <?php foreach ($lapanganAktif as $l): ?>
            <option value="<?php echo (int)$l['id']; ?>" <?php echo (int)$l['id'] === $lapanganId ? 'selected' : ''; ?>>
                <?php echo e($l['nama']); ?> (<?php echo rupiah($l['harga_per_jam']); ?>/jam)
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label for="tanggal" class="form-label required">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" class="form-control"
               value="<?php echo e($tanggal); ?>" min="<?php echo $minTanggal; ?>" max="<?php echo $maksTanggal; ?>"
               onchange="this.form.submit()">
    </div>
    <div class="col-md-3">
        <p class="mb-0 small text-muted"><i class="bi bi-info-circle me-1"></i>Maksimal booking 30 hari ke depan.</p>
    </div>
</form>

<?php if ($lapangan): ?>

<!-- STRIP HARI (pilih tanggal cepat) -->
<div class="hari-strip mb-4" role="group" aria-label="Pilih tanggal">
    <?php foreach ($hariStrip as $h): ?>
    <a href="jadwal.php?lapangan=<?php echo $lapanganId; ?>&tanggal=<?php echo $h['tanggal']; ?>"
       class="hari-chip <?php echo $h['tanggal'] === $tanggal ? 'aktif' : ''; ?> <?php echo $h['ini'] ? 'hari-ini' : ''; ?>"
       title="<?php echo e($h['nama_id']); ?>, <?php echo e($h['tanggal']); ?>""
       aria-current="<?php echo $h['tanggal'] === $tanggal ? 'page' : 'false'; ?>">
        <span class="hari-angka"><?php echo $h['angka']; ?></span>
        <span class="hari-nama"><?php echo e($h['nama_id']); ?></span>
        <?php if ($h['ini']): ?><span class="hari-ini-badge">hari ini</span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- CHIP LAPANGAN -->
<div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Pilih lapangan">
    <?php foreach ($lapanganAktif as $l): ?>
    <a href="jadwal.php?lapangan=<?php echo (int)$l['id']; ?>&tanggal=<?php echo e($tanggal); ?>"
       class="chip-lapangan <?php echo (int)$l['id'] === $lapanganId ? 'aktif' : ''; ?>" title="<?php echo e($l['nama']); ?>">
        <span class="kotak-warna kotak-tersedia" aria-hidden="true"></span>
        <?php echo e($l['nama']); ?>
    </a>
    <?php endforeach; ?>
</div>

<section aria-labelledby="judul-grid" class="jadwal-layout">
    <div class="jadwal-grid-slot">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <h2 id="judul-grid" class="h5 mb-0">
                <?php echo e($lapangan['nama']); ?> — <?php echo format_tanggal($tanggal); ?>
            </h2>
            <div class="legenda d-flex flex-wrap gap-3 small">
                <span><span class="kotak-warna kotak-tersedia" aria-hidden="true"></span> Tersedia</span>
                <span><span class="kotak-warna kotak-terisi" aria-hidden="true"></span> Terisi</span>
                <span><span class="kotak-warna kotak-dipilih" aria-hidden="true"></span> Dipilih</span>
                <span class="text-muted"><span class="kotak-warna" style="background:#e7a79a" aria-hidden="true"></span> Lewat</span>
            </div>
        </div>

        <form method="post" action="<?php echo BASE_URL; ?>/../penyewa/booking_baru.php" id="form-slot" data-harga="<?php echo e($lapangan['harga_per_jam']); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="lapangan_id" value="<?php echo (int)$lapangan['id']; ?>">
            <input type="hidden" name="tanggal" value="<?php echo e($tanggal); ?>">
            <div class="slot-grid" role="group" aria-label="Pilih slot jam untuk booking">
                <?php foreach ($slotJam as $j):
                    $label = sprintf('%02d:00–%02d:00', $j, $j + 1);
                    $terisi = isset($slotTerisi[$j]);
                    $sudahLewat = ($tanggal === date('Y-m-d')) && ($j <= (int)date('H'));
                ?>
                <button type="button"
                        class="slot <?php echo $terisi ? 'slot-terisi' : 'slot-tersedia'; ?> <?php echo $sudahLewat && !$terisi ? 'slot-lewat' : ''; ?>"
                        data-jam="<?php echo $j; ?>"
                        <?php echo ($terisi || $sudahLewat) ? 'disabled' : ''; ?>
                        aria-pressed="false"
                        title="<?php echo $terisi ? 'Sudah dipesan' : ($sudahLewat ? 'Jam sudah lewat' : $label); ?>">
                    <span class="slot-jam"><?php echo $label; ?></span>
                    <span class="slot-status">
                        <?php if ($terisi): ?>
                            <i class="bi bi-x-circle-fill" aria-hidden="true"></i> Terisi
                        <?php elseif ($sudahLewat): ?>
                            <i class="bi bi-clock-history" aria-hidden="true"></i> Lewat
                        <?php else: ?>
                            <i class="bi bi-check-circle" aria-hidden="true"></i> Tersedia
                        <?php endif; ?>
                    </span>
                </button>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="jam_dipilih" id="jam-dipilih" value="">
            <div class="jadwal-slot-bantu mt-3 small text-muted">
                Pilih 1 sampai 3 slot hijau berurutan. Klik kembali pada slot untuk membatalkan pilihan.
            </div>
        </form>
    </div>

    <!-- RINGKASAN PILIHAN (sticky di desktop, bottom sheet di HP) -->
    <div class="jadwal-ringkasan panel-total-sticky panel-total-bottom" id="ringkasan-pilihan" aria-live="polite">
        <div class="card ringkasan-card">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <p class="mb-1 fw-semibold">Ringkasan pilihan Anda</p>
                    <p class="mb-0 text-muted" id="ringkasan-teks"></p>
                </div>
                <div class="text-end">
                    <p class="mb-0 text-muted small">Total harga</p>
                    <p class="mb-0 harga fs-5" id="ringkasan-harga">Rp 0</p>
                </div>
            </div>
            <button type="submit" form="form-slot" class="btn btn-aksi btn-lg w-100 mt-3" id="btn-booking" disabled>
                <i class="bi bi-arrow-right-circle me-2"></i>Booking Sekarang
            </button>
            <p class="mb-0 mt-2 small text-muted">Pilih setidaknya satu jam sebelum tombol booking aktif.</p>
        </div>
    </div>
</section>

<?php else: ?>
<div class="alert alert-warning">Belum ada lapangan aktif yang bisa dijadwalkan.</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<script>
/* Slot pilihan + ringkasan harga real-time */
(function () {
    var form = document.getElementById('form-slot');
    var grid = document.querySelector('.slot-grid');
    var slots = grid ? grid.querySelectorAll('.slot') : [];
    var hargaPerJam = parseFloat(form ? form.getAttribute('data-harga') : 0) || 0;
    var jamInput = document.getElementById('jam-dipilih');
    var teksEl = document.getElementById('ringkasan-teks');
    var totalEl = document.getElementById('ringkasan-harga');
    var btn = document.getElementById('btn-booking');
    var dipilih = [];

    function perbarui() {
        if (jamInput) jamInput.value = dipilih.join(',');
        if (teksEl) {
            teksEl.textContent = dipilih.length
                ? dipilih.map(function (j) { return j + ':00–' + (j + 1) + ':00'; }).join(', ')
                : 'Belum ada jam dipilih.';
        }
        var total = dipilih.length * hargaPerJam;
        if (totalEl) totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        if (btn) {
            btn.disabled = dipilih.length === 0;
            btn.setAttribute('aria-disabled', dipilih.length === 0 ? 'true' : 'false');
        }
    }

    slots.forEach(function (slot) {
        slot.addEventListener('click', function () {
            if (slot.disabled || slot.classList.contains('slot-terisi') || slot.classList.contains('slot-lewat')) { return; }
            var jam = parseInt(slot.getAttribute('data-jam'), 10);
            var idx = dipilih.indexOf(jam);
            if (idx >= 0) {
                dipilih.splice(idx, 1);
                slot.classList.remove('slot-dipilih');
                slot.setAttribute('aria-pressed', 'false');
            } else if (dipilih.length < 3) {
                dipilih.push(jam);
                dipilih.sort(function (a, b) { return a - b; });
                slot.classList.add('slot-dipilih');
                slot.setAttribute('aria-pressed', 'true');
            }
            perbarui();
        });
    });

    perbarui();
})();
</script>
