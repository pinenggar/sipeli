-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 26 Nov 2026 pada 19.10
-- Versi server: 10.11.16-MariaDB
-- Versi PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_perizinan_kaderisasi`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'admin', '$2y$10$s/VVxtLVfUMQ5a3ZrOmiku1nN6iznjlylqmjN2z1slSqUj05qPoB.', '2026-11-27 00:29:15'),
(2, 'pelita', '$2y$12$pNCl0WYfJQVRyWGMGmTIEOyv/OBPUodRKw1mbO.C8K93WHB2sxQHm', '2026-11-27 00:40:21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `bukti_dokumen`
--

CREATE TABLE `bukti_dokumen` (
  `id` int(11) NOT NULL,
  `perizinan_id` int(11) NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `ukuran` int(11) NOT NULL,
  `tipe` varchar(50) NOT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `bukti_dokumen`
--

INSERT INTO `bukti_dokumen` (`id`, `perizinan_id`, `nama_file`, `path_file`, `ukuran`, `tipe`, `uploaded_at`) VALUES
(1, 1, 'VINCENT KEPALA DUA.jpeg', '20261126_a365616f04e25364.jpeg', 132947, 'image/jpeg', '2026-11-27 00:45:29');

-- --------------------------------------------------------

--
-- Struktur dari tabel `perizinan`
--

CREATE TABLE `perizinan` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `tanggal_izin` date NOT NULL,
  `tanggal_acara` date NOT NULL,
  `alasan` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `perizinan`
--

INSERT INTO `perizinan` (`id`, `nama`, `nim`, `tanggal_izin`, `tanggal_acara`, `alasan`, `created_at`, `updated_at`) VALUES
(1, 'ata rizki baihqi', '123250035', '2026-11-20', '2026-11-21', 'sakit', '2026-11-27 00:45:29', '2026-11-27 00:45:29');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `bukti_dokumen`
--
ALTER TABLE `bukti_dokumen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bukti_perizinan` (`perizinan_id`);

--
-- Indeks untuk tabel `perizinan`
--
ALTER TABLE `perizinan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_perizinan_nim` (`nim`),
  ADD KEY `idx_perizinan_tanggal_acara` (`tanggal_acara`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `bukti_dokumen`
--
ALTER TABLE `bukti_dokumen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `perizinan`
--
ALTER TABLE `perizinan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `bukti_dokumen`
--
ALTER TABLE `bukti_dokumen`
  ADD CONSTRAINT `fk_bukti_perizinan` FOREIGN KEY (`perizinan_id`) REFERENCES `perizinan` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
