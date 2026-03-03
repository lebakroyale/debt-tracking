-- Database: debt_tracker
-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS debt_tracker;
USE debt_tracker;

-- Tabel users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'viewer') DEFAULT 'viewer',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel debtors
CREATE TABLE debtors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    total_debt DECIMAL(15,2) DEFAULT 0,
    remaining_debt DECIMAL(15,2) DEFAULT 0,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    notes TEXT,
    status ENUM('active', 'paid', 'overdue') DEFAULT 'active',
    due_date DATE NULL
) ENGINE=InnoDB;

-- Tabel payments
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    debtor_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'transfer', 'other') DEFAULT 'cash',
    proof_image VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabel loans (pinjaman tambahan)
CREATE TABLE loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    debtor_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    loan_date DATE NOT NULL,
    loan_type ENUM('new', 'additional', 'renewal') DEFAULT 'additional',
    payment_terms VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabel settings
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert data default
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@example.com', 'admin'),
('viewer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pengamat', 'viewer@example.com', 'viewer');
-- Password untuk kedua user adalah "password"

INSERT INTO settings (setting_key, setting_value, setting_type) VALUES
('currency', 'Rp ', 'text'),
('date_format', 'd/m/Y', 'text'),
('items_per_page', '10', 'number'),
('due_date_notification', '1', 'boolean'),
('due_days_before', '7', 'number');

-- Contoh data debtors
INSERT INTO debtors (name, total_debt, remaining_debt, phone, address, notes, status, due_date) VALUES
('Budi Santoso', 5000000, 2500000, '081234567890', 'Jl. Merpati No. 10, Jakarta', 'Pinjaman modal usaha', 'active', '2025-05-20'),
('Siti Aminah', 3000000, 0, '085678901234', 'Jl. Kenanga No. 5, Bandung', 'Lunas', 'paid', NULL),
('Ahmad Fauzi', 7000000, 7000000, '087890123456', 'Jl. Mawar No. 3, Surabaya', 'Belum bayar sama sekali', 'overdue', '2025-03-01'),
('Dewi Lestari', 2000000, 500000, '089012345678', 'Jl. Melati No. 7, Yogyakarta', 'Cicilan rutin', 'active', '2025-04-10');

-- Contoh payments
INSERT INTO payments (debtor_id, amount, payment_date, payment_method, notes, created_by) VALUES
(1, 1000000, '2025-03-10', 'transfer', 'Pembayaran pertama', 1),
(1, 1500000, '2025-04-05', 'cash', 'Pembayaran kedua', 1),
(2, 3000000, '2025-02-20', 'transfer', 'Lunas', 1),
(4, 1500000, '2025-03-15', 'cash', 'Bayar sebagian', 1);

-- Contoh loans
INSERT INTO loans (debtor_id, amount, loan_date, loan_type, notes, created_by) VALUES
(1, 5000000, '2025-02-01', 'new', 'Pinjaman awal', 1),
(3, 7000000, '2025-01-15', 'new', 'Pinjaman modal', 1),
(4, 2000000, '2025-03-01', 'new', 'Pinjaman kecil', 1);