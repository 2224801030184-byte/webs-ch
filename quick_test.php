<?php
// Quick test để kiểm tra hệ thống bảo mật
@include 'config/config.php';
@include 'config/security.php';

echo "<h1>🔍 Quick Security Test</h1>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; }
.test-item { padding: 10px; margin: 5px 0; border-radius: 5px; }
.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
.warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
</style>";

// Test 1: Database connection
echo "<div class='test-item " . ($conn ? 'success' : 'error') . "'>";
echo $conn ? "✅ Database connected" : "❌ Database connection failed";
echo "</div>";

// Test 2: Security system
echo "<div class='test-item " . (isset($security) ? 'success' : 'error') . "'>";
echo isset($security) ? "✅ Security system loaded" : "❌ Security system failed";
echo "</div>";

// Test 3: Security tables
if ($conn) {
    $tables = ['security_events', 'security_logs', 'ip_blacklist', 'login_logs'];
    foreach ($tables as $table) {
        $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
        $exists = mysqli_num_rows($result) > 0;
        echo "<div class='test-item " . ($exists ? 'success' : 'warning') . "'>";
        echo $exists ? "✅ Table $table exists" : "⚠️ Table $table missing";
        echo "</div>";
    }
}

// Test 4: CSRF token
if (isset($security)) {
    $token = $security->generateCSRFToken();
    echo "<div class='test-item " . ($token ? 'success' : 'error') . "'>";
    echo $token ? "✅ CSRF token generated: " . substr($token, 0, 10) . "..." : "❌ CSRF token failed";
    echo "</div>";
}

// Test 5: Input sanitization
if (isset($security)) {
    $test_input = "<script>alert('xss')</script>";
    $sanitized = $security->sanitizeInput($test_input);
    $xss_protected = strpos($sanitized, '<script>') === false;
    echo "<div class='test-item " . ($xss_protected ? 'success' : 'error') . "'>";
    echo $xss_protected ? "✅ XSS protection working" : "❌ XSS protection failed";
    echo "</div>";
}

echo "<h2>🎯 Status Summary</h2>";
$all_working = $conn && isset($security);
echo "<div class='test-item " . ($all_working ? 'success' : 'error') . "'>";
echo $all_working ? "🛡️ Security system is ready!" : "⚠️ Security system needs setup";
echo "</div>";

echo "<h2>🔗 Quick Links</h2>";
echo "<p><a href='pages/login.php'>🔐 Test Login</a> | ";
echo "<a href='config/create_security_tables.php'>🔧 Setup Tables</a> | ";
echo "<a href='security_test.php'>🧪 Full Test</a></p>";

mysqli_close($conn);
?>
