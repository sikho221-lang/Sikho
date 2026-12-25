
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// PILIH JENIS LAPORAN
$jenis = $_GET['jenis'] ?? '';

$judul = '';
$query = false;
$kolom = [];

switch ($jenis) {

    // LAPORAN MAHASISWA
    case 'mahasiswa':

        $judul = 'Laporan Data Mahasiswa';

        $kolom = [
            'nim' => 'NIM',
            'nama_mahasiswa' => 'Nama Mahasiswa',
            'jenis_kelamin' => 'Jenis Kelamin',
            'program_studi' => 'Program Studi',
            'angkatan' => 'Angkatan',
            'email' => 'Email'
        ];

        $query = mysqli_query(
            $conn,
            "SELECT nim, nama_mahasiswa, jenis_kelamin,
                    program_studi, angkatan, email
             FROM mahasiswa
             ORDER BY nim ASC"
        );

        break;

    // LAPORAN DOSEN
    case 'dosen':

        $judul = 'Laporan Data Dosen';

        $kolom = [
            'nidn' => 'NIDN',
            'nama_dosen' => 'Nama Dosen',
            'bidang_keahlian' => 'Bidang Keahlian',
            'email' => 'Email'
        ];

        $query = mysqli_query(
            $conn,
            "SELECT nidn, nama_dosen, bidang_keahlian, email
             FROM dosen
             ORDER BY nidn ASC"
        );

        break;

    // LAPORAN MATA KULIAH
    case 'matakuliah':

        $judul = 'Laporan Data Mata Kuliah';

        $kolom = [
            'kode_mk' => 'Kode MK',
            'nama_mk' => 'Nama Mata Kuliah',
            'sks' => 'SKS',
            'semester' => 'Semester',
            'nidn' => 'NIDN Dosen'
        ];

        $query = mysqli_query(
            $conn,
            "SELECT kode_mk, nama_mk, sks, semester, nidn
             FROM mata_kuliah
             ORDER BY kode_mk ASC"
        );

        break;

    // LAPORAN KRS
    case 'krs':

        $judul = 'Laporan Data Kartu Rencana Studi';

        $kolom = [
            'nim' => 'NIM',
            'nama_mahasiswa' => 'Nama Mahasiswa',
            'kode_mk' => 'Kode MK',
            'nama_mk' => 'Mata Kuliah',
            'tahun_ajaran' => 'Tahun Ajaran',
            'nilai_angka' => 'Nilai Angka',
            'nilai_huruf' => 'Nilai Huruf',
            'tanggal_pengambilan' => 'Tanggal Pengambilan'
        ];

        $query = mysqli_query(
            $conn,
            "SELECT k.nim, m.nama_mahasiswa,
                    k.kode_mk, mk.nama_mk,
                    k.tahun_ajaran, k.nilai_angka,
                    k.nilai_huruf, k.tanggal_pengambilan
             FROM krs k
             LEFT JOIN mahasiswa m ON k.nim = m.nim
             LEFT JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk
             ORDER BY k.id_krs DESC"
        );

        break;
}

if ($jenis !== '' && !$query) {
    die("Gagal mengambil data laporan: " . e(mysqli_error($conn)));
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Laporan | Sistem Informasi Akademik</title>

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
    padding: 20px 0;
    overflow-y: auto;
}

.sidebar-logo {
    text-align: center;
    padding: 10px 15px 25px;
    border-bottom: 1px solid rgba(255,255,255,.15);
    margin-bottom: 20px;
}

.logo-uca {
    width: 75px;
    height: 75px;
    object-fit: contain;
    margin-bottom: 10px;
}

.sidebar-logo h2 {
    color: white;
    font-size: 18px;
    line-height: 1.4;
}

.sidebar-logo p {
    color: #fce7f3;
    font-size: 14px;
    margin-top: 6px;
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
    margin-left: 255px;
    padding: 25px 30px;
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
    padding: 12px 16px;
    border-radius: 7px;
    border: 1px solid #fbcfe8;
    font-size: 15px;
    color: #831843;
}

