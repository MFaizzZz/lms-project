-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 11 Bulan Mei 2026 pada 18.14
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
-- Database: `lms_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `activity_log`
--

CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `activity_log`
--

INSERT INTO `activity_log` (`id`, `user_id`, `activity`, `created_at`) VALUES
(165, 8, 'Registrasi akun baru sebagai admin', '2026-04-16 11:17:45'),
(166, 8, 'Login ke sistem', '2026-04-16 11:17:54'),
(167, 8, 'Login ke sistem', '2026-04-16 11:25:45'),
(168, 8, 'Login ke sistem', '2026-04-16 14:38:06'),
(173, 8, 'Login ke sistem', '2026-04-16 14:45:07'),
(174, 8, 'Login ke sistem', '2026-04-16 17:16:10'),
(184, 8, 'Login ke sistem', '2026-04-16 17:25:52'),
(185, 8, 'Login ke sistem', '2026-04-16 17:33:24'),
(189, 8, 'Login ke sistem', '2026-04-16 17:35:14'),
(198, 8, 'Login ke sistem', '2026-04-16 17:56:26'),
(218, 8, 'Login ke sistem', '2026-04-16 18:26:41'),
(237, 8, 'Login ke sistem', '2026-04-16 19:19:19'),
(238, 8, 'Login ke sistem', '2026-04-17 03:04:26'),
(248, 8, 'Login ke sistem', '2026-04-19 03:29:18'),
(268, 8, 'Login ke sistem', '2026-04-19 07:47:37'),
(275, 8, 'Login ke sistem', '2026-04-26 08:03:27'),
(277, 8, 'Login ke sistem', '2026-04-26 08:09:25'),
(278, 8, 'Login ke sistem', '2026-04-26 08:09:25'),
(279, 8, 'Login ke sistem', '2026-04-26 11:05:35'),
(280, 8, 'Login ke sistem', '2026-04-26 11:16:20'),
(283, 8, 'Login ke sistem', '2026-04-26 11:20:07'),
(294, 8, 'Login ke sistem', '2026-04-26 11:24:06'),
(297, 8, 'Login ke sistem', '2026-04-26 11:41:19'),
(298, 8, 'Login ke sistem', '2026-04-26 11:51:35'),
(299, 8, 'Login ke sistem', '2026-04-26 12:13:08'),
(301, 8, 'Login ke sistem', '2026-04-26 12:35:34'),
(306, 8, 'Login ke sistem', '2026-04-26 12:51:42'),
(312, 8, 'Login ke sistem', '2026-04-26 18:20:38'),
(313, 60, 'Login ke sistem', '2026-04-26 18:36:23'),
(314, 60, 'Login sebagai siswa', '2026-04-26 18:36:23'),
(315, 60, 'Mengumpulkan tugas teks', '2026-04-26 18:36:41'),
(316, 60, 'Login sebagai siswa', '2026-04-26 18:36:41'),
(319, 60, 'Login ke sistem', '2026-04-26 18:37:54'),
(320, 60, 'Login sebagai siswa', '2026-04-26 18:37:54'),
(321, 60, 'Login sebagai siswa', '2026-04-26 18:38:12'),
(322, 8, 'Login ke sistem', '2026-04-27 06:10:48'),
(323, 8, 'Login ke sistem', '2026-04-27 06:40:37'),
(324, 8, 'Login ke sistem', '2026-04-27 06:57:04'),
(328, 8, 'Login ke sistem', '2026-04-27 06:59:55'),
(329, 8, 'Login ke sistem', '2026-04-27 07:17:36'),
(331, 8, 'Login ke sistem', '2026-04-27 07:40:31'),
(332, 101, 'Login ke sistem', '2026-04-27 07:40:52'),
(333, 8, 'Login ke sistem', '2026-04-27 07:49:13'),
(334, 8, 'Mengelola kelas 6A (buat:8, ubah:0) untuk guru: Hijrah Nisyah, S.Pd.I', '2026-04-27 07:49:23'),
(335, 8, 'Mengelola kelas 2 (buat:8, ubah:0) untuk guru: Misrah, S.Pd', '2026-04-27 07:50:07'),
(336, 8, 'Mengelola kelas 1 (buat:8, ubah:0) untuk guru: Nur Irwani, S.Pd', '2026-04-27 07:50:17'),
(337, 8, 'Mengelola kelas 3 (buat:8, ubah:0) untuk guru: Marhaeni, S.Pd', '2026-04-27 07:50:27'),
(338, 8, 'Mengelola kelas 4 (buat:8, ubah:0) untuk guru: Syahruddin, S.Pd', '2026-04-27 07:50:37'),
(339, 8, 'Mengelola kelas 5 (buat:8, ubah:0) untuk guru: Bau Rina, S.Pd.I', '2026-04-27 07:50:46'),
(340, 8, 'Mengelola kelas 6B (buat:8, ubah:0) untuk guru: Rosmiati, S.Pd.I', '2026-04-27 07:50:55'),
(341, 8, 'Login ke sistem', '2026-04-27 07:51:40'),
(342, 101, 'Login ke sistem', '2026-04-27 07:52:09'),
(343, 8, 'Login ke sistem', '2026-04-27 07:57:37'),
(344, 101, 'Login ke sistem', '2026-04-27 07:58:25'),
(345, 101, 'Membuat tugas: Pengertian untuk kelas ID: 16', '2026-04-27 08:00:09'),
(346, 8, 'Login ke sistem', '2026-04-27 13:35:43'),
(347, 8, 'Login ke sistem', '2026-04-27 13:38:02'),
(348, 101, 'Login ke sistem', '2026-04-27 13:38:49'),
(349, 8, 'Login ke sistem', '2026-04-27 13:44:32'),
(350, 101, 'Login ke sistem', '2026-04-27 13:45:21'),
(351, 60, 'Login ke sistem', '2026-04-27 13:46:02'),
(352, 60, 'Login sebagai siswa', '2026-04-27 13:46:02'),
(353, 60, 'Login sebagai siswa', '2026-04-27 13:46:19'),
(354, 60, 'Login sebagai siswa', '2026-04-27 13:46:31'),
(355, 8, 'Login ke sistem', '2026-04-27 13:47:58'),
(356, 8, 'Login ke sistem', '2026-04-27 13:48:55'),
(357, 101, 'Login ke sistem', '2026-04-27 13:50:12'),
(358, 8, 'Login ke sistem', '2026-04-27 13:52:00'),
(359, 8, 'Login ke sistem', '2026-04-27 14:27:54'),
(360, 101, 'Login ke sistem', '2026-04-27 15:15:23'),
(361, 8, 'Login ke sistem', '2026-04-27 15:21:41'),
(362, 101, 'Login ke sistem', '2026-04-27 15:23:30'),
(363, 101, 'Input nilai UTS=90, UAS=95 untuk siswa: Aiman Akib', '2026-04-27 15:24:19'),
(364, 101, 'Membuat tugas: Grammar 3 untuk kelas ID: 17', '2026-04-27 15:25:13'),
(365, 8, 'Login ke sistem', '2026-04-27 15:25:17'),
(366, 98, 'Login ke sistem', '2026-04-27 15:25:33'),
(367, 98, 'Login sebagai siswa', '2026-04-27 15:25:33'),
(368, 98, 'Mengumpulkan tugas teks', '2026-04-27 15:25:40'),
(369, 98, 'Login sebagai siswa', '2026-04-27 15:25:40'),
(370, 98, 'Mengumpulkan tugas teks', '2026-04-27 15:25:52'),
(371, 98, 'Login sebagai siswa', '2026-04-27 15:25:52'),
(372, 101, 'Login ke sistem', '2026-04-27 15:26:10'),
(373, 60, 'Login ke sistem', '2026-04-27 15:28:58'),
(374, 60, 'Login sebagai siswa', '2026-04-27 15:28:58'),
(375, 60, 'Login sebagai siswa', '2026-04-27 15:38:40'),
(376, 8, 'Login ke sistem', '2026-04-27 15:39:25'),
(377, 98, 'Login ke sistem', '2026-04-27 15:39:41'),
(378, 98, 'Login sebagai siswa', '2026-04-27 15:39:41'),
(379, 98, 'Login sebagai siswa', '2026-04-27 15:40:13'),
(380, 8, 'Login ke sistem', '2026-04-27 15:40:26'),
(381, 101, 'Login ke sistem', '2026-04-27 15:41:13'),
(382, 98, 'Login ke sistem', '2026-04-27 15:50:02'),
(383, 98, 'Login sebagai siswa', '2026-04-27 15:50:02'),
(384, 98, 'Login sebagai siswa', '2026-04-27 15:50:34'),
(385, 8, 'Login ke sistem', '2026-04-27 15:50:40'),
(386, 101, 'Login ke sistem', '2026-04-27 15:50:57'),
(387, 8, 'Login ke sistem', '2026-04-27 16:09:49'),
(388, 98, 'Login ke sistem', '2026-04-27 16:11:27'),
(389, 98, 'Login sebagai siswa', '2026-04-27 16:11:27'),
(390, 101, 'Login ke sistem', '2026-04-27 16:11:45'),
(391, 98, 'Login ke sistem', '2026-04-27 16:30:51'),
(392, 98, 'Login sebagai siswa', '2026-04-27 16:30:51'),
(393, 98, 'Login sebagai siswa', '2026-04-27 16:31:16'),
(394, 8, 'Login ke sistem', '2026-04-27 16:31:23'),
(395, 8, 'Login ke sistem', '2026-04-27 17:06:49'),
(396, 101, 'Login ke sistem', '2026-04-27 17:22:32'),
(397, 8, 'Login ke sistem', '2026-04-27 17:24:49'),
(398, 8, 'Login ke sistem', '2026-04-27 17:25:32'),
(399, 8, 'Login ke sistem', '2026-04-27 17:26:16'),
(400, 8, 'Login ke sistem', '2026-04-27 17:26:46'),
(401, 98, 'Login ke sistem', '2026-04-27 17:27:26'),
(402, 98, 'Login sebagai siswa', '2026-04-27 17:27:26'),
(403, 98, 'Login sebagai siswa', '2026-04-27 17:27:47'),
(404, 98, 'Login sebagai siswa', '2026-04-27 17:30:54'),
(405, 98, 'Login sebagai siswa', '2026-04-27 17:31:04'),
(406, 98, 'Login sebagai siswa', '2026-04-27 17:31:07'),
(407, 98, 'Login sebagai siswa', '2026-04-27 17:31:09'),
(408, 101, 'Login ke sistem', '2026-04-27 17:31:20'),
(409, 101, 'Input nilai UTS=80, UAS=87 untuk siswa: Aiman Akib', '2026-04-27 17:31:46'),
(410, 8, 'Login ke sistem', '2026-04-30 02:39:55'),
(411, 8, 'Login ke sistem', '2026-04-30 02:40:34'),
(412, 8, 'Login ke sistem', '2026-04-30 02:42:08'),
(413, 98, 'Login ke sistem', '2026-04-30 02:42:22'),
(414, 98, 'Login sebagai siswa', '2026-04-30 02:42:22'),
(415, 98, 'Login sebagai siswa', '2026-04-30 02:42:38'),
(416, 101, 'Login ke sistem', '2026-04-30 02:43:05'),
(417, 101, 'Membuat tugas: sdasda untuk kelas ID: 17', '2026-04-30 02:43:23'),
(418, 98, 'Login ke sistem', '2026-04-30 02:44:53'),
(419, 98, 'Login sebagai siswa', '2026-04-30 02:44:53'),
(420, 98, 'Mengumpulkan tugas teks', '2026-04-30 02:45:14'),
(421, 98, 'Login sebagai siswa', '2026-04-30 02:45:14'),
(422, 101, 'Login ke sistem', '2026-04-30 02:45:43'),
(423, 98, 'Login ke sistem', '2026-04-30 02:51:36'),
(424, 98, 'Login sebagai siswa', '2026-04-30 02:51:36'),
(425, 98, 'Login sebagai siswa', '2026-04-30 02:51:46'),
(426, 8, 'Login ke sistem', '2026-04-30 02:52:25'),
(427, 101, 'Login ke sistem', '2026-04-30 02:53:02'),
(428, 101, 'Membuat tugas: Daily conversation untuk kelas ID: 17', '2026-04-30 02:54:23'),
(429, 98, 'Login ke sistem', '2026-04-30 02:54:35'),
(430, 98, 'Login sebagai siswa', '2026-04-30 02:54:35'),
(431, 8, 'Login ke sistem', '2026-04-30 03:11:04'),
(432, 8, 'Login ke sistem', '2026-05-05 08:25:24'),
(433, 98, 'Login ke sistem', '2026-05-05 08:26:05'),
(434, 98, 'Login sebagai siswa', '2026-05-05 08:26:05'),
(435, 98, 'Login sebagai siswa', '2026-05-05 09:06:30'),
(436, 98, 'Login sebagai siswa', '2026-05-05 09:06:40'),
(437, 98, 'Login sebagai siswa', '2026-05-05 09:06:46'),
(438, 8, 'Login ke sistem', '2026-05-05 15:03:50'),
(439, 101, 'Login ke sistem', '2026-05-11 09:44:52'),
(440, 8, 'Login ke sistem', '2026-05-11 10:03:51'),
(441, 101, 'Login ke sistem', '2026-05-11 10:04:10'),
(442, 8, 'Login ke sistem', '2026-05-11 10:06:13'),
(443, 101, 'Login ke sistem', '2026-05-11 10:09:16'),
(444, 101, 'Membuat tugas: latihan tes web untuk kelas ID: 16', '2026-05-11 10:10:55'),
(445, 8, 'Login ke sistem', '2026-05-11 10:25:22'),
(446, 8, 'Login ke sistem', '2026-05-11 13:02:47'),
(447, 101, 'Login ke sistem', '2026-05-11 13:31:07'),
(448, 8, 'Login ke sistem', '2026-05-11 13:31:23'),
(449, 8, 'Login ke sistem', '2026-05-11 16:01:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `assignment`
--

CREATE TABLE `assignment` (
  `id` int(11) NOT NULL,
  `mapel_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file` varchar(255) DEFAULT NULL,
  `due_date` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `assignment`
--

INSERT INTO `assignment` (`id`, `mapel_id`, `class_id`, `title`, `description`, `file`, `due_date`, `created_by`, `created_at`) VALUES
(7, NULL, 16, 'Pengertian', 'Apa Pengertian dari Bahasa dan tujuannya', NULL, '2026-04-30 23:59:59', 101, '2026-04-27 08:00:09'),
(8, NULL, 17, 'Grammar 3', 'Terjemahkan', NULL, '2026-05-01 23:59:59', 101, '2026-04-27 15:25:13'),
(9, NULL, 17, 'sdasda', 'asd', NULL, '2026-04-30 23:59:59', 101, '2026-04-30 02:43:23'),
(10, NULL, 17, 'Daily conversation', 'Buat percakapan dengan siswa lain', NULL, NULL, 101, '2026-04-30 02:54:23'),
(11, NULL, 16, 'latihan tes web', 'tes website ini', 'uploads/assignments/1778494255_240209501082_MUH-RESTU-RANO_TUGAS-3_K3.pdf', '2026-05-13 23:59:59', 101, '2026-05-11 10:10:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `class`
--

CREATE TABLE `class` (
  `id` int(11) NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `class`
--

INSERT INTO `class` (`id`, `class_name`, `subject`, `created_by`, `created_at`) VALUES
(16, '6A', 'BAHASA INDONESIA', 101, '2026-04-27 07:49:23'),
(17, '6A', 'BAHASA INGGRIS', 101, '2026-04-27 07:49:23'),
(18, '6A', 'ILMU PENGETAHUAN ALAM', 101, '2026-04-27 07:49:23'),
(19, '6A', 'ILMU PENGETAHUAN SOSIAL', 101, '2026-04-27 07:49:23'),
(20, '6A', 'MATEMATIKA', 101, '2026-04-27 07:49:23'),
(21, '6A', 'PENDIDIKAN AGAMA', 101, '2026-04-27 07:49:23'),
(22, '6A', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 101, '2026-04-27 07:49:23'),
(23, '6A', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 101, '2026-04-27 07:49:23'),
(24, '2', 'BAHASA INDONESIA', 102, '2026-04-27 07:50:07'),
(25, '2', 'BAHASA INGGRIS', 102, '2026-04-27 07:50:07'),
(26, '2', 'ILMU PENGETAHUAN ALAM', 102, '2026-04-27 07:50:07'),
(27, '2', 'ILMU PENGETAHUAN SOSIAL', 102, '2026-04-27 07:50:07'),
(28, '2', 'MATEMATIKA', 102, '2026-04-27 07:50:07'),
(29, '2', 'PENDIDIKAN AGAMA', 102, '2026-04-27 07:50:07'),
(30, '2', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 102, '2026-04-27 07:50:07'),
(31, '2', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 102, '2026-04-27 07:50:07'),
(32, '1', 'BAHASA INDONESIA', 103, '2026-04-27 07:50:17'),
(33, '1', 'BAHASA INGGRIS', 103, '2026-04-27 07:50:17'),
(34, '1', 'ILMU PENGETAHUAN ALAM', 103, '2026-04-27 07:50:17'),
(35, '1', 'ILMU PENGETAHUAN SOSIAL', 103, '2026-04-27 07:50:17'),
(36, '1', 'MATEMATIKA', 103, '2026-04-27 07:50:17'),
(37, '1', 'PENDIDIKAN AGAMA', 103, '2026-04-27 07:50:17'),
(38, '1', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 103, '2026-04-27 07:50:17'),
(39, '1', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 103, '2026-04-27 07:50:17'),
(40, '3', 'BAHASA INDONESIA', 104, '2026-04-27 07:50:27'),
(41, '3', 'BAHASA INGGRIS', 104, '2026-04-27 07:50:27'),
(42, '3', 'ILMU PENGETAHUAN ALAM', 104, '2026-04-27 07:50:27'),
(43, '3', 'ILMU PENGETAHUAN SOSIAL', 104, '2026-04-27 07:50:27'),
(44, '3', 'MATEMATIKA', 104, '2026-04-27 07:50:27'),
(45, '3', 'PENDIDIKAN AGAMA', 104, '2026-04-27 07:50:27'),
(46, '3', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 104, '2026-04-27 07:50:27'),
(47, '3', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 104, '2026-04-27 07:50:27'),
(48, '4', 'BAHASA INDONESIA', 106, '2026-04-27 07:50:37'),
(49, '4', 'BAHASA INGGRIS', 106, '2026-04-27 07:50:37'),
(50, '4', 'ILMU PENGETAHUAN ALAM', 106, '2026-04-27 07:50:37'),
(51, '4', 'ILMU PENGETAHUAN SOSIAL', 106, '2026-04-27 07:50:37'),
(52, '4', 'MATEMATIKA', 106, '2026-04-27 07:50:37'),
(53, '4', 'PENDIDIKAN AGAMA', 106, '2026-04-27 07:50:37'),
(54, '4', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 106, '2026-04-27 07:50:37'),
(55, '4', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 106, '2026-04-27 07:50:37'),
(56, '5', 'BAHASA INDONESIA', 105, '2026-04-27 07:50:46'),
(57, '5', 'BAHASA INGGRIS', 105, '2026-04-27 07:50:46'),
(58, '5', 'ILMU PENGETAHUAN ALAM', 105, '2026-04-27 07:50:46'),
(59, '5', 'ILMU PENGETAHUAN SOSIAL', 105, '2026-04-27 07:50:46'),
(60, '5', 'MATEMATIKA', 105, '2026-04-27 07:50:46'),
(61, '5', 'PENDIDIKAN AGAMA', 105, '2026-04-27 07:50:46'),
(62, '5', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 105, '2026-04-27 07:50:46'),
(63, '5', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 105, '2026-04-27 07:50:46'),
(64, '6B', 'BAHASA INDONESIA', 107, '2026-04-27 07:50:55'),
(65, '6B', 'BAHASA INGGRIS', 107, '2026-04-27 07:50:55'),
(66, '6B', 'ILMU PENGETAHUAN ALAM', 107, '2026-04-27 07:50:55'),
(67, '6B', 'ILMU PENGETAHUAN SOSIAL', 107, '2026-04-27 07:50:55'),
(68, '6B', 'MATEMATIKA', 107, '2026-04-27 07:50:55'),
(69, '6B', 'PENDIDIKAN AGAMA', 107, '2026-04-27 07:50:55'),
(70, '6B', 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 107, '2026-04-27 07:50:55'),
(71, '6B', 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 107, '2026-04-27 07:50:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `class_subject`
--

CREATE TABLE `class_subject` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `enroll`
--

CREATE TABLE `enroll` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `guru`
--

CREATE TABLE `guru` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nip` varchar(30) NOT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `guru`
--

