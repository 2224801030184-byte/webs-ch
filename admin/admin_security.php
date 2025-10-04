<?php
@include '../config/admin_security.php';
@include '../config/security.php';

// Kiểm tra quyền admin
if (!checkAdminPermission('full')) {
    die('Không có quyền truy cập trang này');
}

// Xử lý các action
if (isset($_POST['action'])) {
    $action = validateAdminInput($_POST['action']);
    
    switch ($action) {
        case 'add_to_blacklist':
            $ip = validateAdminInput($_POST['ip']);
            $reason = validateAdminInput($_POST['reason']);
            $security->addToBlacklist($ip, $reason);
            logAdminAction('ADD_TO_BLACKLIST', "IP: $ip, Reason: $reason");
            $message = "Đã thêm IP $ip vào blacklist";
            break;
            
        case 'remove_from_blacklist':
            $ip = validateAdminInput($_POST['ip']);
            mysqli_query($conn, "UPDATE ip_blacklist SET active = 0 WHERE ip_address = '$ip'");
            logAdminAction('REMOVE_FROM_BLACKLIST', "IP: $ip");
            $message = "Đã xóa IP $ip khỏi blacklist";
            break;
            
        case 'cleanup_logs':
            $security->cleanupSecurityLogs();
            logAdminAction('CLEANUP_SECURITY_LOGS', 'Manual cleanup');
            $message = "Đã dọn dẹp security logs";
            break;
    }
}

// Lấy thống kê bảo mật
$security_stats = [];

// Đếm các sự kiện bảo mật trong 24h
$result = mysqli_query($conn, "SELECT event_type, COUNT(*) as count FROM security_events WHERE timestamp > DATE_SUB(NOW(), INTERVAL 24 HOUR) GROUP BY event_type");
while ($row = mysqli_fetch_assoc($result)) {
    $security_stats[$row['event_type']] = $row['count'];
}

// Đếm failed login attempts
$failed_logins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM login_logs WHERE success = 0 AND timestamp > DATE_SUB(NOW(), INTERVAL 24 HOUR)"))['count'];

// Đếm IP bị blacklist
$blacklisted_ips = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ip_blacklist WHERE active = 1"))['count'];

// Lấy danh sách IP blacklist
$blacklist_result = mysqli_query($conn, "SELECT * FROM ip_blacklist ORDER BY created_at DESC LIMIT 20");

