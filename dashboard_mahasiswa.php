
<?php
session_start();

if (
    !isset($_SESSION['login']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'user'
) {
    header("Location: login.php");
    exit;
}

include 'Koneksi.php';

$nim = mysqli_real_escape_string($conn, $_SESSION['nim']);

$query_mahasiswa = mysqli_query($conn, "
    SELECT * FROM mahasiswa WHERE nim = '$nim'
");

$mahasiswa = mysqli_fetch_assoc($query_mahasiswa);

if (!$mahasiswa) {
    die("Data mahasiswa tidak ditemukan!");
}

// RINGKASAN KRS
$query_ringkasan = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_krs,
        COUNT(DISTINCT kode_mk) AS total_mk,
        COALESCE(SUM(
            (SELECT mk.sks
             FROM mata_kuliah mk
             WHERE mk.kode_mk = krs.kode_mk)
        ), 0) AS total_sks,
        COUNT(nilai_huruf) AS total_nilai,
        COALESCE(AVG(nilai_angka), 0) AS rata_nilai
    FROM krs
    WHERE nim = '$nim'
");

$ringkasan = mysqli_fetch_assoc($query_ringkasan);

// DATA KRS
$query_krs = mysqli_query($conn, "
    SELECT
        k.id_krs,
        k.kode_mk,
        k.tahun_ajaran,
        k.nilai_angka,
        k.nilai_huruf,
        k.tanggal_pengambilan,
        mk.nama_mk,
        mk.sks,
        mk.semester,
        COALESCE(d.nama_dosen, 'Belum ditentukan') AS nama_dosen
    FROM krs k
    LEFT JOIN mata_kuliah mk
        ON k.kode_mk = mk.kode_mk
    LEFT JOIN dosen d
        ON mk.nidn = d.nidn
    WHERE k.nim = '$nim'
    ORDER BY k.tanggal_pengambilan DESC
");

// DATA NILAI
$query_nilai = mysqli_query($conn, "
    SELECT
        mk.nama_mk,
        k.nilai_angka,
        k.nilai_huruf,
        k.tahun_ajaran
    FROM krs k
    LEFT JOIN mata_kuliah mk
        ON k.kode_mk = mk.kode_mk
    WHERE k.nim = '$nim'
    ORDER BY k.nilai_angka DESC
");

// DATA PROFIL
$nama = htmlspecialchars($mahasiswa['nama_mahasiswa']);
$nim_tampil = htmlspecialchars($mahasiswa['nim']);
$prodi = htmlspecialchars($mahasiswa['program_studi']);
$angkatan = htmlspecialchars($mahasiswa['angkatan']);
$email = htmlspecialchars($mahasiswa['email'] ?? '-');

$jenis_kelamin = ($mahasiswa['jenis_kelamin'] == 'L')
    ? 'Laki-laki'
    : 'Perempuan';

$total_krs = (int)$ringkasan['total_krs'];
$total_mk = (int)$ringkasan['total_mk'];
$total_sks = (int)$ringkasan['total_sks'];
$total_nilai = (int)$ringkasan['total_nilai'];
$rata_nilai = (float)$ringkasan['rata_nilai'];

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Mahasiswa | Universitas Cendekia Abditama</title>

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
    padding: 30px 15px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.logo-area img {
    width: 120px;
    height: 115px;
    object-fit: contain;
    background: white;
    padding: 5px;
    margin-bottom: 15px;
}

.logo-fallback {
    display: none;
    width: 120px;
    height: 115px;
    background: white;
    color: #a30f52;
    font-size: 30px;
    font-weight: bold;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
}

.logo-area h3 {
    font-size: 17px;
    line-height: 1.5;
}

.logo-area p {
    font-size: 13px;
    margin-top: 7px;
}

.menu {
    padding: 20px 13px;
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
    font-size: 15px;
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
    padding: 25px 35px;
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
    border-radius: 20px;
    padding: 38px 40px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    min-height: 220px;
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
    max-width: 650px;
}

.banner a {
    display: inline-block;
    margin-top: 18px;
    background: white;
    color: #a30f52;
    padding: 13px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}

.banner-icon {
    font-size: 80px;
    padding: 20px;
}

/* JUDUL */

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
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

.stat-card {
    background: white;
    border: 1px solid #f1d1e1;
    border-radius: 16px;
    padding: 25px 15px;
    text-align: center;
    text-decoration: none;
    color: inherit;
    box-shadow: 0 5px 15px rgba(150,20,75,0.06);
    transition: 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(150,20,75,0.15);
}

.stat-card i {
    font-size: 34px;
    color: #dc2582;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 30px;
    color: #a30f52;
    margin-bottom: 7px;
}

.stat-card p {
    color: #827480;
    font-size: 14px;
}

/* GRID */

.content-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 20px;
    margin-top: 25px;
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

/* BADGE NILAI */

.nilai-badge {
    display: inline-block;
    background: #fce0ed;
    color: #a30f52;
    padding: 5px 10px;
    border-radius: 20px;
    font-weight: bold;
}

/* PROFIL */

.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.profile-item {
    padding: 15px;
    background: #fff5fa;
    border: 1px solid #f6d9e8;
    border-radius: 10px;
}

.profile-item small {
    color: #917c89;
    display: block;
    margin-bottom: 8px;
}

.profile-item strong {
    color: #97124f;
    font-size: 15px;
}

/* TOMBOL */

.btn {
    display: inline-block;
    width: 100%;
    text-align: center;
    padding: 13px;
    background: linear-gradient(90deg, #b20b5c, #ed3194);
    color: white;
    text-decoration: none;
    border-radius: 10px;
    margin-top: 15px;
    font-size: 14px;
    font-weight: bold;
}

.btn:hover {
    background: #a30f52;
}

/* INFORMASI */

.info-box {
    background: #fff5fa;
    border-left: 5px solid #ec3196;
    padding: 17px;
    border-radius: 9px;
    margin-bottom: 12px;
}

.info-box strong {
    color: #a30f52;
    display: block;
    margin-bottom: 7px;
}

.info-box p {
    font-size: 14px;
    color: #71616b;
    line-height: 1.6;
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

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 700px) {
    .sidebar {
        width: 75px;
    }

    .logo-area h3,
    .logo-area p,
    .menu a span {
        display: none;
    }

    .logo-area img,
    .logo-fallback {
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

    .banner {
        padding: 25px;
    }

    .banner h2 {
        font-size: 22px;
    }

    .banner-icon {
        display: none;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 18px 8px;
    }

    .header h1 {
        font-size: 21px;
    }

    .profile-grid {
        grid-template-columns: 1fr;
    }
}

</style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo-area">

        <img
            src="assets/image/Logo.ping"
            alt="Logo Kampus"
            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
        >

        <div class="logo-fallback">UCA</div>

        <h3>UNIVERSITAS<br>CENDEKIA ABDITAMA</h3>

        <p>Sistem Informasi Akademik</p>

    </div>

    <div class="menu">

        <a href="dashboard_mahasiswa.php" class="active">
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
            <h1>Dashboard Mahasiswa</h1>
            <p>Universitas Cendekia Abditama</p>
        </div>

        <div class="header-right">

            <div class="header-info">
                <i class="fas fa-calendar"></i>
                <?= date('d-m-Y') ?>
            </div>

            <div class="header-info">
                <i class="fas fa-user"></i>
                <?= $nama ?>
            </div>

            <div class="header-info">
                <a href="logout.php" class="logout">
                    <i class="fas fa-right-from-bracket"></i>
                    Logout
                </a>
            </div>

        </div>

    </div>

    <!-- BANNER -->

    <div class="banner">

        <div>

            <h2>Selamat Datang di Dashboard Mahasiswa!</h2>

            <p>
                Selamat datang, <b><?= $nama ?></b>.
                Kelola seluruh informasi akademik Anda dengan mudah,
                cepat, dan terorganisir melalui Sistem Informasi
                Akademik Universitas Cendekia Abditama.
            </p>

            <a href="profil_mahasiswa.php">
                Lihat Detail Profil
                <i class="fas fa-arrow-right"></i>
            </a>

        </div>

        <div class="banner-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>

    </div>

    <!-- RINGKASAN -->

    <h2 class="section-title">Ringkasan Akademik</h2>

    <div class="stats">

        <a href="krs_mahasiswa.php" class="stat-card">
            <i class="fas fa-users"></i>
            <h2><?= $total_krs ?></h2>
            <p>Total KRS</p>
        </a>

        <a href="krs_mahasiswa.php" class="stat-card">
            <i class="fas fa-book-open"></i>
            <h2><?= $total_sks ?></h2>
            <p>Total SKS</p>
        </a>

        <a href="nilai_mahasiswa.php" class="stat-card">
            <i class="fas fa-clipboard-check"></i>
            <h2><?= $total_nilai ?></h2>
            <p>Nilai Tersedia</p>
        </a>

        <a href="nilai_mahasiswa.php" class="stat-card">
            <i class="fas fa-chart-line"></i>
            <h2><?= number_format($rata_nilai, 1) ?></h2>
            <p>Rata-rata Nilai</p>
        </a>

    </div>

    <!-- KRS DAN NILAI -->

    <div class="content-grid">

        <!-- TABEL KRS -->

        <div class="panel">

            <h3>Daftar KRS Semester Ini</h3>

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
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    if (mysqli_num_rows($query_krs) > 0):

                        while ($row = mysqli_fetch_assoc($query_krs)):
                    ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= htmlspecialchars($row['kode_mk']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['nama_mk'] ?? 'Mata kuliah tidak ditemukan') ?>
                            </td>

                            <td><?= (int)$row['sks'] ?></td>

                            <td>
                                <?= (int)$row['semester'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['nama_dosen']) ?>
                            </td>
                        </tr>

                    <?php
                        endwhile;

                    else:
                    ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada data KRS.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <a href="krs_mahasiswa.php" class="btn">
                <i class="fas fa-file-lines"></i>
                Lihat Semua KRS
            </a>

        </div>

        <!-- TABEL NILAI -->

        <div class="panel">

            <h3>Daftar Nilai Akademik</h3>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Mata Kuliah</th>
                            <th>Nilai</th>
                            <th>Huruf</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no_nilai = 1;

                    if (mysqli_num_rows($query_nilai) > 0):

                        while ($row = mysqli_fetch_assoc($query_nilai)):
                    ?>

                        <tr>

                            <td><?= $no_nilai++ ?></td>

                            <td>
                                <?= htmlspecialchars($row['nama_mk'] ?? '-') ?>
                            </td>

                            <td>
                                <?= $row['nilai_angka'] !== null
                                    ? number_format((float)$row['nilai_angka'], 2)
                                    : '-' ?>
                            </td>

                            <td>
                                <span class="nilai-badge">
                                    <?= htmlspecialchars($row['nilai_huruf'] ?? '-') ?>
                                </span>
                            </td>

                        </tr>

                    <?php
                        endwhile;

                    else:
                    ?>

                        <tr>
                            <td colspan="4" style="text-align:center;">
                                Belum ada data nilai.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <a href="nilai_mahasiswa.php" class="btn">
                <i class="fas fa-chart-column"></i>
                Lihat Semua Nilai
            </a>

        </div>

    </div>

    <!-- INFORMASI PROFIL -->

    <div class="panel">

        <h3>Informasi Profil Mahasiswa</h3>

        <div class="profile-grid">

            <div class="profile-item">
                <small>Nomor Induk Mahasiswa</small>
                <strong><?= $nim_tampil ?></strong>
            </div>

            <div class="profile-item">
                <small>Nama Lengkap</small>
                <strong><?= $nama ?></strong>
            </div>

            <div class="profile-item">
                <small>Jenis Kelamin</small>
                <strong><?= $jenis_kelamin ?></strong>
            </div>

            <div class="profile-item">
                <small>Program Studi</small>
                <strong><?= $prodi ?></strong>
            </div>

            <div class="profile-item">
                <small>Angkatan</small>
                <strong><?= $angkatan ?></strong>
            </div>

            <div class="profile-item">
                <small>Email Mahasiswa</small>
                <strong><?= $email ?></strong>
            </div>

        </div>

        <a href="profil_mahasiswa.php" class="btn">
            <i class="fas fa-user"></i>
            Lihat Profil Lengkap
        </a>

    </div>

    <!-- INFORMASI AKADEMIK -->

    <div class="panel">

        <h3>Informasi Akademik</h3>

        <div class="info-box">
            <strong>
                <i class="fas fa-graduation-cap"></i>
                Tahun Ajaran Aktif
            </strong>
            <p>2026/2027</p>
        </div>

        <div class="info-box">
            <strong>
                <i class="fas fa-book"></i>
                Total Mata Kuliah
            </strong>
            <p>
                Anda mengambil <?= $total_mk ?> mata kuliah
                dengan total <?= $total_sks ?> SKS.
            </p>
        </div>

        <div class="info-box">
            <strong>
                <i class="fas fa-award"></i>
                Informasi Nilai
            </strong>
            <p>
                <?= $total_nilai ?> nilai sudah tersedia.
                Rata-rata nilai akademik Anda adalah
                <?= number_format($rata_nilai, 2) ?>.
            </p>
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
