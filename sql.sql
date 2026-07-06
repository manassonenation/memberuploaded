CREATE DATABASE IF NOT EXISTS manass_db;
USE manass_db;

-- Table to store system states (Maintenance, Closed)
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    site_status VARCHAR(20) DEFAULT 'open' -- 'open', 'maintenance', 'closed'
);

INSERT INTO system_settings (id, site_status) VALUES (1, 'open') 
ON DUPLICATE KEY UPDATE site_status='open';

-- Table to store member details
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    app_number VARCHAR(50) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    passport VARCHAR(255) NOT NULL,
    state_of_origin VARCHAR(50),
    lga_of_origin VARCHAR(50),
    home_address TEXT,
    tribe VARCHAR(50),
    nationality VARCHAR(50) DEFAULT 'Nigerian',
    gender VARCHAR(10),
    dob DATE,
    nin VARCHAR(20),
    phone VARCHAR(20),
    email VARCHAR(100),
    full_address TEXT,
    blood_group VARCHAR(5),
    home_residential TEXT,
    area_command VARCHAR(50),
    guarantor_name VARCHAR(100),
    guarantor_phone VARCHAR(20),
    guarantor_address TEXT,
    status VARCHAR(20) DEFAULT 'pending', -- 'pending', 'approved', 'rejected'
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);