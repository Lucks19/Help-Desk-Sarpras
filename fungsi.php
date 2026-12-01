<?php
// =====================================================================
// fungsi.php : kumpulan "alat bantu" yang dipakai banyak halaman.
// Cara pakai (di atas halaman):
//   require_once 'session_guard.php';
//   require_once 'koneksi.php';
//   require_once 'fungsi.php';
// =====================================================================

const MAKS_FOTO = 25 * 1024 * 1024; // 25 MB

// ---------- Pilihan kategori laporan ----------
function daftar_kategori() {
    return ['Fasilitas Kelas', 'Area Sekolah', 'Laboratorium', 'Jaringan & Komputer', 'Toilet', 'Lainnya'];
}

// ---------- Bantu database (pakai prepared statement = aman) ----------
// Ambil banyak baris data -> hasilnya array
function db_ambil($conn, $sql, $tipe = "", $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($tipe !== "") {
        mysqli_stmt_bind_param($stmt, $tipe, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $baris = $hasil ? mysqli_fetch_all($hasil, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $baris;
}

// Jalankan INSERT / UPDATE -> hasilnya jumlah baris yang berubah
function db_jalankan($conn, $sql, $tipe = "", $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($tipe !== "") {
        mysqli_stmt_bind_param($stmt, $tipe, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $berubah = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $berubah;
}

// Catat satu baris ke riwayat_status (jejak setiap perubahan status)
function catat_riwayat($conn, $id_tiket, $id_user, $lama, $baru, $catatan) {
    db_jalankan($conn,
        "INSERT INTO riwayat_status (id_tiket, id_user, status_lama, status_baru, catatan_perbaikan)
         VALUES (?, ?, ?, ?, ?)",
        "iisss", [$id_tiket, $id_user, $lama, $baru, $catatan]);
}

// Ubah status tiket dengan aman.
// Hanya berhasil kalau status saat ini MASIH $dari (jadi tidak bisa diproses dobel).
// $tambahan = tugas ekstra (fungsi) yang dijalankan di transaksi yang sama.
function ubah_status($conn, $id_tiket, $dari, $ke, $id_user, $catatan = null, $tambahan = null) {
    mysqli_begin_transaction($conn);
    try {
        $berubah = db_jalankan($conn,
            "UPDATE tiket_pengaduan SET status = ? WHERE id_tiket = ? AND status = ?",
            "sis", [$ke, $id_tiket, $dari]);
        if ($berubah !== 1) {
            mysqli_rollback($conn);
            return false;
        }
        catat_riwayat($conn, $id_tiket, $id_user, $dari, $ke, $catatan);
        if ($tambahan !== null) {
            $tambahan();
        }
        mysqli_commit($conn);
        return true;
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        return false;
    }
}

// ---------- Pesan sekali tampil (flash) ----------
function set_flash($jenis, $pesan) {
    $_SESSION['flash'] = ['jenis' => $jenis, 'pesan' => $pesan];
}

// ---------- Alamat dashboard tiap role ----------
function url_dashboard($role) {
    $tujuan = [
        'admin'          => 'dashboard_admin.php',
        'pelapor'        => 'dashboard_pelapor.php',
        'teknisi'        => 'dashboard_teknisi.php',
        'kepala_sarpras' => 'dashboard_sarpras.php',
    ];
    return $tujuan[$role] ?? 'login.php';
}

// ---------- Tampilan status (badge warna-warni) ----------
function badge_status($status) {
    $peta = [
        'Pending'        => ['pending',   'Menunggu Admin'],
        'Review Sarpras' => ['review',    'Menunggu Kepala Sarpras'],
        'Disetujui'      => ['disetujui', 'Disetujui - Menunggu Teknisi'],
        'In Progress'    => ['progress',  'Sedang Dikerjakan'],
        'Done'           => ['done',      'Selesai'],
        'Ditolak'        => ['ditolak',   'Ditolak'],
    ];
    $item = $peta[$status] ?? ['pending', $status];
    return '<span class="badge ' . $item[0] . '">' . e($item[1]) . '</span>';
}

function tgl($waktu) {
    return $waktu ? date('d M Y, H:i', strtotime($waktu)) : '-';
}

// ---------- Upload foto (maks 25 MB, hanya gambar) ----------
function simpan_foto($file) {
    $gagal = function ($pesan) { return ['ok' => false, 'pesan' => $pesan]; };

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return $gagal("Foto terlalu besar. Maksimal 25 MB.");
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return $gagal("Upload foto gagal (kode error " . (int) $file['error'] . ").");
    }
    if ($file['size'] > MAKS_FOTO) {
        return $gagal("Foto terlalu besar. Maksimal 25 MB.");
    }

    // Cek isi file yang sebenarnya (bukan cuma lihat nama/ekstensinya)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($boleh[$mime])) {
        return $gagal("Format foto harus JPG, PNG, WEBP, atau GIF.");
    }

    // Siapkan folder uploads + kunci supaya file PHP tidak bisa dijalankan di dalamnya
    $folder = __DIR__ . '/uploads/';
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    if (!file_exists($folder . '.htaccess')) {
        file_put_contents($folder . '.htaccess',
            "<FilesMatch \"\\.(php|phtml|phar)$\">\n    Require all denied\n</FilesMatch>\n");
    }

    $nama = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $boleh[$mime];
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) {
        return $gagal("Foto gagal disimpan di server.");
    }
    return ['ok' => true, 'nama' => $nama];
}

// ---------- Kerangka halaman (bar atas + menu) ----------
function render_atas($judul) {
    $role  = $_SESSION['role'];
    $menu  = [
        'pelapor'        => [['dashboard_pelapor.php', 'Dashboard'], ['buat_pengaduan.php', 'Buat Pengaduan'], ['riwayat.php', 'Riwayat']],
        'admin'          => [['dashboard_admin.php', 'Sortir Laporan'], ['riwayat.php', 'Riwayat']],
        'kepala_sarpras' => [['dashboard_sarpras.php', 'Review & Rekap'], ['riwayat.php', 'Riwayat']],
        'teknisi'        => [['dashboard_teknisi.php', 'Pekerjaan'], ['riwayat.php', 'Riwayat']],
    ];
    $sekarang = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul); ?> - HelpDeskSarpras</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="bar-atas">
        <div class="kiri">
            <strong class="merek">HelpDeskSarpras</strong>
            <nav class="menu">
                <?php foreach ($menu[$role] ?? [] as $m): ?>
                    <a href="<?= e($m[0]); ?>" class="<?= $sekarang === $m[0] ? 'aktif' : ''; ?>"><?= e($m[1]); ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="kanan">
            <span><?= e(tampil_user($_SESSION['nama_lengkap'], $role)); ?></span>
            <a class="keluar" href="logout.php">Logout</a>
            <img class="logo-bar" src="img/logo_smk_latar.png" alt="Logo SMK Negeri 1 Depok" width="44" height="44">
        </div>
    </header>

    <main class="isi">
    <?php
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . e($f['jenis']) . '">' . e($f['pesan']) . '</div>';
    }
}

