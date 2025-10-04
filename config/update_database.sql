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
