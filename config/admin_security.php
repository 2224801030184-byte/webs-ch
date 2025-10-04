<?php
// Bảo mật cho trang admin
@include '../config/config.php';
@include '../config/security.php';

session_start();

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['admin_id'])) {
    header('location:../pages/login.php');
    exit();
}

// Kiểm tra session hijacking
if (!$security->checkSessionHijacking()) {
    session_destroy();
    header('location:../pages/login.php');
    exit();
}

// Kiểm tra IP blacklist
if ($security->isIPBlacklisted()) {
    $security->logSecurityEvent('BLACKLISTED_IP_ADMIN_ACCESS', $_SERVER['REMOTE_ADDR']);
    header('HTTP/1.1 403 Forbidden');
    die('Access denied');
}

// Log admin activity
$admin_id = $_SESSION['admin_id'];
$action = $_SERVER['REQUEST_URI'];
$ip = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];

mysqli_query($conn, 
    "INSERT INTO admin_activity_log (admin_id, action, ip_address, user_agent, timestamp) 
     VALUES ('$admin_id', '$action', '$ip', '$user_agent', NOW())");

// Function để kiểm tra quyền admin
function checkAdminPermission($required_permission = 'basic') {
    global $conn, $admin_id, $security;
    
    $permissions = [
        'basic' => ['view_dashboard', 'view_products', 'view_orders'],
        'moderate' => ['edit_products', 'edit_orders', 'view_users'],
        'full' => ['delete_products', 'delete_orders', 'manage_users', 'system_settings']
    ];
    
    // Lấy quyền của admin từ database
    $result = mysqli_query($conn, "SELECT permissions FROM users WHERE id = '$admin_id' AND user_type = 'admin'");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $user_permissions = json_decode($row['permissions'] ?? '[]', true);
        
        if (in_array($required_permission, $user_permissions) || in_array('full', $user_permissions)) {
            return true;
        }
    }
    
    $security->logSecurityEvent('ADMIN_PERMISSION_DENIED', "Required: $required_permission, Admin ID: $admin_id");
    return false;
}

// Function để validate admin input
function validateAdminInput($data, $type = 'string') {
    global $security;
    
    if (is_array($data)) {
        return array_map(function($item) use ($type) {
            return validateAdminInput($item, $type);
        }, $data);
    }
    
    // Kiểm tra XSS và SQL injection
    if (!$security->checkXSS($data) || !$security->checkSQLInjection($data)) {
        return false;
    }
    
    return $security->sanitizeInput($data, $type);
}

// Function để log admin actions
function logAdminAction($action, $details = '') {
    global $conn, $admin_id, $security;
    
    $details = mysqli_real_escape_string($conn, $details);
    $action = mysqli_real_escape_string($conn, $action);
    
    mysqli_query($conn, 
        "INSERT INTO admin_actions_log (admin_id, action, details, ip_address, timestamp) 
         VALUES ('$admin_id', '$action', '$details', '{$_SERVER['REMOTE_ADDR']}', NOW())");
    
    $security->logSecurityEvent('ADMIN_ACTION', "$action: $details");
}

// Function để secure file upload cho admin
function secureAdminFileUpload($file, $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']) {
    global $security;
    
    $result = $security->validateFileUpload($file, $allowed_types, 10485760); // 10MB max
    
    if ($result['success']) {
        // Tạo tên file an toàn
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $safe_name = 'admin_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        
        // Di chuyển file đến thư mục an toàn
        $upload_dir = '../uploaded_img/admin/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $upload_path = $upload_dir . $safe_name;
        
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            // Log file upload
            mysqli_query($conn, 
                "INSERT INTO file_upload_logs (user_id, original_name, stored_name, file_size, file_type, upload_path, timestamp) 
                 VALUES ('$admin_id', '{$file['name']}', '$safe_name', '{$file['size']}', '{$file['type']}', '$upload_path', NOW())");
            
            return ['success' => true, 'filename' => $safe_name, 'path' => $upload_path];
        } else {
            return ['success' => false, 'error' => 'Không thể upload file'];
        }
    }
    
    return $result;
}

// Function để generate secure admin token
function generateAdminToken($action = 'general') {
    $token = bin2hex(random_bytes(32));
    $_SESSION['admin_token_' . $action] = $token;
    $_SESSION['admin_token_time_' . $action] = time();
    return $token;
}

// Function để verify admin token
function verifyAdminToken($token, $action = 'general', $max_age = 3600) {
    if (!isset($_SESSION['admin_token_' . $action]) || 
        !isset($_SESSION['admin_token_time_' . $action])) {
        return false;
    }
    
    if (time() - $_SESSION['admin_token_time_' . $action] > $max_age) {
        unset($_SESSION['admin_token_' . $action]);
        unset($_SESSION['admin_token_time_' . $action]);
        return false;
    }
    
    return hash_equals($_SESSION['admin_token_' . $action], $token);
}

// Function để check admin session timeout
function checkAdminSessionTimeout($timeout_minutes = 30) {
    if (!isset($_SESSION['admin_last_activity'])) {
        $_SESSION['admin_last_activity'] = time();
    }
    
    if (time() - $_SESSION['admin_last_activity'] > ($timeout_minutes * 60)) {
        session_destroy();
        header('location:../pages/login.php');
        exit();
    }
    
    $_SESSION['admin_last_activity'] = time();
}

// Function để secure admin redirect
function secureAdminRedirect($url) {
    // Chỉ cho phép redirect đến các URL admin hợp lệ
    $allowed_paths = [
        'admin_page.php',
        'admin_products.php',
        'admin_orders.php',
        'admin_users.php',
        'admin_contacts.php',
        'admin_update_product.php'
    ];
    
    $path = parse_url($url, PHP_URL_PATH);
    $filename = basename($path);
    
    if (in_array($filename, $allowed_paths)) {
        header('location:' . $url);
        exit();
    } else {
        header('location:admin_page.php');
        exit();
    }
}

// Function để check admin IP whitelist (optional)
function checkAdminIPWhitelist() {
    $whitelist = [
        '127.0.0.1',
        '::1',
        // Thêm các IP được phép truy cập admin
    ];
    
    $current_ip = $_SERVER['REMOTE_ADDR'];
    
    if (!empty($whitelist) && !in_array($current_ip, $whitelist)) {
        $security->logSecurityEvent('ADMIN_IP_NOT_WHITELISTED', $current_ip);
        header('HTTP/1.1 403 Forbidden');
        die('Access denied from this IP');
    }
}

// Auto-check session timeout
checkAdminSessionTimeout();

// Uncomment dòng dưới nếu muốn bật IP whitelist cho admin
// checkAdminIPWhitelist();
?>
