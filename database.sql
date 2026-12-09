CREATE DATABASE IF NOT EXISTS service_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE service_db;

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    fee DECIMAL(10, 2) NOT NULL,
    available_slots INT NOT NULL
) ENGINE=InnoDB;

INSERT INTO services (service_name, category, fee, available_slots)
SELECT * FROM (
    SELECT 'Home Router & Wi-Fi Setup' AS service_name, 'Networking' AS category, 650.00 AS fee, 5 AS available_slots
    UNION ALL
    SELECT 'OS Reformat & Driver Tuning', 'Computer Systems', 500.00, 8
    UNION ALL
    SELECT 'Small Office LAN Cabling Audit', 'Networking', 1250.50, 3
) AS seed_rows
WHERE NOT EXISTS (SELECT 1 FROM services LIMIT 1);
