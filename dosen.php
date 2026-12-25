
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

mysqli_set_charset($conn, "utf8mb4");

// TOKEN KEAMANAN
if (empty($_SESSION['csrf_dosen'])) {
    $_SESSION['csrf_dosen'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['csrf_dosen'];

$pesan = "";
$tipe_pesan = "";

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// ==================================
// PROSES TAMBAH, UBAH, DAN HAPUS
// ==================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($token, $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan kembali dan coba lagi.");
    }

    $aksi = $_POST['aksi'] ?? '';

    // TAMBAH DOSEN
    if ($aksi === 'tambah') {

        $nidn = trim($_POST['nidn'] ?? '');
        $nama = trim($_POST['nama_dosen'] ?? '');
        $bidang = trim($_POST['bidang_keahlian'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nidn === '' || $nama === '' || $bidang === '' || $email === '') {

            $pesan = "Semua data wajib diisi!";
            $tipe_pesan = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $pesan = "Format email tidak valid!";
            $tipe_pesan = "error";

        } else {

            try {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO dosen
                    (nidn, nama_dosen, bidang_keahlian, email)
                    VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssss",
                    $nidn,
                    $nama,
                    $bidang,
                    $email
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header("Location: dosen.php?status=tambah");
                exit;

            } catch (mysqli_sql_exception $e) {

                $pesan = $e->getCode() == 1062
                    ? "NIDN atau email sudah terdaftar!"
                    : "Gagal menambahkan dosen: " . $e->getMessage();

                $tipe_pesan = "error";
            }
        }
    }

    // UBAH DOSEN
    elseif ($aksi === 'ubah') {

        $nidn_lama = trim($_POST['nidn_lama'] ?? '');
        $nidn = trim($_POST['nidn'] ?? '');
        $nama = trim($_POST['nama_dosen'] ?? '');
        $bidang = trim($_POST['bidang_keahlian'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (
            $nidn_lama === '' || $nidn === '' ||
            $nama === '' || $bidang === '' || $email === ''
        ) {

            $pesan = "Semua data wajib diisi!";
            $tipe_pesan = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $pesan = "Format email tidak valid!";
            $tipe_pesan = "error";

        } else {

            try {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE dosen SET
                    nidn = ?,
                    nama_dosen = ?,
                    bidang_keahlian = ?,
                    email = ?
                    WHERE nidn = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssss",
                    $nidn,
                    $nama,
                    $bidang,
                    $email,
                    $nidn_lama
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header("Location: dosen.php?status=ubah");
                exit;

            } catch (mysqli_sql_exception $e) {

                $pesan = $e->getCode() == 1062
                    ? "NIDN atau email sudah digunakan dosen lain!"
                    : "Gagal mengubah data: " . $e->getMessage();

                $tipe_pesan = "error";
            }
        }
    }

    // HAPUS DOSEN
    elseif ($aksi === 'hapus') {

        $nidn = trim($_POST['nidn'] ?? '');

        try {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM dosen WHERE nidn = ?"
            );

            mysqli_stmt_bind_param($stmt, "s", $nidn);
            mysqli_stmt_execute($stmt);

            $terhapus = mysqli_stmt_affected_rows($stmt);

            mysqli_stmt_close($stmt);

            if ($terhapus > 0) {
                header("Location: dosen.php?status=hapus");
                exit;
            } else {
                $pesan = "Data dosen tidak ditemukan!";
                $tipe_pesan = "error";
            }

        } catch (mysqli_sql_exception $e) {

            $pesan = "Data dosen tidak dapat dihapus. Periksa apakah dosen masih digunakan pada data lain.";
            $tipe_pesan = "error";
        }
    }
}

// ==================================
// NOTIFIKASI
// ==================================

if (isset($_GET['status'])) {

    if ($_GET['status'] === 'tambah') {
        $pesan = "Data dosen berhasil ditambahkan!";
        $tipe_pesan = "success";
    }

    if ($_GET['status'] === 'ubah') {
        $pesan = "Data dosen berhasil diperbarui!";
        $tipe_pesan = "success";
    }

    if ($_GET['status'] === 'hapus') {
        $pesan = "Data dosen berhasil dihapus!";
        $tipe_pesan = "success";
    }
}

// ==================================
// FORM TAMBAH DAN EDIT
// ==================================

$mode = $_GET['aksi'] ?? '';

$data_edit = [
    'nidn' => '',
    'nama_dosen' => '',
    'bidang_keahlian' => '',
    'email' => ''
];

if ($mode === 'ubah' && isset($_GET['nidn'])) {

    $nidn_cari = trim($_GET['nidn']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM dosen WHERE nidn = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $nidn_cari);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $data_edit = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$data_edit) {
        $mode = '';
        $pesan = "Data dosen tidak ditemukan!";
        $tipe_pesan = "error";
    }
}

// ==================================
// PENCARIAN DATA
// ==================================

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $keyword = "%" . $cari . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM dosen
        WHERE nidn LIKE ?
        OR nama_dosen LIKE ?
        OR bidang_keahlian LIKE ?
        ORDER BY nidn ASC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $keyword,
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);

} else {

    $query = mysqli_query(
        $conn,
        "SELECT * FROM dosen ORDER BY nidn ASC"
    );
}

