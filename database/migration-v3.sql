-- WMSU ARL Hub: Database Migration v3
-- Adds year_level to materials and is_superadmin to users
-- Run this on your existing arl_db
-- Updated: 2026-05-05

USE arl_db;

-- ─── 1. Add year_level column to materials ───
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='materials' AND COLUMN_NAME='year_level');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE materials ADD COLUMN year_level VARCHAR(20) DEFAULT NULL AFTER category', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ─── 2. Add is_superadmin column to users ───
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='users' AND COLUMN_NAME='is_superadmin');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN is_superadmin TINYINT(1) DEFAULT 0 AFTER role', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ─── 3. Set the first admin as superadmin ───
UPDATE users SET is_superadmin = 1 WHERE role = 'admin' ORDER BY id ASC LIMIT 1;

-- ─── 4. Performance index for year_level filtering ───
DROP PROCEDURE IF EXISTS safe_create_indexes_v3;
DELIMITER //
CREATE PROCEDURE safe_create_indexes_v3()
BEGIN
    DECLARE CONTINUE HANDLER FOR 1061 BEGIN END;
    CREATE INDEX idx_materials_year_level ON materials(year_level);
END //
DELIMITER ;
CALL safe_create_indexes_v3();
DROP PROCEDURE IF EXISTS safe_create_indexes_v3;
