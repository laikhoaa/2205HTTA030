<?php
// 1. Luôn bắt đầu session ở đầu file
// Hàm này sẽ tiếp tục session đã được tạo bởi login.php
session_start();

// 2. Kiểm tra xem 'user_id' có tồn tại trong session không
if (!isset($_SESSION['user_id'])) {
    
    // 3. Nếu không tồn tại (chưa đăng nhập), chuyển hướng về login.php
    header("Location: login.php");
    
    // 4. Dừng kịch bản (script)
    exit; 
}

// Nếu script chạy đến đây, nghĩa là người dùng đã đăng nhập.
// Lưu user_id vào một biến tiện lợi để các file khác sử dụng
$logged_in_user_id = $_SESSION['user_id'];
?>