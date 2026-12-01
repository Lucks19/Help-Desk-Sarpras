<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';
check_role(['kepala_sarpras']); // Hanya kepala sarpras

// ---------- Kepala Sarpras menekan tombol ACC / Tolak ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int) ($_POST['id_tiket'] ?? 0);
    $aksi    = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $uid     = (int) $_SESSION['id_user'];

    if ($aksi === 'acc') {
        $ok = ubah_status($conn, $id, 'Review Sarpras', 'Disetujui', $uid,
            'Disetujui (ACC sekolah), dikirim ke teknisi' . ($catatan !== '' ? ': ' . $catatan : ''));
        $ok ? set_flash('sukses', "Laporan #$id di-ACC dan sekarang bisa diambil teknisi.")
            : set_flash('error', "Laporan #$id sudah diproses atau tidak ditemukan.");
    } elseif ($aksi === 'tolak') {
        if ($catatan === '') {
            set_flash('error', "Alasan penolakan wajib diisi.");
        } else {
            $ok = ubah_status($conn, $id, 'Review Sarpras', 'Ditolak', $uid, 'Ditolak Kepala Sarpras: ' . $catatan);
            $ok ? set_flash('sukses', "Laporan #$id ditolak.")
                : set_flash('error', "Laporan #$id sudah diproses atau tidak ditemukan.");
        }
    }
    header("Location: dashboard_sarpras.php");
    exit;
}

$antrian = ambil_tiket_status($conn, 'Review Sarpras');

// Rekap performa teknisi: jumlah tugas + rata-rata lama pengerjaan (jam)
$rekap = db_ambil($conn,
    "SELECT u.nama_lengkap,
            COUNT(a.id_assignment) AS total_diambil,
            COALESCE(SUM(t.status = 'In Progress'), 0) AS sedang,
            COALESCE(SUM(t.status = 'Done'), 0) AS selesai,
            ROUND(AVG(CASE WHEN t.status = 'Done'
                           THEN TIMESTAMPDIFF(MINUTE, a.tgl_penunjukan, d.waktu_selesai) END) / 60, 1) AS rata_jam
     FROM users u
     LEFT JOIN assignment_penugasan a ON a.id_teknisi = u.id_user
     LEFT JOIN tiket_pengaduan t ON t.id_tiket = a.id_tiket
     LEFT JOIN (SELECT id_tiket, MAX(updated_at) AS waktu_selesai
                FROM riwayat_status WHERE status_baru = 'Done' GROUP BY id_tiket) d ON d.id_tiket = t.id_tiket
     WHERE u.role = 'teknisi'
     GROUP BY u.id_user, u.nama_lengkap
     ORDER BY selesai DESC, u.nama_lengkap ASC");

render_atas('Review & Rekap');
?>
<h1>Review & Rekap</h1>
<p class="redup">Sortir mendalam: pilih laporan yang benar-benar perlu ditindaklanjuti dan di-ACC pihak sekolah.</p>

<h2>Menunggu Review Anda (<?= count($antrian); ?>)</h2>
<?php if (!$antrian): ?>
    <p class="kosong">Tidak ada laporan yang menunggu review.</p>
<?php endif; ?>

<?php foreach ($antrian as $t): ?>
    <?php mulai_kartu_tiket($t); ?>
        <form method="post" class="form-aksi" action="dashboard_sarpras.php">
            <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket']; ?>">
            <input type="text" name="catatan" maxlength="255" placeholder="Catatan untuk teknisi / alasan (wajib kalau ditolak)">
            <button type="submit" name="aksi" value="acc" class="btn btn-hijau">✔ ACC &amp; kirim ke teknisi</button>
            <button type="submit" name="aksi" value="tolak" class="btn btn-merah">✖ Tolak</button>
        </form>
    <?php akhir_kartu_tiket(); ?>
<?php endforeach; ?>

<h2>Rekap Performa Teknisi</h2>
<div class="tabel-bungkus">
    <table>
        <thead><tr><th>Teknisi</th><th>Total diambil</th><th>Sedang dikerjakan</th><th>Selesai</th><th>Rata-rata selesai (jam)</th></tr></thead>
        <tbody>
        <?php foreach ($rekap as $r): ?>
            <tr>
                <td><?= e($r['nama_lengkap']); ?></td>
                <td><?= (int) $r['total_diambil']; ?></td>
                <td><?= (int) $r['sedang']; ?></td>
                <td><?= (int) $r['selesai']; ?></td>
                <td><?= $r['rata_jam'] !== null ? e($r['rata_jam']) : '-'; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2>Semua Laporan</h2>
<?php tabel_semua_tiket($conn); ?>
<?php render_bawah(); ?>
