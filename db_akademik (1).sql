-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 20 Des 2026 pada 18.58
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_akademik`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `dosen`
--

CREATE TABLE `dosen` (
  `nidn` varchar(15) NOT NULL,
  `nama_dosen` varchar(100) NOT NULL,
  `bidang_keahlian` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `dosen`
--

INSERT INTO `dosen` (`nidn`, `nama_dosen`, `bidang_keahlian`, `email`) VALUES
('001', 'Dr. Ahmad Fauzi', 'Basis Data', 'ahmad@gmail.com'),
('002', 'Budi Santoso, M.Kom', 'Pemrograman', 'budi@gmail.com'),
('003', 'Citra Dewi, M.Kom', 'Jaringan Komputer', 'citra.dosen@gmail.com'),
('004', 'Dedi Kurniawan, M.Kom', 'Sistem Informasi', 'dedi@gmail.com'),
('005', 'Eko Prasetyo, M.Kom', 'Algoritma', 'eko@gmail.com'),
('006', 'Fitri Handayani, M.Kom', 'Kecerdasan Buatan', 'fitri@gmail.com'),
('007', 'Gilang Ramadhan, M.Kom', 'Multimedia', 'gilang@gmail.com'),
('008', 'Hani Puspita, M.Kom', 'Matematika Komputer', 'hani@gmail.com'),
('009', 'Indra Gunawan, M.Kom', 'Keamanan Sistem', 'indra@gmail.com'),
('010', 'Joko Setiawan, M.Kom', 'Rekayasa Perangkat Lunak', 'joko.dosen@gmail.com');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal_kuliah`
--

