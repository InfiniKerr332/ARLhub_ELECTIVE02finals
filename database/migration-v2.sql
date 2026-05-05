-- WMSU ARL Hub: Database Migration v2
-- Adds soft delete support for users and materials
-- Run this on your existing arl_db
-- Updated: 2026-05-05

USE arl_db;

-- ─── 1. Add is_deleted and deleted_at to users ───
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='users' AND COLUMN_NAME='is_deleted');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN is_deleted TINYINT(1) DEFAULT 0 AFTER is_banned', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='users' AND COLUMN_NAME='deleted_at');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN deleted_at DATETIME DEFAULT NULL AFTER is_deleted', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='users' AND COLUMN_NAME='deleted_by');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE users ADD COLUMN deleted_by INT DEFAULT NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ─── 2. Add is_deleted and deleted_at to materials ───
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='materials' AND COLUMN_NAME='is_deleted');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE materials ADD COLUMN is_deleted TINYINT(1) DEFAULT 0 AFTER downloads_count', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='materials' AND COLUMN_NAME='deleted_at');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE materials ADD COLUMN deleted_at DATETIME DEFAULT NULL AFTER is_deleted', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='arl_db' AND TABLE_NAME='materials' AND COLUMN_NAME='deleted_by');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE materials ADD COLUMN deleted_by INT DEFAULT NULL AFTER deleted_at', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ─── 3. Performance indexes for soft delete queries ───
DROP PROCEDURE IF EXISTS safe_create_indexes_v2;
DELIMITER //
CREATE PROCEDURE safe_create_indexes_v2()
BEGIN
    DECLARE CONTINUE HANDLER FOR 1061 BEGIN END;
    CREATE INDEX idx_users_deleted ON users(is_deleted);
    CREATE INDEX idx_materials_deleted ON materials(is_deleted);
END //
DELIMITER ;
CALL safe_create_indexes_v2();
DROP PROCEDURE IF EXISTS safe_create_indexes_v2;
