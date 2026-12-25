
<?php
session_start();

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') != 'user') {
    header("Location: login.php");
    exit;
}

include 'Koneksi.php';

$nim = mysqli_real_escape_string($conn, $_SESSION['nim']);

$query = mysqli_query($conn, "
    SELECT k.*, mk.nama_mk, mk.sks, mk.semester,
           d.nama_dosen
    FROM krs k
    LEFT JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
    LEFT JOIN dosen d ON mk.nidn = d.nidn
    WHERE k.nim = '$nim'
    ORDER BY k.tahun_ajaran DESC, mk.semester ASC
");

if (!$query) {
    die("Query nilai gagal: " . mysqli_error($conn));
}

$data_nilai = [];
$total_nilai = 0;
$total_angka = 0;
$jumlah_angka = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $data_nilai[] = $row;

    if ($row['nilai_angka'] !== null) {
        $total_angka += (float)$row['nilai_angka'];
        $jumlah_angka++;
        $total_nilai++;
    }
}

$rata = $jumlah_angka > 0 ? $total_angka / $jumlah_angka : 0;

function e($v) {
    return htmlspecialchars((string)($v ?? '-'), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Nilai Saya | Universitas Cendekia Abditama</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #fff0f7;
    color: #393039;
}

/* SIDEBAR */

.sidebar {
    width: 240px;
    height: 100vh;
    background: linear-gradient(180deg, #a30f52, #85113f);
    position: fixed;
    top: 0;
    left: 0;
    overflow-y: auto;
    color: white;
}

.logo-area {
    text-align: center;
    padding: 35px 15px 25px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.logo-area img {
    width: 115px;
    height: 115px;
    object-fit: contain;
    background: white;
    padding: 5px;
    margin: 0 auto 15px;
    display: block;
}

.logo-area h3 {
    font-size: 16px;
    line-height: 1.5;
}

.logo-area p {
    font-size: 12px;
    margin-top: 7px;
}

.menu {
    padding: 25px 13px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 13px;
    color: white;
    text-decoration: none;
    padding: 17px 15px;
    border-radius: 11px;
    margin-bottom: 10px;
    font-size: 14px;
    transition: 0.3s;
}

.menu a i {
    width: 22px;
    font-size: 19px;
}

.menu a:hover,
.menu a.active {
    background: linear-gradient(90deg, #ed2990, #f34aa5);
}

/* MAIN */

.main {
    margin-left: 240px;
    padding: 25px 45px;
}

/* HEADER */

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.header h1 {
    font-size: 26px;
    color: #94134e;
}

.header p {
    color: #827480;
    margin-top: 7px;
    font-size: 14px;
}

.header-right {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.header-info {
    padding: 13px 18px;
    background: white;
    border: 1px solid #f3d2e2;
    border-radius: 12px;
    font-size: 14px;
}

.header-info i {
    color: #d51c79;
    margin-right: 7px;
}

.logout {
    color: #d51c79;
    text-decoration: none;
    font-weight: bold;
}

/* BANNER */

.banner {
    background: linear-gradient(110deg, #a80c54, #ec3196);
    border-radius: 18px;
    padding: 40px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    min-height: 255px;
    margin-bottom: 28px;
    box-shadow: 0 8px 20px rgba(183,16,91,0.15);
}

.banner h2 {
    font-size: 29px;
    margin-bottom: 18px;
}

.banner p {
    font-size: 16px;
    line-height: 1.7;
    max-width: 680px;
}

.banner-icon {
    font-size: 80px;
    padding: 20px;
}

/* JUDUL BAGIAN */

.section-title {
    color: #97124f;
    font-size: 20px;
    border-left: 6px solid #ed3996;
    padding-left: 14px;
    margin: 25px 0 18px;
}

/* STATISTIK */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat {
    background: white;
    border: 1px solid #f1d1e1;
    border-radius: 14px;
    padding: 25px 15px;
    min-height: 174px;
    text-align: center;
    box-shadow: 0 5px 15px rgba(150,20,75,0.06);
    transition: 0.3s;
}

.stat:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(150,20,75,0.15);
}

.stat i {
    font-size: 34px;
    color: #dc2582;
    margin-bottom: 12px;
}

.stat h2 {
    font-size: 30px;
    color: #a30f52;
    margin-bottom: 7px;
}

.stat p {
    color: #827480;
    font-size: 14px;
}

/* PANEL */

.panel {
    background: white;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 5px 15px rgba(150,20,75,0.06);
    border: 1px solid #f3d6e5;
    margin-bottom: 20px;
}

.panel h3 {
    font-size: 19px;
    color: #a30f52;
    margin-bottom: 18px;
    border-left: 5px solid #ed3996;
    padding-left: 12px;
}

/* TABEL */

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

table th {
    background: #fbd5e8;
    color: #99124e;
    padding: 13px 10px;
    text-align: left;
    white-space: nowrap;
}

table td {
    padding: 13px 10px;
    border-bottom: 1px solid #f3dce8;
    white-space: nowrap;
}

table tr:hover td {
    background: #fff6fa;
}

/* NILAI */

.nilai {
    display: inline-block;
    background: #fce0ed;
    color: #a30f52;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #8b7582;
}

/* FOOTER */

.footer {
    text-align: center;
    padding: 20px;
    color: #9b8190;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {

    .sidebar {
        width: 75px;
    }

    .logo-area h3,
    .logo-area p,
    .menu span {
        display: none;
    }

    .logo-area img {
        width: 45px;
        height: 45px;
    }

    .menu a {
        justify-content: center;
        padding: 15px 5px;
    }

    .main {
        margin-left: 75px;
        padding: 20px 12px;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .banner {
        padding: 25px;
    }

    .banner h2 {
        font-size: 22px;
    }

    .banner-icon {
        display: none;
    }

    .header h1 {
        font-size: 21px;
    }
}

</style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo-area">

        <img src="assets/image/Logo.ping"
             alt="Logo Universitas"
             onerror="this.style.display='none';">

        <h3>UNIVERSITAS<br>CENDEKIA ABDITAMA</h3>

        <p>Sistem Informasi Akademik</p>

    </div>

    <div class="menu">

        <a href="dashboard_mahasiswa.php">
            <i class="fas fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="krs_mahasiswa.php">
            <i class="fas fa-file-lines"></i>
            <span>KRS Saya</span>
        </a>

        <a href="nilai_mahasiswa.php" class="active">
            <i class="fas fa-book-open"></i>
            <span>Nilai Saya</span>
        </a>

        <a href="jadwal_mahasiswa.php">
            <i class="fas fa-calendar-days"></i>
            <span>Jadwal Kuliah</span>
        </a>

        <a href="profil_mahasiswa.php">
            <i class="fas fa-user"></i>
            <span>Profil Saya</span>
        </a>

        <a href="logout.php">
            <i class="fas fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>

    </div>

</div>

<!-- KONTEN UTAMA -->

<div class="main">

    <!-- HEADER -->

    <div class="header">

        <div>
            <h1>Nilai Akademik</h1>
            <p>Universitas Cendekia Abditama</p>
        </div>

        <div class="header-right">

            <div class="header-info">
                <i class="fas fa-calendar"></i>
                <?= date('d-m-Y') ?>
            </div>

            <div class="header-info">
                <i class="fas fa-user"></i>
                <?= e($_SESSION['nama'] ?? 'Mahasiswa') ?>
            </div>

            <div class="header-info">
                <a href="logout.php" class="logout">
                    <i class="fas fa-right-from-bracket"></i>
                    Keluar
                </a>
            </div>

        </div>

    </div>

    <!-- BANNER -->

    <div class="banner">

        <div>

            <h2>Nilai Akademik Saya</h2>

            <p>
                Halo, <b><?= e($_SESSION['nama'] ?? 'Mahasiswa') ?></b>!
                Berikut adalah daftar hasil nilai akademik
                yang telah diberikan oleh dosen.
            </p>

        </div>

        <div class="banner-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>

    </div>

    <!-- RINGKASAN -->

    <h2 class="section-title">Ringkasan Nilai Akademik</h2>

    <div class="stats">

        <div class="stat">
            <i class="fas fa-clipboard-check"></i>
            <h2><?= $total_nilai ?></h2>
            <p>Nilai Tersedia</p>
        </div>

        <div class="stat">
            <i class="fas fa-chart-line"></i>
            <h2><?= number_format($rata, 2) ?></h2>
            <p>Rata-rata Nilai</p>
        </div>

        <div class="stat">
            <i class="fas fa-book"></i>
            <h2><?= count($data_nilai) ?></h2>
            <p>Total Mata Kuliah</p>
        </div>

    </div>

    <!-- TABEL NILAI -->

    <div class="panel">

        <h3>
            <i class="fas fa-award"></i>
            Daftar Hasil Studi
        </h3>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Semester</th>
                        <th>Dosen</th>
                        <th>Nilai Angka</th>
                        <th>Nilai Huruf</th>
                        <th>Tahun Ajaran</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($data_nilai) > 0): ?>

                    <?php foreach ($data_nilai as $i => $row): ?>

                    <tr>

                        <td><?= $i + 1 ?></td>

                        <td><?= e($row['kode_mk']) ?></td>

                        <td><?= e($row['nama_mk']) ?></td>

                        <td><?= e($row['sks']) ?></td>

                        <td><?= e($row['semester']) ?></td>

                        <td><?= e($row['nama_dosen'] ?? 'Belum ditentukan') ?></td>

                        <td>
                            <?= $row['nilai_angka'] !== null
                                ? number_format((float)$row['nilai_angka'], 2)
                                : 'Belum keluar' ?>
                        </td>

                        <td>
                            <span class="nilai">
                                <?= e($row['nilai_huruf'] ?: 'Belum ada') ?>
                            </span>
                        </td>

                        <td><?= e($row['tahun_ajaran']) ?></td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            Data nilai belum tersedia.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- FOOTER -->

    <div class="footer">
        © 2026 Universitas Cendekia Abditama
        <br>
        Sistem Informasi Akademik
    </div>

</div>

</body>
</html>
