-- MESUBRA SACCO Management System - Database Schema
-- Version: 1.0
-- Database: MySQL 5.7+

CREATE DATABASE IF NOT EXISTS mesubra_sacco CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mesubra_sacco;

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME DEFAULT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    INDEX idx_username (username),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123 - hashed with bcrypt)
INSERT INTO admin_users (username, password, full_name) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

-- Members Table
CREATE TABLE IF NOT EXISTS members (
    member_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    stage_name VARCHAR(50),
    national_id VARCHAR(50) UNIQUE,
    join_date DATE NOT NULL,
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    savings DECIMAL(15,2) DEFAULT 0.00,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_national_id (national_id),
    INDEX idx_status (status),
    INDEX idx_join_date (join_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Loans Table
CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    principal DECIMAL(15,2) NOT NULL,
    interest_rate DECIMAL(5,4) NOT NULL,
    term_months INT NOT NULL,
    start_date DATE NOT NULL,
    status ENUM('Active', 'Completed', 'Defaulted', 'Cancelled') DEFAULT 'Active',
    total_payable DECIMAL(15,2),
    monthly_payment DECIMAL(15,2),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE RESTRICT,
    INDEX idx_member_id (member_id),
    INDEX idx_status (status),
    INDEX idx_start_date (start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Repayments Table
CREATE TABLE IF NOT EXISTS repayments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('Cash', 'Bank Transfer', 'Mobile Money', 'Cheque') DEFAULT 'Cash',
    reference_number VARCHAR(50),
    notes TEXT,
    recorded_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by) REFERENCES admin_users(id) ON DELETE SET NULL,
    INDEX idx_loan_id (loan_id),
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Savings Table
CREATE TABLE IF NOT EXISTS savings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    transaction_date DATE NOT NULL,
    description TEXT,
    transaction_type ENUM('Deposit', 'Withdrawal') DEFAULT 'Deposit',
    recorded_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by) REFERENCES admin_users(id) ON DELETE SET NULL,
    INDEX idx_member_id (member_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_transaction_type (transaction_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Welfare Table
CREATE TABLE IF NOT EXISTS welfare (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    transaction_date DATE NOT NULL,
    description TEXT,
    recorded_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by) REFERENCES admin_users(id) ON DELETE SET NULL,
    INDEX idx_member_id (member_id),
    INDEX idx_transaction_date (transaction_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Net Outflows Table
CREATE TABLE IF NOT EXISTS net_outflows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(15,2) NOT NULL,
    transaction_date DATE NOT NULL,
    description TEXT NOT NULL,
    category ENUM('Operational', 'Administrative', 'Investment', 'Other') NOT NULL,
    approved_by INT,
    recorded_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (approved_by) REFERENCES admin_users(id) ON DELETE SET NULL,
    FOREIGN KEY (recorded_by) REFERENCES admin_users(id) ON DELETE SET NULL,
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SACCO Balance History Table
CREATE TABLE IF NOT EXISTS sacco_balance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_date DATE NOT NULL,
    total_savings DECIMAL(15,2) NOT NULL,
    total_welfare DECIMAL(15,2) NOT NULL,
    total_outflows DECIMAL(15,2) NOT NULL,
    net_balance DECIMAL(15,2) NOT NULL,
    last_updated DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_transaction_date (transaction_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Log Table
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System Settings Table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('min_membership_days', '90', 'Minimum days of membership before loan eligibility'),
('max_loan_multiplier', '3', 'Maximum loan amount as multiplier of savings'),
('default_interest_rate', '0.12', 'Default annual interest rate (12%)'),
('penalty_rate', '0.02', 'Monthly penalty rate for overdue loans (2%)'),
('min_savings_amount', '25000', 'Minimum savings required for loan eligibility'),
('max_loan_term_months', '24', 'Maximum loan term in months'),
('sacco_name', 'MESUBRA SACCO', 'SACCO organization name'),
('currency', 'UGX', 'Currency code'),
('enable_email_notifications', '0', 'Enable email notifications (0=disabled, 1=enabled)'),
('enable_sms_notifications', '0', 'Enable SMS notifications (0=disabled, 1=enabled)');

-- Create Views for common queries

-- View: Member Summary
CREATE OR REPLACE VIEW vw_member_summary AS
SELECT 
    m.member_id,
    m.name,
    m.stage_name,
    m.national_id,
    m.join_date,
    m.status,
    m.savings,
    m.phone,
    m.email,
    COUNT(DISTINCT l.id) as total_loans,
    SUM(CASE WHEN l.status = 'Active' THEN l.principal ELSE 0 END) as active_loan_amount,
    COALESCE(SUM(w.amount), 0) as total_welfare_contributions,
    DATEDIFF(CURRENT_DATE, m.join_date) as days_as_member
FROM members m
LEFT JOIN loans l ON m.member_id = l.member_id
LEFT JOIN welfare w ON m.member_id = w.member_id
GROUP BY m.member_id;

-- View: Active Loans with Member Details
CREATE OR REPLACE VIEW vw_active_loans AS
SELECT 
    l.id as loan_id,
    l.member_id,
    m.name as member_name,
    m.phone,
    l.principal,
    l.interest_rate,
    l.term_months,
    l.start_date,
    l.monthly_payment,
    l.total_payable,
    DATE_ADD(l.start_date, INTERVAL l.term_months MONTH) as due_date,
    COALESCE(SUM(r.amount), 0) as total_paid,
    (l.total_payable - COALESCE(SUM(r.amount), 0)) as balance_remaining,
    DATEDIFF(CURRENT_DATE, DATE_ADD(l.start_date, INTERVAL l.term_months MONTH)) as days_overdue
FROM loans l
JOIN members m ON l.member_id = m.member_id
LEFT JOIN repayments r ON l.id = r.loan_id
WHERE l.status = 'Active'
GROUP BY l.id;

-- View: Financial Summary
CREATE OR REPLACE VIEW vw_financial_summary AS
SELECT 
    (SELECT COALESCE(SUM(savings), 0) FROM members WHERE status = 'Active') as total_savings,
    (SELECT COALESCE(SUM(amount), 0) FROM welfare) as total_welfare,
    (SELECT COALESCE(SUM(amount), 0) FROM net_outflows) as total_outflows,
    (SELECT COALESCE(SUM(principal), 0) FROM loans WHERE status = 'Active') as total_active_loans,
    (SELECT COALESCE(SUM(amount), 0) FROM repayments) as total_repayments,
    (SELECT COUNT(*) FROM members WHERE status = 'Active') as active_members,
    (SELECT COUNT(*) FROM loans WHERE status = 'Active') as active_loans_count;

-- Stored Procedures

DELIMITER //

-- Procedure: Calculate Member Loan Eligibility
CREATE PROCEDURE sp_calculate_loan_eligibility(
    IN p_member_id INT,
    OUT p_eligible BOOLEAN,
    OUT p_max_loan_amount DECIMAL(15,2),
    OUT p_reason VARCHAR(255)
)
BEGIN
    DECLARE v_savings DECIMAL(15,2);
    DECLARE v_join_date DATE;
    DECLARE v_status VARCHAR(20);
    DECLARE v_days_member INT;
    DECLARE v_min_days INT;
    DECLARE v_min_savings DECIMAL(15,2);
    DECLARE v_max_multiplier DECIMAL(5,2);
    
    -- Get system settings
    SELECT CAST(setting_value AS UNSIGNED) INTO v_min_days 
    FROM system_settings WHERE setting_key = 'min_membership_days';
    
    SELECT CAST(setting_value AS DECIMAL(15,2)) INTO v_min_savings 
    FROM system_settings WHERE setting_key = 'min_savings_amount';
    
    SELECT CAST(setting_value AS DECIMAL(5,2)) INTO v_max_multiplier 
    FROM system_settings WHERE setting_key = 'max_loan_multiplier';
    
    -- Get member details
    SELECT savings, join_date, status, DATEDIFF(CURRENT_DATE, join_date)
    INTO v_savings, v_join_date, v_status, v_days_member
    FROM members WHERE member_id = p_member_id;
    
    -- Check eligibility
    IF v_status != 'Active' THEN
        SET p_eligible = FALSE;
        SET p_max_loan_amount = 0;
        SET p_reason = 'Member is not active';
    ELSEIF v_savings < v_min_savings THEN
        SET p_eligible = FALSE;
        SET p_max_loan_amount = 0;
        SET p_reason = CONCAT('Minimum savings of UGX ', FORMAT(v_min_savings, 2), ' required');
    ELSEIF v_days_member < v_min_days THEN
        SET p_eligible = FALSE;
        SET p_max_loan_amount = 0;
        SET p_reason = CONCAT('Member must be active for at least ', v_min_days, ' days');
    ELSE
        SET p_eligible = TRUE;
        SET p_max_loan_amount = v_savings * v_max_multiplier;
        SET p_reason = 'Eligible for loan';
    END IF;
END //

-- Procedure: Record Balance Snapshot
CREATE PROCEDURE sp_record_balance_snapshot()
BEGIN
    DECLARE v_total_savings DECIMAL(15,2);
    DECLARE v_total_welfare DECIMAL(15,2);
    DECLARE v_total_outflows DECIMAL(15,2);
    DECLARE v_net_balance DECIMAL(15,2);
    
    SELECT COALESCE(SUM(savings), 0) INTO v_total_savings 
    FROM members WHERE status = 'Active';
    
    SELECT COALESCE(SUM(amount), 0) INTO v_total_welfare 
    FROM welfare;
    
    SELECT COALESCE(SUM(amount), 0) INTO v_total_outflows 
    FROM net_outflows;
    
    SET v_net_balance = v_total_savings + v_total_welfare - v_total_outflows;
    
    INSERT INTO sacco_balance (transaction_date, total_savings, total_welfare, total_outflows, net_balance)
    VALUES (CURRENT_DATE, v_total_savings, v_total_welfare, v_total_outflows, v_net_balance);
END //

DELIMITER ;

-- Triggers

DELIMITER //

-- Trigger: Update member savings on savings transaction
CREATE TRIGGER tr_savings_after_insert
AFTER INSERT ON savings
FOR EACH ROW
BEGIN
    IF NEW.transaction_type = 'Deposit' THEN
        UPDATE members 
        SET savings = savings + NEW.amount 
        WHERE member_id = NEW.member_id;
    ELSE
        UPDATE members 
        SET savings = savings - NEW.amount 
        WHERE member_id = NEW.member_id;
    END IF;
END //

-- Trigger: Audit log for member changes
CREATE TRIGGER tr_members_after_update
AFTER UPDATE ON members
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values)
    VALUES (
        NULL,
        'UPDATE',
        'members',
        NEW.member_id,
        JSON_OBJECT('name', OLD.name, 'savings', OLD.savings, 'status', OLD.status),
        JSON_OBJECT('name', NEW.name, 'savings', NEW.savings, 'status', NEW.status)
    );
END //

DELIMITER ;

-- Grant appropriate permissions (adjust as needed)
-- CREATE USER 'sacco_user'@'localhost' IDENTIFIED BY 'secure_password_here';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON mesubra_sacco.* TO 'sacco_user'@'localhost';
-- FLUSH PRIVILEGES;

-- Create initial balance snapshot
CALL sp_record_balance_snapshot();

-- Display setup confirmation
SELECT 'Database setup completed successfully!' as Status;