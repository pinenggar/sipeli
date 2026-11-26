-- Database schema: Aplikasi Pendataan Perizinan Kaderisasi Informatika (SIPELI)
-- Charset: utf8mb4

CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `perizinan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `nim` VARCHAR(20) NOT NULL,
  `tanggal_izin` DATE NOT NULL,
  `tanggal_acara` DATE NOT NULL,
  `alasan` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_perizinan_nim` (`nim`),
  INDEX `idx_perizinan_tanggal_acara` (`tanggal_acara`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bukti_dokumen` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `perizinan_id` INT NOT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `path_file` VARCHAR(255) NOT NULL,
  `ukuran` INT NOT NULL,
  `tipe` VARCHAR(50) NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_bukti_perizinan` (`perizinan_id`),
  CONSTRAINT `fk_bukti_perizinan`
    FOREIGN KEY (`perizinan_id`)
    REFERENCES `perizinan` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin user: admin / admin123 (seeded if table empty)
INSERT INTO `admin` (`id`, `username`, `password`, `created_at`)
SELECT 1, 'admin', '$2y$10$s/VVxtLVfUMQ5a3ZrOmiku1nN6iznjlylqmjN2z1slSqUj05qPoB.', NOW()
WHERE NOT EXISTS (SELECT 1 FROM `admin` WHERE `username` = 'admin');
