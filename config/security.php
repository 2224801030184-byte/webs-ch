<?php
// Hệ thống bảo mật chống hack toàn diện
class SecuritySystem {
    private $conn;
    private $max_login_attempts = 5;
    private $lockout_duration = 900; // 15 phút
    private $csrf_token_name = 'csrf_token';
    
    public function __construct($connection) {
        $this->conn = $connection;
        $this->initSecurity();
    }
    
    // Khởi tạo các cài đặt bảo mật
    private function initSecurity() {
        // Thiết lập session security
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        // Thiết lập headers bảo mật
        $this->setSecurityHeaders();
        
        // Tạo CSRF token nếu chưa có
        if (!isset($_SESSION[$this->csrf_token_name])) {
            $this->generateCSRFToken();
        }
        
        // Kiểm tra rate limiting
        $this->checkRateLimit();
    }
    
    // Thiết lập security headers
    private function setSecurityHeaders() {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        
        if (isset($_SERVER['HTTPS'])) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
    
    // Tạo CSRF token
    public function generateCSRFToken() {
        if (!isset($_SESSION[$this->csrf_token_name])) {
            $_SESSION[$this->csrf_token_name] = bin2hex(random_bytes(32));
        }
        return $_SESSION[$this->csrf_token_name];
    }
    
    // Kiểm tra CSRF token
    public function verifyCSRFToken($token) {
        return isset($_SESSION[$this->csrf_token_name]) && 
               hash_equals($_SESSION[$this->csrf_token_name], $token);
    }
    
    // Sanitize input chống XSS và SQL injection
    public function sanitizeInput($input, $type = 'string') {
        if (is_array($input)) {
            return array_map([$this, 'sanitizeInput'], $input);
        }
        
        $input = trim($input);
        
        switch ($type) {
            case 'email':
                $input = filter_var($input, FILTER_SANITIZE_EMAIL);
                return filter_var($input, FILTER_VALIDATE_EMAIL) ? $input : false;
                
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
                
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
                
            case 'string':
            default:
                $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
                return mysqli_real_escape_string($this->conn, $input);
        }
    }
    
    // Kiểm tra và chặn SQL injection
    public function checkSQLInjection($input) {
        $dangerous_patterns = [
            '/(\bunion\b.*\bselect\b)/i',
            '/(\bselect\b.*\bfrom\b)/i',
            '/(\binsert\b.*\binto\b)/i',
            '/(\bupdate\b.*\bset\b)/i',
            '/(\bdelete\b.*\bfrom\b)/i',
            '/(\bdrop\b.*\btable\b)/i',
            '/(\balter\b.*\btable\b)/i',
            '/(\bcreate\b.*\btable\b)/i',
            '/(\bexec\b|\bexecute\b)/i',
            '/(\bsp_\w+)/i',
            '/(\bxp_\w+)/i',
            '/(\'|\"|;|--|\/\*|\*\/)/i'
        ];
        
        foreach ($dangerous_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->logSecurityEvent('SQL_INJECTION_ATTEMPT', $input);
                return false;
            }
        }
        return true;
    }
    
    // Kiểm tra và chặn XSS
    public function checkXSS($input) {
        $xss_patterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe/i',
            '/<object/i',
            '/<embed/i',
            '/<link/i',
            '/<meta/i'
        ];
        
