-- Basic schema for travelgo
CREATE DATABASE IF NOT EXISTS travelgo1; USE travelgo1;
CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), email VARCHAR(255) UNIQUE, password VARCHAR(255), role ENUM('user','staff','admin') DEFAULT 'user');
CREATE TABLE IF NOT EXISTS destinations (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255), location VARCHAR(255), image VARCHAR(255), price DECIMAL(10,2) DEFAULT 0, description TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS packages (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255), category VARCHAR(255), location VARCHAR(255), price DECIMAL(10,2) DEFAULT 0, image VARCHAR(255), description TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS bookings (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, destination_id INT, travelers INT, total DECIMAL(10,2), date_start DATE, date_end DATE, status ENUM('Pending','Approved','Rejected','Cancelled') DEFAULT 'Pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS payments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, booking_id INT, amount DECIMAL(10,2), status VARCHAR(50), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
-- Insert sample admin
INSERT INTO users (name,email,password,role) VALUES ('Admin','admin@travelgo.test', 'e91fc21ccdf3607826f883f4b9db6bfb32b7d4655f3c1d569e883f2bd3f3da4a', 'admin');