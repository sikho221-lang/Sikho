
<?php
session_start();

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') != 'user') {
    header("Location: login.php");
    exit;
}

include 'Koneksi.php';

$nim = mysqli_real_escape_string($conn, $_SESSION['nim']);

$query = mysqli_query($conn, "
    SELECT *
    FROM mahasiswa
    WHERE nim = '$nim'
");

$mahasiswa = mysqli_fetch_assoc($query);

if (!$mahasiswa) {
    die("Data mahasiswa tidak ditemukan!");
}

function e($v) {
    return htmlspecialchars((string)($v ?? '-'), ENT_QUOTES, 'UTF-8');
}

$nama = $mahasiswa['nama_mahasiswa'] ?? '-';
$nim_tampil = $mahasiswa['nim'] ?? '-';
$prodi = $mahasiswa['program_studi'] ?? '-';
$angkatan = $mahasiswa['angkatan'] ?? '-';
$email = $mahasiswa['email'] ?? '-';

$jenis_kelamin = ($mahasiswa['jenis_kelamin'] ?? '') == 'L'
    ? 'Laki-laki'
    : 'Perempuan';

$foto = 'assets/image/Siho.jpg';
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Profil Mahasiswa | Universitas Cendekia Abditama</title>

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

.banner-icon {
    font-size: 80px;
    padding: 20px;
}

/* PANEL */

.panel {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 5px 15px rgba(150,20,75,0.06);
    border: 1px solid #f3d6e5;
    margin-bottom: 20px;
}

.panel h3 {
    font-size: 19px;
    color: #a30f52;
    margin-bottom: 22px;
    border-left: 5px solid #ed3996;
    padding-left: 12px;
}

/* FOTO PROFIL */

.profile-top {
    text-align: center;
    padding: 15px 10px 25px;
    border-bottom: 1px solid #f3dce8;
    margin-bottom: 25px;
}

.avatar {
    width: 125px;
    height: 125px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #f8c6df;
    padding: 3px;
    background: white;
    margin-bottom: 15px;
}

.profile-top h2 {
    color: #a30f52;
    font-size: 22px;
    margin-bottom: 7px;
}

.profile-top p {
    color: #827480;
    font-size: 14px;
}

/* INFORMASI PROFIL */

.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.profile-item {
    padding: 18px;
    background: #fff5fa;
    border: 1px solid #f6d9e8;
    border-radius: 12px;
    min-height: 85px;
}

.profile-item small {
    color: #917c89;
    display: block;
    margin-bottom: 9px;
    font-size: 13px;
}

.profile-item strong {
    color: #97124f;
    font-size: 15px;
    overflow-wrap: anywhere;
}

/* INFORMASI TAMBAHAN */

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
    font-size: 14px;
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
    .profile-grid {
        grid-template-columns: 1fr 1fr;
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

        <a href="jadwal_mahasiswa.php">
            <i class="fas fa-calendar-days"></i>
            <span>Jadwal Kuliah</span>
        </a>

        <a href="profil_mahasiswa.php" class="active">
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
            <h1>Profil Mahasiswa</h1>
            <p>Universitas Cendekia Abditama</p>
        </div>

        <div class="header-right">

            <div class="header-info">
                <i class="fas fa-calendar"></i>
                <?= date('d-m-Y') ?>
            </div>

            <div class="header-info">
                <i class="fas fa-user"></i>
                <?= e($nama) ?>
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

            <h2>Profil Saya</h2>

            <p>
                Selamat datang, <b><?= e($nama) ?></b>.
                Berikut adalah informasi data diri mahasiswa
                yang terdaftar pada Sistem Informasi Akademik
                Universitas Cendekia Abditama.
            </p>

        </div>

        <div class="banner-icon">
            <i class="fas fa-user-graduate"></i>
        </div>

    </div>

    <!-- PROFIL MAHASISWA -->

    <div class="panel">

        <h3>
            <i class="fas fa-id-card"></i>
            Informasi Profil Mahasiswa
        </h3>

        <div class="profile-top">

            <?php if (file_exists($foto)): ?>

                <img
                    src="<?= e($foto) ?>"
                    alt="Foto Profil Mahasiswa"
                    class="avatar"
                >

            <?php else: ?>

                <div class="avatar"
                     style="display:inline-flex;align-items:center;justify-content:center;background:#fce0ed;color:#a30f52;font-size:45px;font-weight:bold;">
                    <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>

            <?php endif; ?>

            <h2><?= e($nama) ?></h2>

            <p>
                Mahasiswa Universitas Cendekia Abditama
            </p>

        </div>

        <div class="profile-grid">

            <div class="profile-item">
                <small>
                    <i class="fas fa-id-card"></i>
                    Nomor Induk Mahasiswa
                </small>
                <strong><?= e($nim_tampil) ?></strong>
            </div>

            <div class="profile-item">
                <small>
                    <i class="fas fa-user"></i>
                    Nama Lengkap
                </small>
                <strong><?= e($nama) ?></strong>
            </div>

            <div class="profile-item">
                <small>
                    <i class="fas fa-venus-mars"></i>
                    Jenis Kelamin
                </small>
                <strong><?= e($jenis_kelamin) ?></strong>
            </div>

            <div class="profile-item">
                <small>
                    <i class="fas fa-graduation-cap"></i>
                    Program Studi
                </small>
                <strong><?= e($prodi) ?></strong>
            </div>

            <div class="profile-item">
                <small>
                    <i class="fas fa-calendar-alt"></i>
                    Tahun Angkatan
                </small>
                <strong><?= e($angkatan) ?></strong>
            </div>

            <div class="profile-item">
                <small>
                    <i class="fas fa-envelope"></i>
                    Email Mahasiswa
                </small>
                <strong><?= e($email) ?></strong>
            </div>

        </div>

    </div>

    <!-- INFORMASI AKADEMIK -->

    <div class="panel">

        <h3>
            <i class="fas fa-graduation-cap"></i>
            Informasi Akademik
        </h3>

        <div class="info-box">

            <strong>
                <i class="fas fa-university"></i>
                Universitas
            </strong>

            <p>Universitas Cendekia Abditama</p>

        </div>

        <div class="info-box">

            <strong>
                <i class="fas fa-user-graduate"></i>
                Status Pengguna
            </strong>

            <p>Mahasiswa</p>

        </div>

        <div class="info-box">

            <strong>
                <i class="fas fa-book-open"></i>
                Sistem Informasi
            </strong>

            <p>
                Seluruh informasi akademik dapat dilihat melalui
                menu Dashboard, KRS Saya, Nilai Saya, dan Jadwal Kuliah.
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