        foreach ($xss_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->logSecurityEvent('XSS_ATTEMPT', $input);
                return false;
            }
        }
        return true;
    }
    
    // Rate limiting chống brute force
    public function checkRateLimit($action = 'login', $identifier = null) {
        if (!$identifier) {
            $identifier = $this->getClientIdentifier();
        }
        
        $key = $action . '_' . $identifier;
        
        // Kiểm tra xem bảng security_logs có tồn tại không
        $table_check = mysqli_query($this->conn, "SHOW TABLES LIKE 'security_logs'");
        if (mysqli_num_rows($table_check) == 0) {
            // Nếu bảng chưa tồn tại, cho phép truy cập (không rate limit)
            return true;
        }
        
        // Kiểm tra trong database
        $check = mysqli_query($this->conn, 
            "SELECT attempts, last_attempt FROM security_logs 
             WHERE action = '$action' AND identifier = '$identifier' 
             AND last_attempt > DATE_SUB(NOW(), INTERVAL {$this->lockout_duration} SECOND)");
        
        if (mysqli_num_rows($check) > 0) {
            $row = mysqli_fetch_assoc($check);
            if ($row['attempts'] >= $this->max_login_attempts) {
                $this->logSecurityEvent('RATE_LIMIT_EXCEEDED', $identifier);
                return false;
            }
        }
        
        return true;
    }
    
    // Ghi log attempt
    public function logAttempt($action, $identifier = null, $success = false) {
        if (!$identifier) {
            $identifier = $this->getClientIdentifier();
        }
        
        // Kiểm tra xem bảng security_logs có tồn tại không
        $table_check = mysqli_query($this->conn, "SHOW TABLES LIKE 'security_logs'");
        if (mysqli_num_rows($table_check) == 0) {
            return; // Nếu bảng chưa tồn tại, không ghi log
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        if ($success) {
            // Xóa failed attempts khi thành công
            mysqli_query($this->conn, 
                "DELETE FROM security_logs WHERE action = '$action' AND identifier = '$identifier'");
        } else {
            // Ghi failed attempt
            mysqli_query($this->conn, 
                "INSERT INTO security_logs (action, identifier, ip_address, user_agent, attempts, last_attempt) 
                 VALUES ('$action', '$identifier', '$ip', '$user_agent', 1, '$timestamp')
                 ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = '$timestamp'");
        }
    }
    
    // Lấy client identifier
    private function getClientIdentifier() {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    // Log security events
    public function logSecurityEvent($event_type, $details) {
        // Kiểm tra xem bảng security_events có tồn tại không
        $table_check = mysqli_query($this->conn, "SHOW TABLES LIKE 'security_events'");
        if (mysqli_num_rows($table_check) == 0) {
            return; // Nếu bảng chưa tồn tại, không ghi log
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $url = $_SERVER['REQUEST_URI'] ?? 'unknown';
        
        $details = mysqli_real_escape_string($this->conn, $details);
        $user_agent = mysqli_real_escape_string($this->conn, $user_agent);
        $url = mysqli_real_escape_string($this->conn, $url);
        
        mysqli_query($this->conn, 
            "INSERT INTO security_events (event_type, details, ip_address, user_agent, url, timestamp) 
             VALUES ('$event_type', '$details', '$ip', '$user_agent', '$url', '$timestamp')");
    }
    
    // Kiểm tra file upload an toàn
    public function validateFileUpload($file, $allowed_types = ['jpg', 'jpeg', 'png', 'gif'], $max_size = 5242880) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'File không hợp lệ'];
        }
        
        // Kiểm tra kích thước
        if ($file['size'] > $max_size) {
            return ['success' => false, 'error' => 'File quá lớn (tối đa ' . ($max_size/1024/1024) . 'MB)'];
        }
        
        // Kiểm tra loại file
        $file_info = pathinfo($file['name']);
        $extension = strtolower($file_info['extension']);
        
        if (!in_array($extension, $allowed_types)) {
            return ['success' => false, 'error' => 'Loại file không được phép'];
        }
        
        // Kiểm tra MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif'
        ];
        
        if (!isset($allowed_mimes[$extension]) || $mime_type !== $allowed_mimes[$extension]) {
            return ['success' => false, 'error' => 'File không hợp lệ'];
        }
        
        return ['success' => true];
    }
    
    // Tạo password hash an toàn
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iterations
            'threads' => 3,         // 3 threads
        ]);
    }
    
    // Verify password
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    // Kiểm tra session hijacking
    public function checkSessionHijacking() {
        if (!isset($_SESSION['user_agent']) || !isset($_SESSION['ip_address'])) {
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
            return true;
        }
        
        if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT'] ||
            $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            session_destroy();
            $this->logSecurityEvent('SESSION_HIJACKING_ATTEMPT', 'User agent or IP mismatch');
            return false;
        }
        
        return true;
    }
    
    // Cleanup old security logs
    public function cleanupSecurityLogs() {
        // Xóa logs cũ hơn 30 ngày
        mysqli_query($this->conn, 
            "DELETE FROM security_logs WHERE last_attempt < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        mysqli_query($this->conn, 
            "DELETE FROM security_events WHERE timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    }
    
    // Kiểm tra IP blacklist
    public function isIPBlacklisted($ip = null) {
        if (!$ip) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        // Kiểm tra xem bảng ip_blacklist có tồn tại không
        $table_check = mysqli_query($this->conn, "SHOW TABLES LIKE 'ip_blacklist'");
        if (mysqli_num_rows($table_check) == 0) {
            return false; // Nếu bảng chưa tồn tại, không có IP nào bị blacklist
        }
        
        $check = mysqli_query($this->conn, 
            "SELECT * FROM ip_blacklist WHERE ip_address = '$ip' AND active = 1");
        
        return mysqli_num_rows($check) > 0;
    }
    
    // Thêm IP vào blacklist
    public function addToBlacklist($ip, $reason = '') {
        $reason = mysqli_real_escape_string($this->conn, $reason);
        mysqli_query($this->conn, 
            "INSERT INTO ip_blacklist (ip_address, reason, created_at) 
             VALUES ('$ip', '$reason', NOW()) 
             ON DUPLICATE KEY UPDATE active = 1, reason = '$reason'");
    }
    
    // Tạo honeypot field cho form
    public function generateHoneypotField() {
        $field_name = 'website_' . bin2hex(random_bytes(4));
        $_SESSION['honeypot_field'] = $field_name;
        return $field_name;
    }
    
    // Kiểm tra honeypot
    public function checkHoneypot() {
        if (!isset($_SESSION['honeypot_field'])) {
            return true;
        }
        
        $field_name = $_SESSION['honeypot_field'];
        if (isset($_POST[$field_name]) && !empty($_POST[$field_name])) {
            $this->logSecurityEvent('HONEYPOT_TRIGGERED', 'Bot detected');
            return false;
        }
        
        return true;
    }
}

// Khởi tạo security system
if (!isset($security)) {
    $security = new SecuritySystem($conn);
}
?>