INSERT INTO `guru` (`id`, `user_id`, `nip`, `alamat`, `created_at`) VALUES
(1, 101, '190101779436546172', 'Kajang, Bulukumba', '2026-05-11 10:25:22'),
(2, 102, '190102021375359055', 'Kajang, Bulukumba', '2026-05-11 10:25:22'),
(3, 103, '190103768567187496', 'Kajang, Bulukumba', '2026-05-11 10:25:22'),
(4, 104, '190104778709891046', 'Kajang, Bulukumba', '2026-05-11 10:25:22'),
(5, 105, '190105587847923476', 'Kajang, Bulukumba', '2026-05-11 10:25:22'),
(6, 106, '190106603109974975', 'Kajang, Bulukumba', '2026-05-11 10:25:22'),
(7, 107, '190107252006135184', 'Kajang, Bulukumba', '2026-05-11 10:25:22');

-- --------------------------------------------------------

--
-- Struktur dari tabel `login_quote`
--

CREATE TABLE `login_quote` (
  `id` int(11) NOT NULL,
  `quote` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `login_quote`
--

INSERT INTO `login_quote` (`id`, `quote`) VALUES
(1, 'Belajar hari ini adalah investasi untuk masa depanmu. Semangat!'),
(2, 'Setiap tugas yang kamu selesaikan membuatmu selangkah lebih maju.'),
(3, 'Kegagalan bukan akhir, tapi bagian dari proses. Ayo coba lagi!'),
(4, 'Ilmu tidak akan mengkhianati usaha. Teruslah belajar!'),
(5, 'Sukses dimulai dari keberanian untuk mencoba.');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mata_pelajaran`
--

CREATE TABLE `mata_pelajaran` (
  `id` int(11) NOT NULL,
  `nama_mapel` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `mata_pelajaran`
--

INSERT INTO `mata_pelajaran` (`id`, `nama_mapel`, `deskripsi`, `created_at`) VALUES
(1, 'MATEMATIKA', 'Matematika adalah mata pelajaran yang mempelajari tentang angka, pola, struktur, dan hubungan antar konsep secara logis dan sistematis. Dalam matematika, siswa belajar menghitung, memahami bentuk (geometri), menganalisis data, serta memecahkan masalah menggunakan rumus dan penalaran.', '2026-04-16 14:39:35'),
(2, 'BAHASA INGGRIS', 'Bahasa Inggris adalah mata pelajaran yang mempelajari cara berkomunikasi menggunakan bahasa Inggris. Materinya meliputi keterampilan membaca, menulis, mendengar, dan berbicara.', '2026-04-16 14:41:12'),
(3, 'PENDIDIKAN AGAMA', 'Pendidikan Agama Islam adalah mata pelajaran yang mempelajari ajaran Islam berdasarkan Al-Qur’an dan Hadis. Materinya mencakup akidah (keimanan), ibadah, akhlak, serta sejarah Islam.', '2026-04-16 14:41:32'),
(4, 'ILMU PENGETAHUAN ALAM', 'IPA (Ilmu Pengetahuan Alam) adalah mata pelajaran yang mempelajari tentang alam dan fenomena yang terjadi di dalamnya, seperti makhluk hidup, energi, benda, dan lingkungan.', '2026-04-16 14:42:04'),
(5, 'ILMU PENGETAHUAN SOSIAL', 'IPS (Ilmu Pengetahuan Sosial) adalah mata pelajaran yang mempelajari kehidupan sosial manusia, termasuk ekonomi, sejarah, geografi, dan interaksi sosial.', '2026-04-16 14:42:14'),
(6, 'BAHASA INDONESIA', 'Mata pelajaran Bahasa Indonesia bertujuan untuk mengembangkan kemampuan siswa dalam berkomunikasi secara lisan dan tulisan dengan baik dan benar. Siswa dilatih membaca, menulis, menyimak, dan berbicara melalui berbagai kegiatan yang menyenangkan serta sesuai dengan tingkat perkembangan mereka.', '2026-04-27 07:35:49'),
(7, 'PENDIDIKAN PANCASILA DAN KEWARGANEGARAAN', 'PPKn bertujuan membentuk karakter siswa agar menjadi warga negara yang baik. Siswa diajarkan nilai-nilai Pancasila, aturan, hak dan kewajiban, serta sikap disiplin dan tanggung jawab.', '2026-04-27 07:36:17'),
(8, 'PENDIDIKAN JASMANI OLAHRAGA DAN KESEHATAN  (PJOK)', 'PJOK bertujuan menjaga kebugaran jasmani dan kesehatan siswa melalui aktivitas fisik, olahraga, dan permainan. Selain itu, siswa juga diajarkan pentingnya hidup sehat dan sportif.', '2026-04-27 07:38:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `nilai_akademik`
--

CREATE TABLE `nilai_akademik` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `nilai_uts` decimal(5,2) DEFAULT 0.00,
  `nilai_uas` decimal(5,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `nilai_akademik`
--

INSERT INTO `nilai_akademik` (`id`, `user_id`, `class_id`, `nilai_uts`, `nilai_uas`, `created_at`, `updated_at`) VALUES
(4, 98, 17, 90.00, 95.00, '2026-04-27 15:24:19', '2026-04-27 15:24:19'),
(5, 98, 16, 80.00, 87.00, '2026-04-27 17:31:46', '2026-04-27 17:31:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notification`
--

CREATE TABLE `notification` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_requests`
--

CREATE TABLE `password_reset_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `alasan` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `new_password_hint` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `password_reset_requests`
--

INSERT INTO `password_reset_requests` (`id`, `user_id`, `alasan`, `status`, `new_password_hint`, `created_at`, `resolved_at`) VALUES
(2, 60, 'lupa password', 'approved', '20210701', '2026-04-27 13:48:51', '2026-04-27 21:49:19'),
(3, 98, 'lupa', 'approved', '20210739', '2026-04-27 17:25:28', '2026-04-28 01:25:54'),
(4, 101, 'lupaka', 'pending', NULL, '2026-04-30 02:40:25', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `student`
--

CREATE TABLE `student` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nis` varchar(20) NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `student`
--

INSERT INTO `student` (`id`, `user_id`, `nis`, `tanggal_lahir`, `alamat`, `created_at`) VALUES
(46, 60, '20210701', '2014-09-10', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(47, 61, '20210702', '2014-07-07', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(48, 62, '20210703', '2014-07-01', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(49, 63, '20210704', '2014-12-12', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(50, 64, '20210705', '2014-03-30', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(51, 65, '20210706', '2014-05-17', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(52, 66, '20210707', '2014-02-19', 'Kajang, Bulukumba', '2026-04-26 18:35:44'),
(53, 67, '20210708', '2014-07-22', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(54, 68, '20210709', '2014-05-14', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(55, 69, '20210710', '2014-03-04', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(56, 70, '20210711', '2014-10-05', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(57, 71, '20210712', '2014-04-13', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(58, 72, '20210713', '2014-02-18', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(59, 73, '20210714', '2014-10-24', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(60, 74, '20210715', '2014-09-01', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(61, 75, '20210716', '2014-11-23', 'Kajang, Bulukumba', '2026-04-26 18:35:45'),
(62, 76, '20210717', '2014-06-24', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(63, 77, '20210718', '2014-09-15', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(64, 78, '20210719', '2014-02-01', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(65, 79, '20210720', '2014-04-29', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(66, 80, '20210721', '2014-05-11', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(67, 81, '20210722', '2014-10-27', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(68, 82, '20210723', '2014-01-12', 'Kajang, Bulukumba', '2026-04-26 18:35:46'),
(69, 83, '20210724', '2014-09-10', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(70, 84, '20210725', '2014-05-14', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(71, 85, '20210726', '2014-10-04', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(72, 86, '20210727', '2014-09-10', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(73, 87, '20210728', '2014-03-09', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(74, 88, '20210729', '2014-11-06', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(75, 89, '20210730', '2014-09-08', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(76, 90, '20210731', '2014-11-22', 'Kajang, Bulukumba', '2026-04-26 18:35:47'),
(77, 91, '20210732', '2014-05-25', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(78, 92, '20210733', '2014-04-22', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(79, 93, '20210734', '2014-05-03', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(80, 94, '20210735', '2014-10-08', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(81, 95, '20210736', '2014-10-31', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(82, 96, '20210737', '2014-11-06', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(83, 97, '20210738', '2014-10-01', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(84, 98, '20210739', '2014-03-15', 'Kajang, Bulukumba', '2026-04-26 18:35:48'),
(85, 99, '20210740', '2014-10-06', 'Kajang, Bulukumba', '2026-04-26 18:35:49'),
(86, 100, '20210741', '2014-03-16', 'Kajang, Bulukumba', '2026-04-26 18:35:49');

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_class`
--

CREATE TABLE `student_class` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `student_class`
--

INSERT INTO `student_class` (`id`, `user_id`, `class_id`, `joined_at`) VALUES
(374, 98, 16, '2026-04-27 07:58:07'),
(375, 98, 17, '2026-04-27 07:58:07'),
(376, 98, 18, '2026-04-27 07:58:07'),
(377, 98, 19, '2026-04-27 07:58:07'),
(378, 98, 20, '2026-04-27 07:58:07'),
(379, 98, 21, '2026-04-27 07:58:07'),
(380, 98, 22, '2026-04-27 07:58:07'),
(381, 98, 23, '2026-04-27 07:58:07'),
(382, 60, 16, '2026-04-27 13:44:50'),
(383, 60, 17, '2026-04-27 13:44:50'),
(384, 60, 18, '2026-04-27 13:44:50'),
(385, 60, 19, '2026-04-27 13:44:50'),
(386, 60, 20, '2026-04-27 13:44:50'),
(387, 60, 21, '2026-04-27 13:44:50'),
(388, 60, 22, '2026-04-27 13:44:50'),
(389, 60, 23, '2026-04-27 13:44:50'),
(414, 61, 16, '2026-04-27 14:07:15'),
(415, 61, 17, '2026-04-27 14:07:15'),
(416, 61, 18, '2026-04-27 14:07:15'),
(417, 61, 19, '2026-04-27 14:07:15'),
(418, 61, 20, '2026-04-27 14:07:15'),
(419, 61, 21, '2026-04-27 14:07:15'),
(420, 61, 22, '2026-04-27 14:07:15'),
(421, 61, 23, '2026-04-27 14:07:15'),
(422, 62, 16, '2026-04-27 14:07:15'),
(423, 62, 17, '2026-04-27 14:07:15'),
(424, 62, 18, '2026-04-27 14:07:15'),
(425, 62, 19, '2026-04-27 14:07:15'),
(426, 62, 20, '2026-04-27 14:07:15'),
(427, 62, 21, '2026-04-27 14:07:15'),
(428, 62, 22, '2026-04-27 14:07:15'),
(429, 62, 23, '2026-04-27 14:07:15'),
(430, 63, 16, '2026-04-27 14:07:15'),
(431, 63, 17, '2026-04-27 14:07:15'),
(432, 63, 18, '2026-04-27 14:07:15'),
(433, 63, 19, '2026-04-27 14:07:15'),
(434, 63, 20, '2026-04-27 14:07:15'),
(435, 63, 21, '2026-04-27 14:07:15'),
(436, 63, 22, '2026-04-27 14:07:15'),
(437, 63, 23, '2026-04-27 14:07:15'),
(438, 64, 16, '2026-04-27 14:07:15'),
(439, 64, 17, '2026-04-27 14:07:15'),
(440, 64, 18, '2026-04-27 14:07:15'),
(441, 64, 19, '2026-04-27 14:07:15'),
(442, 64, 20, '2026-04-27 14:07:15'),
(443, 64, 21, '2026-04-27 14:07:15'),
(444, 64, 22, '2026-04-27 14:07:15'),
(445, 64, 23, '2026-04-27 14:07:15'),
(446, 65, 16, '2026-04-27 14:07:15'),
(447, 65, 17, '2026-04-27 14:07:15'),
(448, 65, 18, '2026-04-27 14:07:15'),
(449, 65, 19, '2026-04-27 14:07:15'),
(450, 65, 20, '2026-04-27 14:07:15'),
(451, 65, 21, '2026-04-27 14:07:15'),
(452, 65, 22, '2026-04-27 14:07:15'),
(453, 65, 23, '2026-04-27 14:07:15'),
(454, 66, 16, '2026-04-27 14:07:15'),
(455, 66, 17, '2026-04-27 14:07:15'),
(456, 66, 18, '2026-04-27 14:07:15'),
(457, 66, 19, '2026-04-27 14:07:15'),
(458, 66, 20, '2026-04-27 14:07:15'),
(459, 66, 21, '2026-04-27 14:07:15'),
(460, 66, 22, '2026-04-27 14:07:15'),
(461, 66, 23, '2026-04-27 14:07:15'),
(462, 67, 16, '2026-04-27 14:07:15'),
(463, 67, 17, '2026-04-27 14:07:15'),
(464, 67, 18, '2026-04-27 14:07:15'),
(465, 67, 19, '2026-04-27 14:07:15'),
(466, 67, 20, '2026-04-27 14:07:15'),
(467, 67, 21, '2026-04-27 14:07:15'),
(468, 67, 22, '2026-04-27 14:07:15'),
(469, 67, 23, '2026-04-27 14:07:15'),
(470, 68, 16, '2026-04-27 14:07:15'),
(471, 68, 17, '2026-04-27 14:07:15'),
(472, 68, 18, '2026-04-27 14:07:15'),
(473, 68, 19, '2026-04-27 14:07:15'),
(474, 68, 20, '2026-04-27 14:07:15'),
(475, 68, 21, '2026-04-27 14:07:15'),
(476, 68, 22, '2026-04-27 14:07:15'),
(477, 68, 23, '2026-04-27 14:07:15'),
(478, 69, 16, '2026-04-27 14:07:15'),
(479, 69, 17, '2026-04-27 14:07:15'),
(480, 69, 18, '2026-04-27 14:07:15'),
(481, 69, 19, '2026-04-27 14:07:15'),
(482, 69, 20, '2026-04-27 14:07:15'),
(483, 69, 21, '2026-04-27 14:07:15'),
(484, 69, 22, '2026-04-27 14:07:15'),
(485, 69, 23, '2026-04-27 14:07:15'),
(486, 70, 16, '2026-04-27 14:07:15'),
(487, 70, 17, '2026-04-27 14:07:15'),
(488, 70, 18, '2026-04-27 14:07:15'),
(489, 70, 19, '2026-04-27 14:07:15'),
(490, 70, 20, '2026-04-27 14:07:15'),
(491, 70, 21, '2026-04-27 14:07:15'),
(492, 70, 22, '2026-04-27 14:07:15'),
(493, 70, 23, '2026-04-27 14:07:15'),
(494, 71, 16, '2026-04-27 14:07:15'),
(495, 71, 17, '2026-04-27 14:07:15'),
(496, 71, 18, '2026-04-27 14:07:15'),
(497, 71, 19, '2026-04-27 14:07:15'),
(498, 71, 20, '2026-04-27 14:07:15'),
(499, 71, 21, '2026-04-27 14:07:15'),
(500, 71, 22, '2026-04-27 14:07:15'),
(501, 71, 23, '2026-04-27 14:07:15'),
(502, 72, 16, '2026-04-27 14:07:15'),
(503, 72, 17, '2026-04-27 14:07:15'),
(504, 72, 18, '2026-04-27 14:07:15'),
(505, 72, 19, '2026-04-27 14:07:15'),
(506, 72, 20, '2026-04-27 14:07:15'),
(507, 72, 21, '2026-04-27 14:07:15'),
(508, 72, 22, '2026-04-27 14:07:15'),
(509, 72, 23, '2026-04-27 14:07:15'),
(510, 73, 16, '2026-04-27 14:07:15'),
(511, 73, 17, '2026-04-27 14:07:15'),
(512, 73, 18, '2026-04-27 14:07:15'),
(513, 73, 19, '2026-04-27 14:07:15'),
(514, 73, 20, '2026-04-27 14:07:15'),
(515, 73, 21, '2026-04-27 14:07:15'),
(516, 73, 22, '2026-04-27 14:07:15'),
(517, 73, 23, '2026-04-27 14:07:15'),
(518, 74, 16, '2026-04-27 14:07:15'),
(519, 74, 17, '2026-04-27 14:07:15'),
(520, 74, 18, '2026-04-27 14:07:15'),
(521, 74, 19, '2026-04-27 14:07:15'),
(522, 74, 20, '2026-04-27 14:07:15'),
(523, 74, 21, '2026-04-27 14:07:15'),
(524, 74, 22, '2026-04-27 14:07:15'),
(525, 74, 23, '2026-04-27 14:07:15'),
(526, 75, 16, '2026-04-27 14:07:15'),
(527, 75, 17, '2026-04-27 14:07:15'),
(528, 75, 18, '2026-04-27 14:07:15'),
(529, 75, 19, '2026-04-27 14:07:15'),
(530, 75, 20, '2026-04-27 14:07:15'),
(531, 75, 21, '2026-04-27 14:07:15'),
(532, 75, 22, '2026-04-27 14:07:15'),
(533, 75, 23, '2026-04-27 14:07:15'),
(534, 76, 16, '2026-04-27 14:07:15'),
(535, 76, 17, '2026-04-27 14:07:15'),
(536, 76, 18, '2026-04-27 14:07:15'),
(537, 76, 19, '2026-04-27 14:07:15'),
(538, 76, 20, '2026-04-27 14:07:15'),
(539, 76, 21, '2026-04-27 14:07:15'),
(540, 76, 22, '2026-04-27 14:07:15'),
(541, 76, 23, '2026-04-27 14:07:15'),
(542, 77, 16, '2026-04-27 14:07:15'),
(543, 77, 17, '2026-04-27 14:07:15'),
(544, 77, 18, '2026-04-27 14:07:15'),
(545, 77, 19, '2026-04-27 14:07:15'),
(546, 77, 20, '2026-04-27 14:07:15'),
(547, 77, 21, '2026-04-27 14:07:15'),
(548, 77, 22, '2026-04-27 14:07:15'),
(549, 77, 23, '2026-04-27 14:07:15'),
(550, 78, 16, '2026-04-27 14:07:15'),
(551, 78, 17, '2026-04-27 14:07:15'),
(552, 78, 18, '2026-04-27 14:07:15'),
(553, 78, 19, '2026-04-27 14:07:15'),
(554, 78, 20, '2026-04-27 14:07:15'),
(555, 78, 21, '2026-04-27 14:07:15'),
(556, 78, 22, '2026-04-27 14:07:15'),
(557, 78, 23, '2026-04-27 14:07:15'),
(558, 79, 16, '2026-04-27 14:07:15'),
(559, 79, 17, '2026-04-27 14:07:15'),
(560, 79, 18, '2026-04-27 14:07:15'),
(561, 79, 19, '2026-04-27 14:07:15'),
(562, 79, 20, '2026-04-27 14:07:15'),
(563, 79, 21, '2026-04-27 14:07:15'),
(564, 79, 22, '2026-04-27 14:07:15'),
(565, 79, 23, '2026-04-27 14:07:15'),
(566, 80, 16, '2026-04-27 14:07:15'),
(567, 80, 17, '2026-04-27 14:07:15'),
(568, 80, 18, '2026-04-27 14:07:15'),
(569, 80, 19, '2026-04-27 14:07:15'),
(570, 80, 20, '2026-04-27 14:07:15'),
(571, 80, 21, '2026-04-27 14:07:15'),
(572, 80, 22, '2026-04-27 14:07:15'),
(573, 80, 23, '2026-04-27 14:07:15'),
(574, 81, 16, '2026-04-27 14:07:15'),
(575, 81, 17, '2026-04-27 14:07:15'),
(576, 81, 18, '2026-04-27 14:07:15'),
(577, 81, 19, '2026-04-27 14:07:15'),
(578, 81, 20, '2026-04-27 14:07:15'),
(579, 81, 21, '2026-04-27 14:07:15'),
(580, 81, 22, '2026-04-27 14:07:15'),
(581, 81, 23, '2026-04-27 14:07:15'),
(582, 82, 16, '2026-04-27 14:07:15'),
(583, 82, 17, '2026-04-27 14:07:15'),
(584, 82, 18, '2026-04-27 14:07:15'),
(585, 82, 19, '2026-04-27 14:07:15'),
(586, 82, 20, '2026-04-27 14:07:15'),
(587, 82, 21, '2026-04-27 14:07:15'),
(588, 82, 22, '2026-04-27 14:07:15'),
(589, 82, 23, '2026-04-27 14:07:15'),
(590, 83, 16, '2026-04-27 14:07:15'),
(591, 83, 17, '2026-04-27 14:07:15'),
(592, 83, 18, '2026-04-27 14:07:15'),
(593, 83, 19, '2026-04-27 14:07:15'),
(594, 83, 20, '2026-04-27 14:07:15'),
(595, 83, 21, '2026-04-27 14:07:15'),
(596, 83, 22, '2026-04-27 14:07:15'),
(597, 83, 23, '2026-04-27 14:07:15'),
(598, 84, 16, '2026-04-27 14:07:15'),
(599, 84, 17, '2026-04-27 14:07:15'),
(600, 84, 18, '2026-04-27 14:07:15'),
(601, 84, 19, '2026-04-27 14:07:15'),
(602, 84, 20, '2026-04-27 14:07:15'),
(603, 84, 21, '2026-04-27 14:07:15'),
(604, 84, 22, '2026-04-27 14:07:15'),
(605, 84, 23, '2026-04-27 14:07:15'),
(606, 85, 16, '2026-04-27 14:07:15'),
(607, 85, 17, '2026-04-27 14:07:15'),
(608, 85, 18, '2026-04-27 14:07:15'),
(609, 85, 19, '2026-04-27 14:07:15'),
(610, 85, 20, '2026-04-27 14:07:15'),
(611, 85, 21, '2026-04-27 14:07:15'),
(612, 85, 22, '2026-04-27 14:07:15'),
(613, 85, 23, '2026-04-27 14:07:15'),
(614, 86, 16, '2026-04-27 14:07:15'),
(615, 86, 17, '2026-04-27 14:07:15'),
(616, 86, 18, '2026-04-27 14:07:15'),
(617, 86, 19, '2026-04-27 14:07:15'),
(618, 86, 20, '2026-04-27 14:07:15'),
(619, 86, 21, '2026-04-27 14:07:15'),
(620, 86, 22, '2026-04-27 14:07:15'),
(621, 86, 23, '2026-04-27 14:07:15'),
(622, 87, 16, '2026-04-27 14:07:15'),
(623, 87, 17, '2026-04-27 14:07:15'),
(624, 87, 18, '2026-04-27 14:07:15'),
(625, 87, 19, '2026-04-27 14:07:15'),
(626, 87, 20, '2026-04-27 14:07:15'),
(627, 87, 21, '2026-04-27 14:07:15'),
(628, 87, 22, '2026-04-27 14:07:15'),
(629, 87, 23, '2026-04-27 14:07:15'),
(630, 88, 16, '2026-04-27 14:07:15'),
(631, 88, 17, '2026-04-27 14:07:15'),
(632, 88, 18, '2026-04-27 14:07:15'),
(633, 88, 19, '2026-04-27 14:07:15'),
(634, 88, 20, '2026-04-27 14:07:15'),
(635, 88, 21, '2026-04-27 14:07:15'),
(636, 88, 22, '2026-04-27 14:07:15'),
(637, 88, 23, '2026-04-27 14:07:15'),
(638, 89, 16, '2026-04-27 14:07:15'),
(639, 89, 17, '2026-04-27 14:07:15'),
(640, 89, 18, '2026-04-27 14:07:15'),
(641, 89, 19, '2026-04-27 14:07:15'),
(642, 89, 20, '2026-04-27 14:07:15'),
(643, 89, 21, '2026-04-27 14:07:15'),
(644, 89, 22, '2026-04-27 14:07:15'),
(645, 89, 23, '2026-04-27 14:07:15'),
(646, 90, 16, '2026-04-27 14:07:15'),
(647, 90, 17, '2026-04-27 14:07:15'),
(648, 90, 18, '2026-04-27 14:07:15'),
(649, 90, 19, '2026-04-27 14:07:15'),
(650, 90, 20, '2026-04-27 14:07:15'),
(651, 90, 21, '2026-04-27 14:07:15'),
(652, 90, 22, '2026-04-27 14:07:15'),
(653, 90, 23, '2026-04-27 14:07:15'),
(654, 91, 16, '2026-04-27 14:07:15'),
(655, 91, 17, '2026-04-27 14:07:15'),
(656, 91, 18, '2026-04-27 14:07:15'),
(657, 91, 19, '2026-04-27 14:07:15'),
(658, 91, 20, '2026-04-27 14:07:15'),
(659, 91, 21, '2026-04-27 14:07:15'),
(660, 91, 22, '2026-04-27 14:07:15'),
(661, 91, 23, '2026-04-27 14:07:15'),
(662, 92, 16, '2026-04-27 14:07:15'),
(663, 92, 17, '2026-04-27 14:07:15'),
(664, 92, 18, '2026-04-27 14:07:15'),
(665, 92, 19, '2026-04-27 14:07:15'),
(666, 92, 20, '2026-04-27 14:07:15'),
(667, 92, 21, '2026-04-27 14:07:15'),
(668, 92, 22, '2026-04-27 14:07:16'),
(669, 92, 23, '2026-04-27 14:07:16'),
(670, 93, 16, '2026-04-27 14:07:16'),
(671, 93, 17, '2026-04-27 14:07:16'),
(672, 93, 18, '2026-04-27 14:07:16'),
(673, 93, 19, '2026-04-27 14:07:16'),
(674, 93, 20, '2026-04-27 14:07:16'),
(675, 93, 21, '2026-04-27 14:07:16'),
(676, 93, 22, '2026-04-27 14:07:16'),
(677, 93, 23, '2026-04-27 14:07:16'),
(678, 94, 16, '2026-04-27 14:07:16'),
(679, 94, 17, '2026-04-27 14:07:16'),
(680, 94, 18, '2026-04-27 14:07:16'),
(681, 94, 19, '2026-04-27 14:07:16'),
(682, 94, 20, '2026-04-27 14:07:16'),
(683, 94, 21, '2026-04-27 14:07:16'),
(684, 94, 22, '2026-04-27 14:07:16'),
(685, 94, 23, '2026-04-27 14:07:16'),
(686, 95, 16, '2026-04-27 14:07:16'),
(687, 95, 17, '2026-04-27 14:07:16'),
(688, 95, 18, '2026-04-27 14:07:16'),
(689, 95, 19, '2026-04-27 14:07:16'),
(690, 95, 20, '2026-04-27 14:07:16'),
(691, 95, 21, '2026-04-27 14:07:16'),
(692, 95, 22, '2026-04-27 14:07:16'),
(693, 95, 23, '2026-04-27 14:07:16'),
(694, 96, 16, '2026-04-27 14:07:16'),
(695, 96, 17, '2026-04-27 14:07:16'),
(696, 96, 18, '2026-04-27 14:07:16'),
(697, 96, 19, '2026-04-27 14:07:16'),
(698, 96, 20, '2026-04-27 14:07:16'),
(699, 96, 21, '2026-04-27 14:07:16'),
(700, 96, 22, '2026-04-27 14:07:16'),
(701, 96, 23, '2026-04-27 14:07:16'),
(702, 97, 16, '2026-04-27 14:07:16'),
(703, 97, 17, '2026-04-27 14:07:16'),
(704, 97, 18, '2026-04-27 14:07:16'),
(705, 97, 19, '2026-04-27 14:07:16'),
(706, 97, 20, '2026-04-27 14:07:16'),
(707, 97, 21, '2026-04-27 14:07:16'),
(708, 97, 22, '2026-04-27 14:07:16'),
(709, 97, 23, '2026-04-27 14:07:16'),
(710, 99, 16, '2026-04-27 14:07:16'),
(711, 99, 17, '2026-04-27 14:07:16'),
(712, 99, 18, '2026-04-27 14:07:16'),
(713, 99, 19, '2026-04-27 14:07:16'),
(714, 99, 20, '2026-04-27 14:07:16'),
(715, 99, 21, '2026-04-27 14:07:16'),
(716, 99, 22, '2026-04-27 14:07:16'),
(717, 99, 23, '2026-04-27 14:07:16'),
(718, 100, 16, '2026-04-27 14:07:16'),
(719, 100, 17, '2026-04-27 14:07:16'),
(720, 100, 18, '2026-04-27 14:07:16'),
(721, 100, 19, '2026-04-27 14:07:16'),
(722, 100, 20, '2026-04-27 14:07:16'),
(723, 100, 21, '2026-04-27 14:07:16'),
(724, 100, 22, '2026-04-27 14:07:16'),
(725, 100, 23, '2026-04-27 14:07:16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `subject`
--

CREATE TABLE `subject` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `submission`
--

CREATE TABLE `submission` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `file` varchar(255) NOT NULL,
  `text_answer` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `grade` varchar(20) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `late` tinyint(1) DEFAULT 0,
  `nilai` int(11) DEFAULT NULL,
  `komentar` text DEFAULT NULL,
  `nilai_angka` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `submission`
--

INSERT INTO `submission` (`id`, `assignment_id`, `user_id`, `file`, `text_answer`, `submitted_at`, `grade`, `feedback`, `late`, `nilai`, `komentar`, `nilai_angka`, `created_at`) VALUES
(10, 8, 98, '', 'sudahn bu', '2026-04-27 09:25:40', NULL, NULL, 0, 90, '', 90, '2026-04-27 23:25:40'),
(11, 7, 98, '', 'siap bu', '2026-04-27 09:25:52', NULL, NULL, 0, 96, '', 96, '2026-04-27 23:25:52'),
(12, 9, 98, '', 'cukimay', '2026-04-29 20:45:14', NULL, NULL, 0, NULL, NULL, 0, '2026-04-30 10:45:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('teacher','student','admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(8, 'Admin', 'admin@sipanda.com', '$2y$10$Lng..neBOKSjhOccM.ccOeJIBEJrZiV3LmVAmc55wE34oIncRGVxm', 'admin', '2026-04-16 11:17:45'),
(60, 'Al Fina', 'alfina@sd.sipanda.com', '$2y$10$yVSYDLsCoMUkmX18KSxKJuo27KOXje.g1GWRlgPzx97VsSNNGp4Bq', 'student', '2026-04-26 18:35:44'),
(61, 'Aliya Auliyana Azzahra', 'aliyaauliyanaazzahra@sd.sipanda.com', '$2y$10$mlnVsmiRfog.X4kmNa0QqOhZZ/VBoez/17NFFTo4BHraj5ZxAfFou', 'student', '2026-04-26 18:35:44'),
(62, 'Anisa Ramadani', 'anisaramadani@sd.sipanda.com', '$2y$10$epiMJsEYW3zqVxoKXPrSt.W//W5X5aiwakp.xmJu2IDKtemdhsZ/i', 'student', '2026-04-26 18:35:44'),
(63, 'Anisa Naura Putri', 'anisanauraputri@sd.sipanda.com', '$2y$10$JmDok8rbfr.bXLn8xfkAPuHKjICOhSewQBYQY53hmuaCq9P6PFrMi', 'student', '2026-04-26 18:35:44'),
(64, 'Anisa Fahera', 'anisafahera@sd.sipanda.com', '$2y$10$670tg0pqYZVFN4DSK1xegOgUFjLoOPi0QCxTttaICELb4bDSvpRFW', 'student', '2026-04-26 18:35:44'),
(65, 'April Aisyah Farhana', 'aprilaisyahfarhana@sd.sipanda.com', '$2y$10$eQ4y/baKiM3osAtyA5t/s.UNRT4KQwzcjieubXyRr9waiLIDSOpi6', 'student', '2026-04-26 18:35:44'),
(66, 'Atri', 'atri@sd.sipanda.com', '$2y$10$h5/rLbvVvMVKuKImTm6JB.y99L5s8PKo1OJDokbF4sdP3QSvIHRYy', 'student', '2026-04-26 18:35:44'),
(67, 'Hasbyl Muharsat', 'hasbylmuharsat@sd.sipanda.com', '$2y$10$SDiAG3LaYWEykbo2pMZClO9G1O9I5mXadDMg60bKCgh42rQ7yzfeW', 'student', '2026-04-26 18:35:45'),
(68, 'Muh. Aska Al-Faeysa', 'muhaskaalfaeysa@sd.sipanda.com', '$2y$10$nJfLEIH5P3QMC6CZ3UhVUe33iQJxd3YSB.PWCpA58gRug2WtX8TnS', 'student', '2026-04-26 18:35:45'),
(69, 'Muh. Fais', 'muhfais@sd.sipanda.com', '$2y$10$jdXfFi6G.k6fS7TfX9hoh.rmYvNlOcUGlUbXDFXqt0IVRAkQH0/PK', 'student', '2026-04-26 18:35:45'),
(70, 'Muh. Adam Saputra', 'muhadamsaputra@sd.sipanda.com', '$2y$10$cxCTVJfcsut5Vb9BQ3G.Z.YtIuRgNHhXcgo63xNAQMHlyVzrVqoym', 'student', '2026-04-26 18:35:45'),
(71, 'Muh. Chaky Ansar', 'muhchakyansar@sd.sipanda.com', '$2y$10$caJDGmFPqcy0HDTJR5Alle8JnE4Uuj4xY2WGdr2vq9GMb/SocryPu', 'student', '2026-04-26 18:35:45'),
(72, 'Nuralyona', 'nuralyona@sd.sipanda.com', '$2y$10$HapbtbvLzYbwNFEKaske9eS.brrr2ER0wLY40rwUsF3IIMEzMiTki', 'student', '2026-04-26 18:35:45'),
(73, 'Nurul Fitri', 'nurulfitri@sd.sipanda.com', '$2y$10$/O1pS.qVjRMxB/e1NbvrhOiz3QYOqonoQ23uCEzr5CPeN1zftjbb6', 'student', '2026-04-26 18:35:45'),
(74, 'Richard', 'richard@sd.sipanda.com', '$2y$10$wwxrSsadOxIc.RCY9gcE0evPGW8xIvxihedRNhN8vasd09.sMD7MK', 'student', '2026-04-26 18:35:45'),
(75, 'Septivani Aulia', 'septivaniaulia@sd.sipanda.com', '$2y$10$s7IJTxTHgw6hSaIaV5MOA.xiLzH1Li6oKiBERBYI0WKxeMEI4dPHC', 'student', '2026-04-26 18:35:45'),
(76, 'Syawal Irsyad', 'syawalirsyad@sd.sipanda.com', '$2y$10$Dg.QBKBVPHOBbj/Wfav0f.KDbHRu8T2eFCiPheBlFjdCenfTaSkKe', 'student', '2026-04-26 18:35:46'),
(77, 'Zahra Maulioya S.', 'zahramaulioyas@sd.sipanda.com', '$2y$10$lqJFq3GgJJoSKdUr4TQJ/OwxJg1PZsdPa2hFFwr3WhANCMr17jO6O', 'student', '2026-04-26 18:35:46'),
(78, 'Zulfadli Fayyad', 'zulfadlifayyad@sd.sipanda.com', '$2y$10$r.fq/h.eldLkJ9KotB.Ct.yMOsKx9hnWjPfwcMU4jwNPRI5CxMsGK', 'student', '2026-04-26 18:35:46'),
(79, 'Hafidz Aiman', 'hafidzaiman@sd.sipanda.com', '$2y$10$D1QwHcgh//XVU/ntR/a2zu0RLYqrgrv0rDfx99QGhyw7MJLWk.Tem', 'student', '2026-04-26 18:35:46'),
(80, 'Alfasira Putri', 'alfasiraputri@sd.sipanda.com', '$2y$10$DTysaw/tfF2HMaNrihLa3uUrA3CrSYwKgtdzCSpCnNXQr3cEpmYCm', 'student', '2026-04-26 18:35:46'),
(81, 'Alifa Anjani', 'alifaanjani@sd.sipanda.com', '$2y$10$dNgorcVSM0ZDVAwWtNYtd.eObfRptQpTWmmhweShNI0idWCt5ez7y', 'student', '2026-04-26 18:35:46'),
(82, 'Evan Guntur', 'evanguntur@sd.sipanda.com', '$2y$10$0Aq8n3XJ/30kg3B0pAjb0uudTl67MudkBrW3zMs/bwPGLVBHnChym', 'student', '2026-04-26 18:35:46'),
(83, 'Faisal', 'faisal@sd.sipanda.com', '$2y$10$t.lBu3PFQn9/3IWHpF/oquIVViSTtfu5IFJq.xESlcInl05HYfKBK', 'student', '2026-04-26 18:35:46'),
(84, 'Fikri Nailun', 'fikrinailun@sd.sipanda.com', '$2y$10$aznxWa/WvY.v1cR7q22YnuLS4GKvYq4xRQVRvTwbAtZu0QZyuk6i.', 'student', '2026-04-26 18:35:47'),
(85, 'Muh. Islal', 'muhislal@sd.sipanda.com', '$2y$10$uilfbOmO2ai1Ie0.Q3OVE.u2gkGVgoyIgTTwbMlUW2rfH1JWGI/XC', 'student', '2026-04-26 18:35:47'),
(86, 'Fitri Uddin', 'fitriuddin@sd.sipanda.com', '$2y$10$ksnPXy9uJLXdrAcroJO.CeCQG3XZl2qBySuA2hhDtCXIwd3HSEXUS', 'student', '2026-04-26 18:35:47'),
(87, 'Kaila', 'kaila@sd.sipanda.com', '$2y$10$tV/f8zQKhJTe1.6kP3zWuukGjMQZc3GlKnM.dze/RTGXQvY.iWuAa', 'student', '2026-04-26 18:35:47'),
(88, 'Muh. Arsyil', 'muharsyil@sd.sipanda.com', '$2y$10$2n3IAQnuumMzhUiG2DB8reAQ2ZAevTNW.cDAaU09YF1spsnvaVpiK', 'student', '2026-04-26 18:35:47'),
(89, 'Syira', 'syira@sd.sipanda.com', '$2y$10$QIVpt3aUsmfSOHLW69avS.DQZhzqXsbuP8.lhTMxAunQppdWwGBXS', 'student', '2026-04-26 18:35:47'),
(90, 'Muh. Irfan Yusran', 'muhirfanyusran@sd.sipanda.com', '$2y$10$zyKB2PovImx98gWi8jHcO.wwVRSK0JyZj8kMbbrYsV07JK08SdnbS', 'student', '2026-04-26 18:35:47'),
(91, 'Naufal Nasira', 'naufalnasira@sd.sipanda.com', '$2y$10$LsDoHJxpTQn3C0mbxksk1uKOlHctX6DPQE4K2jLYMY4c4T8clj14y', 'student', '2026-04-26 18:35:48'),
(92, 'Naisila', 'naisila@sd.sipanda.com', '$2y$10$lmrQWjOA9E.DsIhf6xWeK.bjl9USZZXfSskQYbB8h/8uJ.kLb4aMO', 'student', '2026-04-26 18:35:48'),
(93, 'Muh. Asmar', 'muhasmar@sd.sipanda.com', '$2y$10$Gd8g/CY6CYHwOsw4gINxLubHKQ1HMagh2K0KtEsjn27zu/e40mJ2i', 'student', '2026-04-26 18:35:48'),
(94, 'Putri Desi', 'putridesi@sd.sipanda.com', '$2y$10$Cvp4r6NIhrBcz8AL3TF/9OrTX4TVNFFoRskyvl6FAEfc535ca152W', 'student', '2026-04-26 18:35:48'),
(95, 'Muh. Saddah', 'muhsaddah@sd.sipanda.com', '$2y$10$y0EELAAG.k7FodFS9fk5kutH9ratZV.R8dZNeue8IZMXXAYkEGIse', 'student', '2026-04-26 18:35:48'),
(96, 'Nuraisyah Ramadani', 'nuraisyahramadani@sd.sipanda.com', '$2y$10$3h6mH6.0bym7WiGzqKI0wu1h.TlEgOVXt3NQDLvKWZGskZB1SDu3a', 'student', '2026-04-26 18:35:48'),
(97, 'Muh. Aiman', 'muhaiman@sd.sipanda.com', '$2y$10$xptfOV7fbut0NjidIyFK8ucph1DowWc1UetPcx8W7MYnR6ajKqSGa', 'student', '2026-04-26 18:35:48'),
(98, 'Aiman Akib', 'aimanakib@sd.sipanda.com', '$2y$10$VUIhQj5/PHBy1yLXYlD5vOCooQfq/N9bITDsBNV6puJAu2OcvGkae', 'student', '2026-04-26 18:35:48'),
(99, 'Aras', 'aras@sd.sipanda.com', '$2y$10$3xgjcdXSatuSSZdD8O2d8Otia9DMxjYZz22.hKECIYaQFl0T6wUCK', 'student', '2026-04-26 18:35:49'),
(100, 'Ririd', 'ririd@sd.sipanda.com', '$2y$10$3pixhDFcga50CgjrAcGAieN8fOLrNNNtn4vYgutX4ETdW4B3.uyeS', 'student', '2026-04-26 18:35:49'),
(101, 'Hijrah Nisyah, S.Pd.I', 'hijrahnisyah@sd.sipanda.com', '$2y$10$GXo2RSzDaeZRaaAAQHRtru.lLA6ZYuJSnlVfnS7CPvghnbMPRyj/2', 'teacher', '2026-04-27 07:22:44'),
(102, 'Misrah, S.Pd', 'misrah@sd.sipanda.com', '$2y$10$gbI0z3K1S.m.4LAcbhQ4y.c8ZlQLFjY79QzEfhMUPnr.iV2dQwyoC', 'teacher', '2026-04-27 07:22:44'),
(103, 'Nur Irwani, S.Pd', 'nurirwani@sd.sipanda.com', '$2y$10$IWKK/4nBgkGYuM9JOLLTWO4OUouqFAsRA8t6ff5d41y4zWJP8wUCe', 'teacher', '2026-04-27 07:22:44'),
(104, 'Marhaeni, S.Pd', 'marhaeni@sd.sipanda.com', '$2y$10$QAGNKASye8ugK3CVQDbgrO..tPk6K1F4E7H2SokyZUMWrFwFNkwpO', 'teacher', '2026-04-27 07:22:44'),
(105, 'Bau Rina, S.Pd.I', 'baurina@sd.sipanda.com', '$2y$10$fQKlppuFodL/oGQS7vOVT.GFfVjNlk3ToCtbsc6mfpvLF/vEVZ8J6', 'teacher', '2026-04-27 07:22:44'),
(106, 'Syahruddin, S.Pd', 'syahruddin@sd.sipanda.com', '$2y$10$nMvxS81eiJFMa09/9uMAK.nBLSPpZ0iPKAaz950sW4dUO3bjXXsfO', 'teacher', '2026-04-27 07:22:44'),
(107, 'Rosmiati, S.Pd.I', 'rosmiati@sd.sipanda.com', '$2y$10$.QHedg2cy1rUe0.xntx0LeYu0Fnn4J.bE1n73Ld9DxXZ2Hpp7PENq', 'teacher', '2026-04-27 07:22:44');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `assignment`
--
ALTER TABLE `assignment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `fk_assignment_subject` (`mapel_id`);

--
-- Indeks untuk tabel `class`
--
ALTER TABLE `class`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indeks untuk tabel `class_subject`
--
ALTER TABLE `class_subject`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indeks untuk tabel `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `enroll`
--
ALTER TABLE `enroll`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indeks untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `nip` (`nip`);

--
-- Indeks untuk tabel `login_quote`
--
ALTER TABLE `login_quote`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `nilai_akademik`
--
ALTER TABLE `nilai_akademik`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_class` (`user_id`,`class_id`),
  ADD KEY `idx_nilai_akademik_class` (`class_id`);

--
-- Indeks untuk tabel `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `password_reset_requests`
--
ALTER TABLE `password_reset_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD KEY `fk_student_user` (`user_id`);

--
-- Indeks untuk tabel `student_class`
--
ALTER TABLE `student_class`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indeks untuk tabel `subject`
--
ALTER TABLE `subject`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `submission`
--
ALTER TABLE `submission`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=450;

--
-- AUTO_INCREMENT untuk tabel `assignment`
--
ALTER TABLE `assignment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `class`
--
ALTER TABLE `class`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT untuk tabel `class_subject`
--
ALTER TABLE `class_subject`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `enroll`
--
ALTER TABLE `enroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `guru`
--
ALTER TABLE `guru`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `login_quote`
--
ALTER TABLE `login_quote`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `nilai_akademik`
--
ALTER TABLE `nilai_akademik`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `notification`
--
ALTER TABLE `notification`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `password_reset_requests`
--
ALTER TABLE `password_reset_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `student`
--
ALTER TABLE `student`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT untuk tabel `student_class`
--
ALTER TABLE `student_class`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=782;

--
-- AUTO_INCREMENT untuk tabel `subject`
--
ALTER TABLE `subject`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `submission`
--
ALTER TABLE `submission`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_log`
--
ALTER TABLE `activity_log`
  ADD CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `assignment`
--
ALTER TABLE `assignment`
  ADD CONSTRAINT `assignment_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `class` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignment_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignment_subject` FOREIGN KEY (`mapel_id`) REFERENCES `subject` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `class`
--
ALTER TABLE `class`
  ADD CONSTRAINT `class_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `class_subject`
--
ALTER TABLE `class_subject`
  ADD CONSTRAINT `class_subject_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `class` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_subject_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subject` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `enroll`
--
ALTER TABLE `enroll`
  ADD CONSTRAINT `enroll_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `class` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enroll_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `guru`
--
ALTER TABLE `guru`
  ADD CONSTRAINT `fk_guru_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `nilai_akademik`
--
ALTER TABLE `nilai_akademik`
  ADD CONSTRAINT `nilai_akademik_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `password_reset_requests`
--
ALTER TABLE `password_reset_requests`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `student`
--
ALTER TABLE `student`
  ADD CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `student_class`
--
ALTER TABLE `student_class`
  ADD CONSTRAINT `student_class_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_class_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `class` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `submission`
--
ALTER TABLE `submission`
  ADD CONSTRAINT `submission_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `submission_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
