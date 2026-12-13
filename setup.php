-- I-run sa phpMyAdmin (database: pillbox) > SQL tab

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','family') NOT NULL DEFAULT 'family',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(40) PRIMARY KEY,
  v VARCHAR(255) NOT NULL
);

-- Kung wala pa ang schedule table (kung meron na, walang mababago)
CREATE TABLE IF NOT EXISTS schedule (
  dose_name VARCHAR(20) PRIMARY KEY,
  minutes INT NOT NULL
);
INSERT IGNORE INTO schedule VALUES ('Morning',480),('Afternoon',780),('Evening',1140);

-- Para sa Disk calibration (mga utos mula sa website papunta sa ESP32)
CREATE TABLE IF NOT EXISTS device_cmd (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(10) NOT NULL,
  value INT NOT NULL DEFAULT 0,
  done TINYINT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);