<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';

$id   = (int) ($_GET['id'] ?? 0);
$role = $_SESSION['role'];
$uid  = (int) $_SESSION['id_user'];

$hasil = db_ambil($conn,
    "SELECT t.* FROM tiket_pengaduan t
     WHERE t.id_tiket = ? AND t.dihapus = 0", "i", [$id]);

if (!$hasil) {
    http_response_code(404);
    echo "Laporan tidak ditemukan. <a href=\"" . e(url_dashboard($role)) . "\">Kembali</a>";
    exit;
}
$t = $hasil[0];

// Siapa yang boleh melihat laporan ini?
$boleh = false;
$tertutup = in_array($t['status'], ['Done', 'Ditolak'], true); // riwayat bisa dilihat semua role
if ($role === 'admin' || $role === 'kepala_sarpras' || $tertutup) {
    $boleh = true;
} elseif ($role === 'pelapor') {
    $boleh = ((int) $t['id_pelapor'] === $uid);
} elseif ($role === 'teknisi') {
    $punya = db_ambil($conn,
        "SELECT 1 FROM assignment_penugasan WHERE id_tiket = ? AND id_teknisi = ?", "ii", [$id, $uid]);
    $boleh = ($t['status'] === 'Disetujui') || !empty($punya);
}
if (!$boleh) {
    http_response_code(403);
    echo "Akses ditolak! Anda tidak berhak melihat laporan ini. <a href=\"" . e(url_dashboard($role)) . "\">Kembali</a>";
    exit;
}

$riwayat = db_ambil($conn,
    "SELECT r.*, u.nama_lengkap, u.role
     FROM riwayat_status r JOIN users u ON u.id_user = r.id_user
     WHERE r.id_tiket = ? ORDER BY r.id_log ASC", "i", [$id]);

$tugas = db_ambil($conn,
    "SELECT a.tgl_penunjukan, u.nama_lengkap
     FROM assignment_penugasan a JOIN users u ON u.id_user = a.id_teknisi
     WHERE a.id_tiket = ?", "i", [$id]);

render_atas('Detail Laporan #' . $id);
?>
<p><a href="<?= e(url_dashboard($role)); ?>">&larr; Kembali</a></p>

<div class="judul-bagian">
    <h1>#<?= (int) $t['id_tiket']; ?> &middot; <?= e($t['judul_kerusakan']); ?></h1>
    <?= badge_status($t['status']); ?>
</div>

<div class="detail-grid">
<div class="kartu-tiket">
    <dl class="rincian">
        <dt>Kategori</dt><dd><?= e($t['kategori']); ?></dd>
        <dt>Lokasi / fasilitas</dt><dd><?= e($t['lokasi_fasilitas']); ?></dd>
        <dt>Dikirim</dt><dd><?= e(tgl($t['created_at'])); ?></dd>
        <?php if ($tugas): ?>
            <dt>Teknisi</dt><dd><?= e($tugas[0]['nama_lengkap']); ?> (diambil <?= e(tgl($tugas[0]['tgl_penunjukan'])); ?>)</dd>
        <?php endif; ?>
    </dl>
    <h3>Catatan / deskripsi</h3>
    <p class="teks-panjang"><?= nl2br(e($t['deskripsi'])); ?></p>
</div>

<div class="kartu-tiket foto-samping">
    <h3>Bukti Foto Keluhan</h3>
    <?php if (!empty($t['foto_bukti'])): ?>
        <a href="uploads/<?= e($t['foto_bukti']); ?>" target="_blank">
            <img class="foto-besar" src="uploads/<?= e($t['foto_bukti']); ?>" alt="Bukti foto keluhan">
        </a>
    <?php else: ?>
        <p class="redup">Pelapor tidak melampirkan foto.</p>
    <?php endif; ?>
</div>
</div>

<h2>Riwayat Status</h2>
<ol class="linimasa">
    <?php foreach ($riwayat as $r): ?>
        <li>
            <div>
                <?php if ($r['status_lama']): ?>
                    <?= e($r['status_lama']); ?> &rarr; <strong><?= e($r['status_baru']); ?></strong>
                <?php else: ?>
                    <strong><?= e($r['status_baru']); ?></strong>
                <?php endif; ?>
            </div>
            <div class="redup"><?= e(tampil_user($r['nama_lengkap'], $r['role'])); ?> &middot; <?= e(tgl($r['updated_at'])); ?></div>
            <?php if (!empty($r['catatan_perbaikan'])): ?>
                <div class="teks-panjang"><?= nl2br(e($r['catatan_perbaikan'])); ?></div>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
<?php render_bawah(); ?>