if (!$query) {
    die("Gagal mengambil data dosen: " . aman(mysqli_error($conn)));
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Dosen | Universitas Cendekia Abditama</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    background: #fff1f7;
    color: #4b2940;
    font-size: 16px;
}

/* SIDEBAR */
.sidebar {
    width: 255px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: linear-gradient(180deg, #9d174d, #831843);
    color: white;
    padding: 20px 0;
    overflow-y: auto;
}

.sidebar-logo {
    padding: 15px 15px 25px;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,.15);
    margin-bottom: 20px;
}

.logo-uca {
    width: 100px;
    height: 100px;
    object-fit: contain;
    margin-bottom: 10px;
}

.sidebar-logo h2 {
    font-size: 19px;
    line-height: 1.5;
}

.sidebar-logo p {
    font-size: 15px;
    color: #fce7f3;
    margin-top: 6px;
}

.sidebar-menu {
    padding: 0 12px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px;
    margin-bottom: 7px;
    color: #fce7f3;
    text-decoration: none;
    font-size: 16px;
    border-radius: 8px;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: #ec4899;
    color: white;
    font-weight: bold;
}

/* KONTEN */
.main-content {
    margin-left: 255px;
    padding: 25px;
    min-height: 100vh;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 15px;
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
    background: white;
    padding: 13px 17px;
    border: 1px solid #fbcfe8;
    border-radius: 8px;
    font-size: 16px;
}

.content-card,
.form-card {
    background: white;
    border-radius: 12px;
    padding: 22px;
    border: 1px solid #fbcfe8;
    margin-bottom: 20px;
    overflow-x: auto;
    box-shadow: 0 4px 12px rgba(190,24,93,.06);
}

/* TOMBOL */
.btn-tambah {
    background: #db2777;
    color: white;
    padding: 12px 18px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 16px;
    display: inline-block;
    margin-bottom: 20px;
}

.btn-tambah:hover {
    background: #9d174d;
}

.btn-edit {
    color: #be185d;
    text-decoration: none;
    margin-right: 10px;
    font-weight: 600;
    font-size: 15px;
}

.btn-hapus {
    background: none;
    border: none;
    color: #e11d48;
    cursor: pointer;
    font-size: 15px;
    font-weight: 600;
}

/* PENCARIAN */
.search-box {
    display: flex;
    gap: 8px;
    margin-bottom: 18px;
    max-width: 500px;
}

.search-box input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #f9a8d4;
    border-radius: 7px;
    outline: none;
    font-size: 15px;
}

.search-box button {
    background: #db2777;
    color: white;
    border: none;
    padding: 12px 18px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 15px;
}

.search-box button:hover {
    background: #9d174d;
}

/* TABEL */
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

th, td {
    padding: 15px 13px;
    text-align: left;
    font-size: 15px;
    border-bottom: 1px solid #fce7f3;
}

th {
    background: #fce7f3;
    color: #831843;
    font-weight: 700;
}

tr:hover td {
    background: #fdf2f8;
}

/* FORM */
.form-card h3 {
    color: #9d174d;
    margin-bottom: 20px;
    font-size: 23px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    font-size: 15px;
    font-weight: 600;
    color: #831843;
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 13px;
    border: 1px solid #f9a8d4;
    border-radius: 7px;
    font-size: 15px;
    outline: none;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #db2777;
}

.form-actions {
    margin-top: 22px;
    display: flex;
    gap: 10px;
}

.btn-simpan {
    background: #db2777;
    color: white;
    padding: 12px 22px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 15px;
}

.btn-simpan:hover {
    background: #9d174d;
}

.btn-batal {
    background: #831843;
    color: white;
    padding: 12px 22px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 15px;
}

/* NOTIFIKASI */
.alert {
    padding: 14px 17px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 15px;
}

.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.footer {
    text-align: center;
    padding: 25px;
    font-size: 14px;
    color: #806579;
}

