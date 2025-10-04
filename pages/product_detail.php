<?php
@include '../config/config.php';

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
   <title>Chi Tiết Sản Phẩm</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="../css/style.css">
   <style>
      .product-detail-container {
         max-width: 1200px;
         margin: 0 auto;
         padding: 40px 20px;
         background: #fff;
         border-radius: 20px;
         box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
         margin-top: 20px;
         margin-bottom: 20px;
      }
      
      .product-detail-grid {
         display: grid;
         grid-template-columns: 1fr 1fr;
         gap: 60px;
         align-items: start;
      }
      
      .product-image-section {
         position: relative;
      }
      
      .main-image {
         width: 100%;
         height: 500px;
         object-fit: cover;
         border-radius: 15px;
         box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
         transition: transform 0.3s ease;
      }
      
      .main-image:hover {
         transform: scale(1.02);
      }
      
      .product-info-section {
         padding: 20px 0;
      }
      
      .product-title {
         font-size: 2.5rem;
         font-weight: 700;
         color: #333;
         margin-bottom: 20px;
         line-height: 1.2;
      }
      
      .product-price {
         font-size: 2rem;
         font-weight: 700;
         color: #667eea;
         margin-bottom: 30px;
         display: flex;
         align-items: center;
         gap: 15px;
      }
      
      .price-label {
         font-size: 1rem;
         color: #666;
         font-weight: 500;
      }
      
      .product-description {
         font-size: 1.1rem;
         line-height: 1.8;
         color: #555;
         margin-bottom: 40px;
         text-align: justify;
         max-height: 200px;
         overflow-y: auto;
         padding: 20px;
         background: #f8f9fa;
         border-radius: 10px;
         border: 1px solid #e9ecef;
         box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
      }
      
      .product-description::-webkit-scrollbar {
         width: 8px;
      }
      
      .product-description::-webkit-scrollbar-track {
         background: #f1f1f1;
         border-radius: 4px;
      }
      
      .product-description::-webkit-scrollbar-thumb {
         background: #667eea;
         border-radius: 4px;
      }
      
      .product-description::-webkit-scrollbar-thumb:hover {
         background: #5a6fd8;
      }
      
      .description-label {
         font-size: 1.2rem;
         font-weight: 600;
         color: #333;
         margin-bottom: 15px;
         display: block;
      }
      
      .product-actions {
         display: flex;
         flex-direction: column;
         gap: 20px;
         margin-bottom: 40px;
      }
      
      .quantity-selector {
         display: flex;
         align-items: center;
         gap: 15px;
         margin-bottom: 20px;
      }
      
      .quantity-label {
         font-size: 1.1rem;
         font-weight: 600;
         color: #333;
      }
      
      .quantity-input {
         width: 80px;
         padding: 12px;
         border: 2px solid #e1e5e9;
         border-radius: 8px;
         text-align: center;
         font-size: 1.1rem;
         font-weight: 600;
      }
      
      .quantity-input:focus {
         border-color: #667eea;
         outline: none;
         box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
      }
      
      .action-buttons {
         display: flex;
         flex-direction: column;
         gap: 15px;
      }
      
      .product-features {
         background: #f8f9fa;
         padding: 30px;
         border-radius: 15px;
         margin-top: 40px;
      }
      
      .features-title {
         font-size: 1.5rem;
         font-weight: 700;
         color: #333;
         margin-bottom: 20px;
         text-align: center;
      }
      
      .features-grid {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
         gap: 20px;
      }
      
      .feature-item {
         display: flex;
         align-items: center;
         gap: 15px;
         padding: 15px;
         background: white;
         border-radius: 10px;
         box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
      }
      
      .feature-icon {
         width: 50px;
         height: 50px;
         background: linear-gradient(45deg, #667eea, #764ba2);
         border-radius: 50%;
         display: flex;
         align-items: center;
         justify-content: center;
         color: white;
         font-size: 1.2rem;
      }
      
      .feature-text {
         font-size: 1rem;
         color: #555;
         font-weight: 500;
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
         .product-detail-grid {
            grid-template-columns: 1fr;
            gap: 30px;
         }
         
         .product-title {
            font-size: 2rem;
         }
         
         .product-price {
            font-size: 1.5rem;
         }
         
         .main-image {
            height: 300px;
         }
         
         .product-description {
            max-height: 150px;
            padding: 15px;
         }
         
         .description-label {
            font-size: 1.1rem;
         }
      }
   </style>
</head>
<body>
   <?php @include '../components/header.php'; ?>
   
   <div class="product-detail-container">
      <a href="../index.php" class="back-button">
         <i class="fas fa-arrow-left"></i>
         Quay lại trang chủ
      </a>
      
      <?php
      if (isset($_GET['pid'])) {
         $pid = $_GET['pid'];
         $select_products = mysqli_query($conn, "SELECT * FROM `products` WHERE id = '$pid'") or die('Truy vấn thất bại');
         if (mysqli_num_rows($select_products) > 0) {
            while ($fetch_products = mysqli_fetch_assoc($select_products)) {
      ?>
      
      <div class="product-detail-grid">
         <div class="product-image-section">
            <img src="../uploaded_img/<?php echo $fetch_products['image']; ?>" alt="<?php echo $fetch_products['name']; ?>" class="main-image">
         </div>
         
         <div class="product-info-section">
            <h1 class="product-title"><?php echo $fetch_products['name']; ?></h1>
            
            <div class="product-price">
               <span class="price-label">Giá:</span>
               <?php echo number_format($fetch_products['price'], 0, ',', '.'); ?> VNĐ
            </div>
            
            <label class="description-label">Mô tả sản phẩm:</label>
            <div class="product-description">
               <?php echo $fetch_products['description']; ?>
            </div>
            
            <form action="" method="POST" class="product-actions">
               <div class="quantity-selector">
                  <label class="quantity-label">Số lượng:</label>
                  <input type="number" name="product_quantity" value="1" min="1" class="quantity-input">
               </div>
               
               <input type="hidden" name="product_id" value="<?php echo $fetch_products['id']; ?>">
               <input type="hidden" name="product_name" value="<?php echo $fetch_products['name']; ?>">
               <input type="hidden" name="product_price" value="<?php echo $fetch_products['price']; ?>">
               <input type="hidden" name="product_image" value="<?php echo $fetch_products['image']; ?>">
               
               <div class="action-buttons">
                  <button type="submit" name="add_to_wishlist" class="wishlist-btn">
                     <i class="fas fa-heart"></i> Thêm vào yêu thích
                  </button>
                  
                  <button type="submit" name="add_to_cart" class="btn-12">
                     <span>Thêm vào giỏ hàng</span>
                  </button>
               </div>
            </form>
         </div>
      </div>
      
      <div class="product-features">
         <h3 class="features-title">Tại sao chọn sản phẩm này?</h3>
         <div class="features-grid">
            <div class="feature-item">
               <div class="feature-icon">
                  <i class="fas fa-shipping-fast"></i>
               </div>
               <div class="feature-text">
                  <strong>Giao hàng nhanh</strong><br>
                  Miễn phí vận chuyển toàn quốc
               </div>
            </div>
            
            <div class="feature-item">
               <div class="feature-icon">
                  <i class="fas fa-shield-alt"></i>
               </div>
               <div class="feature-text">
                  <strong>Bảo hành chính hãng</strong><br>
                  Cam kết chất lượng sản phẩm
               </div>
            </div>
            
            <div class="feature-item">
               <div class="feature-icon">
                  <i class="fas fa-undo"></i>
               </div>
               <div class="feature-text">
                  <strong>Đổi trả dễ dàng</strong><br>
                  Trong vòng 7 ngày
               </div>
            </div>
            
            <div class="feature-item">
               <div class="feature-icon">
                  <i class="fas fa-headset"></i>
               </div>
               <div class="feature-text">
                  <strong>Hỗ trợ 24/7</strong><br>
                  Tư vấn nhiệt tình
               </div>
            </div>
         </div>
      </div>
      
      <?php
            }
         } else {
            echo '<p class="empty">Không có chi tiết sản phẩm!</p>';
         }
      } else {
         echo '<p class="empty">Không có chi tiết sản phẩm!</p>';
      }
      ?>
   </div>
   
   <?php @include '../components/footer.php'; ?>
   <script src="../js/script.js?v=<?php echo time(); ?>"></script>
</body>
</html>
