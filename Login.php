
<?php
session_start();
include 'Koneksi.php';

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = mysqli_real_escape_string($conn, $_POST['password']);
    $role = $_POST['role'];

    // LOGIN ADMIN
    if ($role == "admin") {

        $cek = mysqli_query(
            $conn,
            "SELECT * FROM user
             WHERE username='$user'
             AND password='$pass'"
        );

        if ($cek && mysqli_num_rows($cek) > 0) {

            $data = mysqli_fetch_assoc($cek);

            $_SESSION['login'] = true;
            $_SESSION['nama'] = $data['nama_lengkap'];
            $_SESSION['role'] = 'admin';

            header("Location: index.php");
            exit;

        } else {
            $pesan = "Username atau Password Admin salah!";
        }

    }

    // LOGIN MAHASISWA
    elseif ($role == "user") {

        $cek = mysqli_query(
            $conn,
            "SELECT * FROM mahasiswa
             WHERE nim='$user'"
        );

        if ($cek && mysqli_num_rows($cek) > 0) {

            $data = mysqli_fetch_assoc($cek);

            // Password sementara menggunakan NIM
            // Bisa diganti dengan password akun mahasiswa
            $_SESSION['login'] = true;
            $_SESSION['nama'] = $data['nama_mahasiswa'];
            $_SESSION['nim'] = $data['nim'];
            $_SESSION['role'] = 'user';

            header("Location: dashboard_mahasiswa.php");
            exit;

        } else {
            $pesan = "NIM mahasiswa tidak ditemukan!";
        }

    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login - Universitas Cendekia Abditama</title>

<style>

/* RESET */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* BACKGROUND */
body {
    font-family: Arial, sans-serif;
    min-height: 100vh;

    display: flex;
    justify-content: center;
    align-items: center;

    background-image:
        linear-gradient(
            rgba(255,255,255,0.08),
            rgba(0,20,50,0.20)
        ),
        url('assets/image/Kampus.jpg');

    background-size: cover;
    background-position: center center;
    background-repeat: no-repeat;
    background-attachment: fixed;
}

/* HEADER KAMPUS */
.header-kampus {
    position: absolute;
    top: 30px;
    left: 40px;

    display: flex;
    align-items: center;
    gap: 15px;

    z-index: 2;
}

.header-kampus img {
    width: 90px;
    height: 90px;
    object-fit: contain;
}

.identitas-kampus h1 {
    color: #123d70;
    font-size: 29px;
    font-weight: 800;
    line-height: 1.2;
    text-shadow: 1px 1px 4px white;
}

.identitas-kampus p {
    color: #173f70;
    font-size: 14px;
    font-weight: bold;
    font-style: italic;
    margin-top: 8px;
    text-shadow: 1px 1px 3px white;
}

/* KOTAK LOGIN */
.kotak-login {
    width: 350px;
    padding: 32px;

    background: rgba(253, 212, 212, 0.56);

    border-radius: 14px;

    box-shadow: 0 8px 30px rgba(0,0,0,0.25);

    position: relative;
    z-index: 3;
}

/* JUDUL */
.kotak-login h2 {
    text-align: center;
    color: #ac054d;
    font-size: 23px;
    margin-bottom: 25px;
}

/* PILIHAN LOGIN */
.pilihan-login {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.pilihan-login label {
    flex: 1;
    padding: 11px 5px;

    text-align: center;
    background: white;
    color: #ac054d;

    border: 1px solid #d5dce7;
    border-radius: 6px;

    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
}

.pilihan-login input {
    display: none;
}

.pilihan-login label:has(input:checked) {
    background: #f1036a;
    color: white;
    border-color: #f1036a;
}

/* INPUT */
.kotak-login input[type="text"],
.kotak-login input[type="password"] {
    width: 100%;
    padding: 13px;

    margin-bottom: 15px;

    border: 1px solid #d5dce7;
    border-radius: 6px;

    background: #ff3d91;
    color: white;

    font-size: 14px;
    outline: none;
}

.kotak-login input::placeholder {
    color: white;
}

.kotak-login input:focus {
    border-color: #fcb1d1;
    box-shadow: 0 0 5px rgba(52,152,219,0.3);
}

/* TOMBOL */
.kotak-login button {
    width: 100%;
    padding: 13px;

    background: #f1036a;
    color: white;

    border: none;
    border-radius: 6px;

    font-size: 15px;
    font-weight: bold;

    cursor: pointer;
    transition: 0.3s;
}

.kotak-login button:hover {
    background: #ff3d91;
}

/* PESAN ERROR */
.pesan {
    background: #f8f6f6;
    color: #d63031;

    padding: 10px;
    margin-bottom: 15px;

    text-align: center;
    border-radius: 5px;
    font-size: 13px;
}

/* RESPONSIVE */
@media (max-width: 768px) {

    body {
        flex-direction: column;
        padding: 20px;
        background-attachment: scroll;
    }

    .header-kampus {
        position: relative;
        top: auto;
        left: auto;

        justify-content: center;
        margin-bottom: 35px;
        gap: 10px;
    }

    .header-kampus img {
        width: 65px;
        height: 65px;
    }

    .identitas-kampus h1 {
        font-size: 18px;
    }

    .identitas-kampus p {
        font-size: 14px;
    }

    .kotak-login {
        width: 100%;
        max-width: 350px;
    }
}

</style>
</head>

<body>

<!-- IDENTITAS UNIVERSITAS -->
<div class="header-kampus">

    <img src="assets/image/Logo.ping"
         alt="Logo Universitas Cendekia Abditama">

    <div class="identitas-kampus">

        <h1>
            UNIVERSITAS<br>
            CENDEKIA ABDITAMA
        </h1>

        <p>
            "Unggul dalam Ilmu, Berdaya untuk Negeri"
        </p>

    </div>

</div>

<!-- FORM LOGIN -->
<div class="kotak-login">

    <h2>🔐 Login Akademik</h2>

    <?php if ($pesan != ""): ?>

        <div class="pesan">
            <?php echo htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <!-- PILIHAN ADMIN / MAHASISWA -->
        <div class="pilihan-login">

            <label>
                <input
                    type="radio"
                    name="role"
                    value="admin"
                    checked
                    onchange="ubahForm()"
                >
                👨‍💼 Admin
            </label>

            <label>
                <input
                    type="radio"
                    name="role"
                    value="user"
                    onchange="ubahForm()"
                >
                🎓 Mahasiswa
            </label>

        </div>

        <input
            type="text"
            name="username"
            id="username"
            placeholder="Username Admin"
            required
        >

        <input
            type="password"
            name="password"
            id="password"
            placeholder="Password"
            required
        >

        <button type="submit">
            Masuk
        </button>

    </form>

</div>

<script>

function ubahForm() {

    let role = document.querySelector(
        'input[name="role"]:checked'
    ).value;

    let username = document.getElementById("username");
    let password = document.getElementById("password");

    if (role == "admin") {

        username.placeholder = "Username Admin";
        password.placeholder = "Password Admin";

    } else {

        username.placeholder = "Masukkan NIM Mahasiswa";
        password.placeholder = "Masukkan NIM Mahasiswa";

    }

}

</script>

</body>
</html>
