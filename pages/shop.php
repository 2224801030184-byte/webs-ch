<?php
@include '../config/config.php'; 

session_start();

$user_id = $_SESSION['user_id'] ?? null;
$message = [];

if(isset($_POST['add_to_wishlist'])){
    if (!$user_id) {
        $message[] = 'Vui lòng đăng nhập để thêm sản phẩm vào danh sách yêu thích.';
    } else {
        $product_id = $_POST['product_id'];
        $product_name = $_POST['product_name'];
        $product_price = $_POST['product_price'];
        $product_image = $_POST['product_image'];

        $check_wishlist_numbers = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Truy vấn thất bại');

        $check_cart_numbers = mysqli_query($conn, "SELECT * FROM `cart` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Truy vấn thất bại');

        if(mysqli_num_rows($check_wishlist_numbers) > 0){
            $message[] = 'Đã thêm vào danh sách yêu thích';
        }elseif(mysqli_num_rows($check_cart_numbers) > 0){
            $message[] = 'Đã thêm vào giỏ hàng';
        }else{
            mysqli_query($conn, "INSERT INTO `wishlist`(user_id, product_id, name, price, image) VALUES('$user_id', '$product_id', '$product_name', '$product_price', '$product_image')") or die('Truy vấn thất bại');
            $message[] = 'Sản phẩm đã được thêm vào danh sách yêu thích';
        }
    }
}

if(isset($_POST['add_to_cart'])){
    if (!$user_id) {
        $message[] = 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.';
    } else {
        $product_id = $_POST['product_id'];
        $product_name = $_POST['product_name'];
        $product_price = $_POST['product_price'];
        $product_image = $_POST['product_image'];
        $product_quantity = $_POST['product_quantity'];

        $check_cart_numbers = mysqli_query($conn, "SELECT * FROM `cart` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Truy vấn thất bại');

        if(mysqli_num_rows($check_cart_numbers) > 0){
            $message[] = 'Đã thêm vào giỏ hàng';
        }else{

            $check_wishlist_numbers = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Truy vấn thất bại');

            if(mysqli_num_rows($check_wishlist_numbers) > 0){
                mysqli_query($conn, "DELETE FROM `wishlist` WHERE name = '$product_name' AND user_id = '$user_id'") or die('Truy vấn thất bại');
            }

            mysqli_query($conn, "INSERT INTO `cart`(user_id, product_id, name, price, quantity, image) VALUES('$user_id', '$product_id', '$product_name', '$product_price', '$product_quantity', '$product_image')") or die('Truy vấn thất bại');
            $message[] = 'Sản phẩm đã được thêm vào giỏ hàng';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Cửa hàng</title>
   <!-- liên kết font awesome cdn -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <!-- liên kết tệp css tùy chỉnh -->
   <link rel="stylesheet" href="../css/style.css">  
</head>
<body>
   
<?php @include '../components/header.php'; ?> 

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

<section class="heading">
    <h3>Cửa hàng của chúng tôi</h3>
    <p> <a href="../index.php">Trang chủ</a> / Cửa hàng </p>  
</section>
<section class="products">
   <h1 class="title">Sản phẩm mới nhất</h1>
    <div class="box-container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; padding: 20px;">
      <?php
         $select_products = mysqli_query($conn, "SELECT * FROM `products`") or die('Truy vấn thất bại');
         if(mysqli_num_rows($select_products) > 0){
            while($fetch_products = mysqli_fetch_assoc($select_products)){
      ?>
      <form action="" method="POST" class="box product-card">
         <div class="price"><?php echo number_format($fetch_products['price'], 0, ',', '.'); ?> VNĐ</div>
         <div class="image-container">
            <a href="product_detail.php?pid=<?php echo $fetch_products['id']; ?>">
               <img src="../uploaded_img/<?php echo $fetch_products['image']; ?>" alt="" class="image">
            </a>
            <div class="price-overlay">
               <?php echo number_format($fetch_products['price'], 0, ',', '.'); ?> VNĐ
            </div>
         </div>
         <div class="name"><?php echo $fetch_products['name']; ?></div>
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
      <?php
         }
      }else{
         echo '<p class="empty">Chưa có sản phẩm nào!</p>';
      }
      ?>
   </div>
</section>

<?php @include '../components/footer.php'; ?> 
<script src="../js/script.js?v=<?php echo time(); ?>"></script> 

</body>
</html>
