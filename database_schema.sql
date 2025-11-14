-- ============================================================================
-- NWSDB Database Schema
-- National Water Supply and Drainage Board Management System
-- Created: October 27, 2025
-- ============================================================================
-- Drop existing database if exists and create new one
DROP DATABASE IF EXISTS nwsdb_system;

CREATE DATABASE nwsdb_system CHARACTER
SET
    utf8mb4 COLLATE utf8mb4_unicode_ci;

USE nwsdb_system;

-- ============================================================================
-- TABLE: users
-- Description: Stores user authentication and profile information
-- ============================================================================
-- ============================================================================
-- TABLE: regions
-- Description: Geographic regions for water supply management
-- ============================================================================
CREATE TABLE
    regions (
        region_id INT AUTO_INCREMENT PRIMARY KEY,
        region_code VARCHAR(20) NOT NULL UNIQUE,
        region_name VARCHAR(100) NOT NULL,
        description TEXT,
        status ENUM ('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_region_code (region_code),
        INDEX idx_status (status)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE: areas
-- Description: Areas within regions
-- ============================================================================
CREATE TABLE
    areas (
        area_id INT AUTO_INCREMENT PRIMARY KEY,
        region_id INT NOT NULL,
        area_code VARCHAR(20) NOT NULL UNIQUE,
        area_name VARCHAR(100) NOT NULL,
        status ENUM ('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (region_id) REFERENCES regions (region_id) ON DELETE CASCADE,
        INDEX idx_region_id (region_id),
        INDEX idx_area_code (area_code),
        INDEX idx_status (status)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE: water_supply_schemes (WSS)
-- Description: Water supply schemes within areas
-- ============================================================================
CREATE TABLE
    water_supply_schemes (
        wss_id INT AUTO_INCREMENT PRIMARY KEY,
        area_id INT NOT NULL,
        wss_code VARCHAR(20) NOT NULL UNIQUE,
        wss_name VARCHAR(100) NOT NULL,
        status ENUM ('active', 'inactive', 'maintenance') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (area_id) REFERENCES areas (area_id) ON DELETE CASCADE,
        INDEX idx_area_id (area_id),
        INDEX idx_wss_code (wss_code),
        INDEX idx_status (status)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE: customers
-- Description: Customer information and account details
-- ============================================================================
-- ============================================================================
-- TABLE: customers
-- Description: Combines customer details and their single uploaded PDF document
-- ============================================================================
CREATE TABLE
    customers (
        -- Customer Info
        customer_id INT AUTO_INCREMENT PRIMARY KEY,
        account_number VARCHAR(100) NOT NULL UNIQUE,
        wss_id INT NOT NULL,
        customer_name VARCHAR(100),
        status ENUM ('active', 'inactive', 'suspended', 'disconnected') DEFAULT 'active',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        -- Document Info (Single PDF per Customer)
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        -- Foreign Keys
        FOREIGN KEY (wss_id) REFERENCES water_supply_schemes (wss_id) ON DELETE RESTRICT,
        FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
        -- Indexes
        INDEX idx_account_number (account_number),
        INDEX idx_wss_id (wss_id),
        INDEX idx_status (status)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================================================