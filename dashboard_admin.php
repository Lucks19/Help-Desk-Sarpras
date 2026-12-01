<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';
check_role(['admin']); // Hanya admin

// ---------- Admin menekan tombol Lolos / Tolak ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int) ($_POST['id_tiket'] ?? 0);
    $aksi    = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $uid     = (int) $_SESSION['id_user'];

    if ($aksi === 'lolos') {
        $ok = ubah_status($conn, $id, 'Pending', 'Review Sarpras', $uid,
            'Lolos sortir admin' . ($catatan !== '' ? ': ' . $catatan : ''));
        $ok ? set_flash('sukses', "Laporan #$id lolos dan diteruskan ke Kepala Sarpras.")
            : set_flash('error', "Laporan #$id sudah diproses atau tidak ditemukan.");
    } elseif ($aksi === 'tolak') {
        if ($catatan === '') {
            set_flash('error', "Alasan penolakan wajib diisi.");
        } else {
            $ok = ubah_status($conn, $id, 'Pending', 'Ditolak', $uid, 'Ditolak admin: ' . $catatan);
            $ok ? set_flash('sukses', "Laporan #$id ditolak.")
                : set_flash('error', "Laporan #$id sudah diproses atau tidak ditemukan.");
        }
    }
    header("Location: dashboard_admin.php");
    exit;
}

$antrian = ambil_tiket_status($conn, 'Pending');
$hitung  = db_ambil($conn, "SELECT status, COUNT(*) AS n FROM tiket_pengaduan WHERE dihapus = 0 GROUP BY status");
$jumlah  = [];
foreach ($hitung as $h) { $jumlah[$h['status']] = (int) $h['n']; }

render_atas('Sortir Laporan');
?>
<h1>Sortir Laporan</h1>
<p class="redup">Pemeriksaan awal (kasar): pisahkan laporan yang layak dan tidak layak.</p>

<div class="statistik">
    <div class="stat"><span><?= count($antrian); ?></span>Menunggu sortir</div>
    <div class="stat"><span><?= $jumlah['Review Sarpras'] ?? 0; ?></span>Di Kepala Sarpras</div>
    <div class="stat"><span><?= ($jumlah['Disetujui'] ?? 0) + ($jumlah['In Progress'] ?? 0); ?></span>Tahap teknisi</div>
    <div class="stat"><span><?= $jumlah['Done'] ?? 0; ?></span>Selesai</div>
    <div class="stat"><span><?= $jumlah['Ditolak'] ?? 0; ?></span>Ditolak</div>
</div>

<h2>Antrian Sortir</h2>
<?php if (!$antrian): ?>
    <p class="kosong">Tidak ada laporan yang menunggu. 🎉</p>
<?php endif; ?>

<?php foreach ($antrian as $t): ?>
    <?php mulai_kartu_tiket($t); ?>
        <form method="post" class="form-aksi" action="dashboard_admin.php">
            <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket']; ?>">
            <input type="text" name="catatan" maxlength="255" placeholder="Catatan / alasan (wajib kalau ditolak)">
            <button type="submit" name="aksi" value="lolos" class="btn btn-hijau">✔ Layak, teruskan</button>
            <button type="submit" name="aksi" value="tolak" class="btn btn-merah">✖ Tolak</button>
        </form>
    <?php akhir_kartu_tiket(); ?>
<?php endforeach; ?>

<h2>Semua Laporan</h2>
<?php tabel_semua_tiket($conn); ?>
<?php render_bawah(); ?>
