<!-- header -->
<?php
// Đảm bảo session đã được start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
function getBaseUrl() {
    $current_path = $_SERVER['PHP_SELF'];
    // Kiểm tra xem đường dẫn có chứa '/pages/' không
    if (strpos($current_path, '/pages/') !== false) {
        return '../'; // Trở về thư mục cha của 'pages'
    }
    return ''; // Nếu không, trả về chuỗi rỗng
}
$current_page = basename($_SERVER['PHP_SELF']);
$user_id = $_SESSION['user_id'] ?? null; 
?>
<header class="header nav-modern">
    <div class="flex">
        <a href="<?php echo getBaseUrl(); ?>index.php" id="home-link" class="logo">
            <img src="<?php echo getBaseUrl(); ?>images/logo.png" alt="Logo" class="logo-image" width="70" height="70">
            <span class="logo-text">Nhà sách Bình Dương</span>
        </a>
        <nav class="navbar">
            <ul>
                <li><a href="<?php echo getBaseUrl(); ?>index.php" id="home-nav">Trang chủ</a></li>
                <li><a href="#">Trang +</a>
                    <ul>
                        <li><a href="<?php echo getBaseUrl(); ?>pages/about.php">Giới thiệu</a></li>
                        <li><a href="<?php echo getBaseUrl(); ?>pages/contact.php">Liên hệ</a></li>
                    </ul>
                </li>
                <li><a href="<?php echo getBaseUrl(); ?>pages/shop.php">Cửa hàng</a></li>
                <li><a href="<?php echo getBaseUrl(); ?>pages/orders.php">Đơn hàng</a></li>
                <li><a href="#">Tài khoản +</a>
                    <ul>
                        <?php if (!$user_id): ?>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/login.php">Đăng nhập</a></li>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/register.php">Đăng ký</a></li>
                        <?php else: ?>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/account.php">Tài khoản của tôi</a></li>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/orders.php">Đơn hàng của tôi</a></li>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/cart.php">Giỏ hàng</a></li>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/wishlist.php">Danh sách yêu thích</a></li>
                            <li><a href="<?php echo getBaseUrl(); ?>pages/logout.php">Đăng xuất</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
            </ul>
        </nav>
        <div class="icons">
            <div id="menu-btn" class="fas fa-bars"></div>
            <div class="search-container">
                <a href="#" id="search-btn" class="fas fa-search"></a>
                <div id="search-dropdown" class="search-dropdown">
                    <form action="<?php echo getBaseUrl(); ?>pages/search_page.php" method="POST" class="search-form">
                        <div class="input-container">
                            <input type="text" name="search_box" class="input" placeholder="Nhập tên sản phẩm..." required>
                            <label class="label">Tìm kiếm</label>
                            <div class="topline"></div>
                            <div class="underline"></div>
                        </div>
                        <button type="submit" name="search_btn" class="search-submit-btn">
                            <i class="fas fa-search"></i> Tìm kiếm
                        </button>
                    </form>
                </div>
            </div>
            <?php if ($user_id): ?>
                <?php
                    $select_wishlist_count = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE user_id = '$user_id'") or die('query failed');
                    $wishlist_num_rows = mysqli_num_rows($select_wishlist_count);
                ?>
                <a href="<?php echo getBaseUrl(); ?>pages/wishlist.php"><i class="fas fa-heart"></i><span>(<?php echo $wishlist_num_rows; ?>)</span></a>
                <?php
                    $select_cart_count = mysqli_query($conn, "SELECT * FROM `cart` WHERE user_id = '$user_id'") or die('query failed');
                    $cart_num_rows = mysqli_num_rows($select_cart_count);
                ?>
                <a href="<?php echo getBaseUrl(); ?>pages/cart.php"><i class="fas fa-shopping-cart"></i><span>(<?php echo $cart_num_rows; ?>)</span></a>
                <div id="user-btn" class="fas fa-user"></div>
            <?php else: ?>
                <!-- Hiển thị biểu tượng đăng nhập nếu chưa đăng nhập -->
                 <a href="<?php echo getBaseUrl(); ?>pages/login.php" class="fas fa-sign-in-alt"></a>
            <?php endif; ?>
        </div>
        <?php if ($user_id): ?>
            <div class="account-box">
                <p>User: <span><?php echo htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8'); ?></span></p>
                <p>Email: <span><?php echo htmlspecialchars($_SESSION['user_email'], ENT_QUOTES, 'UTF-8'); ?></span></p>
                <a href="<?php echo getBaseUrl(); ?>pages/logout.php" class="delete-btn">Đăng xuất</a>
            </div>
        <?php endif; ?>
    </div>
</header>
<script>
    // thanh tìm kiếm dropdown
    document.addEventListener('DOMContentLoaded', function() {
        var searchBtn = document.getElementById('search-btn');
        var searchDropdown = document.getElementById('search-dropdown');
        var searchContainer = document.querySelector('.search-container');
        // sự kiện khi click vào nút tìm kiếm
        searchBtn.addEventListener('click', function(e) {
            e.preventDefault();
            searchDropdown.classList.toggle('active');
        });
        // sự kiện khi click ngoài dropdown
        document.addEventListener('click', function(e) {
            if (!searchContainer.contains(e.target)) {
                searchDropdown.classList.remove('active');
            }
        });
        // sự kiện khi nhấn phím Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                searchDropdown.classList.remove('active');
            }
        });
    });
    document.addEventListener('DOMContentLoaded', function() {
        var homeLink = document.getElementById('home-link');
        var homeNav = document.getElementById('home-nav');
        // Lấy đường dẫn của trang hiện tại
        var currentPath = window.location.pathname;
        var isInPages = currentPath.includes('/pages/');
        var basePath = isInPages ? '../' : '';
        homeLink.href = basePath + 'index.php';
        homeNav.href = basePath + 'index.php';
    });
</script>