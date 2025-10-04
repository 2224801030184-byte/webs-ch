<?php
@include '../config/config.php';
@include '../config/security.php';

session_start();

if (isset($_POST['submit'])) {
   // Kiểm tra CSRF token
   if (!$security->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
      $message[] = 'Token không hợp lệ!';
      $security->logSecurityEvent('CSRF_TOKEN_INVALID', 'Login form');
   } else {
      // Kiểm tra honeypot
      if (!$security->checkHoneypot()) {
         $message[] = 'Phát hiện bot!';
      } else {
         // Kiểm tra rate limiting
         if (!$security->checkRateLimit('login')) {
            $message[] = 'Quá nhiều lần đăng nhập thất bại. Vui lòng thử lại sau 15 phút.';
         } else {
            // Lọc và làm sạch dữ liệu đầu vào
            $email = $security->sanitizeInput($_POST['email'], 'email');
            $password = $_POST['pass'];
            
            // Kiểm tra SQL injection và XSS
            if (!$security->checkSQLInjection($email) || !$security->checkXSS($email)) {
               $message[] = 'Dữ liệu không hợp lệ!';
               $security->logAttempt('login', $email, false);
            } else {
               // Kiểm tra thông tin người dùng với prepared statement
               $stmt = mysqli_prepare($conn, "SELECT * FROM `users` WHERE email = ?");
               mysqli_stmt_bind_param($stmt, "s", $email);
               mysqli_stmt_execute($stmt);
               $result = mysqli_stmt_get_result($stmt);
               
               if (mysqli_num_rows($result) > 0) {
                  $row = mysqli_fetch_assoc($result);
                  
                  // Kiểm tra tài khoản có bị khóa không
                  if (!empty($row['locked_until']) && strtotime($row['locked_until']) > time()) {
                     $message[] = 'Tài khoản đã bị khóa. Vui lòng thử lại sau.';
                     $security->logAttempt('login', $email, false);
                  } else {
                     // Verify password
                     if (password_verify($password, $row['password']) || md5($password) === $row['password']) {
                        // Đăng nhập thành công
                        $security->logAttempt('login', $email, true);
                        
                        // Reset failed login attempts
                        mysqli_query($conn, "UPDATE `users` SET failed_login_attempts = 0, locked_until = NULL, last_login = NOW(), login_count = login_count + 1 WHERE email = '$email'");
                        
                        // Kiểm tra session hijacking
                        if (!$security->checkSessionHijacking()) {
                           $message[] = 'Phiên đăng nhập không an toàn!';
                        } else {
                           if ($row['user_type'] == 'admin') {
                              $_SESSION['admin_name'] = $row['name'];
                              $_SESSION['admin_email'] = $row['email'];
                              $_SESSION['admin_id'] = $row['id'];
                              header('location:../admin/admin_page.php');
                              exit();
                           } elseif ($row['user_type'] == 'user') {
                              $_SESSION['user_name'] = $row['name'];
                              $_SESSION['user_email'] = $row['email'];
                              $_SESSION['user_id'] = $row['id'];
                              header('location:../index.php');
                              exit();
                           } else {
                              $message[] = 'Không tìm thấy người dùng!';
                           }
                        }
                     } else {
                        // Đăng nhập thất bại
                        $failed_attempts = $row['failed_login_attempts'] + 1;
                        $lock_until = null;
                        
                        if ($failed_attempts >= 5) {
                           $lock_until = date('Y-m-d H:i:s', time() + 900); // Khóa 15 phút
                           $message[] = 'Quá nhiều lần đăng nhập thất bại. Tài khoản đã bị khóa 15 phút.';
                        } else {
                           $message[] = 'Email hoặc mật khẩu không đúng!';
                        }
                        
                        mysqli_query($conn, "UPDATE `users` SET failed_login_attempts = $failed_attempts, locked_until = '$lock_until' WHERE email = '$email'");
                        $security->logAttempt('login', $email, false);
                     }
                  }
               } else {
                  $message[] = 'Email hoặc mật khẩu không đúng!';
                  $security->logAttempt('login', $email, false);
               }
               mysqli_stmt_close($stmt);
            }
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
   <title>Đăng Nhập</title>
   <!-- liên kết font awesome cdn -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <!-- liên kết file css tùy chỉnh -->
   <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
   <!-- Google Sign-In -->
   <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>
<?php @include '../components/header.php'; ?>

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
   
<section class="form-container form-container-modern">
   <form action="" method="post">
      <h3>ĐĂNG NHẬP</h3>
      
      <!-- CSRF Token -->
      <input type="hidden" name="csrf_token" value="<?php echo $security->generateCSRFToken(); ?>">
      
      <!-- Honeypot Field -->
      <input type="text" name="<?php echo $security->generateHoneypotField(); ?>" style="display: none;" tabindex="-1" autocomplete="off">
      
      <div class="input-modern">
        <input type="email" name="email" placeholder="Nhập email của bạn" required autocomplete="email">
        <label>Email</label>
      </div>
      <div class="input-modern">
        <input type="password" name="pass" placeholder="Nhập mật khẩu của bạn" required autocomplete="current-password">
        <label>Mật khẩu</label>
      </div>
      
      <!-- Rate limiting info -->
      <div style="font-size: 12px; color: #666; margin: 10px 0; text-align: center;">
        Tối đa 5 lần thử. Khóa 15 phút sau khi vượt quá.
      </div>
      
      <input type="submit" class="btn btn-modern" name="submit" value="Đăng nhập">
      
      <div class="divider">
         <span>HOẶC</span>
      </div>
      
      <div class="google-signin-container">
         <div id="g_id_onload"
              data-client_id="606235155497-hqpnksq9dghkhuhbcj5u00kn5b0b6kr7.apps.googleusercontent.com"
              data-context="signin"
              data-ux_mode="popup"
              data-callback="handleGoogleSignIn"
              data-error_callback="handleGoogleError"
              data-auto_prompt="false">
         </div>
         <div class="g_id_signin"
              data-type="standard"
              data-shape="rectangular"
              data-theme="outline"
              data-text="signin_with"
              data-size="large"
              data-logo_alignment="left">
         </div>
      </div>
      
      <p>Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
   </form>
</section>

<script>
function handleGoogleSignIn(response) {
   console.log('Google Sign-In successful:', response);
   
   // Gửi credential tới server để xử lý
   const credential = response.credential;
   
   // Tạo form ẩn để gửi dữ liệu tới server
   const form = document.createElement('form');
   form.method = 'POST';
   form.action = 'google_login.php';
   
   const credentialInput = document.createElement('input');
   credentialInput.type = 'hidden';
   credentialInput.name = 'credential';
   credentialInput.value = credential;
   
   form.appendChild(credentialInput);
   document.body.appendChild(form);
   form.submit();
}

function handleGoogleError(error) {
   console.error('Google Sign-In error:', error);
   alert('Lỗi đăng nhập Google: ' + error.type + ' - ' + error.message);
   
   // Hiển thị thông tin debug
   const debugInfo = `
Lỗi Google OAuth:
- Type: ${error.type}
- Message: ${error.message}

Hãy kiểm tra:
1. Google Console đã cấu hình đúng domain chưa
2. Redirect URI có khớp không
3. Client ID có đúng không

Truy cập: debug_google_oauth.php để xem chi tiết
   `;
   
   console.log(debugInfo);
}
</script>

</body>
</html>
