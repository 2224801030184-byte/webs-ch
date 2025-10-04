<?php
@include 'config/config.php';

session_start();

$user_id = $_SESSION['user_id'] ?? null;

$message = [];

// Xử lý thêm sản phẩm vào danh sách yêu thích
if (isset($_POST['add_to_wishlist'])) {
    if (!$user_id) {
        $message[] = 'Vui lòng đăng nhập để thêm sản phẩm vào danh sách yêu thích.';
    } else {
        $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
        $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
        $product_price = mysqli_real_escape_string($conn, $_POST['product_price']);
        $product_image = mysqli_real_escape_string($conn, $_POST['product_image']);
        
        $check_wishlist_numbers = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Lỗi truy vấn');
        $check_cart_numbers = mysqli_query($conn, "SELECT * FROM `cart` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Lỗi truy vấn');

        if (mysqli_num_rows($check_wishlist_numbers) > 0) {
            $message[] = 'Sản phẩm đã được thêm vào danh sách yêu thích.';
        } elseif (mysqli_num_rows($check_cart_numbers) > 0) {
            $message[] = 'Sản phẩm đã được thêm vào giỏ hàng.';
        } else {
            mysqli_query($conn, "INSERT INTO `wishlist`(user_id, product_id, name, price, image) VALUES('$user_id', '$product_id', '$product_name', '$product_price', '$product_image')") or die('Lỗi truy vấn');
            $message[] = 'Sản phẩm đã được thêm vào danh sách yêu thích.';
        }
    }
}

// Xử lý thêm sản phẩm vào giỏ hàng
if (isset($_POST['add_to_cart'])) {
    if (!$user_id) {
        $message[] = 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.';
    } else {
        $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
        $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
        $product_price = mysqli_real_escape_string($conn, $_POST['product_price']);
        $product_image = mysqli_real_escape_string($conn, $_POST['product_image']);
        $product_quantity = mysqli_real_escape_string($conn, $_POST['product_quantity']);

        $check_cart_numbers = mysqli_query($conn, "SELECT * FROM `cart` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Lỗi truy vấn');

        if (mysqli_num_rows($check_cart_numbers) > 0) {
            $message[] = 'Sản phẩm đã được thêm vào giỏ hàng.';
        } else {
            $check_wishlist_numbers = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Lỗi truy vấn');

            if (mysqli_num_rows($check_wishlist_numbers) > 0) {
                mysqli_query($conn, "DELETE FROM `wishlist` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Lỗi truy vấn');
            }
            mysqli_query($conn, "INSERT INTO `cart`(user_id, product_id, name, price, quantity, image) VALUES('$user_id', '$product_id', '$product_name', '$product_price', '$product_quantity', '$product_image')") or die('Lỗi truy vấn');
            $message[] = 'Sản phẩm đã được thêm vào giỏ hàng.';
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
   <title>Trang Chủ</title>
   <!-- liên kết font awesome cdn  -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <!-- liên kết file css tùy chỉnh  -->
   <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>
<body>
   
<?php @include 'components/header.php'; ?>

<?php
if(isset($message)){
   foreach($message as $message){
      echo '
      <div class="message message-modern error">
         <span>'.$message.'</span>
         <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
      </div>
      ';
   }
}
?>

<!-- Hero Section -->
<section class="hero-section">
   <div class="hero-content">
      <h1 class="hero-title">Khám Phá Thế Giới Sách</h1>
      <div class="hero-image">
         <img src="images/bn4.png?v=<?php echo time(); ?>" alt="Khám Phá Thế Giới Sách" style="max-width: 100%; height: auto; display: block; margin: 20px auto;">
      </div>
      <p class="hero-subtitle">Tìm kiếm những cuốn sách hay nhất, mới nhất với giá cả hợp lý</p>
      <a href="pages/shop.php" class="hero-cta">Khám Phá Ngay</a>
   </div>
</section>
<!-- Featured Products Section -->
<section class="featured-section">
   <div class="container">
      <h2 class="section-title">Sản Phẩm Nổi Bật</h2>
      <p class="section-subtitle">Những cuốn sách được yêu thích nhất hiện tại</p>
      
      <div class="products-grid">
         <?php
            $select_products = mysqli_query($conn, "SELECT * FROM `products` LIMIT 6") or die('Lỗi truy vấn');
            if (mysqli_num_rows($select_products) > 0) {
               while ($fetch_products = mysqli_fetch_assoc($select_products)) {
         ?>
         <div class="product-card-enhanced">
            <div class="product-image-container">
               <a href="pages/product_detail.php?pid=<?php echo $fetch_products['id']; ?>">
                  <img src="uploaded_img/<?php echo $fetch_products['image']; ?>" alt="<?php echo $fetch_products['name']; ?>" class="product-image">
               </a>
               <div class="product-badge">Mới</div>
               <div class="product-price-overlay">
                  <?php echo number_format($fetch_products['price'], 0, ',', '.'); ?> VNĐ
               </div>
            </div>
            <div class="product-content">
               <h3 class="product-name"><?php echo $fetch_products['name']; ?></h3>
               <div class="product-price"><?php echo number_format($fetch_products['price'], 0, ',', '.'); ?> VNĐ</div>
               <p class="product-description"><?php echo substr($fetch_products['description'], 0, 50) . '...'; ?></p>
               
               <form action="" method="POST" class="product-actions">
                  <input type="hidden" name="product_quantity" value="1">
                  <input type="hidden" name="product_id" value="<?php echo $fetch_products['id']; ?>">
                  <input type="hidden" name="product_name" value="<?php echo $fetch_products['name']; ?>">
                  <input type="hidden" name="product_price" value="<?php echo $fetch_products['price']; ?>">
                  <input type="hidden" name="product_image" value="<?php echo $fetch_products['image']; ?>">
                  
                  <button type="submit" name="add_to_wishlist" class="wishlist-btn">
                     <i class="fas fa-heart"></i> Yêu Thích
                  </button>
                  
                  <button type="submit" name="add_to_cart" class="btn-12">
                     <span>Thêm Vào Giỏ</span>
                  </button>
               </form>
            </div>
         </div>
         <?php
               }
            } else {
               echo '<p class="empty">Chưa có sản phẩm nào được thêm!</p>';
            }
         ?>
      </div>
      
      <div style="text-align: center; margin-top: 50px;">
         <a href="pages/shop.php" class="btn-modern">Xem Tất Cả Sản Phẩm</a>
      </div>
   </div>
</section>
   <br>
   <br>  
   <div class="slideshow-container">
      <div class="mySlides fade">
         <img src="images/bn1.jpg?v=<?php echo time(); ?>" style="width:100%">
      </div>
      <div class="mySlides fade">
         <img src="images/bn2.jpg?v=<?php echo time(); ?>" style="width:100%">
      </div>
      <div class="mySlides fade">
         <img src="images/bn3.jpg?v=<?php echo time(); ?>" style="width:100%">
      </div>
   </div>
   <br>
   <div style="text-align:center">
      <span class="dot" onclick="currentSlide(1)"></span> 
      <span class="dot" onclick="currentSlide(2)"></span> 
      <span class="dot" onclick="currentSlide(3)"></span> 
   </div>
</section>

<section class="home-contact">
   <div class="content">
      <h3>Bạn có câu hỏi nào không?</h3>
      <p>Chúng tôi cảm ơn bạn vì đã quan tâm đến các sản phẩm. Bạn có thể gửi ý kiến của mình cho chúng tôi nếu cần sự hỗ trợ.</p>
      <a href="pages/contact.php" class="btn">Liên hệ với chúng tôi</a>
   </div>
</section>

<?php @include 'components/footer.php'; ?>
<script src="js/script.js?v=<?php echo time(); ?>"></script>

<script>
   let slideIndex = 0;
   showSlides();
   
   function showSlides() {
      let i;
      let slides = document.getElementsByClassName("mySlides");
      for (i = 0; i < slides.length; i++) {
         slides[i].style.display = "none";
      }
      slideIndex++;
      if (slideIndex > slides.length) {slideIndex = 1}
      slides[slideIndex-1].style.display = "block";
      setTimeout(showSlides, 2000);
   }
   
   function currentSlide(n) {
      slideIndex = n;
      let i;
      let slides = document.getElementsByClassName("mySlides");
      for (i = 0; i < slides.length; i++) {
         slides[i].style.display = "none";
      }
      slides[slideIndex-1].style.display = "block";
   }
</script>

</body>
</html>
