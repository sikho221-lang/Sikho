
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

// TOKEN KEAMANAN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pesan = '';
$tipe_pesan = 'success';
$edit_data = null;

// FUNGSI ESCAPE
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// PROSES TAMBAH, UBAH, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $aksi = $_POST['aksi'] ?? '';

    // HAPUS DATA
    if ($aksi === 'hapus') {

        $id = (int)($_POST['id_krs'] ?? 0);

        $stmt = mysqli_prepare($conn, "DELETE FROM krs WHERE id_krs = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data KRS berhasil dihapus.";
        } else {
            $pesan = "Data KRS gagal dihapus: " . mysqli_stmt_error($stmt);
            $tipe_pesan = 'error';
        }

        mysqli_stmt_close($stmt);
    }

    // TAMBAH DAN UBAH DATA
    elseif ($aksi === 'simpan') {

        $id = (int)($_POST['id_krs'] ?? 0);
        $nim = trim($_POST['nim'] ?? '');
        $kode_mk = trim($_POST['kode_mk'] ?? '');
        $tahun_ajaran = trim($_POST['tahun_ajaran'] ?? '');
        $nilai_angka = trim($_POST['nilai_angka'] ?? '');
        $nilai_huruf = trim($_POST['nilai_huruf'] ?? '');
        $tanggal_pengambilan = trim($_POST['tanggal_pengambilan'] ?? '');

        $tanggal_valid = DateTime::createFromFormat('!Y-m-d', $tanggal_pengambilan);

        if (
            $nim === '' ||
            $kode_mk === '' ||
            !preg_match('/^\d{4}\/\d{4}$/', $tahun_ajaran) ||
            !is_numeric($nilai_angka) ||
            $nilai_angka < 0 ||
            $nilai_angka > 100 ||
            !in_array($nilai_huruf, ['A', 'B', 'C', 'D', 'E'], true) ||
            !$tanggal_valid ||
            $tanggal_valid->format('Y-m-d') !== $tanggal_pengambilan
        ) {
            $pesan = "Periksa kembali data yang dimasukkan.";
            $tipe_pesan = 'error';
        } else {

            if ($id > 0) {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE krs SET
                    nim = ?,
                    kode_mk = ?,
                    tahun_ajaran = ?,
                    nilai_angka = ?,
                    nilai_huruf = ?,
                    tanggal_pengambilan = ?
                    WHERE id_krs = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssdssi",
                    $nim,
                    $kode_mk,
                    $tahun_ajaran,
                    $nilai_angka,
                    $nilai_huruf,
                    $tanggal_pengambilan,
                    $id
                );

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO krs
                    (nim, kode_mk, tahun_ajaran, nilai_angka, nilai_huruf, tanggal_pengambilan)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssdss",
                    $nim,
                    $kode_mk,
                    $tahun_ajaran,
                    $nilai_angka,
                    $nilai_huruf,
                    $tanggal_pengambilan
                );
            }

            if (mysqli_stmt_execute($stmt)) {
                $pesan = $id > 0
                    ? "Data KRS berhasil diperbarui."
                    : "Data KRS berhasil ditambahkan.";
            } else {
                $pesan = "Gagal menyimpan data: " . mysqli_stmt_error($stmt);
                $tipe_pesan = 'error';
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {

    $id_edit = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM krs WHERE id_krs = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_edit);
    mysqli_stmt_execute($stmt);

    $hasil_edit = mysqli_stmt_get_result($stmt);
    $edit_data = mysqli_fetch_assoc($hasil_edit);

    mysqli_stmt_close($stmt);
}

// DATA MAHASISWA
$mahasiswa = mysqli_query(
    $conn,
    "SELECT nim, nama_mahasiswa FROM mahasiswa ORDER BY nama_mahasiswa ASC"
);

// DATA MATA KULIAH
$matakuliah = mysqli_query(
    $conn,
    "SELECT kode_mk, nama_mk FROM mata_kuliah ORDER BY nama_mk ASC"
);

