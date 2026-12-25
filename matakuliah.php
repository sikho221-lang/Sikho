
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';
mysqli_set_charset($conn, "utf8mb4");

// TOKEN KEAMANAN
if (empty($_SESSION['csrf_mk'])) {
    $_SESSION['csrf_mk'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_mk'];

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

$pesan = "";
$tipe_pesan = "";

// PROSES TAMBAH, UBAH, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($token, $_POST['csrf_token'])
    ) {
        die("Permintaan tidak valid. Silakan kembali dan coba lagi.");
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'ubah') {

        $kode = trim($_POST['kode_mk'] ?? '');
        $nama = trim($_POST['nama_mk'] ?? '');
        $sks = (int)($_POST['sks'] ?? 0);
        $semester = (int)($_POST['semester'] ?? 0);
        $nidn = trim($_POST['nidn'] ?? '');

        if ($kode === '' || $nama === '' || $nidn === '') {
            $pesan = "Semua data wajib diisi!";
            $tipe_pesan = "error";

        } elseif ($sks < 1 || $sks > 6) {
            $pesan = "Jumlah SKS harus antara 1 sampai 6!";
            $tipe_pesan = "error";

        } elseif ($semester < 1 || $semester > 14) {
            $pesan = "Semester harus antara 1 sampai 14!";
            $tipe_pesan = "error";

        } else {

            try {

                if ($aksi === 'tambah') {

                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO mata_kuliah
                        (kode_mk, nama_mk, sks, semester, nidn)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssiis",
                        $kode,
                        $nama,
                        $sks,
                        $semester,
                        $nidn
                    );

                } else {

                    $kode_lama = trim($_POST['kode_lama'] ?? '');

                    if ($kode_lama === '') {
                        throw new Exception("Kode mata kuliah lama tidak ditemukan.");
                    }

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE mata_kuliah SET
                        kode_mk = ?,
                        nama_mk = ?,
                        sks = ?,
                        semester = ?,
                        nidn = ?
                        WHERE kode_mk = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssiiss",
                        $kode,
                        $nama,
                        $sks,
                        $semester,
                        $nidn,
                        $kode_lama
                    );
                }

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                header(
                    "Location: matakuliah.php?status=" .
                    ($aksi === 'tambah' ? 'tambah' : 'ubah')
                );
                exit;

            } catch (Throwable $e) {

                $kode_error = $e instanceof mysqli_sql_exception
                    ? $e->getCode()
                    : 0;

                if ($kode_error == 1062) {
                    $pesan = "Kode mata kuliah sudah terdaftar!";
                } elseif ($kode_error == 1452) {
                    $pesan = "NIDN dosen tidak ditemukan. Periksa data dosen!";
                } else {
                    $pesan = "Gagal menyimpan data: " . $e->getMessage();
                }

                $tipe_pesan = "error";
            }
        }
    }

    // HAPUS
    elseif ($aksi === 'hapus') {

        $kode = trim($_POST['kode_mk'] ?? '');

        try {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM mata_kuliah WHERE kode_mk = ?"
            );

            mysqli_stmt_bind_param($stmt, "s", $kode);
            mysqli_stmt_execute($stmt);

            $jumlah = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($jumlah > 0) {
                header("Location: matakuliah.php?status=hapus");
                exit;
            } else {
                $pesan = "Data mata kuliah tidak ditemukan!";
                $tipe_pesan = "error";
            }

        } catch (mysqli_sql_exception $e) {

            $pesan = "Mata kuliah tidak dapat dihapus karena mungkin masih digunakan pada data KRS.";
            $tipe_pesan = "error";
        }
    }
}

// NOTIFIKASI
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'tambah') {
        $pesan = "Mata kuliah berhasil ditambahkan!";
        $tipe_pesan = "success";
    }

    if ($_GET['status'] === 'ubah') {
        $pesan = "Data mata kuliah berhasil diperbarui!";
        $tipe_pesan = "success";
    }

    if ($_GET['status'] === 'hapus') {
        $pesan = "Data mata kuliah berhasil dihapus!";
        $tipe_pesan = "success";
    }
}

// DATA DOSEN
$dosen_query = mysqli_query(
    $conn,
    "SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen ASC"
);

if (!$dosen_query) {
    die("Gagal mengambil data dosen: " . aman(mysqli_error($conn)));
}

$dosen_list = [];

while ($d = mysqli_fetch_assoc($dosen_query)) {
    $dosen_list[] = $d;
}

// FORM TAMBAH DAN EDIT
$mode = $_GET['aksi'] ?? '';

$data_edit = [
    'kode_mk' => '',
    'nama_mk' => '',
    'sks' => '',
    'semester' => '',
    'nidn' => ''
];

if ($mode === 'ubah' && isset($_GET['kode'])) {

    $kode_cari = trim($_GET['kode']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM mata_kuliah WHERE kode_mk = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $kode_cari);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $data_edit = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if (!$data_edit) {
        $mode = '';
        $pesan = "Data mata kuliah tidak ditemukan!";
        $tipe_pesan = "error";
    }
}

