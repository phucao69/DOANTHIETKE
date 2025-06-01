<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/controllers/ChatbotController.php';

// Kiểm tra phương thức yêu cầu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Phương thức không được hỗ trợ']);
    exit;
}

// Lấy dữ liệu từ request
$data = json_decode(file_get_contents('php://input'), true);

// Kiểm tra dữ liệu
if (!isset($data['message'])) {
    echo json_encode(['error' => 'Không có tin nhắn']);
    exit;
}

// Lấy thông tin từ request
$message = $data['message'];
$user_id = isset($data['user_id']) ? (int)$data['user_id'] : 0;

try {
    // Khởi tạo controller
    $chatbotController = new ChatbotController($conn);
    
    // Xử lý tin nhắn
    $response = $chatbotController->processMessage($message, $user_id);
    
    // Trả về kết quả
    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?> 