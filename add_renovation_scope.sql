ALTER TABLE `CaseManagement`
    ADD COLUMN `renovation_scope` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '翻修範圍'
    AFTER `buildings_contract`;
