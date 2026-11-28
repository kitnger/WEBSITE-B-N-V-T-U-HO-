-- =========================================================
-- Database: ql_vetau  (dành cho hệ thống đặt vé tàu hỏa)
-- Tương thích XAMPP (MariaDB / MySQL 5.7+)
-- Ngày tạo: 03/11/2026
-- =========================================================

CREATE DATABASE IF NOT EXISTS `ql_vetau`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ql_vetau`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
START TRANSACTION;

-- --------------------------------------------------------
-- Bảng: ga_tau (6 ga)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `don_dat_ve`;
DROP TABLE IF EXISTS `danh_gia`;
DROP TABLE IF EXISTS `chuyen_tau`;
DROP TABLE IF EXISTS `tuyen_duong`;
DROP TABLE IF EXISTS `nguoi_dung`;
DROP TABLE IF EXISTS `ga_tau`;

CREATE TABLE `ga_tau` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_ga` varchar(20) NOT NULL,
  `ten_ga` varchar(100) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma_ga` (`ma_ga`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ga_tau` (`id`, `ma_ga`, `ten_ga`, `tinh_thanh`, `dia_chi`) VALUES
(1, 'HN',  'Ga Hà Nội',     'Hà Nội',       '120 Lê Duẩn, Văn Miếu, Đống Đa, Hà Nội'),
(2, 'DN',  'Ga Đà Nẵng',    'Đà Nẵng',      '791 Hải Phòng, Tam Thuận, Thanh Khê, Đà Nẵng'),
(3, 'SG',  'Ga Sài Gòn',    'Hồ Chí Minh',  '01 Nguyễn Thông, Phường 9, Quận 3, TP. Hồ Chí Minh'),
(4, 'NT',  'Ga Nha Trang',  'Khánh Hòa',    '17 Thái Nguyên, Phước Tân, Nha Trang, Khánh Hòa'),
(5, 'PT',  'Ga Phan Thiết', 'Bình Thuận',   'Số 1 Hoàng Hoa Thám, Phú Trinh, Phan Thiết, Bình Thuận'),
(6, 'HUE', 'Ga Huế',        'Thừa Thiên Huế','02 Bùi Thị Xuân, Phú Nhuận, TP. Huế');

-- --------------------------------------------------------
-- Bảng: tuyen_duong (6 tuyến)
-- --------------------------------------------------------
CREATE TABLE `tuyen_duong` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ten_tuyen` varchar(150) NOT NULL,
  `ga_di_id` int(11) NOT NULL,
  `ga_den_id` int(11) NOT NULL,
  `khoang_cach_km` int(11) DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_tuyen_gadi` (`ga_di_id`),
  KEY `fk_tuyen_gaden` (`ga_den_id`),
  CONSTRAINT `fk_tuyen_gadi`  FOREIGN KEY (`ga_di_id`)  REFERENCES `ga_tau` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tuyen_gaden` FOREIGN KEY (`ga_den_id`) REFERENCES `ga_tau` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tuyen_duong` (`id`, `ten_tuyen`, `ga_di_id`, `ga_den_id`, `khoang_cach_km`, `hinh_anh`) VALUES
(1, 'Hà Nội → Đà Nẵng',      1, 2, 791,  'https://images.unsplash.com/photo-1528127269322-539801943592'),
(2, 'Hà Nội → Sài Gòn',      1, 3, 1726, 'https://images.unsplash.com/photo-1509030450996-dd1a26dda07a'),
(3, 'Đà Nẵng → Nha Trang',   2, 4, 524,  'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b'),
(4, 'Sài Gòn → Phan Thiết',  3, 5, 186,  'https://images.unsplash.com/photo-1500534623283-312aade485b7'),
(5, 'Sài Gòn → Đà Nẵng',     3, 2, 935,  'https://images.unsplash.com/photo-1528127269322-539801943592'),
(6, 'Hà Nội → Huế',          1, 6, 688,  'https://images.unsplash.com/photo-1506905925346-21bda4d32df4');