function render_bawah() {
    echo "\n    </main>\n</body>\n</html>\n";
}

// ---------- Kartu ringkasan tiket (dipakai admin & kepala sarpras & teknisi) ----------
// Pakai: mulai_kartu_tiket($t); ...(form/tombol)...; akhir_kartu_tiket();
function mulai_kartu_tiket($t) {
    ?>
    <article class="kartu-tiket">
        <div class="kartu-kepala">
            <a class="judul-tiket" href="detail_tiket.php?id=<?= (int) $t['id_tiket']; ?>">
                #<?= (int) $t['id_tiket']; ?> &middot; <?= e($t['judul_kerusakan']); ?>
            </a>
            <?= badge_status($t['status']); ?>
        </div>
        <p class="meta">
            <?= e($t['kategori']); ?> &middot; <?= e($t['lokasi_fasilitas']); ?>
            &middot; <?= e(tgl($t['created_at'])); ?>
        </p>
        <p class="ringkas"><?= e(mb_strimwidth($t['deskripsi'], 0, 220, '...')); ?></p>
        <?php if (!empty($t['foto_bukti'])): ?>
            <a href="uploads/<?= e($t['foto_bukti']); ?>" target="_blank">
                <img class="thumb" src="uploads/<?= e($t['foto_bukti']); ?>" alt="Foto bukti">
            </a>
        <?php endif; ?>
        <?php if (!empty($t['catatan_terakhir'])): ?>
            <p class="catatan-terakhir"><strong>Catatan terakhir:</strong> <?= e($t['catatan_terakhir']); ?></p>
        <?php endif; ?>
    <?php
}

