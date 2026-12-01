<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';
check_role(['pelapor']); // Hanya pelapor

$tiket = db_ambil($conn,
    "SELECT id_tiket, judul_kerusakan, kategori, lokasi_fasilitas, status, created_at
     FROM tiket_pengaduan WHERE id_pelapor = ? AND dihapus = 0
     ORDER BY created_at DESC, id_tiket DESC",
    "i", [$_SESSION['id_user']]);

$total = count($tiket);
$diproses = $selesai = $ditolak = 0;
foreach ($tiket as $t) {
    if ($t['status'] === 'Done') { $selesai++; }
    elseif ($t['status'] === 'Ditolak') { $ditolak++; }
    else { $diproses++; }
}

render_atas('Dashboard Pelapor');
?>
<h1>Halo, Pelapor!</h1>
<p class="redup">Pantau status laporan kerusakan kamu di sini.</p>

<div class="statistik">
    <div class="stat"><span><?= $total; ?></span>Total laporan</div>
    <div class="stat"><span><?= $diproses; ?></span>Sedang diproses</div>
    <div class="stat"><span><?= $selesai; ?></span>Selesai</div>
    <div class="stat"><span><?= $ditolak; ?></span>Ditolak</div>
</div>

<div class="judul-bagian">
    <h2>Laporan Saya</h2>
    <a class="btn btn-aksen" href="buat_pengaduan.php">+ Buat Pengaduan</a>
</div>

<?php if (!$tiket): ?>
    <p class="kosong">Belum ada laporan. Klik "Buat Pengaduan" untuk mulai.</p>
<?php else: ?>
    <div class="tabel-bungkus">
        <table>
            <thead><tr><th>#</th><th>Judul</th><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tiket as $t): ?>
                <tr>
                    <td><?= (int) $t['id_tiket']; ?></td>
                    <td><?= e($t['judul_kerusakan']); ?></td>
                    <td><?= e($t['kategori']); ?></td>
                    <td><?= e($t['lokasi_fasilitas']); ?></td>
                    <td><?= badge_status($t['status']); ?></td>
                    <td><?= e(tgl($t['created_at'])); ?></td>
                    <td><a href="detail_tiket.php?id=<?= (int) $t['id_tiket']; ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php render_bawah(); ?>
