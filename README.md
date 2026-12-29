# 堡速達 Bite Club

單店漢堡外送示範網站。純 PHP + HTML/CSS/JavaScript，使用 PDO 和 PostgreSQL。手機及桌面均可操作。

## 功能
- 菜單分類、購物車、外送費和免運門檻。
- 填寫外送資料、貨到付款（示範），查詢最近十筆訂單。
- 店家接單、製作、配送、送達四階段。
- API 在後端重新計價、驗證欄位，使用 Prepared Statements 及訂單 UUID 防止同筆請求重複新增。
- 訂單查詢不回傳姓名、電話、地址；店家端需提供環境變數金鑰。

## 本機啟動

需要 PHP 8.3 或以上，以及 PDO SQLite。Windows PowerShell：

```powershell
$env:APP_ENV = 'local'
$env:ADMIN_KEY = 'local-development-key'
php -d extension=pdo_sqlite -S 127.0.0.1:8080 -t public
```

Linux/macOS：

```sh
APP_ENV=local ADMIN_KEY=local-development-key php -S 127.0.0.1:8080 -t public
```

- 客戶端 http://127.0.0.1:8080/
- 店家端 http://127.0.0.1:8080/?kitchen

SQLite 檔案位於 var/，不會提交到 Git。測試指令為 `sh tests/run.sh`，應在未設定 DATABASE_URL 及未啟動其他測試伺服器的本機執行。

## Railway

1. 建立專案與官方 PostgreSQL 服務（使用持久化 volume）。
2. 從本 GitHub 儲存庫建立 PHP 服務。Railway 依 Dockerfile 建置，包含 PHP 語法檢查及 SQLite 訂單流程測試。
3. 在 PHP 服務設定 `DATABASE_URL`，值使用 Railway 的 Postgres 服務變數引用 `${{Postgres.DATABASE_URL}}`。設定 `ADMIN_KEY` 為至少 16 字元的隨機密碼（不得提交至 Git）。
4. 建立公開網域，容器目標埠設為 80。啟動時會建立訂單資料表，`/health.php` 驗證資料庫是否可用。
5. GitHub 儲存庫綁定分支後，新提交即可觸發重新部署。

## Heroku（備用）

本專案保留 composer.json 與 Procfile。建立 Heroku app、加入 Heroku Postgres、設定 ADMIN_KEY 後，可以透過 PHP buildpack 部署。環境變數 DATABASE_URL 由資料庫服務提供。

## 介面

所有 API 使用 POST /api.php 和 Content-Type: application/json。操作由 action 區分。

| action | 用途 | 權限 |
| --- | --- | --- |
| place | 建立訂單 | 訪客 |
| track | 使用隨機 token 查詢 | 訂單持有人 |
| list | 最近 100 筆訂單 | X-Admin-Key |
| advance | 依目前 stage 將訂單移至下一階段 | X-Admin-Key |

GET /health.php 回傳服務及資料庫健康狀態。

## 範圍

本專案用於展示前後端與部署流程，沒有實際金流、配送員 GPS、會員登入、多店管理、商用訂單保留政策或濫用防護。請使用虛構外送資料。若要上線營運，需另行增加店家個別帳號、速率限制、資料保留政策、備份與異地復原、監控及實際金流整合。