// PENCARIAN DATA
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $keyword = "%$cari%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT k.*, m.nama_mahasiswa, mk.nama_mk
         FROM krs k
         LEFT JOIN mahasiswa m ON k.nim = m.nim
         LEFT JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
         WHERE k.nim LIKE ?
         OR m.nama_mahasiswa LIKE ?
         OR k.kode_mk LIKE ?
         OR mk.nama_mk LIKE ?
         OR k.tahun_ajaran LIKE ?
         ORDER BY k.id_krs DESC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);

} else {

    $query = mysqli_query(
        $conn,
        "SELECT k.*, m.nama_mahasiswa, mk.nama_mk
         FROM krs k
         LEFT JOIN mahasiswa m ON k.nim = m.nim
         LEFT JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
         ORDER BY k.id_krs DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data KRS | Sistem Informasi Akademik</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: #fff1f7;
            display: flex;
            min-height: 100vh;
            color: #4b2940;
            font-size: 16px;
        }

        /* SIDEBAR */
        .sidebar {
            width: 255px;
            background: linear-gradient(180deg, #9d174d, #831843);
            position: fixed;
            height: 100vh;
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar-logo {
            text-align: center;
            padding: 10px 15px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            margin-bottom: 20px;
        }

        .logo-uca {
            width: 100px;
            height: 100px;
            object-fit: contain;
            margin-bottom: 10px;
        }

        .sidebar-logo h2 {
            color: white;
            font-size: 19px;
            line-height: 1.4;
        }

        .sidebar-logo p {
            color: #fce7f3;
            font-size: 15px;
            margin-top: 7px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #fce7f3;
            text-decoration: none;
            font-size: 16px;
            margin-bottom: 4px;
        }

        .sidebar-menu a:hover {
            background: #be185d;
            color: white;
        }

        .sidebar-menu a.active {
            background: #ec4899;
            color: white;
            border-left: 4px solid #fbcfe8;
        }

        /* KONTEN */
        .main-content {
            flex: 1;
            margin-left: 255px;
            padding: 25px 30px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-title h3 {
            font-size: 28px;
            color: #831843;
        }

        .page-title p {
            font-size: 16px;
            color: #806579;
            margin-top: 5px;
        }

        .date-box {
            font-size: 16px;
            color: #831843;
            background: white;
            padding: 12px 16px;
            border-radius: 7px;
            border: 1px solid #fbcfe8;
        }

        .content-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #fbcfe8;
            box-shadow: 0 2px 8px rgba(190,24,93,0.06);
            margin-bottom: 20px;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .content-header h3 {
            color: #831843;
            font-size: 21px;
        }

        .btn-tambah {
            background: #db2777;
            color: white;
            padding: 12px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 16px;
            border: none;
            cursor: pointer;
        }

        .btn-tambah:hover {
            background: #9d174d;
        }

        .search-box {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }

        .search-box input {
            padding: 12px;
            border: 1px solid #f9a8d4;
            border-radius: 6px;
            width: 320px;
            max-width: 100%;
            font-size: 15px;
        }

        .btn-cari {
            background: #be185d;
            color: white;
            border: none;
            padding: 12px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-cari:hover {
            background: #831843;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            font-size: 15px;
            border-bottom: 1px solid #fce7f3;
        }

        th {
            background: #fce7f3;
            color: #831843;
            font-weight: 700;
        }

        tr:hover {
            background: #fdf2f8;
        }

        .btn-edit {
            color: #be185d;
            text-decoration: none;
            margin-right: 10px;
            font-weight: 600;
            font-size: 15px;
        }

        .btn-hapus {
            color: #e11d48;
            text-decoration: none;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
        }

        /* FORM */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 16px;
            font-weight: 600;
            color: #831843;
        }

        .form-group input,
        .form-group select {
            padding: 13px;
            border: 1px solid #f9a8d4;
            border-radius: 6px;
            outline: none;
            width: 100%;
            font-size: 15px;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #db2777;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-simpan {
            background: #db2777;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-simpan:hover {
            background: #9d174d;
        }

        .btn-batal {
            background: #831843;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 15px;
        }

        .alert {
            padding: 14px 17px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 15px;
        }

        .alert.success {
            background: #dcfce7;
            color: #166534;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .nilai {
            font-weight: 600;
            color: #831843;
        }

        /* RESPONSIVE */
        @media(max-width: 700px) {
            .sidebar {
                width: 70px;
            }

            .sidebar-logo {
                padding: 10px 5px;
            }

            .logo-uca {
                width: 45px;
                height: 45px;
            }

            .sidebar-logo h2,
            .sidebar-logo p {
                display: none;
            }

            .sidebar-menu a {
                font-size: 0;
                justify-content: center;
                padding: 15px 5px;
            }

            .main-content {
                margin-left: 70px;
                padding: 15px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .top-bar {
                align-items: flex-start;
                gap: 10px;
            }

            .search-box input {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">

    <div class="sidebar-logo">
        <img src="assets/image/Logo.ping"
             class="logo-uca"
             alt="Logo Universitas Cendekia Abditama">

        <h2>UNIVERSITAS CENDEKIA ABDITAMA</h2>
        <p>Sistem Informasi Akademik</p>
    </div>

    <nav class="sidebar-menu">
        <a href="index.php">📊 Dashboard</a>
        <a href="mahasiswa.php">👨‍🎓 Data Mahasiswa</a>
        <a href="dosen.php">👨‍🏫 Data Dosen</a>
        <a href="matakuliah.php">📖 Mata Kuliah</a>
        <a href="krs.php" class="active">📋 Data KRS</a>
        <a href="laporan.php">📄 Laporan</a>
    </nav>

</div>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="top-bar">
        <div class="page-title">
            <h3>Data KRS</h3>
            <p>Daftar Kartu Rencana Studi Mahasiswa</p>
        </div>

        <div class="date-box">
            <?php echo date('d F Y'); ?>
        </div>
    </div>

    <?php if ($pesan !== '') { ?>
        <div class="alert <?php echo e($tipe_pesan); ?>">
            <?php echo e($pesan); ?>
        </div>
    <?php } ?>

    <!-- FORM TAMBAH / EDIT -->
    <?php if (isset($_GET['tambah']) || isset($_GET['edit'])) { ?>

        <div class="content-card">

            <div class="content-header">
                <h3>
                    <?php echo $edit_data ? 'Ubah Data KRS' : 'Tambah Data KRS'; ?>
                </h3>
            </div>

            <?php if (!$edit_data && isset($_GET['edit'])) { ?>
                <div class="alert error">Data KRS tidak ditemukan.</div>
            <?php } else { ?>

            <form method="POST" action="krs.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                <input type="hidden" name="aksi" value="simpan">

                <input type="hidden" name="id_krs"
                       value="<?php echo e($edit_data['id_krs'] ?? 0); ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>NIM - Nama Mahasiswa</label>

                        <select name="nim" required>
                            <option value="">-- Pilih Mahasiswa --</option>

                            <?php while ($m = mysqli_fetch_assoc($mahasiswa)) { ?>
                                <option value="<?php echo e($m['nim']); ?>"
                                    <?php echo (($edit_data['nim'] ?? '') == $m['nim']) ? 'selected' : ''; ?>>
                                    <?php echo e($m['nim'] . ' - ' . $m['nama_mahasiswa']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Kode Mata Kuliah</label>

                        <select name="kode_mk" required>
                            <option value="">-- Pilih Mata Kuliah --</option>

                            <?php while ($mk = mysqli_fetch_assoc($matakuliah)) { ?>
                                <option value="<?php echo e($mk['kode_mk']); ?>"
                                    <?php echo (($edit_data['kode_mk'] ?? '') == $mk['kode_mk']) ? 'selected' : ''; ?>>
                                    <?php echo e($mk['kode_mk'] . ' - ' . $mk['nama_mk']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tahun Ajaran</label>
                        <input type="text"
                               name="tahun_ajaran"
                               placeholder="Contoh: 2026/2027"
                               pattern="[0-9]{4}/[0-9]{4}"
                               value="<?php echo e($edit_data['tahun_ajaran'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Tanggal Pengambilan</label>
                        <input type="date"
                               name="tanggal_pengambilan"
                               value="<?php echo e($edit_data['tanggal_pengambilan'] ?? date('Y-m-d')); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Nilai Angka</label>
                        <input type="number"
                               name="nilai_angka"
                               min="0"
                               max="100"
                               step="0.01"
                               placeholder="0 - 100"
                               value="<?php echo e($edit_data['nilai_angka'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Nilai Huruf</label>

                        <select name="nilai_huruf" required>
                            <option value="">-- Pilih Nilai --</option>

                            <?php foreach (['A','B','C','D','E'] as $nilai) { ?>
                                <option value="<?php echo $nilai; ?>"
                                    <?php echo (($edit_data['nilai_huruf'] ?? '') == $nilai) ? 'selected' : ''; ?>>
                                    <?php echo $nilai; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-simpan">
                        💾 Simpan Data
                    </button>

                    <a href="krs.php" class="btn-batal">
                        Batal
                    </a>
                </div>

            </form>

            <?php } ?>

        </div>

    <?php } ?>

    <!-- TABEL DATA KRS -->
    <div class="content-card">

        <div class="content-header">
            <h3>📋 Daftar Kartu Rencana Studi</h3>

            <a href="krs.php?tambah=1" class="btn-tambah">
                + Tambah KRS
            </a>
        </div>

        <!-- PENCARIAN -->
        <form method="GET" class="search-box">

            <input type="text"
                   name="cari"
                   placeholder="Cari NIM, nama, atau mata kuliah..."
                   value="<?php echo e($cari); ?>">

            <button type="submit" class="btn-cari">
                Cari
            </button>
        </form>

        <div class="table-responsive">

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>Tahun Ajaran</th>
                        <th>Nilai Angka</th>
                        <th>Nilai Huruf</th>
                        <th>Tanggal Pengambilan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $no = 1;

                    if ($query && mysqli_num_rows($query) > 0) {

                        while ($data = mysqli_fetch_assoc($query)) {
                    ?>

                        <tr>
                            <td><?php echo $no++; ?></td>

                            <td><?php echo e($data['nim']); ?></td>

                            <td><?php echo e($data['nama_mahasiswa'] ?? '-'); ?></td>

                            <td><?php echo e($data['kode_mk']); ?></td>

                            <td><?php echo e($data['nama_mk'] ?? '-'); ?></td>

                            <td><?php echo e($data['tahun_ajaran']); ?></td>

                            <td class="nilai">
                                <?php echo e($data['nilai_angka']); ?>
                            </td>

                            <td class="nilai">
                                <?php echo e($data['nilai_huruf']); ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($data['tanggal_pengambilan'])
                                    ? e(date('d-m-Y', strtotime($data['tanggal_pengambilan'])))
                                    : '-';
                                ?>
                            </td>

                            <td>
                                <a href="krs.php?edit=<?php echo (int)$data['id_krs']; ?>"
                                   class="btn-edit">
                                    Ubah
                                </a>

                                <form method="POST"
                                      action="krs.php"
                                      style="display:inline;"
                                      onsubmit="return confirm('Yakin ingin menghapus data KRS ini?');">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?php echo e($_SESSION['csrf_token']); ?>">

                                    <input type="hidden"
                                           name="aksi"
                                           value="hapus">

                                    <input type="hidden"
                                           name="id_krs"
                                           value="<?php echo (int)$data['id_krs']; ?>">

                                    <button type="submit" class="btn-hapus">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>

                    <?php
                        }

                    } else {
                    ?>

                        <tr>
                            <td colspan="10" style="text-align:center;padding:25px;">
                                Data KRS belum tersedia.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

</body>
</html>
