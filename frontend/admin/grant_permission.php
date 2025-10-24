<?php
session_start();
require_once "../../backend/config/config.php";
require_once "../../backend/notifications/notification_handler.php";

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

// Kiểm tra dữ liệu POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['grant_posting'])) {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $payment_id = isset($_POST['payment_id']) ? intval($_POST['payment_id']) : 0;
    $subscription_id = isset($_POST['subscription_id']) ? intval($_POST['subscription_id']) : 0;
    
    if ($user_id <= 0) {
        header("Location: payments.php?message=ID người dùng không hợp lệ&message_type=danger");
        exit();
    }
    
    // Cập nhật quyền đăng tin cho người dùng
    $update_sql = "UPDATE user SET can_post = 1 WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Gửi thông báo cho người dùng
        $notificationHandler = new NotificationHandler($conn);
        $notificationHandler->addNotification(
            $user_id,
            'subscription_activated',
            'Gói đăng ký đã được kích hoạt',
            'Gói đăng ký của bạn đã được kích hoạt. Bạn đã có thể đăng tin phòng trọ.',
            $subscription_id
        );
        
        // Ghi log hành động
        $admin_id = $_SESSION['user_id'];
        $log_sql = "INSERT INTO admin_logs (admin_id, action, target_id, target_type, created_at) 
                   VALUES (?, 'grant_posting_permission', ?, 'user', NOW())";
        $log_stmt = mysqli_prepare($conn, $log_sql);
        mysqli_stmt_bind_param($log_stmt, "ii", $admin_id, $user_id);
        mysqli_stmt_execute($log_stmt);
        
        // Chuyển hướng về trang chi tiết thanh toán với thông báo thành công
        header("Location: view_payment.php?id=$payment_id&message=Đã cấp quyền đăng tin thành công&message_type=success");
        exit();
    } else {
        // Chuyển hướng về trang chi tiết thanh toán với thông báo lỗi
        header("Location: view_payment.php?id=$payment_id&message=Lỗi khi cấp quyền: " . mysqli_error($conn) . "&message_type=danger");
        exit();
    }
} else {
    // Nếu không phải POST request, chuyển về trang quản lý thanh toán
    header("Location: payments.php");
    exit();
}
?> 