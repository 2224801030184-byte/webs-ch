<?php
// File tạm thời để cập nhật database cho Google Login
@include 'config.php';

echo "<h2>Cập nhật Database cho Google Login</h2>";

// Kiểm tra xem các cột đã tồn tại chưa
$check_columns = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'google_id'");
$check_image = mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'image'");

$google_id_exists = mysqli_num_rows($check_columns) > 0;
$image_exists = mysqli_num_rows($check_image) > 0;

echo "<p>Trạng thái cột:</p>";
echo "<ul>";
echo "<li>google_id: " . ($google_id_exists ? "✅ Đã tồn tại" : "❌ Chưa có") . "</li>";
echo "<li>image: " . ($image_exists ? "✅ Đã tồn tại" : "❌ Chưa có") . "</li>";
echo "</ul>";

// Thêm cột google_id nếu chưa có
if (!$google_id_exists) {
    $sql1 = "ALTER TABLE `users` ADD COLUMN `google_id` VARCHAR(255) NULL AFTER `password`";
    if (mysqli_query($conn, $sql1)) {
        echo "<p>✅ Đã thêm cột google_id</p>";
    } else {
        echo "<p>❌ Lỗi khi thêm cột google_id: " . mysqli_error($conn) . "</p>";
    }
}

// Thêm cột image nếu chưa có
if (!$image_exists) {
    $sql2 = "ALTER TABLE `users` ADD COLUMN `image` VARCHAR(500) NULL AFTER `google_id`";
    if (mysqli_query($conn, $sql2)) {
        echo "<p>✅ Đã thêm cột image</p>";
    } else {
        echo "<p>❌ Lỗi khi thêm cột image: " . mysqli_error($conn) . "</p>";
    }
}

// Thêm index cho google_id
$check_index = mysqli_query($conn, "SHOW INDEX FROM `users` WHERE Key_name = 'idx_google_id'");
if (mysqli_num_rows($check_index) == 0) {
    $sql3 = "ALTER TABLE `users` ADD INDEX `idx_google_id` (`google_id`)";
    if (mysqli_query($conn, $sql3)) {
        echo "<p>✅ Đã thêm index cho google_id</p>";
    } else {
        echo "<p>❌ Lỗi khi thêm index: " . mysqli_error($conn) . "</p>";
    }
}

// Cập nhật cột password để cho phép NULL
$sql4 = "ALTER TABLE `users` MODIFY COLUMN `password` VARCHAR(255) NULL";
if (mysqli_query($conn, $sql4)) {
    echo "<p>✅ Đã cập nhật cột password cho phép NULL</p>";
} else {
    echo "<p>❌ Lỗi khi cập nhật cột password: " . mysqli_error($conn) . "</p>";
}

echo "<hr>";
echo "<h3>Kết quả cuối cùng:</h3>";

// Hiển thị cấu trúc bảng users
$result = mysqli_query($conn, "DESCRIBE `users`");
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Cột</th><th>Kiểu</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><strong>Database đã được cập nhật thành công!</strong></p>";
echo "<p><a href='../pages/login.php'>← Quay lại trang đăng nhập</a></p>";

mysqli_close($conn);
?>
