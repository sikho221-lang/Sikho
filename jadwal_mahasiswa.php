
<?php
session_start();

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') != 'user') {
    header("Location: login.php");
    exit;
}

include 'Koneksi.php';

$nim = $_SESSION['nim'];

// MENGAMBIL JADWAL KULIAH BERDASARKAN KRS MAHASISWA
$query = "SELECT
            jk.id_jadwal,
            jk.hari,
            jk.jam_mulai,
            jk.jam_selesai,
            jk.ruang,
            jk.tahun_ajaran,
            mk.kode_mk,
            mk.nama_mk,
            mk.sks,
            d.nama_dosen
          FROM krs k
          INNER JOIN jadwal_kuliah jk
            ON k.kode_mk = jk.kode_mk
            AND k.tahun_ajaran = jk.tahun_ajaran
          INNER JOIN mata_kuliah mk
            ON k.kode_mk = mk.kode_mk
          LEFT JOIN dosen d
            ON mk.nidn = d.nidn
          WHERE k.nim = ?
          ORDER BY FIELD(jk.hari,
            'Senin','Selasa','Rabu','Kamis',
            'Jumat','Sabtu','Minggu'),
            jk.jam_mulai";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Query jadwal gagal: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $nim);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$total_jadwal = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Jadwal Kuliah | Universitas Cendekia Abditama</title>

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
    min-width: 750px;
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

/* BADGE HARI */

.badge {
    display: inline-block;
    background: #fce0ed;
    color: #a30f52;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

/* DATA KOSONG */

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

        <a href="nilai_mahasiswa.php">
            <i class="fas fa-book-open"></i>
            <span>Nilai Saya</span>
        </a>

        <a href="jadwal_mahasiswa.php" class="active">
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
            <h1>Jadwal Kuliah</h1>
            <p>Universitas Cendekia Abditama</p>
        </div>

        <div class="header-right">

            <div class="header-info">
                <i class="fas fa-calendar"></i>
                <?= date('d-m-Y') ?>
            </div>

            <div class="header-info">
                <i class="fas fa-user"></i>
                <?= htmlspecialchars($_SESSION['nama'] ?? 'Mahasiswa', ENT_QUOTES, 'UTF-8') ?>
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

            <h2>Jadwal Kuliah Mahasiswa</h2>

            <p>
                Halo, <b><?= htmlspecialchars($_SESSION['nama'] ?? 'Mahasiswa', ENT_QUOTES, 'UTF-8') ?></b>!
                Berikut adalah daftar jadwal perkuliahan
                berdasarkan mata kuliah yang Anda ambil.
            </p>

        </div>

        <div class="banner-icon">
            <i class="fas fa-calendar-days"></i>
        </div>

    </div>

    <!-- RINGKASAN -->

    <h2 class="section-title">Ringkasan Jadwal Kuliah</h2>

    <div class="stats">

        <div class="stat">
            <i class="fas fa-calendar-check"></i>
            <h2><?= $total_jadwal ?></h2>
            <p>Total Jadwal Kuliah</p>
        </div>

        <div class="stat">
            <i class="fas fa-book-open"></i>
            <h2>
                <?php
                $result->data_seek(0);
                $total_mk = [];

                while ($temp = mysqli_fetch_assoc($result)) {
                    $total_mk[$temp['kode_mk']] = true;
                }

                echo count($total_mk);
                $result->data_seek(0);
                ?>
            </h2>
            <p>Total Mata Kuliah</p>
        </div>

        <div class="stat">
            <i class="fas fa-clock"></i>
            <h2><?= $total_jadwal > 0 ? 'Aktif' : 'Belum ada' ?></h2>
            <p>Status Jadwal</p>
        </div>

    </div>

    <!-- TABEL JADWAL -->

    <div class="panel">

        <h3>
            <i class="fas fa-calendar-days"></i>
            Daftar Jadwal Perkuliahan
        </h3>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Dosen</th>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Ruang</th>
                        <th>Tahun Ajaran</th>
                    </tr>
                </thead>

                <tbody>

                <?php
                $no = 1;

                if (mysqli_num_rows($result) > 0) {

                    while ($data = mysqli_fetch_assoc($result)) {
                ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td>
                            <?= htmlspecialchars($data['kode_mk'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['nama_mk'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['sks'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['nama_dosen'] ?? 'Belum ditentukan', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <span class="badge">
                                <?= htmlspecialchars($data['hari'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>

                        <td>
                            <?= htmlspecialchars(substr($data['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                            -
                            <?= htmlspecialchars(substr($data['jam_selesai'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['ruang'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['tahun_ajaran'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                    </tr>

                <?php
                    }

                } else {
                ?>

                    <tr>
                        <td colspan="9" class="empty">
                            Belum ada jadwal kuliah yang tersedia.
                        </td>
                    </tr>

                <?php } ?>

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
