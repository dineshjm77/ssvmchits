-- SSVM SCHEME CUSTOMER ASSIGNMENT UPDATE
-- Optional manual database setup. The PHP module also creates this table.
-- Does not use INFORMATION_SCHEMA or stored procedures.

CREATE TABLE IF NOT EXISTS `tbl_scheme_customer_bookings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `branch_id` BIGINT NOT NULL,
    `scheme_id` BIGINT NOT NULL,
    `customer_id` BIGINT NOT NULL,
    `booking_date` DATE NOT NULL,
    `booking_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
    `notes` VARCHAR(500) DEFAULT NULL,
    `created_by` BIGINT DEFAULT NULL,
    `confirmed_by` BIGINT DEFAULT NULL,
    `confirmed_scheme_id` BIGINT DEFAULT NULL,
    `confirmed_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_booking_tenant_scheme_customer`
        (`business_id`,`branch_id`,`scheme_id`,`customer_id`),
    KEY `idx_booking_tenant_status`
        (`business_id`,`branch_id`,`booking_status`),
    KEY `idx_booking_scheme` (`scheme_id`),
    KEY `idx_booking_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
