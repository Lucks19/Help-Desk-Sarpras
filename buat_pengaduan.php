<?php
require_once 'session_guard.php';
require_once 'koneksi.php';
require_once 'fungsi.php';
check_role(['pelapor']); // Hanya pelapor yang boleh membuat laporan

$error = "";
$isi = ['kategori' => '', 'lokasi' => '', 'judul' => '', 'deskripsi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kalau kiriman melebihi batas server, PHP mengosongkan $_POST
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $error = "Ukuran kiriman terlalu besar. Foto maksimal 25 MB.";
    } else {
        $isi['kategori']  = $_POST['kategori'] ?? '';
        $isi['lokasi']    = trim($_POST['lokasi'] ?? '');
        $isi['judul']     = trim($_POST['judul'] ?? '');
        $isi['deskripsi'] = trim($_POST['deskripsi'] ?? '');

        if (!in_array($isi['kategori'], daftar_kategori(), true)) {
            $error = "Pilih kategori laporan.";
        } elseif ($isi['lokasi'] === '' || $isi['judul'] === '' || $isi['deskripsi'] === '') {
            $error = "Lokasi, judul, dan catatan wajib diisi.";
        } elseif (mb_strlen($isi['judul']) > 100 || mb_strlen($isi['lokasi']) > 100) {
            $error = "Judul dan lokasi maksimal 100 karakter.";
        }

        // Foto bersifat opsional
        $nama_foto = null;
        if ($error === "" && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
            $hasil = simpan_foto($_FILES['foto']);
            if ($hasil['ok']) {
                $nama_foto = $hasil['nama'];
            } else {
                $error = $hasil['pesan'];
            }
        }

        if ($error === "") {
            mysqli_begin_transaction($conn);
            try {
                db_jalankan($conn,
                    "INSERT INTO tiket_pengaduan
                        (id_pelapor, kategori, judul_kerusakan, deskripsi, lokasi_fasilitas, foto_bukti, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'Pending')",
                    "isssss",
                    [$_SESSION['id_user'], $isi['kategori'], $isi['judul'], $isi['deskripsi'], $isi['lokasi'], $nama_foto]);
                $id_baru = mysqli_insert_id($conn);
                catat_riwayat($conn, $id_baru, $_SESSION['id_user'], null, 'Pending', 'Laporan dibuat oleh pelapor');
                mysqli_commit($conn);

                set_flash('sukses', 'Laporan berhasil dikirim dan menunggu pemeriksaan admin.');
                header("Location: dashboard_pelapor.php");
                exit;
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                $error = "Laporan gagal disimpan. Coba lagi.";
            }
        }
    }
}

render_atas('Buat Pengaduan');
?>
<h1>Buat Pengaduan</h1>
<p class="redup">Laporkan kerusakan fasilitas sekolah. Laporan akan diperiksa admin, lalu Kepala Sarpras.</p>

<?php if ($error !== ""): ?>
    <div class="flash error"><?= e($error); ?></div>
<?php endif; ?>

<form class="form-kartu form-lebar" method="post" action="buat_pengaduan.php" enctype="multipart/form-data">
    <div class="form-dua">
        <!-- KIRI: data laporan -->
        <div>
            <label for="kategori">Kategori laporan</label>
            <select id="kategori" name="kategori" required>
                <option value="">-- pilih kategori --</option>
                <?php foreach (daftar_kategori() as $k): ?>
                    <option value="<?= e($k); ?>" <?= $isi['kategori'] === $k ? 'selected' : ''; ?>><?= e($k); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="lokasi">Lokasi / fasilitas</label>
            <input type="text" id="lokasi" name="lokasi" maxlength="100" required
                   placeholder="Contoh: Ruang XI PPLG 2, proyektor"
                   value="<?= e($isi['lokasi']); ?>">

            <label for="judul">Judul laporan</label>
            <input type="text" id="judul" name="judul" maxlength="100" required
                   placeholder="Contoh: Proyektor tidak menyala"
                   value="<?= e($isi['judul']); ?>">

            <label for="deskripsi">Catatan / deskripsi kerusakan</label>
            <textarea id="deskripsi" name="deskripsi" rows="6" required
                      placeholder="Ceritakan kerusakannya sejelas mungkin"><?= e($isi['deskripsi']); ?></textarea>
        </div>

        <!-- KANAN: bukti foto keluhan -->
        <div>
            <label for="foto">Bukti Foto Keluhan</label>
            <div class="kotak-foto">
                <img id="pratinjau" class="pratinjau" alt="Pratinjau foto" hidden>
                <p id="petunjuk-foto" class="redup">Belum ada foto dipilih.</p>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>
            <small class="redup">Opsional. Maksimal 25 MB. Format: JPG, PNG, WEBP, atau GIF.</small>
        </div>
    </div>

    <div class="baris-tombol">
        <button type="submit" class="btn btn-aksen">Kirim Laporan</button>
        <a class="btn btn-garis" href="dashboard_pelapor.php">Batal</a>
    </div>
</form>

<script>
// Cek ukuran foto di browser + tampilkan pratinjau (server tetap mengecek lagi)
var inputFoto = document.getElementById('foto');
var gambar    = document.getElementById('pratinjau');
var petunjuk  = document.getElementById('petunjuk-foto');
inputFoto.addEventListener('change', function () {
    var f = this.files[0];
    if (!f) { gambar.hidden = true; petunjuk.hidden = false; return; }
    if (f.size > 25 * 1024 * 1024) {
        alert('Foto terlalu besar. Maksimal 25 MB.');
        this.value = '';
        gambar.hidden = true; petunjuk.hidden = false;
        return;
    }
    gambar.src = URL.createObjectURL(f);
    gambar.hidden = false;
    petunjuk.hidden = true;
});
</script>
<?php render_bawah(); ?>
