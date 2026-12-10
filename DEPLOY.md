# Hướng dẫn Deploy Bloomora (Full PHP 8.2 + MySQL) lên Cloud 24/7

Vercel chỉ hỗ trợ Static / Node.js nên không chạy được PHP & MySQL. Project đã được đóng gói sẵn bằng `Dockerfile` + `database/init_db.php` để deploy chạy đầy đủ tính năng lên **Railway** (khuyên dùng vì có MySQL tích hợp) hoặc **Render**.

---

## Cách 1: Deploy lên Railway (Khuyên dùng — có sẵn MySQL)

1. **Đẩy code mới lên GitHub** (bao gồm `Dockerfile`, `.dockerignore`, `docker/entrypoint.sh`, `database/init_db.php`, `config/database.php`, `config/helpers.php`, `config/payment.php`, `.htaccess`).
   > Lưu ý: Không commit file `.env` lên GitHub.
2. Truy cập https://railway.app → đăng nhập bằng GitHub.
3. Bấm **New Project** → **Deploy from GitHub repo** → chọn repo `Website-B-n-hoa-t-ch-h-p-AI-v2` (nhánh `flow-v2`).
4. Trong cùng Project trên Railway, bấm **+ New** → **Database** → **Add MySQL**.
5. Vào service web PHP → tab **Variables**, thêm:
   - `MYSQLHOST=${{MySQL.MYSQLHOST}}`
   - `MYSQLPORT=${{MySQL.MYSQLPORT}}`
   - `MYSQLDATABASE=${{MySQL.MYSQLDATABASE}}`
   - `MYSQLUSER=${{MySQL.MYSQLUSER}}`
   - `MYSQLPASSWORD=${{MySQL.MYSQLPASSWORD}}`
   - `APP_TIMEZONE=Asia/Ho_Chi_Minh`
   - `APP_BASE_URL=https://<domain-railway-cua-ban>.up.railway.app`
   - (Tuỳ chọn) Các biến `SEPAY_*`, `VNPAY_*`, `MOMO_*`, `GEMINI_API_KEY`, `MAIL_*` nếu bạn dùng thanh toán/AI/email thật.
6. Khi Railway build xong `Dockerfile` và khởi động container, `docker/entrypoint.sh` sẽ **tự động import `schema.sql` và toàn bộ migrations** vào MySQL lần đầu tiên (các lần restart sau sẽ tự bỏ qua an toàn).
7. Vào **Settings → Networking → Generate Domain** để lấy link public `https://...up.railway.app`.

---

## Cách 2: Deploy lên Render

1. Render **Web Service** hỗ trợ `Dockerfile` miễn phí/giá rẻ, nhưng Render không có MySQL managed miễn phí — bạn cần tạo 1 MySQL miễn phí ở ngoài (ví dụ **Aiven for MySQL** hoặc **TiDB Cloud**).
2. Trên Render: **New +** → **Web Service** → chọn repo GitHub → **Runtime: Docker**.
3. Khai báo Environment Variables:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (và `DB_SSL_CA` nếu nhà cung cấp MySQL yêu cầu SSL).
   - `APP_TIMEZONE=Asia/Ho_Chi_Minh`
   - `APP_BASE_URL=https://<ten-app>.onrender.com`
4. Render tự cấp biến `PORT` và `docker/entrypoint.sh` sẽ tự cấu hình Apache chạy đúng cổng đó.

---

## Chạy thử bằng Docker ngay trên máy (tùy chọn)

Nếu bạn đã bật Docker Desktop trên máy:

```bash
docker compose up --build
```

Sau khi container chạy xong, truy cập:
- Trang chủ: `http://localhost:8080/`
- Trang Admin: `http://localhost:8080/admin/`
