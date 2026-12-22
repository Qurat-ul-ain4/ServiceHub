-- Import into an empty UTF-8 MySQL database. No accounts or booking records.
SET NAMES utf8mb4;
CREATE TABLE users (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
 phone VARCHAR(20), role ENUM('customer','provider','admin') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE categories (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,category_name VARCHAR(120) NOT NULL UNIQUE,description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE provider_profiles (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id BIGINT NOT NULL UNIQUE,business_name VARCHAR(150) NOT NULL,
 description TEXT,location VARCHAR(150),experience_years INT DEFAULT 0,
 approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE services (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,provider_id BIGINT NOT NULL,category_id BIGINT NOT NULL,
 service_name VARCHAR(150) NOT NULL,description TEXT,price DECIMAL(12,2) NOT NULL,is_active TINYINT DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(provider_id) REFERENCES provider_profiles(id),
 FOREIGN KEY(category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE bookings (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,customer_id BIGINT NOT NULL,provider_id BIGINT NOT NULL,service_id BIGINT NOT NULL,
 booking_date DATE NOT NULL,booking_time TIME NOT NULL,address VARCHAR(255) NOT NULL,notes TEXT,
 status ENUM('pending','accepted','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(customer_id) REFERENCES users(id),FOREIGN KEY(provider_id) REFERENCES provider_profiles(id),
 FOREIGN KEY(service_id) REFERENCES services(id),INDEX customer_slot(customer_id,service_id,booking_date,booking_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE reviews (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,booking_id BIGINT NOT NULL UNIQUE,
 customer_id BIGINT NOT NULL,provider_id BIGINT NOT NULL,rating TINYINT NOT NULL,comment TEXT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id),FOREIGN KEY(customer_id) REFERENCES users(id),
 FOREIGN KEY(provider_id) REFERENCES provider_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO categories(category_name) VALUES ('Plumbing'),('Electrical'),('Home Appliances'),('AC Repair'),('Cleaning'),('Beauty Services'),('Painting'),('Carpentry'),('Teaching');