// Lấy recent security events
$events_result = mysqli_query($conn, "SELECT * FROM security_events ORDER BY timestamp DESC LIMIT 20");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý bảo mật - Admin</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="../css/security.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php @include 'admin_header.php'; ?>

    <div class="admin-container">
        <h1><i class="fas fa-shield-alt"></i> Quản lý bảo mật</h1>
        
        <?php if (isset($message)): ?>
            <div class="security-alert success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Security Metrics -->
        <div class="security-dashboard">
            <div class="security-card">
                <h4><i class="fas fa-chart-line"></i> Thống kê 24h</h4>
                <div class="security-metrics">
                    <div class="security-metric">
                        <div class="metric-value"><?php echo $failed_logins; ?></div>
                        <div class="metric-label">Đăng nhập thất bại</div>
                    </div>
                    <div class="security-metric">
                        <div class="metric-value"><?php echo $blacklisted_ips; ?></div>
                        <div class="metric-label">IP bị chặn</div>
                    </div>
                    <div class="security-metric">
                        <div class="metric-value"><?php echo array_sum($security_stats); ?></div>
                        <div class="metric-label">Sự kiện bảo mật</div>
                    </div>
                </div>
            </div>

            <div class="security-card">
                <h4><i class="fas fa-exclamation-triangle"></i> Cảnh báo bảo mật</h4>
                <?php if (array_sum($security_stats) > 50): ?>
                    <div class="security-alert danger">
                        <i class="fas fa-exclamation-circle"></i> Có nhiều sự kiện bảo mật trong 24h qua!
                    </div>
                <?php elseif (array_sum($security_stats) > 10): ?>
                    <div class="security-alert warning">
                        <i class="fas fa-exclamation-triangle"></i> Có một số sự kiện bảo mật cần chú ý.
                    </div>
                <?php else: ?>
                    <div class="security-alert success">
                        <i class="fas fa-check-circle"></i> Hệ thống bảo mật hoạt động bình thường.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- IP Blacklist Management -->
        <div class="admin-security-panel">
            <h3><i class="fas fa-ban"></i> Quản lý IP Blacklist</h3>
            
            <form method="post" style="margin-bottom: 20px;">
                <input type="hidden" name="action" value="add_to_blacklist">
                <div style="display: flex; gap: 10px; align-items: end;">
                    <div>
                        <label>IP Address:</label>
                        <input type="text" name="ip" placeholder="192.168.1.1" required>
                    </div>
                    <div>
                        <label>Lý do:</label>
                        <input type="text" name="reason" placeholder="Spam/Brute force" required>
                    </div>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-plus"></i> Thêm vào Blacklist
                    </button>
                </div>
            </form>

            <div class="ip-blacklist">
                <h4>Danh sách IP bị chặn</h4>
                <?php while ($ip = mysqli_fetch_assoc($blacklist_result)): ?>
                    <div class="ip-item">
                        <div>
                            <div class="ip-address"><?php echo $ip['ip_address']; ?></div>
                            <div style="font-size: 12px; color: #666;"><?php echo $ip['reason']; ?></div>
                            <div style="font-size: 12px; color: #666;"><?php echo $ip['created_at']; ?></div>
                        </div>
                        <div>
                            <span class="ip-status <?php echo $ip['active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $ip['active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                            <?php if ($ip['active']): ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="remove_from_blacklist">
                                    <input type="hidden" name="ip" value="<?php echo $ip['ip_address']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="fas fa-unlock"></i> Bỏ chặn
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Security Events Log -->
        <div class="admin-security-panel">
            <h3><i class="fas fa-list-alt"></i> Log sự kiện bảo mật gần đây</h3>
            
            <table class="security-logs-table">
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Loại sự kiện</th>
                        <th>Chi tiết</th>
                        <th>IP Address</th>
                        <th>URL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                        <tr>
                            <td><?php echo $event['timestamp']; ?></td>
                            <td>
                                <span class="event-type <?php echo $event['event_type']; ?>">
                                    <?php echo $event['event_type']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($event['details']); ?></td>
                            <td><?php echo $event['ip_address']; ?></td>
                            <td><?php echo htmlspecialchars($event['url']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Security Actions -->
        <div class="admin-security-panel">
            <h3><i class="fas fa-tools"></i> Thao tác bảo mật</h3>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <form method="post">
                    <input type="hidden" name="action" value="cleanup_logs">
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Bạn có chắc muốn dọn dẹp logs cũ?')">
                        <i class="fas fa-broom"></i> Dọn dẹp logs cũ
                    </button>
                </form>
                
                <a href="?refresh=1" class="btn btn-info">
                    <i class="fas fa-sync"></i> Làm mới
                </a>
                
                <a href="../website_health_check.php" class="btn btn-success" target="_blank">
                    <i class="fas fa-heartbeat"></i> Health Check
                </a>
            </div>
        </div>
    </div>

    <script>
        // Auto refresh trang mỗi 30 giây
        setTimeout(function() {
            location.reload();
        }, 30000);
        
        // Confirm dialog cho các action nguy hiểm
        document.querySelectorAll('button[type="submit"]').forEach(function(button) {
            if (button.textContent.includes('Blacklist') || button.textContent.includes('Dọn dẹp')) {
                button.addEventListener('click', function(e) {
                    if (!confirm('Bạn có chắc muốn thực hiện thao tác này?')) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>