/* RESPONSIVE */
@media(max-width:700px) {
    .sidebar {
        width: 70px;
    }

    .logo-uca {
        width: 45px;
        height: 45px;
    }

    .sidebar-logo h2,
    .sidebar-logo p,
    .sidebar-menu a span {
        display: none;
    }

    .sidebar-menu a {
        justify-content: center;
        padding: 14px 5px;
    }

    .main-content {
        margin-left: 70px;
        padding: 15px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .top-bar {
        flex-wrap: wrap;
        gap: 10px;
    }

    .page-title h3 {
        font-size: 23px;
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
             alt="Logo UCA">

        <h2>
            UNIVERSITAS<br>
            CENDEKIA ABDITAMA
        </h2>

        <p>Sistem Informasi Akademik</p>

    </div>

    <nav class="sidebar-menu">
        <a href="index.php">
            📊 <span>Dashboard</span>
        </a>

        <a href="mahasiswa.php">
            👨‍🎓 <span>Data Mahasiswa</span>
        </a>

        <a href="dosen.php" class="active">
            👨‍🏫 <span>Data Dosen</span>
        </a>

        <a href="matakuliah.php">
            📚 <span>Mata Kuliah</span>
        </a>

        <a href="krs.php">
            📋 <span>Data KRS</span>
        </a>

        <a href="laporan.php">
            📄 <span>Laporan</span>
        </a>

    </nav>

</div>


<!-- KONTEN UTAMA -->

<div class="main-content">

    <div class="top-bar">

        <div class="page-title">
            <h3>Data Dosen</h3>
            <p>Daftar seluruh dosen pengajar Universitas Cendekia Abditama</p>
        </div>

        <div class="date-box">
            📅 <?php echo date('d F Y'); ?>
        </div>

    </div>


    <!-- NOTIFIKASI -->

    <?php if ($pesan !== '') { ?>

        <div class="alert <?php echo aman($tipe_pesan); ?>">
            <?php echo aman($pesan); ?>
        </div>

    <?php } ?>


    <!-- FORM TAMBAH DAN EDIT -->

    <?php if ($mode === 'tambah' || $mode === 'ubah') { ?>

        <div class="form-card">

            <h3>
                <?php
                echo $mode === 'tambah'
                    ? '➕ Tambah Dosen'
                    : '✏️ Ubah Data Dosen';
                ?>
            </h3>

            <form method="POST" action="dosen.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo aman($token); ?>">

                <input type="hidden" name="aksi"
                       value="<?php echo aman($mode); ?>">

                <?php if ($mode === 'ubah') { ?>

                    <input type="hidden" name="nidn_lama"
                           value="<?php echo aman($data_edit['nidn']); ?>">

                <?php } ?>

                <div class="form-grid">

                    <div class="form-group">

                        <label>NIDN</label>

                        <input
                            type="text"
                            name="nidn"
                            placeholder="Masukkan NIDN"
                            value="<?php echo aman($data_edit['nidn']); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Nama Dosen</label>

                        <input
                            type="text"
                            name="nama_dosen"
                            placeholder="Masukkan nama dosen"
                            value="<?php echo aman($data_edit['nama_dosen']); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Bidang Keahlian</label>

                        <input
                            type="text"
                            name="bidang_keahlian"
                            placeholder="Contoh: Pemrograman Web"
                            value="<?php echo aman($data_edit['bidang_keahlian']); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Email</label>

                        <input
                            type="email"
                            name="email"
                            placeholder="Masukkan email dosen"
                            value="<?php echo aman($data_edit['email']); ?>"
                            required
                        >

                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="btn-simpan">
                        💾 Simpan Data
                    </button>

                    <a href="dosen.php" class="btn-batal">
                        Batal
                    </a>

                </div>

            </form>

        </div>

    <?php } ?>


    <!-- TABEL DOSEN -->

    <div class="content-card">

        <a href="dosen.php?aksi=tambah" class="btn-tambah">
            + Tambah Dosen
        </a>

        <!-- PENCARIAN -->

        <form method="GET" action="dosen.php" class="search-box">

            <input
                type="text"
                name="cari"
                placeholder="Cari NIDN, nama, atau bidang keahlian..."
                value="<?php echo aman($cari); ?>"
            >

            <button type="submit">
                Cari
            </button>

            <?php if ($cari !== '') { ?>

                <a href="dosen.php" class="reset">
                    Reset
                </a>

            <?php } ?>

        </form>


        <table>

            <thead>

                <tr>
                    <th>No</th>
                    <th>NIDN</th>
                    <th>Nama Dosen</th>
                    <th>Bidang Keahlian</th>
                    <th>Email</th>
                    <th>Aksi</th>
                </tr>

            </thead>

            <tbody>

                <?php

                $no = 1;

                if (mysqli_num_rows($query) > 0) {

                    while ($data = mysqli_fetch_assoc($query)) {

                ?>

                    <tr>

                        <td><?php echo $no++; ?></td>

                        <td><?php echo aman($data['nidn']); ?></td>

                        <td><?php echo aman($data['nama_dosen']); ?></td>

                        <td><?php echo aman($data['bidang_keahlian']); ?></td>

                        <td><?php echo aman($data['email']); ?></td>

                        <td>

                            <a
                                href="dosen.php?aksi=ubah&nidn=<?php echo urlencode($data['nidn']); ?>"
                                class="btn-edit">
                                Ubah
                            </a>

                            <form
                                method="POST"
                                action="dosen.php"
                                style="display:inline;"
                                onsubmit="return confirm('Yakin ingin menghapus dosen <?php echo aman($data['nama_dosen']); ?>?');">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo aman($token); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="hapus"
                                >

                                <input
                                    type="hidden"
                                    name="nidn"
                                    value="<?php echo aman($data['nidn']); ?>"
                                >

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
                        <td colspan="6" style="text-align:center;padding:25px;">
                            Data dosen tidak ditemukan.
                        </td>
                    </tr>

                <?php } ?>

            </tbody>

        </table>

    </div>


    <div class="footer">

        © <?php echo date('Y'); ?>
        Universitas Cendekia Abditama.
        Sistem Informasi Akademik.

    </div>

</div>

</body>
</html>
