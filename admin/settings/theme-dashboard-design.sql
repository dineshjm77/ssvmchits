-- Advanced Business Admin dynamic theme update
-- Run this file once after installing the earlier Business Settings module.

CREATE TABLE IF NOT EXISTS `tbl_ui_theme_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `business_id` bigint DEFAULT NULL,
  `branch_id` bigint DEFAULT NULL,
  `theme_name` varchar(100) NOT NULL DEFAULT 'Chits Blue',
  `font_family` varchar(50) NOT NULL DEFAULT 'Inter',
  `base_font_size` int NOT NULL DEFAULT 13,
  `sidebar_width` int NOT NULL DEFAULT 250,
  `topbar_height` int NOT NULL DEFAULT 74,
  `sidebar_bg` varchar(20) NOT NULL DEFAULT '#06366D',
  `sidebar_bg_2` varchar(20) NOT NULL DEFAULT '#07508F',
  `sidebar_text` varchar(20) NOT NULL DEFAULT '#D7E7FB',
  `sidebar_active` varchar(20) NOT NULL DEFAULT '#1677FF',
  `sidebar_active_text` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `topbar_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `page_bg` varchar(20) NOT NULL DEFAULT '#F4F7FB',
  `card_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `heading_color` varchar(20) NOT NULL DEFAULT '#14213D',
  `text_color` varchar(20) NOT NULL DEFAULT '#1F2A44',
  `secondary_text` varchar(20) NOT NULL DEFAULT '#667085',
  `muted_text` varchar(20) NOT NULL DEFAULT '#98A2B3',
  `primary_color` varchar(20) NOT NULL DEFAULT '#1677FF',
  `success_color` varchar(20) NOT NULL DEFAULT '#12B76A',
  `danger_color` varchar(20) NOT NULL DEFAULT '#F04438',
  `warning_color` varchar(20) NOT NULL DEFAULT '#F79009',
  `border_color` varchar(20) NOT NULL DEFAULT '#DDE5F0',
  `input_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `input_text` varchar(20) NOT NULL DEFAULT '#1F2A44',
  `input_border` varchar(20) NOT NULL DEFAULT '#D5DEEB',
  `input_focus` varchar(20) NOT NULL DEFAULT '#1677FF',
  `input_radius` int NOT NULL DEFAULT 8,
  `card_radius` int NOT NULL DEFAULT 12,
  `button_radius` int NOT NULL DEFAULT 8,
  `card_shadow` varchar(20) NOT NULL DEFAULT 'soft',
  `sidebar_style` varchar(20) NOT NULL DEFAULT 'gradient',
  `compact_mode` tinyint(1) NOT NULL DEFAULT 0,
  `show_top_search` tinyint(1) NOT NULL DEFAULT 1,
  `show_quick_actions` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_business_branch_theme` (`business_id`,`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP PROCEDURE IF EXISTS `ssvm_add_theme_column`$$
CREATE PROCEDURE `ssvm_add_theme_column`(
    IN p_column_name VARCHAR(100),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'tbl_ui_theme_settings'
          AND COLUMN_NAME = p_column_name
    ) THEN
        SET @sql_text = CONCAT(
            'ALTER TABLE `tbl_ui_theme_settings` ADD COLUMN `',
            p_column_name,
            '` ',
            p_definition
        );
        PREPARE statement_to_run FROM @sql_text;
        EXECUTE statement_to_run;
        DEALLOCATE PREPARE statement_to_run;
    END IF;
END$$

