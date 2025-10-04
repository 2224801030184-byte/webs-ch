<?php
@include '../config/config.php';
@include '../config/security.php';

session_start();

// Kiểm tra xem có credential được gửi từ Google không
if (isset($_POST['credential'])) {
    $credential = $_POST['credential'];
    
    // Decode JWT token từ Google
    $jwt = $credential;
    
    // Phân tách JWT token
    $parts = explode('.', $jwt);
    if (count($parts) === 3) {
        $header = json_decode(base64_decode($parts[0]), true);
        $payload = json_decode(base64_decode($parts[1]), true);
        
        // Lấy thông tin người dùng từ payload và sanitize
        $google_id = $security->sanitizeInput($payload['sub']);
        $email = $security->sanitizeInput($payload['email'], 'email');
        $name = $security->sanitizeInput($payload['name']);
        $picture = $security->sanitizeInput($payload['picture'], 'url');
        
        // Kiểm tra bảo mật
        if (!$email || !$google_id || !$name) {
            $security->logSecurityEvent('GOOGLE_LOGIN_INVALID_DATA', 'Missing required fields');
            $message[] = 'Dữ liệu từ Google không hợp lệ!';
        } else {
        
        // Kiểm tra xem email đã tồn tại trong database chưa
        $email_escaped = mysqli_real_escape_string($conn, $email);
        $check_user = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email_escaped'") or die('query failed');
        
        if (mysqli_num_rows($check_user) > 0) {
            // Người dùng đã tồn tại, đăng nhập
            $row = mysqli_fetch_assoc($check_user);
            
            // Cập nhật Google ID nếu chưa có
            if (empty($row['google_id'])) {
                $google_id_escaped = mysqli_real_escape_string($conn, $google_id);
                $picture_escaped = mysqli_real_escape_string($conn, $picture);
                mysqli_query($conn, "UPDATE `users` SET google_id = '$google_id_escaped', image = '$picture_escaped' WHERE email = '$email_escaped'") or die('query failed');
            }
            
            // Tạo session
            if ($row['user_type'] == 'admin') {
                $_SESSION['admin_name'] = $row['name'];
                $_SESSION['admin_email'] = $row['email'];
                $_SESSION['admin_id'] = $row['id'];
                header('location:../admin/admin_page.php');
            } else {
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_id'] = $row['id'];
                header('location:../index.php');
            }
        } else {
            // Người dùng chưa tồn tại, tạo tài khoản mới
            $name_escaped = mysqli_real_escape_string($conn, $name);
            $google_id_escaped = mysqli_real_escape_string($conn, $google_id);
            $picture_escaped = mysqli_real_escape_string($conn, $picture);
            $insert_user = mysqli_query($conn, "INSERT INTO `users` (name, email, google_id, image, user_type) VALUES ('$name_escaped', '$email_escaped', '$google_id_escaped', '$picture_escaped', 'user')") or die('query failed');
            
            if ($insert_user) {
                // Lấy ID của user vừa tạo
                $user_id = mysqli_insert_id($conn);
                
                // Tạo session
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_id'] = $user_id;
                
                header('location:../index.php');
            } else {
                $message[] = 'Có lỗi xảy ra khi tạo tài khoản!';
                $security->logSecurityEvent('GOOGLE_LOGIN_CREATE_ACCOUNT_FAILED', $email);
            }
        }
        }
    } else {
        $message[] = 'Token không hợp lệ!';
        $security->logSecurityEvent('GOOGLE_LOGIN_INVALID_TOKEN', 'Invalid JWT token structure');
    }
} else {
    $message[] = 'Không nhận được thông tin từ Google!';
}

// Nếu có lỗi, redirect về trang login
if (isset($message)) {
    $_SESSION['login_message'] = $message;
    header('location:login.php');
    exit();
}
?>
