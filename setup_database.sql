-- Create NWSDB Database and Users Table
-- Database name: nwsdb
-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS nwsdb;

USE nwsdb;

-- Create users table with all required fields
CREATE TABLE
    IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        user_name VARCHAR(50) NOT NULL UNIQUE,
        staff_id VARCHAR(50) UNIQUE,
        nic VARCHAR(20) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(50) DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_name (user_name),
        INDEX idx_nic (nic),
        INDEX idx_email (email)
    );