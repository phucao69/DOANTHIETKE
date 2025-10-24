<?php
// Khởi động phiên làm việc
session_start();

// Bao gồm file cấu hình kết nối CSDL
require_once __DIR__ . '/../config/config.php';

// Kiểm tra phương thức yêu cầu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../frontend/pages/blog.php");
    exit();
}

// Kiểm tra dữ liệu bắt buộc
if (!isset($_POST['post_id']) || !isset($_POST['name']) || !isset($_POST['email']) || !isset($_POST['content']) || 
    empty($_POST['post_id']) || empty($_POST['name']) || empty($_POST['email']) || empty($_POST['content'])) {
    $_SESSION['error_message'] = "Vui lòng điền đầy đủ thông tin bình luận.";
    header("Location: ../../frontend/pages/blog_detail.php?id=" . $_POST['post_id']);
    exit();
}

// Lấy và làm sạch dữ liệu
$post_id = intval($_POST['post_id']);
$name = trim($_POST['name']);
$email = trim($_POST['email']);
$content = trim($_POST['content']);
$created_at = date('Y-m-d H:i:s');
$status = 'pending'; // Mặc định bình luận cần phê duyệt

// Kiểm tra bài viết có tồn tại không
$check_post = "SELECT id FROM blog_posts WHERE id = ?";
$stmt = $conn->prepare($check_post);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = "Bài viết không tồn tại.";
    header("Location: ../../frontend/pages/blog.php");
    exit();
}
$stmt->close();

// Thêm bình luận vào cơ sở dữ liệu
$sql = "INSERT INTO blog_comments (post_id, name, email, content, created_at, status)
        VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("isssss", $post_id, $name, $email, $content, $created_at, $status);

if ($stmt->execute()) {
    // Cập nhật số lượng bình luận trong bài viết
    $update_sql = "UPDATE blog_posts SET comments_count = comments_count + 1 WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $post_id);
    $update_stmt->execute();
    $update_stmt->close();
    
    $_SESSION['success_message'] = "Bình luận của bạn đã được gửi và đang chờ phê duyệt.";
} else {
    $_SESSION['error_message'] = "Có lỗi xảy ra khi gửi bình luận.";
}

$stmt->close();
$conn->close();

// Chuyển hướng về trang chi tiết bài viết
header("Location: ../../frontend/pages/blog_detail.php?id=" . $post_id);
exit();
?> 