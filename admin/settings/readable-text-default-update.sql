-- SSVM BUSINESS THEME: READABLE TEXT DEFAULT UPDATE
-- Run once in phpMyAdmin after the advanced theme columns are available.
-- This does not reduce any existing custom text size.

UPDATE `tbl_ui_theme_settings`
SET
    `base_font_size` = CASE
        WHEN `base_font_size` IS NULL OR `base_font_size` <= 13 THEN 14
        ELSE `base_font_size`
    END,
    `page_heading_size` = CASE
        WHEN `page_heading_size` IS NULL OR `page_heading_size` <= 22 THEN 24
        ELSE `page_heading_size`
    END,
    `section_heading_size` = CASE
        WHEN `section_heading_size` IS NULL OR `section_heading_size` <= 12 THEN 14
        ELSE `section_heading_size`
    END,
    `paragraph_size` = CASE
        WHEN `paragraph_size` IS NULL OR `paragraph_size` <= 9 THEN 11
        ELSE `paragraph_size`
    END,
    `label_size` = CASE
        WHEN `label_size` IS NULL OR `label_size` <= 8 THEN 10
        ELSE `label_size`
    END,
    `table_text_size` = CASE
        WHEN `table_text_size` IS NULL OR `table_text_size` <= 8 THEN 10
        ELSE `table_text_size`
    END,
    `button_text_size` = CASE
        WHEN `button_text_size` IS NULL OR `button_text_size` <= 8 THEN 10
        ELSE `button_text_size`
    END,
    `topbar_text_size` = CASE
        WHEN `topbar_text_size` IS NULL OR `topbar_text_size` <= 13 THEN 14
        ELSE `topbar_text_size`
    END,
    `sidebar_text_size` = CASE
        WHEN `sidebar_text_size` IS NULL OR `sidebar_text_size` <= 11 THEN 12
        ELSE `sidebar_text_size`
    END,
    `summary_label_size` = CASE
        WHEN `summary_label_size` IS NULL OR `summary_label_size` <= 8 THEN 10
        ELSE `summary_label_size`
    END,
    `summary_value_size` = CASE
        WHEN `summary_value_size` IS NULL OR `summary_value_size` <= 20 THEN 22
        ELSE `summary_value_size`
    END,
    `summary_subtext_size` = CASE
        WHEN `summary_subtext_size` IS NULL OR `summary_subtext_size` <= 7 THEN 9
        ELSE `summary_subtext_size`
    END;

ALTER TABLE `tbl_ui_theme_settings`
    MODIFY `base_font_size` INT NOT NULL DEFAULT 14,
    MODIFY `page_heading_size` INT NOT NULL DEFAULT 24,
    MODIFY `section_heading_size` INT NOT NULL DEFAULT 14,
    MODIFY `paragraph_size` INT NOT NULL DEFAULT 11,
    MODIFY `label_size` INT NOT NULL DEFAULT 10,
    MODIFY `table_text_size` INT NOT NULL DEFAULT 10,
    MODIFY `button_text_size` INT NOT NULL DEFAULT 10,
    MODIFY `topbar_text_size` INT NOT NULL DEFAULT 14,
    MODIFY `sidebar_text_size` INT NOT NULL DEFAULT 12,
    MODIFY `summary_label_size` INT NOT NULL DEFAULT 10,
    MODIFY `summary_value_size` INT NOT NULL DEFAULT 22,
    MODIFY `summary_subtext_size` INT NOT NULL DEFAULT 9;

-- Verify the active saved values.
SELECT
    `id`,
    `business_id`,
    `branch_id`,
    `base_font_size`,
    `page_heading_size`,
    `section_heading_size`,
    `paragraph_size`,
    `label_size`,
    `table_text_size`,
    `button_text_size`,
    `sidebar_text_size`
FROM `tbl_ui_theme_settings`
ORDER BY `id` DESC;
