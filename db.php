<?php
// Thông tin cấu hình cơ sở dữ liệu (Database Configuration)
$host = 'localhost'; //
$db_name = 'blog_app'; //
$username = 'root';
$password = '';

// Cấu hình DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$db_name;charset=utf8mb4";

// Cấu hình các tùy chọn cho PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Bật chế độ báo lỗi
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch mặc định là mảng kết hợp
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Tắt chế độ mô phỏng prepared statements
];

// Khởi tạo kết nối PDO
try {
    // Tạo một đối tượng PDO mới
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (\PDOException $e) {
    // Nếu có lỗi kết nối, bắt ngoại lệ và hiển thị thông báo lỗi
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Biến $pdo đã sẵn sàng để được sử dụng.
?>