# hdf_contract_ms_case04
案件合約(已簽約)

## 翻修範圍編碼設定

翻修範圍的表單文字、儲存與查詢連線均使用 UTF-8（MySQL 使用 `utf8mb4`）。
儲存時將十六進位資料明確轉成 `utf8mb4` 文字，避免依賴隱含編碼轉換。

- 尚未新增欄位：執行 `add_renovation_scope.sql`。
- 已有欄位：執行 `fix_renovation_scope_charset.sql`，只調整此欄位的字元集。
- 同時部署 `contract_ms/contract_modify.php` 與 `contract_ms/server_contract.php`。

`TEXT` 最多儲存 65,535 bytes，常見中文字每字約 3 bytes。伺服器會拒絕超過容量或非 UTF-8 的內容，並保留編輯視窗供修改。
若資料庫內已儲存成實際的 `?` 字元，調整編碼無法還原原文，需從備份或原始內容補回。

部署後請以長篇中文、換行、引號、反斜線及罕見字測試存檔，重新開啟編輯視窗並核對列表內容。

本機回歸測試：`php tests/renovation_scope_test.php`。測試使用模擬資料庫檢查儲存流程與容量邊界，不代表已完成實際資料庫的往返驗證。
