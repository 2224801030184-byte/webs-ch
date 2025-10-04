<?php
@include '../config/config.php';

session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header('location:login.php');
    exit();
}

$message = [];

// Lấy thông tin người dùng hiện tại
$select_user = mysqli_query($conn, "SELECT * FROM `users` WHERE id = '$user_id'") or die('Truy vấn thất bại');
$fetch_user = mysqli_fetch_assoc($select_user);

// Xử lý cập nhật thông tin cá nhân
if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Kiểm tra email có tồn tại không (trừ email hiện tại)
    $check_email = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email' AND id != '$user_id'") or die('Truy vấn thất bại');
    
    if (mysqli_num_rows($check_email) > 0) {
        $message[] = 'Email này đã được sử dụng bởi tài khoản khác!';
    } else {
        $update_profile = mysqli_query($conn, "UPDATE `users` SET name = '$name', email = '$email' WHERE id = '$user_id'") or die('Cập nhật thất bại');
        
        if ($update_profile) {
            $message[] = 'Cập nhật thông tin thành công!';
            // Cập nhật session
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            // Refresh thông tin người dùng
            $select_user = mysqli_query($conn, "SELECT * FROM `users` WHERE id = '$user_id'") or die('Truy vấn thất bại');
            $fetch_user = mysqli_fetch_assoc($select_user);
        } else {
            $message[] = 'Cập nhật thất bại!';
        }
    }
}

// Xử lý đổi mật khẩu
if (isset($_POST['change_password'])) {
    $current_password_input = $_POST['current_password'];
    $new_password_input = $_POST['new_password'];
    $confirm_password_input = $_POST['confirm_password'];
    
    // Kiểm tra input có rỗng không
    if (empty($current_password_input) || empty($new_password_input) || empty($confirm_password_input)) {
        $message[] = 'Vui lòng điền đầy đủ thông tin!';
    } else {
        $current_password = mysqli_real_escape_string($conn, md5($current_password_input));
        $new_password = mysqli_real_escape_string($conn, md5($new_password_input));
        $confirm_password = mysqli_real_escape_string($conn, md5($confirm_password_input));
        
        // Kiểm tra mật khẩu hiện tại
        if ($current_password != $fetch_user['password']) {
            $message[] = 'Mật khẩu hiện tại không đúng!';
        } elseif ($new_password != $confirm_password) {
            $message[] = 'Mật khẩu mới và xác nhận mật khẩu không khớp!';
        } elseif (strlen($new_password_input) < 6) {
            $message[] = 'Mật khẩu mới phải có ít nhất 6 ký tự!';
        } else {
            $update_password = mysqli_query($conn, "UPDATE `users` SET password = '$new_password' WHERE id = '$user_id'") or die('Cập nhật mật khẩu thất bại: ' . mysqli_error($conn));
            
            if ($update_password) {
                $message[] = 'Đổi mật khẩu thành công!';
                // Refresh thông tin người dùng
                $select_user = mysqli_query($conn, "SELECT * FROM `users` WHERE id = '$user_id'") or die('Truy vấn thất bại');
                $fetch_user = mysqli_fetch_assoc($select_user);
            } else {
                $message[] = 'Đổi mật khẩu thất bại!';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tài Khoản Của Tôi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .account-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
            margin-bottom: 20px;
        }
        
        .account-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .account-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .account-subtitle {
            font-size: 1.1rem;
            color: #666;
        }
        
        .account-tabs {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .tab-button {
            padding: 15px 30px;
            background: none;
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .tab-button.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-button:hover {
            color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn-update {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .user-info {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
        }
        
        .user-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .user-email {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 1rem;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 25px;
            background: #f8f9fa;
            color: #333;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-bottom: 30px;
        }
        
        .back-button:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .account-title {
                font-size: 2rem;
            }
            
            .account-tabs {
                flex-direction: column;
            }
            
            .tab-button {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php @include '../components/header.php'; ?>
    
    <div class="account-container">
        <a href="../index.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Quay lại trang chủ
        </a>
        
        <div class="account-header">
            <h1 class="account-title">Tài Khoản Của Tôi</h1>
            <p class="account-subtitle">Quản lý thông tin cá nhân và cài đặt tài khoản</p>
        </div>
        
        <?php
        if (isset($message)) {
            foreach ($message as $msg) {
                echo '
                <div class="message message-modern success">
                    <span>' . $msg . '</span>
                    <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
                </div>
                ';
            }
        }
        ?>
        
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-name"><?php echo htmlspecialchars($fetch_user['name'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="user-email"><?php echo htmlspecialchars($fetch_user['email'], ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        
        <?php
        // Thống kê người dùng
        $wishlist_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM `wishlist` WHERE user_id = '$user_id'"));
        $cart_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM `cart` WHERE user_id = '$user_id'"));
        $orders_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM `orders` WHERE user_id = '$user_id'"));
        ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?php echo $wishlist_count; ?></div>
                <div class="stat-label">Sản phẩm yêu thích</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-number"><?php echo $cart_count; ?></div>
                <div class="stat-label">Sản phẩm trong giỏ</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-number"><?php echo $orders_count; ?></div>
                <div class="stat-label">Đơn hàng đã đặt</div>
            </div>
        </div>
        
        <div class="account-tabs">
            <button class="tab-button active" onclick="showTab('profile')">
                <i class="fas fa-user-edit"></i> Thông tin cá nhân
            </button>
            <button class="tab-button" onclick="showTab('password')">
                <i class="fas fa-lock"></i> Đổi mật khẩu
            </button>
        </div>
        
        <!-- Tab Thông tin cá nhân -->
        <div id="profile" class="tab-content active">
            <div class="form-section">
                <h3 class="form-title">
                    <i class="fas fa-user-edit"></i>
                    Cập nhật thông tin cá nhân
                </h3>
                
                <form action="" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Họ và tên</label>
                            <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($fetch_user['name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($fetch_user['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-update">
                        <i class="fas fa-save"></i> Cập nhật thông tin
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Tab Đổi mật khẩu -->
        <div id="password" class="tab-content">
            <div class="form-section">
                <h3 class="form-title">
                    <i class="fas fa-lock"></i>
                    Đổi mật khẩu
                </h3>
                
                <form action="" method="POST">
                    <div class="form-group">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Mật khẩu mới</label>
                            <input type="password" name="new_password" class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" name="confirm_password" class="form-input" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-update">
                        <i class="fas fa-key"></i> Đổi mật khẩu
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <?php @include '../components/footer.php'; ?>
    <script src="../js/script.js"></script>
    
    <script>
        function showTab(tabName) {
            // Ẩn tất cả tab content
            var tabContents = document.getElementsByClassName('tab-content');
            for (var i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            // Bỏ active tất cả tab button
            var tabButtons = document.getElementsByClassName('tab-button');
            for (var i = 0; i < tabButtons.length; i++) {
                tabButtons[i].classList.remove('active');
            }
            
            // Hiển thị tab được chọn
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
