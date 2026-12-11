# Cấu trúc thư mục `database/`

- `schema.sql`: Schema gốc + dữ liệu khởi tạo ban đầu (`roles`, `users`, `categories`, `products`...).
- `init_db.php`: Script CLI tự động import `schema.sql` và toàn bộ `migrations/01..18` theo đúng thứ tự (idempotent, tự bỏ qua `CREATE DATABASE` / `USE bloomora_db` để chạy được trên mọi tên DB hosting/cloud):
  ```bash
  php database/init_db.php
  ```
- `migrations/`: Các file nâng cấp được đánh số thứ tự chạy chuẩn `01_` → `18_` (cùng 2 script PHP chuyển đổi dữ liệu cũ `migrate_80_products_v4.php`, `migrate_images_v5.php` nếu cần).
- `seeds/`: Dữ liệu mẫu bổ sung (`seed_categories.sql`, `seed_product_types_attributes.php`, `seed_80_products.php`).
- `rollbacks/`: Các script rollback cho các migration nâng cấp lớn.
- `bloomora_erd.dbml`: Sơ đồ quan hệ cơ sở dữ liệu (DBML).
