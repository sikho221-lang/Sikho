
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

// Token keamanan form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['csrf_token'];
$pesan = "";
$tipe_pesan = "";

// FUNGSI MEMBERSIHKAN OUTPUT
function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// PROSES TAMBAH, UBAH, DAN HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan kembali dan coba lagi.");
    }

    $aksi = $_POST['aksi'] ?? '';

    // =========================
    // TAMBAH MAHASISWA
    // =========================
    if ($aksi === 'tambah') {

        $nim = trim($_POST['nim'] ?? '');
        $nama = trim($_POST['nama_mahasiswa'] ?? '');
        $jk = $_POST['jenis_kelamin'] ?? '';
        $prodi = trim($_POST['program_studi'] ?? '');
        $angkatan = trim($_POST['angkatan'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (
            $nim === '' || $nama === '' || $jk === '' ||
            $prodi === '' || $angkatan === '' || $email === ''
        ) {
            $pesan = "Semua data wajib diisi!";
            $tipe_pesan = "error";

        } elseif (!in_array($jk, ['L', 'P'], true)) {
            $pesan = "Jenis kelamin tidak valid!";
            $tipe_pesan = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan = "Format email tidak valid!";
            $tipe_pesan = "error";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO mahasiswa
                (nim, nama_mahasiswa, jenis_kelamin, program_studi, angkatan, email)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssss",
                $nim,
                $nama,
                $jk,
                $prodi,
                $angkatan,
                $email
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: mahasiswa.php?status=tambah");
                exit;
            } else {
                $pesan = mysqli_stmt_errno($stmt) == 1062
                    ? "NIM sudah terdaftar!"
                    : "Gagal menambahkan data mahasiswa.";

                $tipe_pesan = "error";
                mysqli_stmt_close($stmt);
            }
        }
    }

    // =========================
    // UBAH MAHASISWA
    // =========================
    elseif ($aksi === 'ubah') {

        $nim_lama = trim($_POST['nim_lama'] ?? '');
        $nim = trim($_POST['nim'] ?? '');
        $nama = trim($_POST['nama_mahasiswa'] ?? '');
        $jk = $_POST['jenis_kelamin'] ?? '';
        $prodi = trim($_POST['program_studi'] ?? '');
        $angkatan = trim($_POST['angkatan'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (
            $nim_lama === '' || $nim === '' || $nama === '' ||
            $jk === '' || $prodi === '' ||
            $angkatan === '' || $email === ''
        ) {
            $pesan = "Semua data wajib diisi!";
            $tipe_pesan = "error";

        } elseif (!in_array($jk, ['L', 'P'], true)) {
            $pesan = "Jenis kelamin tidak valid!";
            $tipe_pesan = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan = "Format email tidak valid!";
            $tipe_pesan = "error";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE mahasiswa SET
                nim = ?,
                nama_mahasiswa = ?,
                jenis_kelamin = ?,
                program_studi = ?,
                angkatan = ?,
                email = ?
                WHERE nim = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssssss",
                $nim,
                $nama,
                $jk,
                $prodi,
                $angkatan,
                $email,
                $nim_lama
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: mahasiswa.php?status=ubah");
                exit;
            } else {
                $pesan = mysqli_stmt_errno($stmt) == 1062
                    ? "NIM sudah digunakan mahasiswa lain!"
                    : "Gagal mengubah data mahasiswa.";

                $tipe_pesan = "error";
                mysqli_stmt_close($stmt);
            }
        }
    }

    // =========================
    // HAPUS MAHASISWA
    // =========================
    elseif ($aksi === 'hapus') {

        $nim = trim($_POST['nim'] ?? '');

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM mahasiswa WHERE nim = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $nim);

        if (mysqli_stmt_execute($stmt)) {

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                mysqli_stmt_close($stmt);
                header("Location: mahasiswa.php?status=hapus");
                exit;
            } else {
                $pesan = "Data mahasiswa tidak ditemukan!";
                $tipe_pesan = "error";
            }

        } else {
            $pesan = "Gagal menghapus data mahasiswa.";
            $tipe_pesan = "error";
        }

        mysqli_stmt_close($stmt);
    }
}

// =========================
// PESAN BERHASIL
// =========================
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'tambah') {
        $pesan = "Data mahasiswa berhasil ditambahkan!";
        $tipe_pesan = "success";
    }

    elseif ($_GET['status'] === 'ubah') {
        $pesan = "Data mahasiswa berhasil diperbarui!";
        $tipe_pesan = "success";
    }

    elseif ($_GET['status'] === 'hapus') {
        $pesan = "Data mahasiswa berhasil dihapus!";
        $tipe_pesan = "success";
    }
}

// =========================
// MODE FORM TAMBAH / UBAH
// =========================
$mode = $_GET['aksi'] ?? '';

$data_edit = [
    'nim' => '',
    'nama_mahasiswa' => '',
    'jenis_kelamin' => '',
    'program_studi' => '',
    'angkatan' => '',
    'email' => ''
];

if ($mode === 'ubah' && isset($_GET['nim'])) {

    $nim_cari = trim($_GET['nim']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM mahasiswa WHERE nim = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $nim_cari);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $data_edit = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$data_edit) {
        $mode = '';
        $pesan = "Data mahasiswa tidak ditemukan!";
        $tipe_pesan = "error";
    }
}

