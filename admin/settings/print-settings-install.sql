-- SSVM Common Print & Receipt Settings Extension
-- The PHP pages automatically create/upgrade these fields using SHOW COLUMNS.
-- Run this manually only when automatic ALTER permission is disabled.

ALTER TABLE `investor_document_settings`
  MODIFY COLUMN `document_type`
  enum('deposit_slip','collection_receipt','return_slip','chit_collection_receipt') NOT NULL;

ALTER TABLE `tbl_scheme_payments`
  ADD COLUMN IF NOT EXISTS `receipt_no` varchar(70) DEFAULT NULL AFTER `id`;
