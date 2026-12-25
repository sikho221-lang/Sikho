
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

// Fungsi menghitung jumlah data
function hitungData($conn, $tabel) {
    $query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `$tabel`");
    if ($query) {
        $data = mysqli_fetch_assoc($query);
        return $data['total'];
    }
    return 0;
}

// Fungsi mengecek kolom tabel
function cekKolom($conn, $tabel, $kolom) {
    $query = mysqli_query($conn, "SHOW COLUMNS FROM `$tabel` LIKE '$kolom'");
    return $query && mysqli_num_rows($query) > 0;
}

// Total data
$totalMahasiswa = hitungData($conn, 'mahasiswa');
$totalDosen = hitungData($conn, 'dosen');
$totalMatkul = hitungData($conn, 'mata_kuliah');
$totalKRS = hitungData($conn, 'krs');

// Ambil nama admin
$namaAdmin = $_SESSION['nama'] ?? 'Administrator Sistem';

// Ambil KRS terbaru
$kolomStatus = cekKolom($conn, 'krs', 'status');

$statusSelect = $kolomStatus
    ? "k.status"
    : "'Menunggu' AS status";

$queryKRS = mysqli_query($conn, "
    SELECT
        k.nim,
        k.kode_mk,
        k.tanggal_pengambilan,
        m.nama_mahasiswa,
        mk.nama_mk,
        mk.semester,
        $statusSelect
    FROM krs k
    LEFT JOIN mahasiswa m ON k.nim = m.nim
    LEFT JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    ORDER BY k.tanggal_pengambilan DESC
    LIMIT 5
");

$daftarKRS = [];

if ($queryKRS) {
    while ($row = mysqli_fetch_assoc($queryKRS)) {
        $daftarKRS[] = $row;
    }
}

function aman($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Akademik | Universitas Cendekia Abditama</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #fff1f7;
            color: #4b2940;
            font-size: 14px;
        }

        a {
            text-decoration: none;
        }

        /* SIDEBAR */
        .sidebar {
            width: 255px;
            height: 100vh;
            background: linear-gradient(180deg, #9d174d, #831843);
            position: fixed;
            left: 0;
            top: 0;
            color: white;
            z-index: 10;
            overflow-y: auto;
        }

        .sidebar-logo {
            text-align: center;
            padding: 35px 15px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.18);
        }

        .sidebar-logo img {
            width: 115px;
            height: 115px;
            object-fit: contain;
            background: white;
            padding: 5px;
            margin-bottom: 18px;
        }

        .sidebar-logo h3 {
            font-size: 17px;
            line-height: 1.5;
            color: white;
        }

        .sidebar-logo p {
            font-size: 13px;
            margin-top: 8px;
            color: #fce7f3;
        }

        .sidebar-menu {
            padding: 25px 13px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            color: #fce7f3;
            padding: 15px 13px;
            margin-bottom: 8px;
            border-radius: 10px;
            font-size: 15px;
            transition: 0.3s;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #ec4899;
            color: white;
        }

        .menu-icon {
            width: 24px;
            text-align: center;
            font-size: 19px;
        }

        /* KONTEN UTAMA */
        .main-content {
            margin-left: 255px;
            padding: 25px 30px;
            min-height: 100vh;
        }

        /* HEADER */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .page-title h2 {
            font-size: 25px;
            color: #831843;
            margin-bottom: 6px;
        }

        .page-title p {
            font-size: 14px;
            color: #806579;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .date-box,
        .admin-box {
            background: white;
            padding: 13px 16px;
            border: 1px solid #fbcfe8;
            border-radius: 10px;
            font-size: 14px;
            color: #4b2940;
            box-shadow: 0 3px 10px rgba(190,24,93,0.05);
        }

        .admin-box a {
            color: #db2777;
            font-weight: bold;
            margin-left: 12px;
        }

        /* BANNER */
        .welcome-banner {
            background: linear-gradient(110deg, #9d174d, #db2777, #f472b6);
            border-radius: 17px;
            padding: 35px 40px;
            min-height: 255px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: white;
            margin-bottom: 28px;
            box-shadow: 0 7px 18px rgba(157,23,77,0.15);
            overflow: hidden;
            position: relative;
        }

        .welcome-text {
            max-width: 75%;
            position: relative;
            z-index: 1;
        }

        .welcome-banner h1 {
            font-size: 30px;
            margin-bottom: 15px;
            line-height: 1.3;
        }

        .welcome-banner p {
            font-size: 16px;
            line-height: 1.7;
            margin-bottom: 18px;
        }

        .btn-kelola {
            display: inline-block;
            background: #fce7f3;
            color: #9d174d;
            padding: 13px 20px;
            border-radius: 9px;
            font-size: 15px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-kelola:hover {
            background: white;
            transform: translateY(-2px);
        }

        .welcome-icon {
            font-size: 85px;
            margin-right: 20px;
        }

        /* JUDUL BAGIAN */
        .section-title {
            font-size: 21px;
            color: #9d174d;
            margin-bottom: 18px;
            font-weight: bold;
            border-left: 6px solid #ec4899;
            padding-left: 15px;
        }

        /* KARTU RINGKASAN */
        .summary-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            border: 1px solid #fbcfe8;
            border-radius: 13px;
            padding: 22px 15px;
            text-align: center;
            box-shadow: 0 5px 14px rgba(190,24,93,0.07);
            transition: 0.3s;
            color: #4b2940;
        }

        .summary-card:hover {
            transform: translateY(-5px);
            border-color: #ec4899;
            background: #fdf2f8;
            box-shadow: 0 8px 18px rgba(190,24,93,0.12);
        }

        .summary-icon {
            font-size: 38px;
            margin-bottom: 10px;
        }

        .summary-card h2 {
            color: #9d174d;
            font-size: 36px;
            margin-bottom: 6px;
        }

        .summary-card p {
            font-size: 16px;
            color: #806579;
        }

        /* TABEL KRS */
        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            gap: 10px;
        }

        .table-heading h3 {
            font-size: 21px;
            color: #9d174d;
            border-left: 6px solid #ec4899;
            padding-left: 15px;
        }

        .table-heading a {
            color: #db2777;
            font-size: 14px;
            font-weight: bold;
        }

        .table-heading a:hover {
            color: #831843;
        }

        .table-container {
            background: white;
            border-radius: 13px;
            padding: 17px;
            border: 1px solid #fbcfe8;
            box-shadow: 0 5px 14px rgba(190,24,93,0.06);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        table th {
            background: #fce7f3;
            color: #831843;
            padding: 15px 12px;
            font-size: 14px;
            text-align: left;
            border-bottom: 1px solid #f9a8d4;
        }

        table td {
            padding: 15px 12px;
            font-size: 14px;
            color: #594353;
            border-bottom: 1px solid #fce7f3;
        }

        table tr:hover td {
            background: #fdf2f8;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .status-setuju {
            background: #dcfce7;
            color: #15803d;
        }

        .status-tunggu {
            background: #fef3c7;
            color: #b45309;
        }

        .status-lain {
            background: #fce7f3;
            color: #9d174d;
        }

        .empty-data {
            text-align: center;
            padding: 25px;
            color: #806579;
            font-size: 14px;
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .summary-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .welcome-banner h1 {
                font-size: 25px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .sidebar-logo {
                padding: 15px;
            }

            .sidebar-logo img {
                width: 75px;
                height: 75px;
            }

            .sidebar-menu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                padding: 10px;
            }

            .sidebar-menu a {
                margin: 3px;
                padding: 12px 8px;
                font-size: 13px;
            }

            .main-content {
                margin-left: 0;
                padding: 18px 13px;
            }

            .top-header {
                align-items: flex-start;
            }

            .welcome-banner {
                padding: 25px 20px;
                min-height: auto;
            }

            .welcome-text {
                max-width: 100%;
            }

            .welcome-banner h1 {
                font-size: 22px;
            }

            .welcome-banner p {
                font-size: 14px;
            }

            .welcome-icon {
                display: none;
            }

            .summary-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .summary-card h2 {
                font-size: 28px;
            }

            .summary-card p {
                font-size: 13px;
            }

            .section-title,
            .table-heading h3 {
                font-size: 17px;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">

    <div class="sidebar-logo">
        <img src="assets/image/Logo.ping" alt="Logo Universitas Cendekia Abditama">

        <h3>UNIVERSITAS<br> CENDEKIA ABDITAMA</h3>
        <p>Sistem Informasi Akademik</p>
    </div>

    <div class="sidebar-menu">

        <a href="index.php" class="active">
            <span class="menu-icon">📊</span>
            Dashboard
        </a>

        <a href="mahasiswa.php">
            <span class="menu-icon">🎓</span>
            Data Mahasiswa
        </a>

        <a href="dosen.php">
            <span class="menu-icon">👨‍🏫</span>
            Data Dosen
        </a>

        <a href="matakuliah.php">
            <span class="menu-icon">📚</span>
            Mata Kuliah
        </a>

        <a href="krs.php">
            <span class="menu-icon">📋</span>
            Data KRS
        </a>

        <a href="laporan.php">
            <span class="menu-icon">📄</span>
            Laporan
        </a>

    </div>
</div>


<!-- KONTEN UTAMA -->
<div class="main-content">

    <!-- HEADER -->
    <div class="top-header">

        <div class="page-title">
            <h2>Dashboard Akademik</h2>
            <p>Universitas Cendekia Abditama</p>
        </div>

        <div class="header-right">

            <div class="date-box">
                📅 <?php echo date('d-m-Y'); ?>
            </div>

            <div class="admin-box">
                👤 <?php echo aman($namaAdmin); ?>

                <a href="logout.php"
                   onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                    Keluar
                </a>
            </div>

        </div>
    </div>


    <!-- BANNER SELAMAT DATANG -->
    <div class="welcome-banner">

        <div class="welcome-text">

            <h1>Selamat Datang di Dashboard Akademik!</h1>

            <p>
                Selamat datang, <strong><?php echo aman($namaAdmin); ?></strong>.
                Kelola seluruh informasi akademik Universitas Cendekia Abditama
                dengan mudah, cepat, dan terorganisir dalam satu sistem.
            </p>

            <a href="mahasiswa.php" class="btn-kelola">
                Kelola Data Mahasiswa →
            </a>

        </div>

        <div class="welcome-icon">
            🎓
        </div>

    </div>


    <!-- RINGKASAN AKADEMIK -->
    <h3 class="section-title">Ringkasan Akademik</h3>

    <div class="summary-container">

        <a href="mahasiswa.php" class="summary-card">
            <div class="summary-icon">👨‍🎓</div>
            <h2><?php echo $totalMahasiswa; ?></h2>
            <p>Total Mahasiswa</p>
        </a>

        <a href="dosen.php" class="summary-card">
            <div class="summary-icon">👨‍🏫</div>
            <h2><?php echo $totalDosen; ?></h2>
            <p>Total Dosen</p>
        </a>

        <a href="matakuliah.php" class="summary-card">
            <div class="summary-icon">📚</div>
            <h2><?php echo $totalMatkul; ?></h2>
            <p>Total Mata Kuliah</p>
        </a>

        <a href="krs.php" class="summary-card">
            <div class="summary-icon">📋</div>
            <h2><?php echo $totalKRS; ?></h2>
            <p>Total Data KRS</p>
        </a>

    </div>


    <!-- KRS TERBARU -->
    <div class="table-heading">

        <h3>Pengambilan KRS Terbaru</h3>

        <a href="krs.php">Lihat Semua →</a>

    </div>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Mahasiswa</th>
                    <th>Mata Kuliah</th>
                    <th>Semester</th>
                    <th>Tanggal Ambil</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($daftarKRS) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($daftarKRS as $data): ?>

                        <?php
                            $status = $data['status'] ?? 'Menunggu';
                            $statusClass = 'status-lain';

                            if (strtolower($status) == 'disetujui') {
                                $statusClass = 'status-setuju';
                            } elseif (strtolower($status) == 'menunggu') {
                                $statusClass = 'status-tunggu';
                            }

                            $tanggal = !empty($data['tanggal_pengambilan'])
                                ? date('d M Y', strtotime($data['tanggal_pengambilan']))
                                : '-';
                        ?>

                        <tr>
                            <td><?php echo $no++; ?></td>

                            <td>
                                <?php echo aman($data['nama_mahasiswa'] ?? 'Mahasiswa tidak ditemukan'); ?>
                            </td>

                            <td>
                                <?php echo aman($data['nama_mk'] ?? 'Mata kuliah tidak ditemukan'); ?>
                            </td>

                            <td>
                                <?php echo aman($data['semester'] ?? '-'); ?>
                            </td>

                            <td>
                                <?php echo aman($tanggal); ?>
                            </td>

                            <td>
                                <span class="status <?php echo $statusClass; ?>">
                                    <?php echo aman($status); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-data">
                            Belum ada data pengambilan KRS.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