// PENCARIAN
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $keyword = "%" . $cari . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM mata_kuliah
        WHERE kode_mk LIKE ?
        OR nama_mk LIKE ?
        OR nidn LIKE ?
        ORDER BY kode_mk ASC"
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
        "SELECT * FROM mata_kuliah ORDER BY kode_mk ASC"
    );
}

if (!$query) {
    die("Gagal mengambil data: " . aman(mysqli_error($conn)));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Mata Kuliah | Universitas Cendekia Abditama</title>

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

        <a href="dosen.php">
            👨‍🏫 <span>Data Dosen</span>
        </a>

        <a href="matakuliah.php" class="active">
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
            <h3>Data Mata Kuliah</h3>
            <p>Daftar seluruh mata kuliah Universitas Cendekia Abditama</p>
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
                <?php echo $mode === 'tambah'
                    ? '➕ Tambah Mata Kuliah'
                    : '✏️ Ubah Mata Kuliah'; ?>
            </h3>

            <form method="POST" action="matakuliah.php">

                <input type="hidden"
                       name="csrf_token"
                       value="<?php echo aman($token); ?>">

                <input type="hidden"
                       name="aksi"
                       value="<?php echo aman($mode); ?>">

                <?php if ($mode === 'ubah') { ?>
                    <input type="hidden"
                           name="kode_lama"
                           value="<?php echo aman($data_edit['kode_mk']); ?>">
                <?php } ?>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Kode Mata Kuliah</label>
                        <input type="text"
                               name="kode_mk"
                               placeholder="Contoh: MK001"
                               value="<?php echo aman($data_edit['kode_mk']); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Nama Mata Kuliah</label>
                        <input type="text"
                               name="nama_mk"
                               placeholder="Masukkan nama mata kuliah"
                               value="<?php echo aman($data_edit['nama_mk']); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Jumlah SKS</label>
                        <select name="sks" required>
                            <option value="">-- Pilih SKS --</option>

                            <?php for ($i = 1; $i <= 6; $i++) { ?>
                                <option value="<?php echo $i; ?>"
                                    <?php echo ((string)$data_edit['sks'] === (string)$i) ? 'selected' : ''; ?>>
                                    <?php echo $i; ?> SKS
                                </option>
                            <?php } ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>Semester</label>
                        <select name="semester" required>
                            <option value="">-- Pilih Semester --</option>

                            <?php for ($i = 1; $i <= 14; $i++) { ?>
                                <option value="<?php echo $i; ?>"
                                    <?php echo ((string)$data_edit['semester'] === (string)$i) ? 'selected' : ''; ?>>
                                    Semester <?php echo $i; ?>
                                </option>
                            <?php } ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>Dosen Pengampu</label>
                        <select name="nidn" required>
                            <option value="">-- Pilih Dosen --</option>

                            <?php foreach ($dosen_list as $dosen) { ?>
                                <option
                                    value="<?php echo aman($dosen['nidn']); ?>"
                                    <?php echo ((string)$data_edit['nidn'] === (string)$dosen['nidn']) ? 'selected' : ''; ?>>

                                    <?php echo aman($dosen['nama_dosen']); ?>
                                    (<?php echo aman($dosen['nidn']); ?>)

                                </option>
                            <?php } ?>

                        </select>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="btn-simpan">
                        💾 Simpan Data
                    </button>

                    <a href="matakuliah.php" class="btn-batal">
                        Batal
                    </a>

                </div>

            </form>
        </div>

    <?php } ?>

    <!-- TABEL MATA KULIAH -->
    <div class="content-card">

        <a href="matakuliah.php?aksi=tambah"
           class="btn-tambah">
            + Tambah Mata Kuliah
        </a>

        <!-- PENCARIAN -->
        <form method="GET"
              action="matakuliah.php"
              class="search-box">

            <input type="text"
                   name="cari"
                   placeholder="Cari kode, nama, atau NIDN..."
                   value="<?php echo aman($cari); ?>">

            <button type="submit">Cari</button>

        </form>

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode MK</th>
                    <th>Nama Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Semester</th>
                    <th>NIDN</th>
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
                        <td><?php echo aman($data['kode_mk']); ?></td>
                        <td><?php echo aman($data['nama_mk']); ?></td>
                        <td><?php echo aman($data['sks']); ?></td>
                        <td><?php echo aman($data['semester']); ?></td>
                        <td><?php echo aman($data['nidn']); ?></td>

                        <td>

                            <a href="matakuliah.php?aksi=ubah&kode=<?php echo urlencode($data['kode_mk']); ?>"
                               class="btn-edit">
                                Ubah
                            </a>

                            <form method="POST"
                                  action="matakuliah.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus mata kuliah ini?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?php echo aman($token); ?>">

                                <input type="hidden"
                                       name="aksi"
                                       value="hapus">

                                <input type="hidden"
                                       name="kode_mk"
                                       value="<?php echo aman($data['kode_mk']); ?>">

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
                        <td colspan="7" style="text-align:center;padding:25px;">
                            Data mata kuliah tidak ditemukan.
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
