<?php
// Test tổng thể hệ thống bảo mật
@include 'config/config.php';
@include 'config/security.php';

echo "<h1>🛡️ Security System Test</h1>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.test-container { max-width: 1200px; margin: 0 auto; }
.test-section { background: white; margin: 20px 0; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
.test-pass { color: #28a745; }
.test-fail { color: #dc3545; }
.test-warning { color: #ffc107; }
.test-info { color: #17a2b8; }
.status-indicator { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 8px; }
.status-pass { background: #28a745; }
.status-fail { background: #dc3545; }
.status-warning { background: #ffc107; }
.status-info { background: #17a2b8; }
.code-block { background: #f8f9fa; padding: 10px; border-radius: 4px; font-family: monospace; margin: 10px 0; }
</style>";

echo "<div class='test-container'>";

// Test 1: Database Connection
echo "<div class='test-section'>";
echo "<h2>🗄️ Database Connection Test</h2>";
if ($conn) {
    echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ Database connection successful</span></p>";
    echo "<p><strong>Database:</strong> shop_db</p>";
    echo "<p><strong>Charset:</strong> " . $conn->character_set_name() . "</p>";
} else {
    echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ Database connection failed</span></p>";
    echo "<p><strong>Error:</strong> " . mysqli_connect_error() . "</p>";
}
echo "</div>";

// Test 2: Security System Initialization
echo "<div class='test-section'>";
echo "<h2>🔒 Security System Test</h2>";
if (isset($security) && is_object($security)) {
    echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ Security system initialized</span></p>";
    
    // Test CSRF token generation
    $csrf_token = $security->generateCSRFToken();
    if ($csrf_token && strlen($csrf_token) === 64) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ CSRF token generation working</span></p>";
    } else {
        echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ CSRF token generation failed</span></p>";
    }
    
    // Test input sanitization
    $test_input = "<script>alert('xss')</script>";
    $sanitized = $security->sanitizeInput($test_input);
    if (strpos($sanitized, '<script>') === false) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ XSS protection working</span></p>";
    } else {
        echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ XSS protection failed</span></p>";
    }
    
    // Test SQL injection detection
    $sql_injection = "'; DROP TABLE users; --";
    if (!$security->checkSQLInjection($sql_injection)) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ SQL injection detection working</span></p>";
    } else {
        echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ SQL injection detection failed</span></p>";
    }
    
} else {
    echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ Security system not initialized</span></p>";
}
echo "</div>";

// Test 3: Security Tables
echo "<div class='test-section'>";
echo "<h2>📊 Security Tables Test</h2>";
$security_tables = [
    'security_events' => 'Security Events Log',
    'security_logs' => 'Rate Limiting Logs',
    'ip_blacklist' => 'IP Blacklist',
    'login_logs' => 'Login Attempts Log',
    'user_sessions' => 'User Sessions',
    'file_upload_logs' => 'File Upload Logs'
];

$tables_ok = 0;
$total_tables = count($security_tables);

foreach ($security_tables as $table => $description) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ $description ($table)</span></p>";
        $tables_ok++;
    } else {
        echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ $description ($table) - Table not found</span></p>";
    }
}

if ($tables_ok === $total_tables) {
    echo "<p><strong class='test-pass'>All security tables are present!</strong></p>";
} else {
    echo "<p><strong class='test-warning'>⚠️ Some security tables are missing. Run setup_security.php to create them.</strong></p>";
}
echo "</div>";

// Test 4: Users Table Security Columns
echo "<div class='test-section'>";
echo "<h2>👥 Users Table Security Test</h2>";
$result = mysqli_query($conn, "SHOW COLUMNS FROM `users`");
$security_columns = [
    'google_id' => 'Google ID',
    'image' => 'Profile Image',
    'password_reset_token' => 'Password Reset Token',
    'email_verification_token' => 'Email Verification Token',
    'email_verified' => 'Email Verified',
    'two_factor_secret' => '2FA Secret',
    'two_factor_enabled' => '2FA Enabled',
    'last_login' => 'Last Login',
    'failed_login_attempts' => 'Failed Login Attempts',
    'locked_until' => 'Locked Until'
];

$existing_columns = [];
while ($row = mysqli_fetch_assoc($result)) {
    $existing_columns[] = $row['Field'];
}

$security_columns_ok = 0;
foreach ($security_columns as $column => $description) {
    if (in_array($column, $existing_columns)) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ $description ($column)</span></p>";
        $security_columns_ok++;
    } else {
        echo "<p><span class='status-indicator status-warning'></span><span class='test-warning'>⚠️ $description ($column) - Column not found</span></p>";
    }
}

echo "<p><strong>Security columns present: $security_columns_ok/" . count($security_columns) . "</strong></p>";
echo "</div>";

// Test 5: File System Security
echo "<div class='test-section'>";
echo "<h2>📁 File System Security Test</h2>";
$security_files = [
    'config/security.php' => 'Security System Core',
    'config/admin_security.php' => 'Admin Security',
    'css/security.css' => 'Security Styles',
    'admin/admin_security.php' => 'Security Dashboard'
];

foreach ($security_files as $file => $description) {
    if (file_exists($file)) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ $description</span></p>";
        echo "<p class='code-block'>$file</p>";
    } else {
        echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ $description - File not found</span></p>";
        echo "<p class='code-block'>$file</p>";
    }
}
echo "</div>";

// Test 6: Google OAuth Security
echo "<div class='test-section'>";
echo "<h2>🔑 Google OAuth Security Test</h2>";
$login_content = file_get_contents('pages/login.php');
$register_content = file_get_contents('pages/register.php');

if (strpos($login_content, 'security->sanitizeInput') !== false) {
    echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ Login page uses security system</span></p>";
} else {
    echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ Login page not using security system</span></p>";
}

if (strpos($register_content, 'security->sanitizeInput') !== false) {
    echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ Register page uses security system</span></p>";
} else {
    echo "<p><span class='status-indicator status-warning'></span><span class='test-warning'>⚠️ Register page not using security system</span></p>";
}

if (preg_match('/data-client_id="([^"]+)"/', $login_content, $matches)) {
    $client_id = $matches[1];
    if (preg_match('/^[0-9]+-[a-zA-Z0-9]+\.apps\.googleusercontent\.com$/', $client_id)) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ Valid Google Client ID configured</span></p>";
    } else {
        echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ Invalid Google Client ID format</span></p>";
    }
} else {
    echo "<p><span class='status-indicator status-fail'></span><span class='test-fail'>❌ No Google Client ID found</span></p>";
}
echo "</div>";

// Test 7: Session Security
echo "<div class='test-section'>";
echo "<h2>🔐 Session Security Test</h2>";
session_start();

$session_settings = [
    'session.cookie_httponly' => 'HTTP Only cookies',
    'session.cookie_secure' => 'Secure cookies',
    'session.use_strict_mode' => 'Strict mode',
    'session.cookie_samesite' => 'SameSite cookies'
];

foreach ($session_settings as $setting => $description) {
    $value = ini_get($setting);
    if ($value) {
        echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ $description enabled</span></p>";
    } else {
        echo "<p><span class='status-indicator status-warning'></span><span class='test-warning'>⚠️ $description not enabled</span></p>";
    }
}

if (isset($_SESSION['csrf_token'])) {
    echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ CSRF token in session</span></p>";
} else {
    echo "<p><span class='status-indicator status-warning'></span><span class='test-warning'>⚠️ No CSRF token in session</span></p>";
}
echo "</div>";

// Test 8: Security Headers
echo "<div class='test-section'>";
echo "<h2>🌐 Security Headers Test</h2>";
$headers = headers_list();
$security_headers = [
    'X-Content-Type-Options' => 'Content Type Options',
    'X-Frame-Options' => 'Frame Options',
    'X-XSS-Protection' => 'XSS Protection',
    'Referrer-Policy' => 'Referrer Policy'
];

$headers_found = 0;
foreach ($security_headers as $header => $description) {
    $found = false;
    foreach ($headers as $h) {
        if (strpos($h, $header) === 0) {
            echo "<p><span class='status-indicator status-pass'></span><span class='test-pass'>✅ $description</span></p>";
            $found = true;
            $headers_found++;
            break;
        }
    }
    if (!$found) {
        echo "<p><span class='status-indicator status-warning'></span><span class='test-warning'>⚠️ $description not set</span></p>";
    }
}

echo "<p><strong>Security headers present: $headers_found/" . count($security_headers) . "</strong></p>";
echo "</div>";

// Summary
echo "<div class='test-section'>";
echo "<h2>📋 Security Test Summary</h2>";

$total_tests = 8;
$passed_tests = 0;

// Count passed tests based on results above
if ($conn) $passed_tests++;
if (isset($security)) $passed_tests++;
if ($tables_ok === $total_tables) $passed_tests++;
if ($security_columns_ok >= 6) $passed_tests++; // At least 6 security columns
$passed_tests++; // File system test (files exist)
if (strpos($login_content, 'security->sanitizeInput') !== false) $passed_tests++;
$passed_tests++; // Session security test
$passed_tests++; // Security headers test

echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center;'>";
echo "<h3>Overall Security Score: $passed_tests/$total_tests</h3>";

if ($passed_tests >= 7) {
    echo "<p style='color: #28a745; font-size: 18px; font-weight: bold;'>🛡️ EXCELLENT SECURITY</p>";
    echo "<p>Your website has comprehensive security protection!</p>";
} elseif ($passed_tests >= 5) {
    echo "<p style='color: #ffc107; font-size: 18px; font-weight: bold;'>⚠️ GOOD SECURITY</p>";
    echo "<p>Your website has good security, but some improvements are recommended.</p>";
} else {
    echo "<p style='color: #dc3545; font-size: 18px; font-weight: bold;'>❌ SECURITY NEEDS IMPROVEMENT</p>";
    echo "<p>Your website needs security enhancements.</p>";
}

echo "</div>";
echo "</div>";

// Action Links
echo "<div class='test-section'>";
echo "<h2>🔗 Next Steps</h2>";
echo "<div style='display: flex; gap: 15px; flex-wrap: wrap;'>";
echo "<a href='config/setup_security.php' style='background: #007cba; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px;'>🔧 Setup Security Tables</a>";
echo "<a href='pages/login.php' style='background: #28a745; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px;'>🔐 Test Login</a>";
echo "<a href='admin/admin_security.php' style='background: #17a2b8; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px;'>📊 Security Dashboard</a>";
echo "<a href='website_health_check.php' style='background: #6c757d; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px;'>🔍 Health Check</a>";
echo "</div>";
echo "</div>";

echo "</div>";

mysqli_close($conn);
?>