-- --------------------------------------------------------
-- Bảng: chuyen_tau (10 chuyến gốc + 75 chuyến thêm = 85 chuyến, đến cuối tháng 12/2026)
-- --------------------------------------------------------
CREATE TABLE `chuyen_tau` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_tau` varchar(20) NOT NULL,
  `tuyen_duong_id` int(11) NOT NULL,
  `hang_tau` varchar(100) NOT NULL,
  `gio_khoi_hanh` time NOT NULL,
  `gio_den` time NOT NULL,
  `ngay_khoi_hanh` date NOT NULL,
  `thoi_gian_chay` varchar(50) NOT NULL,
  `loai_cho` varchar(100) NOT NULL,
  `gia_ve` decimal(12,2) NOT NULL,
  `tong_so_cho` int(11) NOT NULL DEFAULT 64,
  `cho_trong` int(11) NOT NULL DEFAULT 64,
  `trang_thai` enum('dang_mo_ban','sap_het_cho','tam_ngung') NOT NULL DEFAULT 'dang_mo_ban',
  PRIMARY KEY (`id`),
  KEY `fk_chuyen_tuyen` (`tuyen_duong_id`),
  CONSTRAINT `fk_chuyen_tuyen` FOREIGN KEY (`tuyen_duong_id`) REFERENCES `tuyen_duong` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `chuyen_tau` (`id`, `ma_tau`, `tuyen_duong_id`, `hang_tau`, `gio_khoi_hanh`, `gio_den`, `ngay_khoi_hanh`, `thoi_gian_chay`, `loai_cho`, `gia_ve`, `tong_so_cho`, `cho_trong`, `trang_thai`) VALUES
(1,  'SE3',  1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-11-10', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 48, 'dang_mo_ban'),
(2,  'SE7',  1, 'SE Express',          '09:40:00', '21:50:00', '2026-11-10', '12 giờ 10 phút', 'Giường nằm khoang 4',     690000.00, 48, 22, 'dang_mo_ban'),
(3,  'SE1',  2, 'SE Express',          '20:05:00', '07:25:00', '2026-11-12', '11 giờ 20 phút', 'Giường nằm khoang 6',     850000.00, 48,  8, 'sap_het_cho'),
(4,  'DN2',  3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-11-15', '10 giờ',         'Ghế ngồi mềm',            400000.00, 40,  0, 'tam_ngung'),
(5,  'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-11-08', '4 giờ',          'Ghế ngồi mềm, điều hòa', 250000.00, 64, 41, 'dang_mo_ban'),
(6,  'SE5',  1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-11-11', '11 giờ 50 phút', 'Giường nằm khoang 4',     720000.00, 48, 30, 'dang_mo_ban'),
(7,  'TN1',  5, 'SE Express',          '08:00:00', '19:30:00', '2026-11-09', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 55, 'dang_mo_ban'),
(8,  'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-11-13', '10 giờ 15 phút', 'Giường nằm khoang 6',     580000.00, 48, 18, 'dang_mo_ban'),
(9,  'SE9',  2, 'SE Express',          '18:30:00', '06:00:00', '2026-11-14', '11 giờ 30 phút', 'Giường nằm khoang 4',     890000.00, 48, 12, 'dang_mo_ban'),
(10, 'SPT4', 4, 'Đường sắt Thống Nhất', '07:45:00', '11:45:00', '2026-11-16', '4 giờ',          'Ghế ngồi mềm',            230000.00, 64, 50, 'dang_mo_ban'),
-- ---- Thêm 75 chuyến (29/11/2026 -> 30/12/2026) ----
(11, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-11-29', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 23, 'dang_mo_ban'),
(12, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-11-29', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 32, 'dang_mo_ban'),
(13, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-11-29', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 20, 'dang_mo_ban'),
(14, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-11-30', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 25, 'dang_mo_ban'),
(15, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-11-30', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 34, 'dang_mo_ban'),
(16, 'SE5', 1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-12-01', '11 giờ 50 phút', 'Giường nằm khoang 4', 720000.00, 48, 17, 'dang_mo_ban'),
(17, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-01', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 14, 'dang_mo_ban'),
(18, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-01', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 13, 'dang_mo_ban'),
(19, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-02', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 10, 'sap_het_cho'),
(20, 'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-12-02', '10 giờ 15 phút', 'Giường nằm khoang 6', 580000.00, 48, 30, 'dang_mo_ban'),
(21, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-03', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 18, 'dang_mo_ban'),
(22, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-03', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 19, 'dang_mo_ban'),
(23, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-12-04', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 41, 'dang_mo_ban'),
(24, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-04', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 33, 'dang_mo_ban'),
(25, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-04', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 46, 'dang_mo_ban'),
(26, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-05', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 43, 'dang_mo_ban'),
(27, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-05', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 12, 'dang_mo_ban'),
(28, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-06', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 10, 'sap_het_cho'),
(29, 'SE5', 1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-12-06', '11 giờ 50 phút', 'Giường nằm khoang 4', 720000.00, 48, 24, 'dang_mo_ban'),
(30, 'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-12-07', '10 giờ 15 phút', 'Giường nằm khoang 6', 580000.00, 48, 37, 'dang_mo_ban'),
(31, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-07', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 34, 'dang_mo_ban'),
(32, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-07', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 18, 'dang_mo_ban'),
(33, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-08', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 31, 'dang_mo_ban'),
(34, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-08', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 32, 'dang_mo_ban'),
(35, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-09', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 30, 'dang_mo_ban'),
(36, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-12-09', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 51, 'dang_mo_ban'),
(37, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-09', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 12, 'dang_mo_ban'),
(38, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-10', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 22, 'dang_mo_ban'),
(39, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-11', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 19, 'dang_mo_ban'),
(40, 'SE5', 1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-12-11', '11 giờ 50 phút', 'Giường nằm khoang 4', 720000.00, 48, 31, 'dang_mo_ban'),
(41, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-11', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 17, 'dang_mo_ban'),
(42, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-12', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 23, 'dang_mo_ban'),
(43, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-12', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 31, 'dang_mo_ban'),
(44, 'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-12-12', '10 giờ 15 phút', 'Giường nằm khoang 6', 580000.00, 48, 11, 'dang_mo_ban'),
(45, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-13', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 10, 'sap_het_cho'),
(46, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-13', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 11, 'dang_mo_ban'),
(47, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-14', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 51, 'dang_mo_ban'),
(48, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-12-14', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 16, 'dang_mo_ban'),
(49, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-15', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 15, 'dang_mo_ban'),
(50, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-15', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 16, 'dang_mo_ban'),
(51, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-16', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 30, 'dang_mo_ban'),
(52, 'SE5', 1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-12-16', '11 giờ 50 phút', 'Giường nằm khoang 4', 720000.00, 48, 38, 'dang_mo_ban'),
(53, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-16', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 42, 'dang_mo_ban'),
(54, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-17', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 39, 'dang_mo_ban'),
(55, 'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-12-17', '10 giờ 15 phút', 'Giường nằm khoang 6', 580000.00, 48, 18, 'dang_mo_ban'),
(56, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-17', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 10, 'sap_het_cho'),
(57, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-18', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 8, 'sap_het_cho'),
(58, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-12-19', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 25, 'dang_mo_ban'),
(59, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-19', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 30, 'dang_mo_ban'),
(60, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-19', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 15, 'dang_mo_ban'),
(61, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-20', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 27, 'dang_mo_ban'),
(62, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-20', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 29, 'dang_mo_ban'),
(63, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-21', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 28, 'dang_mo_ban'),
(64, 'SE5', 1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-12-21', '11 giờ 50 phút', 'Giường nằm khoang 4', 720000.00, 48, 12, 'dang_mo_ban'),
(65, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-21', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 9, 'sap_het_cho'),
(66, 'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-12-22', '10 giờ 15 phút', 'Giường nằm khoang 6', 638000.00, 48, 25, 'dang_mo_ban'),
(67, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-22', '4 giờ', 'Ghế ngồi mềm, điều hòa', 275000.00, 64, 18, 'dang_mo_ban'),
(68, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-23', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 528000.00, 64, 15, 'dang_mo_ban'),
(69, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-23', '29 giờ', 'Giường nằm khoang 6', 935000.00, 48, 14, 'dang_mo_ban'),
(70, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-24', '10 giờ', 'Ghế ngồi mềm', 440000.00, 40, 20, 'dang_mo_ban'),
(71, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-12-24', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 572000.00, 64, 35, 'dang_mo_ban'),
(72, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-24', '12 giờ 10 phút', 'Giường nằm khoang 4', 759000.00, 48, 28, 'dang_mo_ban'),
(73, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-25', '4 giờ', 'Ghế ngồi mềm, điều hòa', 275000.00, 64, 51, 'dang_mo_ban'),
(74, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-25', '29 giờ', 'Giường nằm khoang 4', 979000.00, 48, 8, 'sap_het_cho'),
(75, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-26', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 528000.00, 64, 48, 'dang_mo_ban'),
(76, 'SE5', 1, 'Đường sắt Thống Nhất', '14:20:00', '02:10:00', '2026-12-26', '11 giờ 50 phút', 'Giường nằm khoang 4', 792000.00, 48, 19, 'dang_mo_ban'),
(77, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-27', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 13, 'dang_mo_ban'),
(78, 'HUE1', 6, 'Đường sắt Thống Nhất', '10:00:00', '20:15:00', '2026-12-27', '10 giờ 15 phút', 'Giường nằm khoang 6', 580000.00, 48, 33, 'dang_mo_ban'),
(79, 'SE1', 2, 'SE Express', '20:05:00', '01:05:00', '2026-12-27', '29 giờ', 'Giường nằm khoang 6', 850000.00, 48, 13, 'dang_mo_ban'),
(80, 'SE7', 1, 'SE Express', '09:40:00', '21:50:00', '2026-12-28', '12 giờ 10 phút', 'Giường nằm khoang 4', 690000.00, 48, 27, 'dang_mo_ban'),
(81, 'SPT2', 4, 'Đường sắt Thống Nhất', '15:30:00', '19:30:00', '2026-12-28', '4 giờ', 'Ghế ngồi mềm, điều hòa', 250000.00, 64, 39, 'dang_mo_ban'),
(82, 'SE3', 1, 'Đường sắt Thống Nhất', '06:15:00', '18:00:00', '2026-12-29', '11 giờ 45 phút', 'Ghế ngồi mềm, điều hòa', 480000.00, 64, 35, 'dang_mo_ban'),
(83, 'TN1', 5, 'SE Express', '08:00:00', '19:30:00', '2026-12-29', '11 giờ 30 phút', 'Ghế ngồi mềm, điều hòa', 520000.00, 64, 44, 'dang_mo_ban'),
(84, 'SE9', 2, 'SE Express', '18:30:00', '23:30:00', '2026-12-29', '29 giờ', 'Giường nằm khoang 4', 890000.00, 48, 7, 'sap_het_cho'),
(85, 'DN2', 3, 'Đường sắt Thống Nhất', '07:00:00', '17:00:00', '2026-12-30', '10 giờ', 'Ghế ngồi mềm', 400000.00, 40, 33, 'dang_mo_ban');

-- --------------------------------------------------------
-- Bảng: nguoi_dung (6 tài khoản)
-- Mật khẩu mẫu: password123 / admin123 (hỗ trợ cả plain-text & bcrypt)
-- --------------------------------------------------------
CREATE TABLE `nguoi_dung` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ho_ten` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `vai_tro` enum('khach_hang','admin') NOT NULL DEFAULT 'khach_hang',
  `trang_thai` enum('hoat_dong','da_khoa') NOT NULL DEFAULT 'hoat_dong',
  `ngay_tao` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `nguoi_dung` (`id`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `vai_tro`, `trang_thai`, `ngay_tao`) VALUES
