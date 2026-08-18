# 分散式爬蟲分析系統

基於 Docker Compose 的分散式網頁爬蟲與 TF-IDF 關鍵字分析平台。

## 系統架構

```
┌─────────────────┐        共享 Volume (/share)
│  web_server     │  ◄───────────────────────────┐
│  (PHP/Apache)   │  ─── 佇列任務目錄 ──────────► │
│  port 8080      │                               │
└─────────────────┘        ┌──────────────────────┤
                            │  worker1 / 2 / 3     │
                            │  (Python)            │
                            │  搶鎖 → 爬蟲 → TF-IDF│
                            └──────────────────────┘
```

- **web_server**：PHP 8.2 + Apache，提供任務上傳、儀表板、結果查詢介面
- **worker 1~3**：Python 3.11，競爭式搶鎖、Wikipedia 爬蟲、Jieba 斷詞、TF-IDF 分析
- **共享佇列**：純檔案系統佇列（`/share/<task_id>/`），以 `output.lock` 實作防衝突互斥鎖

## 快速啟動

### 前置需求

- Docker Desktop（或 Docker Engine + Docker Compose v2）

### 啟動

```bash
docker compose up -d
```

Windows 使用 Docker Desktop 時，請在 Docker Desktop 設定中允許此專案所在磁碟機的檔案共享權限。
本專案使用相對路徑 `./share:/share` 掛載共享資料夾，Linux、macOS 與 Windows/WSL 都可使用。

首次執行會自動 build image（約需 2–3 分鐘，Jieba 字典會預先下載）。

### 開啟介面

瀏覽器前往：[http://localhost:8080/dashboard.php](http://localhost:8080/dashboard.php)

### 停止

```bash
docker compose down
```

若要連同任務資料一併清除，可手動刪除 `share/` 裡的內容；這些執行期間產生的資料不會提交到 Git。

## 使用方式

1. 在儀表板點擊「上傳任務」，輸入維基百科條目 URL
2. Worker 自動搶鎖接手任務，爬取頁面並分析關鍵字
3. 儀表板即時顯示任務狀態（Queuing → Processing → Done）
4. 點擊任務可查看 TF-IDF Top 關鍵字與分析結果

### 測試資料

建立一個 `.txt` 檔案，每行放一個 `https://*.wikipedia.org/` 網址後上傳。為避免非預期的外部請求，系統只接受 HTTPS Wikipedia 網址。

## 容器說明

| 容器 | 映像 | 對外 Port |
|------|------|-----------|
| web_server | php:8.2-apache（自建） | 8080 → 80 |
| worker1 | python:3.11-slim（自建） | — |
| worker2 | python:3.11-slim（自建） | — |
| worker3 | python:3.11-slim（自建） | — |

## 專案結構

```
distributed-wikipedia-tfidf/
├── docker-compose.yml
├── webserver/
│   ├── Dockerfile
│   ├── dashboard.php   # 儀表板
│   ├── api.php         # 任務狀態 API
│   ├── upload.php      # 任務上傳
│   ├── view.php        # 結果查看
│   ├── delete.php      # 任務刪除
│   ├── exe.php         # 執行控制
│   └── custom-php.ini  # 時區設定
├── worker/
│   ├── Dockerfile
│   ├── app.py          # Worker 主程式
│   └── requirements.txt
└── share/              # 共享 Volume（容器掛載點）
```
