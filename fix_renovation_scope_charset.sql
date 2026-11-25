-- 適用於已存在 renovation_scope 欄位的資料庫。
-- 只調整此欄位，不變更其他欄位或整張資料表的字元集。
ALTER TABLE `CaseManagement`
    MODIFY COLUMN `renovation_scope` TEXT
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
    DEFAULT NULL COMMENT '翻修範圍';

-- 確認結果應為 text / utf8mb4 / utf8mb4_unicode_ci。
SELECT DATA_TYPE, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'CaseManagement'
  AND COLUMN_NAME = 'renovation_scope';