CALL ssvm_add_theme_column('page_heading_size', 'INT NOT NULL DEFAULT 22 AFTER `base_font_size`')$$
CALL ssvm_add_theme_column('section_heading_size', 'INT NOT NULL DEFAULT 12 AFTER `page_heading_size`')$$
CALL ssvm_add_theme_column('paragraph_size', 'INT NOT NULL DEFAULT 9 AFTER `section_heading_size`')$$
CALL ssvm_add_theme_column('label_size', 'INT NOT NULL DEFAULT 8 AFTER `paragraph_size`')$$
CALL ssvm_add_theme_column('table_text_size', 'INT NOT NULL DEFAULT 8 AFTER `label_size`')$$
CALL ssvm_add_theme_column('button_text_size', 'INT NOT NULL DEFAULT 8 AFTER `table_text_size`')$$
CALL ssvm_add_theme_column('topbar_text_size', 'INT NOT NULL DEFAULT 14 AFTER `button_text_size`')$$
CALL ssvm_add_theme_column('sidebar_text_size', 'INT NOT NULL DEFAULT 11 AFTER `topbar_text_size`')$$
CALL ssvm_add_theme_column('page_padding', 'INT NOT NULL DEFAULT 24 AFTER `topbar_height`')$$
CALL ssvm_add_theme_column('section_gap', 'INT NOT NULL DEFAULT 17 AFTER `page_padding`')$$
CALL ssvm_add_theme_column('content_card_header_padding_x', 'INT NOT NULL DEFAULT 17 AFTER `section_gap`')$$
CALL ssvm_add_theme_column('content_card_header_padding_y', 'INT NOT NULL DEFAULT 14 AFTER `content_card_header_padding_x`')$$
CALL ssvm_add_theme_column('content_card_body_padding_x', 'INT NOT NULL DEFAULT 17 AFTER `content_card_header_padding_y`')$$
CALL ssvm_add_theme_column('content_card_body_padding_y', 'INT NOT NULL DEFAULT 16 AFTER `content_card_body_padding_x`')$$
CALL ssvm_add_theme_column('summary_card_columns', 'INT NOT NULL DEFAULT 4 AFTER `content_card_body_padding_y`')$$
CALL ssvm_add_theme_column('summary_card_height', 'INT NOT NULL DEFAULT 112 AFTER `summary_card_columns`')$$
CALL ssvm_add_theme_column('summary_card_min_width', 'INT NOT NULL DEFAULT 180 AFTER `summary_card_height`')$$
CALL ssvm_add_theme_column('summary_card_padding_x', 'INT NOT NULL DEFAULT 16 AFTER `summary_card_min_width`')$$
CALL ssvm_add_theme_column('summary_card_padding_y', 'INT NOT NULL DEFAULT 16 AFTER `summary_card_padding_x`')$$
CALL ssvm_add_theme_column('summary_card_gap', 'INT NOT NULL DEFAULT 15 AFTER `summary_card_padding_y`')$$
CALL ssvm_add_theme_column('summary_card_radius', 'INT NOT NULL DEFAULT 12 AFTER `summary_card_gap`')$$
CALL ssvm_add_theme_column('summary_label_size', 'INT NOT NULL DEFAULT 8 AFTER `summary_card_radius`')$$
CALL ssvm_add_theme_column('summary_value_size', 'INT NOT NULL DEFAULT 20 AFTER `summary_label_size`')$$
CALL ssvm_add_theme_column('summary_subtext_size', 'INT NOT NULL DEFAULT 7 AFTER `summary_value_size`')$$
CALL ssvm_add_theme_column('summary_icon_box_size', 'INT NOT NULL DEFAULT 45 AFTER `summary_subtext_size`')$$
CALL ssvm_add_theme_column('summary_icon_size', 'INT NOT NULL DEFAULT 18 AFTER `summary_icon_box_size`')$$
CALL ssvm_add_theme_column('summary_layout', 'VARCHAR(20) NOT NULL DEFAULT ''horizontal'' AFTER `summary_icon_size`')$$
CALL ssvm_add_theme_column('summary_alignment', 'VARCHAR(20) NOT NULL DEFAULT ''left'' AFTER `summary_layout`')$$
CALL ssvm_add_theme_column('summary_shadow', 'VARCHAR(20) NOT NULL DEFAULT ''soft'' AFTER `summary_alignment`')$$
CALL ssvm_add_theme_column('content_card_bg', 'VARCHAR(20) NOT NULL DEFAULT ''#FFFFFF'' AFTER `card_bg`')$$
CALL ssvm_add_theme_column('content_card_header_bg', 'VARCHAR(20) NOT NULL DEFAULT ''#FFFFFF'' AFTER `content_card_bg`')$$
CALL ssvm_add_theme_column('content_card_body_bg', 'VARCHAR(20) NOT NULL DEFAULT ''#FFFFFF'' AFTER `content_card_header_bg`')$$
CALL ssvm_add_theme_column('summary_card_bg', 'VARCHAR(20) NOT NULL DEFAULT ''#FFFFFF'' AFTER `input_focus`')$$
CALL ssvm_add_theme_column('summary_card_border', 'VARCHAR(20) NOT NULL DEFAULT ''#DDE5F0'' AFTER `summary_card_bg`')$$
CALL ssvm_add_theme_column('summary_label_color', 'VARCHAR(20) NOT NULL DEFAULT ''#667085'' AFTER `summary_card_border`')$$
CALL ssvm_add_theme_column('summary_value_color', 'VARCHAR(20) NOT NULL DEFAULT ''#14213D'' AFTER `summary_label_color`')$$
CALL ssvm_add_theme_column('summary_subtext_color', 'VARCHAR(20) NOT NULL DEFAULT ''#98A2B3'' AFTER `summary_value_color`')$$

DROP PROCEDURE IF EXISTS `ssvm_add_theme_column`$$

DELIMITER ;
