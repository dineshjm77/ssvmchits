-- SSVM CHIT SCHEMES: WEEKLY PLAN UPDATE
-- The PHP module adds the missing column automatically using SHOW COLUMNS.
-- Run this one-time SQL only when you want to update the table manually.

ALTER TABLE `chit_schemes`
    ADD COLUMN `duration_weeks` INT NOT NULL DEFAULT 0
    AFTER `duration_months`;

-- Convert weekly records created by the earlier module.
UPDATE `chit_schemes`
SET
    `duration_weeks` = `duration_months`,
    `duration_months` = 0
WHERE `due_frequency` = 'Weekly'
  AND `duration_weeks` = 0
  AND `duration_months` > 0;
