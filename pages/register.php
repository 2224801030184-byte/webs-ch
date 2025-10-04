<?php
@include '../config/config.php';

if(isset($_POST['submit'])){
   $filter_name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
   $name = mysqli_real_escape_string($conn, $filter_name);
   $filter_email = filter_var($_POST['email'], FILTER_SANITIZE_STRING);
   $email = mysqli_real_escape_string($conn, $filter_email);
   $filter_pass = filter_var($_POST['pass'], FILTER_SANITIZE_STRING);
   $pass = mysqli_real_escape_string($conn, md5($filter_pass));
   $filter_cpass = filter_var($_POST['cpass'], FILTER_SANITIZE_STRING);
   $cpass = mysqli_real_escape_string($conn, md5($filter_cpass));

   $select_users = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email'") or die('Lỗi truy vấn');

   if(mysqli_num_rows($select_users) > 0){
      $message[] = 'Người dùng đã tồn tại!';
   }else{
      if($pass != $cpass){
         $message[] = 'Mật khẩu xác nhận không khớp!';
      }else{
         mysqli_query($conn, "INSERT INTO `users`(name, email, password) VALUES('$name', '$email', '$pass')") or die('Lỗi truy vấn');
         $message[] = 'Đăng ký thành công!';
         header('location:login.php');
         exit();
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
   <title>Đăng ký</title>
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
if(isset($message)){
   foreach($message as $message){
      echo '
      <div class="message">
         <span>'.$message.'</span>
         <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
      </div>
      ';
   }
}
?>
   
<section class="form-container form-container-modern">
   <form action="" method="post">
      <h3>ĐĂNG KÝ</h3>
      <div class="input-modern">
        <input type="text" name="name" placeholder="Nhập tên người dùng" required>
        <label>Tên người dùng</label>
      </div>
      <div class="input-modern">
        <input type="email" name="email" placeholder="Nhập email của bạn" required>
        <label>Email</label>
      </div>
      <div class="input-modern">
        <input type="password" name="pass" placeholder="Nhập mật khẩu" required>
        <label>Mật khẩu</label>
      </div>
      <div class="input-modern">
        <input type="password" name="cpass" placeholder="Xác nhận mật khẩu" required>
        <label>Xác nhận mật khẩu</label>
      </div>
      <input type="submit" class="btn btn-modern" name="submit" value="Đăng ký ngay">
      
      <div class="divider">
         <span>HOẶC</span>
      </div>
      
      <div class="google-signin-container">
         <div id="g_id_onload"
              data-client_id="606235155497-hqpnksq9dghkhuhbcj5u00kn5b0b6kr7.apps.googleusercontent.com"
              data-context="signup"
              data-ux_mode="popup"
              data-callback="handleGoogleSignIn"
              data-error_callback="handleGoogleError"
              data-auto_prompt="false">
         </div>
         <div class="g_id_signin"
              data-type="standard"
              data-shape="rectangular"
              data-theme="outline"
              data-text="signup_with"
              data-size="large"
              data-logo_alignment="left">
         </div>
      </div>
      
      <p>Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a></p>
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
