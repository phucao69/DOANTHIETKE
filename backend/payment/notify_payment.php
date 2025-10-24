<?php
session_start();
require_once '../../backend/config/config.php';
require_once '../../backend/notifications/notification_handler.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']);
    exit;
}

// Kiểm tra phương thức request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ']);
    exit;
}

// Kiểm tra kết nối cơ sở dữ liệu
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    echo json_encode(['success' => false, 'message' => 'Lỗi kết nối cơ sở dữ liệu']);
    exit;
}

// Nhận dữ liệu từ request
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['payment_code']) || !isset($input['transaction_id'])) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
    exit;
}

$payment_code = $input['payment_code'];
$transaction_id = $input['transaction_id'];
$payment_note = isset($input['payment_note']) ? $input['payment_note'] : '';
$user_id = $_SESSION['user_id'];

// Kiểm tra xem mã thanh toán có tồn tại không
$check_sql = "SELECT id, status FROM payments WHERE payment_code = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($stmt, "si", $payment_code, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$payment = mysqli_fetch_assoc($result);

if (!$payment) {
    // Nếu không tìm thấy thanh toán, tạo mới một bản ghi thanh toán
    $insert_sql = "INSERT INTO payments (user_id, amount, payment_code, transaction_id, payment_details, payment_method, status, created_at, updated_at) 
                  VALUES (?, 0, ?, ?, ?, 'manual', 'pending', NOW(), NOW())";
    $stmt = mysqli_prepare($conn, $insert_sql);
    mysqli_stmt_bind_param($stmt, "isss", $user_id, $payment_code, $transaction_id, $payment_note);
    $insert_result = mysqli_stmt_execute($stmt);
    
    if (!$insert_result) {
        echo json_encode(['success' => false, 'message' => 'Không thể tạo thông báo thanh toán']);
        exit;
    }
    
    $payment_id = mysqli_insert_id($conn);
    
    // Gửi thông báo cho admin về thanh toán mới
    $notificationHandler = new NotificationHandler($conn);
    
    // Lấy danh sách admin
    $admin_sql = "SELECT id FROM user WHERE is_admin = 1";
    $admin_result = mysqli_query($conn, $admin_sql);
    
    if ($admin_result) {
        while ($admin = mysqli_fetch_assoc($admin_result)) {
            $notificationHandler->addNotification(
                $admin['id'],
                'payment_notification',
                'Thông báo thanh toán mới',
                "Người dùng ID: {$user_id} đã thông báo thanh toán với mã: {$payment_code}",
                $payment_id
            );
        }
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Thông báo thanh toán đã được gửi đến admin. Vui lòng chờ xác nhận.'
    ]);
    exit;
}

if ($payment['status'] === 'completed') {
    echo json_encode(['success' => true, 'message' => 'Thanh toán đã được xác nhận trước đó']);
    exit;
}

// Cập nhật thông tin giao dịch
$update_sql = "UPDATE payments SET 
               transaction_id = ?, 
               payment_details = CONCAT(payment_details, '\nGhi chú: ', ?),
               updated_at = NOW() 
               WHERE payment_code = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $update_sql);
mysqli_stmt_bind_param($stmt, "sssi", $transaction_id, $payment_note, $payment_code, $user_id);
$result = mysqli_stmt_execute($stmt);

if ($result) {
    // Gửi thông báo cho admin
    $notificationHandler = new NotificationHandler($conn);
    
    // Lấy danh sách admin
    $admin_sql = "SELECT id FROM user WHERE is_admin = 1";
    $admin_result = mysqli_query($conn, $admin_sql);
    
    if ($admin_result) {
        while ($admin = mysqli_fetch_assoc($admin_result)) {
            $notificationHandler->addNotification(
                $admin['id'],
                'payment_notification',
                'Thông báo thanh toán mới',
                "Người dùng ID: {$user_id} đã thông báo thanh toán với mã: {$payment_code}",
                $payment['id']
            );
        }
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Thông báo thanh toán đã được gửi đến admin. Vui lòng chờ xác nhận.'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Lỗi khi cập nhật thông tin thanh toán']);
}

mysqli_close($conn);
?> 