(1, 'Nguyễn Văn A',      'a.nguyen@email.com',  '0901 234 567', 'password123', 'khach_hang', 'hoat_dong', '2025-03-12 08:00:00'),
(2, 'Lê Thị B',          'b.le@email.com',      '0912 345 678', 'password123', 'khach_hang', 'hoat_dong', '2025-07-02 09:15:00'),
(3, 'Trần Thị Quản Trị', 'admin@vetauhoa.vn',   '0987 654 321', 'admin123',    'admin',      'hoat_dong', '2024-01-01 07:30:00'),
(4, 'Phạm Quốc C',       'c.pham@email.com',    '0977 888 999', 'password123', 'khach_hang', 'da_khoa',   '2024-11-19 14:20:00'),
(5, 'Đỗ Thu D',          'd.do@email.com',      '0933 222 111', 'password123', 'khach_hang', 'hoat_dong', '2025-05-10 10:45:00'),
(6, 'Hoàng Minh E',      'e.hoang@email.com',   '0909 111 222', 'password123', 'khach_hang', 'hoat_dong', '2026-01-15 11:00:00');

-- --------------------------------------------------------
-- Bảng: don_dat_ve (8 đơn)
-- --------------------------------------------------------
CREATE TABLE `don_dat_ve` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_ve` varchar(30) NOT NULL,
  `nguoi_dung_id` int(11) DEFAULT NULL,
  `chuyen_tau_id` int(11) NOT NULL,
  `ho_ten_khach` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `toa_so` int(11) NOT NULL,
  `ma_ghe` varchar(10) NOT NULL,
  `gia_ve` decimal(12,2) NOT NULL,
  `phi_dich_vu` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tong_tien` decimal(12,2) NOT NULL,
  `phuong_thuc_thanh_toan` enum('cod','banking','momo_zalopay') NOT NULL DEFAULT 'cod',
  `trang_thai` enum('da_xac_nhan','cho_thanh_toan','da_huy') NOT NULL DEFAULT 'cho_thanh_toan',
  `ngay_dat` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma_ve` (`ma_ve`),
  KEY `fk_don_nguoidung` (`nguoi_dung_id`),
  KEY `fk_don_chuyentau` (`chuyen_tau_id`),
  CONSTRAINT `fk_don_chuyentau` FOREIGN KEY (`chuyen_tau_id`) REFERENCES `chuyen_tau` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_don_nguoidung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `don_dat_ve` (`id`, `ma_ve`, `nguoi_dung_id`, `chuyen_tau_id`, `ho_ten_khach`, `so_dien_thoai`, `email`, `toa_so`, `ma_ghe`, `gia_ve`, `phi_dich_vu`, `tong_tien`, `phuong_thuc_thanh_toan`, `trang_thai`, `ngay_dat`) VALUES
(1, '#VT20261101', 1, 1, 'Nguyễn Văn A', '0901 234 567', 'a.nguyen@email.com', 2, 'B3', 480000.00, 10000.00, 490000.00, 'cod',          'da_xac_nhan',    '2026-11-01 08:42:00'),
(2, '#VT20261102', 2, 5, 'Lê Thị B',     '0912 345 678', 'b.le@email.com',     1, 'A4', 250000.00, 10000.00, 260000.00, 'banking',      'cho_thanh_toan', '2026-11-02 10:15:00'),
(3, '#VT20261103', 5, 3, 'Đỗ Thu D',     '0933 222 111', 'd.do@email.com',     2, 'C2', 850000.00, 10000.00, 860000.00, 'momo_zalopay', 'da_xac_nhan',    '2026-11-02 14:05:00'),
(4, '#VT20261104', 1, 7, 'Nguyễn Văn A', '0901 234 567', 'a.nguyen@email.com', 1, 'D1', 520000.00, 10000.00, 530000.00, 'cod',          'cho_thanh_toan', '2026-11-03 09:20:00'),
(5, '#VT20261105', 6, 2, 'Hoàng Minh E', '0909 111 222', 'e.hoang@email.com',  3, 'A2', 690000.00, 10000.00, 700000.00, 'banking',      'da_xac_nhan',    '2026-11-03 11:30:00'),
(6, '#VT20261106', NULL, 8, 'Khách vãng lai', '0911 333 444', 'khach@email.com', 1, 'B5', 580000.00, 10000.00, 590000.00, 'cod',          'cho_thanh_toan', '2026-11-03 15:00:00'),
(7, '#VT20261107', 2, 9, 'Lê Thị B',     '0912 345 678', 'b.le@email.com',     2, 'C4', 890000.00, 10000.00, 900000.00, 'momo_zalopay', 'da_huy',         '2026-11-02 16:45:00'),
(8, '#VT20261108', 5, 10,'Đỗ Thu D',     '0933 222 111', 'd.do@email.com',     1, 'A1', 230000.00, 10000.00, 240000.00, 'banking',      'da_xac_nhan',    '2026-11-03 17:10:00');

-- --------------------------------------------------------
-- Bảng: danh_gia (8 đánh giá)
-- --------------------------------------------------------
CREATE TABLE `danh_gia` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chuyen_tau_id` int(11) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `so_sao` int(11) NOT NULL CHECK (`so_sao` between 1 and 5),
  `noi_dung` text NOT NULL,
  `ngay_danh_gia` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_danhgia_chuyentau` (`chuyen_tau_id`),
  CONSTRAINT `fk_danhgia_chuyentau` FOREIGN KEY (`chuyen_tau_id`) REFERENCES `chuyen_tau` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `danh_gia` (`id`, `chuyen_tau_id`, `ho_ten`, `so_sao`, `noi_dung`, `ngay_danh_gia`) VALUES
(1, 1, 'Minh Anh',   5, 'Tàu đúng giờ, ghế êm, nhân viên hỗ trợ nhiệt tình.',              '2026-10-20 19:30:00'),
(2, 1, 'Quốc Huy',   4, 'Wifi hơi yếu nhưng nhìn chung trải nghiệm tốt, giá hợp lý.',      '2026-10-21 11:20:00'),
(3, 1, 'Hoàng Nam',  5, 'Hành trình ngắm cảnh rất đẹp, toa xe sạch sẽ thoáng mát.',        '2026-10-22 08:45:00'),
(4, 5, 'Thanh Thảo', 5, 'Đặt vé tiện lợi qua mạng, thanh toán chuyển khoản nhận vé ngay.', '2026-10-23 16:10:00'),
(5, 3, 'Trần Tuấn',  4, 'Khoang giường nằm êm, điều hòa dễ chịu, chạy đêm tiết kiệm thời gian.', '2026-10-24 07:40:00'),
(6, 2, 'Lan Anh',    5, 'Giường nằm khoang 4 rất thoải mái, phục vụ chu đáo.',             '2026-10-25 14:00:00'),
(7, 7, 'Đức Huy',    4, 'Chuyến Sài Gòn - Đà Nẵng ổn định, ghế ngồi êm.',                  '2026-10-28 09:15:00'),
(8, 8, 'Mai Phương', 5, 'Tuyến Hà Nội - Huế đẹp, tàu sạch sẽ, đúng giờ.',                  '2026-10-30 20:30:00');

COMMIT;