CREATE TABLE `jadwal_kuliah` (
  `id_jadwal` int(11) NOT NULL,
  `kode_mk` varchar(10) NOT NULL,
  `hari` varchar(20) NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `ruang` varchar(50) NOT NULL,
  `tahun_ajaran` varchar(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `jadwal_kuliah`
--

INSERT INTO `jadwal_kuliah` (`id_jadwal`, `kode_mk`, `hari`, `jam_mulai`, `jam_selesai`, `ruang`, `tahun_ajaran`) VALUES
(1, 'MK001', 'Senin', '08:00:00', '09:40:00', 'R.201', '2026/2027'),
(2, 'MK002', 'Selasa', '08:00:00', '09:40:00', 'R.202', '2026/2027'),
(3, 'MK003', 'Rabu', '10:00:00', '11:40:00', 'R.203', '2026/2027'),
(4, 'MK004', 'Kamis', '13:00:00', '14:40:00', 'R.204', '2026/2027'),
(5, 'MK005', 'Jumat', '08:00:00', '09:40:00', 'R.205', '2026/2027'),
(6, 'MK006', 'Sabtu', '10:00:00', '11:40:00', 'R.206', '2026/2027');

-- --------------------------------------------------------

--
-- Struktur dari tabel `krs`
--

CREATE TABLE `krs` (
  `id_krs` int(11) NOT NULL,
  `nim` varchar(15) NOT NULL,
  `kode_mk` varchar(10) NOT NULL,
  `tahun_ajaran` varchar(9) NOT NULL,
  `nilai_angka` decimal(5,2) DEFAULT NULL,
  `nilai_huruf` char(2) DEFAULT NULL,
  `tanggal_pengambilan` date NOT NULL
) ;

--
-- Dumping data untuk tabel `krs`
--

INSERT INTO `krs` (`id_krs`, `nim`, `kode_mk`, `tahun_ajaran`, `nilai_angka`, `nilai_huruf`, `tanggal_pengambilan`) VALUES
(1, '2522105001', 'MK001', '2026/2027', 85.00, 'A', '2026-08-10'),
(2, '2522105002', 'MK002', '2026/2027', 80.00, 'A', '2026-08-10'),
(3, '2522105003', 'MK003', '2026/2027', 75.00, 'B', '2026-08-11'),
(4, '2522105004', 'MK004', '2026/2027', 90.00, 'A', '2026-08-11'),
(5, '2522105005', 'MK001', '2026/2027', 88.00, 'A', '2026-08-12'),
(6, '2522105006', 'MK005', '2026/2027', 78.00, 'B', '2026-08-12'),
(7, '2522105007', 'MK006', '2026/2027', 82.00, 'A', '2026-08-13'),
(8, '2522105008', 'MK007', '2026/2027', 70.00, 'B', '2026-08-13'),
(9, '2522105009', 'MK008', '2026/2027', 95.00, 'A', '2026-08-14'),
(10, '2522105010', 'MK009', '2026/2027', 85.00, 'A', '2026-08-14'),
(11, '2522105005', 'MK002', '2026/2027', 86.00, 'A', '2026-08-13'),
(12, '2522105005', 'MK003', '2026/2027', 82.00, 'A', '2026-08-14'),
(13, '2522105005', 'MK004', '2026/2027', 90.00, 'A', '2026-08-15'),
(14, '2522105005', 'MK005', '2026/2027', 84.00, 'A', '2026-08-16'),
(15, '2522105005', 'MK006', '2026/2027', 87.00, 'A', '2026-08-17');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `nim` varchar(15) NOT NULL,
  `nama_mahasiswa` varchar(100) NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `program_studi` varchar(100) NOT NULL,
  `angkatan` year(4) NOT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mahasiswa`
--

INSERT INTO `mahasiswa` (`nim`, `nama_mahasiswa`, `jenis_kelamin`, `program_studi`, `angkatan`, `email`) VALUES
('2522105001', 'Andi Pratama', 'L', 'Teknik Informatika', '2025', 'andi@gmail.com'),
('2522105002', 'Bunga Lestari', 'P', 'Teknik Informatika', '2025', 'bunga@gmail.com'),
('2522105003', 'Citra Maharani', 'P', 'Sistem Informasi', '2025', 'citra@gmail.com'),
('2522105004', 'Dimas Saputra', 'L', 'Teknik Informatika', '2024', 'dimas@gmail.com'),
('2522105005', 'Siti Khodijah', 'P', 'Teknik Informatika', '2025', 'siti@gmail.com'),
('2522105006', 'Fajar Ramadhan', 'L', 'Sistem Informasi', '2024', 'fajar@gmail.com'),
('2522105007', 'Gita Permata', 'P', 'Manajemen Informatika', '2025', 'gita@gmail.com'),
('2522105008', 'Hendra Wijaya', 'L', 'Teknik Informatika', '2024', 'hendra@gmail.com'),
('2522105009', 'Indah Sari', 'P', 'Sistem Informasi', '2025', 'indah@gmail.com'),
('2522105010', 'Joko Susilo', 'L', 'Manajemen Informatika', '2024', 'joko@gmail.com'),
('2522105050', 'Nayla boneta', 'P', 'Sistem Informasi', '2025', 'Naylong@gmail.com'),
('2522105055', 'ajeng', 'P', 'Teknik Informatika', '2025', 'ajeng@gmail.com');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mata_kuliah`
--

CREATE TABLE `mata_kuliah` (
  `kode_mk` varchar(10) NOT NULL,
  `nama_mk` varchar(100) NOT NULL,
  `sks` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `nidn` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mata_kuliah`
--

INSERT INTO `mata_kuliah` (`kode_mk`, `nama_mk`, `sks`, `semester`, `nidn`) VALUES
('MK001', 'Basis Data', 3, 3, '001'),
('MK002', 'Pemrograman Web', 3, 3, '002'),
('MK003', 'Jaringan Komputer', 3, 4, '003'),
('MK004', 'Sistem Informasi', 2, 2, '004'),
('MK005', 'Algoritma dan Pemrograman', 3, 1, '005'),
('MK006', 'Kecerdasan Buatan', 3, 5, '006'),
('MK007', 'Multimedia', 2, 4, '007'),
('MK008', 'Matematika Diskrit', 3, 1, '008'),
('MK009', 'Keamanan Komputer', 3, 5, '009'),
('MK010', 'Rekayasa Perangkat Lunak', 3, 4, '010');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`id`, `username`, `password`, `nama_lengkap`) VALUES
(1, 'admin', 'admin123', 'Administrator Sistem');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `dosen`
--
ALTER TABLE `dosen`
  ADD PRIMARY KEY (`nidn`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `jadwal_kuliah`
--
ALTER TABLE `jadwal_kuliah`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `kode_mk` (`kode_mk`);

--
-- Indeks untuk tabel `krs`
--
ALTER TABLE `krs`
  ADD PRIMARY KEY (`id_krs`),
  ADD UNIQUE KEY `nim` (`nim`,`kode_mk`,`tahun_ajaran`),
  ADD KEY `kode_mk` (`kode_mk`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`nim`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `mata_kuliah`
--
ALTER TABLE `mata_kuliah`
  ADD PRIMARY KEY (`kode_mk`),
  ADD KEY `nidn` (`nidn`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `jadwal_kuliah`
--
ALTER TABLE `jadwal_kuliah`
  MODIFY `id_jadwal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `krs`
--
ALTER TABLE `krs`
  MODIFY `id_krs` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `jadwal_kuliah`
--
ALTER TABLE `jadwal_kuliah`
  ADD CONSTRAINT `jadwal_kuliah_ibfk_1` FOREIGN KEY (`kode_mk`) REFERENCES `mata_kuliah` (`kode_mk`);

--
-- Ketidakleluasaan untuk tabel `krs`
--
ALTER TABLE `krs`
  ADD CONSTRAINT `krs_ibfk_1` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`),
  ADD CONSTRAINT `krs_ibfk_2` FOREIGN KEY (`kode_mk`) REFERENCES `mata_kuliah` (`kode_mk`);

--
-- Ketidakleluasaan untuk tabel `mata_kuliah`
--
ALTER TABLE `mata_kuliah`
  ADD CONSTRAINT `mata_kuliah_ibfk_1` FOREIGN KEY (`nidn`) REFERENCES `dosen` (`nidn`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