/* KARTU LAPORAN */
.content-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    border: 1px solid #fbcfe8;
    box-shadow: 0 3px 10px rgba(190,24,93,.06);
    margin-bottom: 22px;
}

.content-card h3 {
    font-size: 22px;
    color: #831843;
    margin-bottom: 18px;
}

/* PILIHAN LAPORAN */
.report-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.report-item {
    display: block;
    padding: 23px;
    background: #fdf2f8;
    border: 1px solid #fbcfe8;
    border-radius: 10px;
    text-decoration: none;
    color: #831843;
    transition: .2s;
}

.report-item:hover {
    background: #fce7f3;
    border-color: #ec4899;
    transform: translateY(-3px);
}

.report-item .icon {
    font-size: 30px;
    margin-bottom: 12px;
}

.report-item h4 {
    font-size: 19px;
    margin-bottom: 7px;
}

.report-item p {
    font-size: 15px;
    color: #806579;
}

/* TOMBOL */
.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.btn {
    display: inline-block;
    padding: 12px 19px;
    border-radius: 7px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-size: 15px;
    font-weight: 600;
}

.btn-cetak {
    background: #db2777;
    color: white;
}

.btn-cetak:hover {
    background: #9d174d;
}

.btn-kembali {
    background: #831843;
    color: white;
}

.btn-kembali:hover {
    background: #6b1239;
}

/* JUDUL CETAK */
.print-header {
    text-align: center;
    margin-bottom: 25px;
    padding-bottom: 18px;
    border-bottom: 3px solid #db2777;
}

.print-header h2 {
    font-size: 23px;
    color: #831843;
    margin-bottom: 6px;
}

.print-header h3 {
    font-size: 19px;
    color: #831843;
}

.print-header p {
    font-size: 14px;
    margin-top: 5px;
    color: #806579;
}

/* TABEL */
.table-responsive {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    border: 1px solid #f9a8d4;
    padding: 13px 11px;
    text-align: left;
    font-size: 14px;
}

th {
    background: #fce7f3;
    color: #831843;
    font-weight: 700;
}

td {
    color: #4b2940;
}

tr:nth-child(even) {
    background: #fff7fb;
}

tr:hover {
    background: #fdf2f8;
}

.empty-data {
    text-align: center;
    padding: 25px;
    color: #806579;
    font-size: 16px;
}

/* INFORMASI */
.info-box {
    padding: 15px;
    background: #fce7f3;
    color: #831843;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 15px;
}

.footer {
    text-align: center;
    padding: 25px;
    color: #806579;
    font-size: 14px;
}

/* CETAK */
@media print {

    @page {
        size: landscape;
        margin: 15mm;
    }

    body {
        background: white;
        color: black;
        font-size: 12px;
    }

    .sidebar,
    .top-bar,
    .action-buttons,
    .footer,
    .no-print {
        display: none !important;
    }

    .main-content {
        margin: 0;
        padding: 0;
        width: 100%;
    }

    .content-card {
        border: none;
        box-shadow: none;
        padding: 0;
        margin: 0;
    }

    .print-header h2,
    .print-header h3 {
        color: black;
    }

    table {
        width: 100%;
        min-width: 0;
    }

    th, td {
        border: 1px solid #333;
        color: black;
        padding: 8px;
        font-size: 11px;
    }

    th {
        background: #fce7f3 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    tr:nth-child(even) {
        background: white;
    }
}

