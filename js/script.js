// Đợi DOM load xong
document.addEventListener('DOMContentLoaded', function() {
  // Lấy các phần tử từ DOM
  const userBox = document.querySelector(".header .flex .account-box");
  const navbar = document.querySelector(".header .flex .navbar");
  const userBtn = document.querySelector("#user-btn");
  const menuBtn = document.querySelector("#menu-btn");

  // Kiểm tra xem các element có tồn tại không
  if (userBtn && userBox) {
    // Định nghĩa sự kiện click cho nút user
    userBtn.onclick = () => {
      console.log("User button clicked");
      userBox.classList.toggle("active");
      console.log("Account box classes:", userBox.classList.toString());
      if (navbar) navbar.classList.remove("active");
    };
  } else {
    console.log("User button or account box not found");
    console.log("User button:", userBtn);
    console.log("Account box:", userBox);
  }

  if (menuBtn && navbar) {
    // Định nghĩa sự kiện click cho nút menu
    menuBtn.onclick = () => {
      navbar.classList.toggle("active");
      if (userBox) userBox.classList.remove("active");
    };
  }

  // Định nghĩa sự kiện scroll cho window
  window.onscroll = () => {
    if (userBox) userBox.classList.remove("active");
    if (navbar) navbar.classList.remove("active");
  };
});
