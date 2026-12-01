<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';
// Halaman ini boleh dilihat SEMUA role yang sudah login.

$role = $_SESSION['role'];
$uid  = (int) $_SESSION['id_user'];

// ---------- Hapus riwayat: HANYA Kepala Sarpras ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role !== 'kepala_sarpras') {
        http_response_code(403);
        echo "Akses ditolak! Hanya Kepala Sarpras yang boleh menghapus riwayat. <a href=\"riwayat.php\">Kembali</a>";
        exit;
    }
    $id = (int) ($_POST['id_tiket'] ?? 0);
    // Hanya tiket yang sudah ditutup (Done / Ditolak) yang boleh dihapus.
    // Datanya disembunyikan (bukan dibuang), jadi rekap performa teknisi tetap utuh.
    $berubah = db_jalankan($conn,
        "UPDATE tiket_pengaduan SET dihapus = 1
         WHERE id_tiket = ? AND status IN ('Done', 'Ditolak') AND dihapus = 0",
        "i", [$id]);
    $berubah === 1 ? set_flash('sukses', "Riwayat #$id dihapus.")
                   : set_flash('error', "Riwayat #$id tidak bisa dihapus.");
    $kembali = in_array($_POST['filter'] ?? '', ['selesai', 'ditolak'], true) ? $_POST['filter'] : 'semua';
    header("Location: riwayat.php?filter=" . $kembali);
    exit;
}

$filter = $_GET['filter'] ?? 'semua';
if (!in_array($filter, ['semua', 'selesai', 'ditolak'], true)) {
    $filter = 'semua';
}
$riwayat = ambil_riwayat($conn, $filter, 200);

render_atas('Riwayat');
?>
<h1>Riwayat</h1>
<p class="redup">Daftar laporan yang sudah ditutup (selesai atau ditolak). Bisa dilihat semua pengguna.</p>

<nav class="tab-filter">
    <a href="riwayat.php?filter=semua"   class="<?= $filter === 'semua' ? 'aktif' : ''; ?>">Semua</a>
    <a href="riwayat.php?filter=selesai" class="<?= $filter === 'selesai' ? 'aktif' : ''; ?>">Selesai</a>
    <a href="riwayat.php?filter=ditolak" class="<?= $filter === 'ditolak' ? 'aktif' : ''; ?>">Ditolak</a>
</nav>

<?php if (!$riwayat): ?>
    <p class="kosong">Belum ada riwayat.</p>
<?php else: ?>
    <div class="tabel-bungkus">
        <table>
            <thead>
                <tr><th>#</th><th>Judul</th><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Dikerjakan oleh</th><th>Ditutup</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td><?= (int) $r['id_tiket']; ?></td>
                    <td><?= e($r['judul_kerusakan']); ?></td>
                    <td><?= e($r['kategori']); ?></td>
                    <td><?= e($r['lokasi_fasilitas']); ?></td>
                    <td><?= badge_status($r['status']); ?></td>
                    <td>
                        <?php if ($r['teknisi'] === null): ?>
                            -
                        <?php elseif ($role === 'teknisi' && (int) $r['id_teknisi'] === $uid): ?>
                            <strong>Kamu</strong>
                        <?php else: ?>
                            <?= e($r['teknisi']); ?>
                        <?php endif; ?>
                    </td>
                    <td><?= e(tgl($r['waktu_tutup'])); ?></td>
                    <td class="kolom-aksi">
                        <a href="detail_tiket.php?id=<?= (int) $r['id_tiket']; ?>">Detail</a>
                        <?php if ($role === 'kepala_sarpras'): ?>
                            <form method="post" action="riwayat.php" class="sebaris"
                                  onsubmit="return confirm('Hapus riwayat #<?= (int) $r['id_tiket']; ?>? Riwayat ini akan hilang dari semua pengguna.');">
                                <input type="hidden" name="id_tiket" value="<?= (int) $r['id_tiket']; ?>">
                                <input type="hidden" name="filter" value="<?= e($filter); ?>">
                                <button type="submit" class="btn btn-merah btn-kecil">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php render_bawah(); ?>
