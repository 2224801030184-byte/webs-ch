# 🔧 Sửa Lỗi Google OAuth "Internal Organization"

## ❌ Vấn đề:
Bạn gặp lỗi: **"Đã chặn quyền truy cập: Web chỉ dùng được trong tổ chức sở hữu ứng dụng"**
- Error code: **403: org_internal**
- Nguyên nhân: OAuth client được tạo với cài đặt "Internal" (tổ chức nội bộ)

## ✅ Giải pháp:

### **Phương án 1: Thay đổi OAuth client hiện tại**

1. **Truy cập Google Cloud Console:**
   ```
   https://console.cloud.google.com/
   ```

2. **Chọn project của bạn**

3. **Vào OAuth consent screen:**
   - **APIs & Services** > **OAuth consent screen**
   - Kiểm tra góc trên bên phải có hiển thị "Internal"

4. **Chuyển sang External:**
   - Click **"PUBLISH APP"** hoặc **"MAKE EXTERNAL"**
   - Điền thông tin bắt buộc:
     - **App name:** Bookstore Login
     - **User support email:** Email của bạn
     - **Developer contact information:** Email của bạn

5. **Lưu và xác nhận**

### **Phương án 2: Tạo OAuth client mới (Khuyến nghị)**

1. **Xóa OAuth client cũ:**
   - **APIs & Services** > **Credentials**
   - Tìm OAuth 2.0 Client ID cũ
   - Click **Delete** (🗑️)

2. **Tạo OAuth client mới:**
   - Click **"+ CREATE CREDENTIALS"** > **"OAuth 2.0 Client ID"**
   - **Application type:** Web application
   - **Name:** Bookstore Login

3. **Cấu hình URLs:**
   ```
   Authorized JavaScript origins:
   - http://localhost:8080
   
   Authorized redirect URIs:
   - http://localhost:8080/web1/Website-BookStore/pages/login.php
   ```

4. **Lấy Client ID mới:**
   - Copy **Client ID** mới (dạng: xxx-xxx.apps.googleusercontent.com)
   - Cập nhật vào file login.php và register.php

### **Phương án 3: Cấu hình Test Users (Tạm thời)**

1. **Vào OAuth consent screen:**
   - **APIs & Services** > **OAuth consent screen**

2. **Thêm test users:**
   - Scroll xuống **"Test users"**
   - Click **"+ ADD USERS"**
   - Thêm email: `anhlojj@gmail.com`
   - Click **"SAVE"**

3. **Publish app:**
   - Click **"PUBLISH APP"**

## 🔄 Cập nhật Code:

Sau khi có Client ID mới, cập nhật các file:

### **File: pages/login.php**
```html
data-client_id="CLIENT_ID_MỚI_CỦA_BẠN"
```

### **File: pages/register.php**
```html
data-client_id="CLIENT_ID_MỚI_CỦA_BẠN"
```

## 🧪 Test:

1. **Chờ 5-10 phút** sau khi cập nhật Google Console
2. **Xóa cache trình duyệt**
3. **Test tại:** `http://localhost:8080/web1/Website-BookStore/pages/login.php`

## 📝 Lưu ý:

- ✅ **External** = Cho phép tất cả người dùng Google
- ❌ **Internal** = Chỉ cho phép người dùng trong tổ chức
- 🔄 **Test users** = Chỉ cho phép email được thêm vào danh sách test

## 🆘 Nếu vẫn lỗi:

1. Kiểm tra lại URLs trong Google Console
2. Đảm bảo không có dấu `/` ở cuối URL
3. Chờ lâu hơn (có thể cần 15-30 phút)
4. Thử trình duyệt khác hoặc chế độ incognito