/* RESPONSIVE */
@media(max-width: 700px) {

    .sidebar {
        width: 70px;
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

    .report-grid {
        grid-template-columns: 1fr;
    }

    .top-bar {
        flex-wrap: wrap;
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

        <a href="matakuliah.php">📚 Mata Kuliah</a>

        <a href="krs.php">📋 Data KRS</a>

        <a href="laporan.php" class="active">📄 Laporan</a>

    </nav>

</div>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="top-bar">

        <div class="page-title">

            <h3>Laporan Akademik</h3>

            <p>Sistem Informasi Akademik Universitas Cendekia Abditama</p>

        </div>

        <div class="date-box">
            📅 <?php echo date('d-m-Y'); ?>
        </div>

    </div>

    <?php if ($jenis === '') { ?>

        <!-- PILIHAN LAPORAN -->
        <div class="content-card">

            <h3>📄 Pilih Jenis Laporan</h3>

            <div class="info-box">
                Silakan pilih jenis laporan yang ingin ditampilkan atau dicetak.
            </div>

            <div class="report-grid">

                <a href="laporan.php?jenis=mahasiswa" class="report-item">

                    <div class="icon">👨‍🎓</div>

                    <h4>Laporan Mahasiswa</h4>

                    <p>Menampilkan seluruh data mahasiswa.</p>

                </a>

                <a href="laporan.php?jenis=dosen" class="report-item">

                    <div class="icon">👨‍🏫</div>

                    <h4>Laporan Dosen</h4>

                    <p>Menampilkan seluruh data dosen.</p>

                </a>

                <a href="laporan.php?jenis=matakuliah" class="report-item">

                    <div class="icon">📚</div>

                    <h4>Laporan Mata Kuliah</h4>

                    <p>Menampilkan seluruh data mata kuliah.</p>

                </a>

                <a href="laporan.php?jenis=krs" class="report-item">

                    <div class="icon">📋</div>

                    <h4>Laporan KRS</h4>

                    <p>Menampilkan seluruh data Kartu Rencana Studi.</p>

                </a>

            </div>

        </div>

    <?php } else { ?>

        <!-- DETAIL LAPORAN -->
        <div class="content-card">

            <div class="action-buttons no-print">

                <a href="laporan.php" class="btn btn-kembali">
                    ← Kembali
                </a>

                <button onclick="window.print()" class="btn btn-cetak">
                    🖨 Cetak / Simpan PDF
                </button>

            </div>

            <div class="print-header">

                <h2>UNIVERSITAS CENDEKIA ABDITAMA</h2>

                <p>SISTEM INFORMASI AKADEMIK</p>

                <h3><?php echo e($judul); ?></h3>

                <p>
                    Tanggal Cetak:
                    <?php echo date('d F Y'); ?>
                </p>

            </div>

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>

                            <?php foreach ($kolom as $label) { ?>
                                <th><?php echo e($label); ?></th>
                            <?php } ?>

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

                                <?php foreach ($kolom as $field => $label) { ?>

                                    <td>
                                        <?php
                                        $nilai = $data[$field] ?? '-';

                                        if ($field === 'tanggal_pengambilan' && !empty($nilai)) {
                                            $nilai = date('d-m-Y', strtotime($nilai));
                                        }

                                        if ($field === 'jenis_kelamin') {
                                            $nilai = $nilai === 'L'
                                                ? 'Laki-laki'
                                                : ($nilai === 'P' ? 'Perempuan' : $nilai);
                                        }

                                        echo e($nilai);
                                        ?>
                                    </td>

                                <?php } ?>

                            </tr>

                        <?php
                            }

                        } else {
                        ?>

                            <tr>
                                <td colspan="<?php echo count($kolom) + 1; ?>"
                                    class="empty-data">
                                    Belum ada data untuk ditampilkan.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

            <p style="margin-top:20px; font-size:14px; text-align:right;">
                Total Data:
                <strong><?php echo $no - 1; ?> Data</strong>
            </p>

        </div>

    <?php } ?>

    <div class="footer">
        © <?php echo date('Y'); ?>
        Universitas Cendekia Abditama.
        Sistem Informasi Akademik.
    </div>

</div>

</body>
</html>
