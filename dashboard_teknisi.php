<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';
check_role(['teknisi']); // Hanya teknisi (teknisi 1 dan teknisi 2)

$uid = (int) $_SESSION['id_user'];

// ---------- Teknisi menekan tombol ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = (int) ($_POST['id_tiket'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ambil') {
        // Ambil pekerjaan: siapa cepat dia dapat. Kalau sudah diambil teknisi lain, gagal.
        $tambahan = function () use ($conn, $id, $uid) {
            // Cari kepala sarpras yang meng-ACC tiket ini
            $acc = db_ambil($conn,
                "SELECT id_user FROM riwayat_status
                 WHERE id_tiket = ? AND status_baru = 'Disetujui' ORDER BY id_log DESC LIMIT 1",
                "i", [$id]);
            $id_sarpras = (int) $acc[0]['id_user'];
            db_jalankan($conn,
                "INSERT INTO assignment_penugasan (id_tiket, id_teknisi, id_kepala_sarpras, catatan_penunjukan)
                 VALUES (?, ?, ?, 'Diambil sendiri oleh teknisi')",
                "iii", [$id, $uid, $id_sarpras]);
        };
        $ok = ubah_status($conn, $id, 'Disetujui', 'In Progress', $uid,
            'Pekerjaan diambil oleh ' . $_SESSION['nama_lengkap'], $tambahan);
        $ok ? set_flash('sukses', "Kamu mengambil pekerjaan #$id. Selamat bekerja!")
            : set_flash('error', "Pekerjaan #$id sudah diambil teknisi lain atau tidak tersedia.");

    } elseif ($aksi === 'selesai') {
        $catatan = trim($_POST['catatan'] ?? '');
        $punya = db_ambil($conn,
            "SELECT 1 FROM assignment_penugasan WHERE id_tiket = ? AND id_teknisi = ?", "ii", [$id, $uid]);
        if (!$punya) {
            set_flash('error', "Pekerjaan #$id bukan milik kamu.");
        } elseif ($catatan === '') {
            set_flash('error', "Catatan perbaikan wajib diisi sebelum menandai selesai.");
        } else {
            $ok = ubah_status($conn, $id, 'In Progress', 'Done', $uid, $catatan);
            $ok ? set_flash('sukses', "Pekerjaan #$id ditandai selesai.")
                : set_flash('error', "Pekerjaan #$id tidak bisa diubah.");
        }
    }
    header("Location: dashboard_teknisi.php");
    exit;
}

$tersedia = ambil_tiket_status($conn, 'Disetujui');

$punyaku = db_ambil($conn,
    "SELECT t.*, u.nama_lengkap AS pelapor, NULL AS catatan_terakhir
     FROM assignment_penugasan a
     JOIN tiket_pengaduan t ON t.id_tiket = a.id_tiket
     JOIN users u ON u.id_user = t.id_pelapor
     WHERE a.id_teknisi = ? AND t.status = 'In Progress'
     ORDER BY a.tgl_penunjukan ASC", "i", [$uid]);

// Riwayat (kanan layar): pekerjaan yang sudah selesai, dari semua teknisi
$riwayat = ambil_riwayat($conn, 'selesai', 15);
$punya_selesai = db_ambil($conn,
    "SELECT COUNT(*) AS n FROM assignment_penugasan a
     JOIN tiket_pengaduan t ON t.id_tiket = a.id_tiket
     WHERE a.id_teknisi = ? AND t.status = 'Done' AND t.dihapus = 0", "i", [$uid]);
$jumlah_selesai = (int) $punya_selesai[0]['n'];

render_atas('Pekerjaan Teknisi');
?>
<h1>Pekerjaan Teknisi</h1>
<p class="redup">Pilih sendiri pekerjaan yang mau kamu tangani. Siapa cepat, dia dapat.</p>

<div class="dua-kolom">
<div class="kolom-utama">
<h2>Pekerjaan Tersedia (<?= count($tersedia); ?>)</h2>
<?php if (!$tersedia): ?>
    <p class="kosong">Belum ada pekerjaan baru yang disetujui.</p>
<?php endif; ?>
<?php foreach ($tersedia as $t): ?>
    <?php mulai_kartu_tiket($t); ?>
        <form method="post" class="form-aksi" action="dashboard_teknisi.php"
              onsubmit="return confirm('Ambil pekerjaan ini? Teknisi lain tidak bisa mengambilnya lagi.');">
            <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket']; ?>">
            <button type="submit" name="aksi" value="ambil" class="btn btn-aksen">🛠 Ambil Pekerjaan Ini</button>
        </form>
    <?php akhir_kartu_tiket(); ?>
<?php endforeach; ?>

<h2>Pekerjaan Saya (<?= count($punyaku); ?>)</h2>
<?php if (!$punyaku): ?>
    <p class="kosong">Kamu belum mengerjakan apa pun.</p>
<?php endif; ?>
<?php foreach ($punyaku as $t): ?>
    <?php mulai_kartu_tiket($t); ?>
        <form method="post" class="form-aksi" action="dashboard_teknisi.php">
            <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket']; ?>">
            <input type="text" name="catatan" maxlength="500" required placeholder="Catatan perbaikan (apa yang sudah dikerjakan)">
            <button type="submit" name="aksi" value="selesai" class="btn btn-hijau">✔ Tandai Selesai</button>
        </form>
    <?php akhir_kartu_tiket(); ?>
<?php endforeach; ?>

</div>

<!-- KANAN: riwayat -->
<aside class="samping">
    <h2>Riwayat</h2>
    <p class="redup">Kamu sudah menyelesaikan <strong><?= $jumlah_selesai; ?></strong> pekerjaan.</p>
    <?php if (!$riwayat): ?>
        <p class="kosong">Belum ada pekerjaan yang selesai.</p>
    <?php else: ?>
        <ul class="daftar-riwayat">
        <?php foreach ($riwayat as $r): ?>
            <?php $milikku = ((int) $r['id_teknisi'] === $uid); ?>
            <li class="<?= $milikku ? 'milikku' : ''; ?>">
                <a href="detail_tiket.php?id=<?= (int) $r['id_tiket']; ?>">#<?= (int) $r['id_tiket']; ?> &middot; <?= e($r['judul_kerusakan']); ?></a>
                <div class="meta">
                    <?= e($r['kategori']); ?><br>
                    <?= $milikku ? '<strong>Kamu</strong>' : e($r['teknisi'] ?? '-'); ?>
                    &middot; <?= e(tgl($r['waktu_tutup'])); ?>
                </div>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a href="riwayat.php">Lihat semua riwayat &rarr;</a>
</aside>
</div>
<?php render_bawah(); ?>
