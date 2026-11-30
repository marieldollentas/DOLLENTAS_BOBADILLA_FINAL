-- Recovery PIN foundation migration for gym_crm_db
-- Import this file once through phpMyAdmin (Database > Import).
-- It only creates new tables. Existing member records are not changed or deleted.
-- No Recovery PINs are generated for existing members.

CREATE TABLE IF NOT EXISTS crm_recovery_pins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_ref VARCHAR(191) NOT NULL UNIQUE,
  record_id VARCHAR(191) NOT NULL DEFAULT '',
  pin_hash VARCHAR(255) NOT NULL,
  failed_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL DEFAULT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_recovery_pins_record (record_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS crm_password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_ref VARCHAR(191) NOT NULL,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_resets_member (member_ref)
) ENGINE=InnoDB;
