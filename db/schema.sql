-- LeadFlow Manager Database Schema
-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS leadflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE leadflow_db;

-- Drop table if exists (for clean setup)
DROP TABLE IF EXISTS leads;

-- Create leads table
CREATE TABLE leads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    leadId VARCHAR(50) UNIQUE NOT NULL COMMENT 'Format: LDYYYYMMDD-XXX',
    customer_name VARCHAR(255) NOT NULL,
    mobile_number VARCHAR(20) NOT NULL UNIQUE,
    enquiry_for VARCHAR(50) NOT NULL COMMENT 'Values like Samsung, Apple, Pixel',
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT NULL,
    agent_id INT NULL,
    agent_name VARCHAR(255) NULL,
    created_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_mobile_number (mobile_number),
    INDEX idx_updated_date (updated_date),
    INDEX idx_created_date (created_date),
    INDEX idx_status (status),
    INDEX idx_enquiry_for (enquiry_for),
    INDEX idx_agent_name (agent_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

