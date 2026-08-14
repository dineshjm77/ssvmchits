-- SSVM Investor Module - Early Return / Withdrawal Extension
-- Run this once in phpMyAdmin after the original investors/install.sql.

START TRANSACTION;

ALTER TABLE `investment_plans`
  ADD COLUMN IF NOT EXISTS `minimum_holding_months` int unsigned NOT NULL DEFAULT 3 AFTER `duration_years`,
  ADD COLUMN IF NOT EXISTS `early_return_penalty_percent` decimal(8,4) NOT NULL DEFAULT 0.0000 AFTER `yearly_profit_share_percent`;

ALTER TABLE `investments`
  ADD COLUMN IF NOT EXISTS `minimum_holding_months` int unsigned NOT NULL DEFAULT 3 AFTER `duration_years`,
  ADD COLUMN IF NOT EXISTS `early_return_penalty_percent` decimal(8,4) NOT NULL DEFAULT 0.0000 AFTER `yearly_profit_share_percent`,
  ADD COLUMN IF NOT EXISTS `remaining_principal` decimal(16,2) DEFAULT NULL AFTER `principal_amount`,
  ADD COLUMN IF NOT EXISTS `total_returned_principal` decimal(16,2) NOT NULL DEFAULT 0.00 AFTER `remaining_principal`,
  ADD COLUMN IF NOT EXISTS `closed_date` date DEFAULT NULL AFTER `maturity_date`,
  ADD COLUMN IF NOT EXISTS `closure_type` varchar(80) DEFAULT NULL AFTER `closed_date`,
  ADD COLUMN IF NOT EXISTS `return_notes` varchar(500) DEFAULT NULL AFTER `closure_type`;

UPDATE `investments`
SET `remaining_principal` = `principal_amount`
WHERE `remaining_principal` IS NULL;

CREATE TABLE IF NOT EXISTS `investment_returns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned NOT NULL,
  `return_no` varchar(70) NOT NULL,
  `investment_id` bigint unsigned NOT NULL,
  `investor_id` bigint unsigned NOT NULL,
  `return_type` enum('Full Closure','Partial Withdrawal') NOT NULL DEFAULT 'Full Closure',
  `return_date` date NOT NULL,
  `completed_months` int unsigned NOT NULL DEFAULT 0,
  `completed_years` int unsigned NOT NULL DEFAULT 0,
  `interest_policy` enum(
      'Principal Only',
      'Completed Monthly Returns',
      'Completed Monthly + Completed Year Profit',
      'Completed Monthly + Prorated Profit'
  ) NOT NULL DEFAULT 'Completed Monthly Returns',
  `principal_before` decimal(16,2) NOT NULL DEFAULT 0.00,
  `principal_return_amount` decimal(16,2) NOT NULL DEFAULT 0.00,
  `principal_after` decimal(16,2) NOT NULL DEFAULT 0.00,
  `eligible_monthly_return` decimal(16,2) NOT NULL DEFAULT 0.00,
  `eligible_profit_share` decimal(16,2) NOT NULL DEFAULT 0.00,
  `eligible_total_return` decimal(16,2) NOT NULL DEFAULT 0.00,
  `already_paid_return` decimal(16,2) NOT NULL DEFAULT 0.00,
  `unpaid_eligible_return` decimal(16,2) NOT NULL DEFAULT 0.00,
  `penalty_percent` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `penalty_amount` decimal(16,2) NOT NULL DEFAULT 0.00,
  `other_deduction` decimal(16,2) NOT NULL DEFAULT 0.00,
  `settlement_amount` decimal(16,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(16,2) NOT NULL DEFAULT 0.00,
  `status` enum('Requested','Approved','Paid','Rejected','Cancelled') NOT NULL DEFAULT 'Requested',
  `request_reason` varchar(500) DEFAULT NULL,
  `override_minimum_holding` tinyint(1) NOT NULL DEFAULT 0,
  `override_reason` varchar(500) DEFAULT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `reference_no` varchar(150) DEFAULT NULL,
  `proof_path` varchar(500) DEFAULT NULL,
  `paid_date` date DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `paid_by` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_investment_return_no` (`business_id`,`branch_id`,`return_no`),
  KEY `idx_investment_returns_scope` (`business_id`,`branch_id`,`status`,`return_date`),
  KEY `idx_investment_returns_investment` (`investment_id`,`status`),
  CONSTRAINT `fk_investment_returns_investment`
    FOREIGN KEY (`investment_id`) REFERENCES `investments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_investment_returns_investor`
    FOREIGN KEY (`investor_id`) REFERENCES `investors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