// AMBIL SELURUH DATA MAHASISWA
$query = mysqli_query(
    $conn,
    "SELECT * FROM mahasiswa ORDER BY nim ASC"
);

if (!$query) {
    die("Gagal mengambil data: " . aman(mysqli_error($conn)));
}

$nama_admin = isset($_SESSION['nama'])
    ? $_SESSION['nama']
    : 'Administrator Sistem';

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Mahasiswa | Universitas Cendekia Abditama</title>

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

        <a href="mahasiswa.php" class="active">
            👨‍🎓 <span>Data Mahasiswa</span>
        </a>

        <a href="dosen.php">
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

            <h3>Data Mahasiswa</h3>

            <p>Daftar seluruh mahasiswa terdaftar</p>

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


    <!-- FORM TAMBAH / UBAH -->
    <?php if ($mode === 'tambah' || $mode === 'ubah') { ?>

        <div class="form-card">

            <h3>
                <?php echo $mode === 'tambah'
                    ? '➕ Tambah Mahasiswa'
                    : '✏️ Ubah Data Mahasiswa'; ?>
            </h3>

            <form method="POST" action="mahasiswa.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo aman($token); ?>">

                <input type="hidden" name="aksi"
                       value="<?php echo aman($mode); ?>">

                <?php if ($mode === 'ubah') { ?>

                    <input type="hidden" name="nim_lama"
                           value="<?php echo aman($data_edit['nim']); ?>">

                <?php } ?>

                <div class="form-grid">

                    <div class="form-group">

                        <label>NIM</label>

                        <input
                            type="text"
                            name="nim"
                            placeholder="Masukkan NIM"
                            value="<?php echo aman($data_edit['nim']); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Nama Mahasiswa</label>

                        <input
                            type="text"
                            name="nama_mahasiswa"
                            placeholder="Masukkan nama mahasiswa"
                            value="<?php echo aman($data_edit['nama_mahasiswa']); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Jenis Kelamin</label>

                        <select name="jenis_kelamin" required>

                            <option value="">-- Pilih Jenis Kelamin --</option>

                            <option value="L"
                                <?php echo $data_edit['jenis_kelamin'] === 'L'
                                    ? 'selected' : ''; ?>>
                                Laki-laki
                            </option>

                            <option value="P"
                                <?php echo $data_edit['jenis_kelamin'] === 'P'
                                    ? 'selected' : ''; ?>>
                                Perempuan
                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Program Studi</label>

                        <select name="program_studi" required>

                            <option value="">-- Pilih Program Studi --</option>

                            <?php
                            $daftar_prodi = [
                                'Teknik Informatika',
                                'Sistem Informasi',
                                'Manajemen Informatika'
                            ];

                            foreach ($daftar_prodi as $prodi) {
                            ?>

                                <option value="<?php echo aman($prodi); ?>"
                                    <?php echo $data_edit['program_studi'] === $prodi
                                        ? 'selected' : ''; ?>>

                                    <?php echo aman($prodi); ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Angkatan</label>

                        <input
                            type="number"
                            name="angkatan"
                            placeholder="Contoh: 2025"
                            min="2000"
                            max="2100"
                            value="<?php echo aman($data_edit['angkatan']); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Email</label>

                        <input
                            type="email"
                            name="email"
                            placeholder="Masukkan email"
                            value="<?php echo aman($data_edit['email']); ?>"
                            required
                        >

                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="btn-simpan">
                        💾 Simpan Data
                    </button>

                    <a href="mahasiswa.php" class="btn-batal">
                        Batal
                    </a>

                </div>

            </form>

        </div>

    <?php } ?>


    <!-- TABEL DATA MAHASISWA -->
    <div class="content-card">

        <a href="mahasiswa.php?aksi=tambah" class="btn-tambah">
            + Tambah Mahasiswa
        </a>

        <table>

            <thead>

                <tr>
                    <th>No</th>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Jenis Kelamin</th>
                    <th>Program Studi</th>
                    <th>Angkatan</th>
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

                        <td><?php echo aman($data['nim']); ?></td>

                        <td><?php echo aman($data['nama_mahasiswa']); ?></td>

                        <td>
                            <?php
                            echo $data['jenis_kelamin'] === 'L'
                                ? 'Laki-laki'
                                : ($data['jenis_kelamin'] === 'P'
                                    ? 'Perempuan' : aman($data['jenis_kelamin']));
                            ?>
                        </td>

                        <td><?php echo aman($data['program_studi']); ?></td>

                        <td><?php echo aman($data['angkatan']); ?></td>

                        <td><?php echo aman($data['email']); ?></td>

                        <td>

                            <a
                                href="mahasiswa.php?aksi=ubah&nim=<?php echo urlencode($data['nim']); ?>"
                                class="btn-edit">
                                Ubah
                            </a>

                            <form
                                method="POST"
                                action="mahasiswa.php"
                                style="display:inline;"
                                onsubmit="return confirm('Yakin ingin menghapus mahasiswa <?php echo aman($data['nama_mahasiswa']); ?>?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo aman($token); ?>">

                                <input type="hidden" name="aksi"
                                       value="hapus">

                                <input type="hidden" name="nim"
                                       value="<?php echo aman($data['nim']); ?>">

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
                        <td colspan="8" style="text-align:center;padding:25px;">
                            Belum ada data mahasiswa.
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
