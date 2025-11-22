<?php
// Thông tin kết nối database trên hosting
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');  // ← thay bằng đúng tên user bạn tạo
define('DB_PASSWORD', '');    // ← mật khẩu bạn đặt khi tạo user
define('DB_NAME', 'thongtinnguoidung');  // ← đúng tên CSDL

// Kết nối đến MySQL
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Kiểm tra kết nối
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Đặt charset là utf8mb4
mysqli_set_charset($conn, "utf8mb4");
?>
