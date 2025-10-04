# Hướng Dẫn Cấu Hình Google Sign-In

## Bước 1: Tạo Google OAuth 2.0 Client ID

1. Truy cập [Google Cloud Console](https://console.cloud.google.com/)
2. Tạo một project mới hoặc chọn project hiện có
3. Vào **APIs & Services** > **Credentials**
4. Click **Create Credentials** > **OAuth 2.0 Client ID**
5. Chọn **Web application**
6. Thêm **Authorized JavaScript origins**:
   - `http://localhost:8080` (cho development)
   - `http://yourdomain.com` (cho production)
7. Thêm **Authorized redirect URIs**:
   - `http://localhost:8080/web1/Website-BookStore/pages/login.php`
   - `http://yourdomain.com/web1/Website-BookStore/pages/login.php`

## Bước 2: Cấu Hình Client ID

1. Copy **Client ID** từ Google Console
2. Thay thế `YOUR_GOOGLE_CLIENT_ID` trong file `login.php` và `register.php`
3. Cập nhật dòng:
   ```html
   data-client_id="YOUR_GOOGLE_CLIENT_ID"
   ```
   thành:
   ```html
   data-client_id="your-actual-client-id-here"
   ```

## Bước 3: Cập Nhật Database

Chạy SQL script trong file `update_database.sql`:

```sql
-- Cập nhật bảng users để hỗ trợ Google Sign-In
ALTER TABLE `users` 
ADD COLUMN `google_id` VARCHAR(255) NULL AFTER `password`,
ADD COLUMN `image` VARCHAR(500) NULL AFTER `google_id`;

-- Thêm index cho google_id để tối ưu hóa truy vấn
ALTER TABLE `users` 
ADD INDEX `idx_google_id` (`google_id`);

-- Cập nhật cột password để cho phép NULL (cho Google users)
ALTER TABLE `users` 
MODIFY COLUMN `password` VARCHAR(255) NULL;
```

## Bước 4: Kiểm Tra

1. Mở trang đăng nhập
2. Click nút "Sign in with Google"
3. Chọn tài khoản Google
4. Kiểm tra xem có đăng nhập thành công không

## Lưu Ý Bảo Mật

- Không commit Client ID vào Git
- Sử dụng HTTPS trong production
- Cập nhật redirect URIs cho domain thực tế
- Bảo vệ Client Secret (nếu có)

## Xử Lý Lỗi Thường Gặp

1. **"Invalid client"**: Kiểm tra Client ID
2. **"Redirect URI mismatch"**: Cập nhật Authorized redirect URIs
3. **"Access blocked"**: Kiểm tra domain trong Google Console