function akhir_kartu_tiket() {
    echo "    </article>\n";
}

// Ambil tiket berdasarkan status (lengkap dengan nama pelapor & catatan terakhir)
function ambil_tiket_status($conn, $status) {
    return db_ambil($conn,
        "SELECT t.*, u.nama_lengkap AS pelapor,
                (SELECT r.catatan_perbaikan FROM riwayat_status r
                 WHERE r.id_tiket = t.id_tiket ORDER BY r.id_log DESC LIMIT 1) AS catatan_terakhir
         FROM tiket_pengaduan t
         JOIN users u ON u.id_user = t.id_pelapor
         WHERE t.status = ? AND t.dihapus = 0
         ORDER BY t.created_at ASC, t.id_tiket ASC",
        "s", [$status]);
}

// Riwayat = tiket yang sudah ditutup (Done / Ditolak) dan belum dihapus Kepala Sarpras.
// $filter: 'semua' | 'selesai' | 'ditolak'
function ambil_riwayat($conn, $filter = 'semua', $batas = 100) {
    if ($filter === 'selesai') {
        $kondisi = "t.status = 'Done'";
    } elseif ($filter === 'ditolak') {
        $kondisi = "t.status = 'Ditolak'";
    } else {
        $kondisi = "t.status IN ('Done', 'Ditolak')";
    }
    return db_ambil($conn,
        "SELECT t.id_tiket, t.judul_kerusakan, t.kategori, t.lokasi_fasilitas, t.status, t.created_at,
                a.id_teknisi, u.nama_lengkap AS teknisi,
                (SELECT MAX(r.updated_at) FROM riwayat_status r
                 WHERE r.id_tiket = t.id_tiket AND r.status_baru IN ('Done', 'Ditolak')) AS waktu_tutup
         FROM tiket_pengaduan t
         LEFT JOIN assignment_penugasan a ON a.id_tiket = t.id_tiket
         LEFT JOIN users u ON u.id_user = a.id_teknisi
         WHERE $kondisi AND t.dihapus = 0
         ORDER BY waktu_tutup DESC, t.id_tiket DESC
         LIMIT ?",
        "i", [$batas]);
}

// Tabel ringkas semua tiket (untuk admin & kepala sarpras)
function tabel_semua_tiket($conn, $batas = 50) {
    $baris = db_ambil($conn,
        "SELECT t.id_tiket, t.judul_kerusakan, t.kategori, t.status, t.created_at
         FROM tiket_pengaduan t
         WHERE t.dihapus = 0
         ORDER BY t.created_at DESC, t.id_tiket DESC LIMIT ?",
        "i", [$batas]);
    if (!$baris) {
        echo '<p class="kosong">Belum ada laporan.</p>';
        return;
    }
    echo '<div class="tabel-bungkus"><table><thead><tr><th>#</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th></th></tr></thead><tbody>';
    foreach ($baris as $b) {
        echo '<tr><td>' . (int) $b['id_tiket'] . '</td><td>' . e($b['judul_kerusakan']) . '</td><td>' . e($b['kategori'])
           . '</td><td>' . badge_status($b['status']) . '</td><td>' . e(tgl($b['created_at']))
           . '</td><td><a href="detail_tiket.php?id=' . (int) $b['id_tiket'] . '">Detail</a></td></tr>';
    }
    echo '</tbody></table></div>';
}
?>
