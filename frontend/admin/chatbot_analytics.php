<?php
session_start();
require_once '../../backend/config/config.php';
require_once '../../backend/api/controllers/ChatbotController.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

// Xác định trang hiện tại cho menu
$current_page = 'chatbot';

// Khởi tạo controller
$chatbotController = new ChatbotController($conn);

// Lấy thống kê chat
$stats = $chatbotController->getChatStats();
$total_chats = $stats['total_chats'];
$total_users = $stats['total_users'];

// Lấy 5 câu hỏi phổ biến nhất (giả lập dữ liệu)
$popular_questions = [
    ['question' => 'Làm thế nào để đăng ký tài khoản?', 'count' => rand(50, 100)],
    ['question' => 'Giá phòng trọ như thế nào?', 'count' => rand(40, 90)],
    ['question' => 'Làm sao để đăng tin cho thuê phòng?', 'count' => rand(30, 80)],
    ['question' => 'Phòng có máy lạnh không?', 'count' => rand(20, 70)],
    ['question' => 'Làm thế nào để liên hệ với chủ phòng?', 'count' => rand(10, 60)]
];

// Lấy lịch sử chat gần đây
$recent_chats = [];
if (isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    $recent_chats = $chatbotController->getUserChatHistory($user_id, 20);
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống kê Chatbot - Homeseeker Admin</title>
    <!-- Favicon -->
    <link rel="icon" href="../../frontend/assets/images/favicon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="../../frontend/assets/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-container {
            display: flex;
        }
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background-color: #343a40;
            color: #fff;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            transition: all 0.3s;
        }
        .sidebar-header {
            padding: 20px;
            background: #212529;
        }
        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            text-decoration: none;
        }
        .sidebar-menu {
            padding: 0;
            list-style: none;
        }
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        .sidebar-menu a {
            padding: 12px 20px;
            color: #adb5bd;
            display: block;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            color: #fff;
            background: #2c3136;
            border-left-color: #0d6efd;
        }
        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
            transition: all 0.3s;
        }
        .navbar-admin {
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            padding: 10px 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .stat-card {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .chat-bubble {
            border-radius: 15px;
            padding: 10px 15px;
            margin-bottom: 10px;
            max-width: 80%;
        }
        .chat-user {
            background-color: #e9ecef;
            align-self: flex-start;
        }
        .chat-bot {
            background-color: #4a6cf7;
            color: white;
            align-self: flex-end;
        }
        .chat-container {
            display: flex;
            flex-direction: column;
            height: 400px;
            overflow-y: auto;
            padding: 15px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
            }
            .sidebar-brand, .menu-text {
                display: none;
            }
            .content {
                margin-left: 80px;
                width: calc(100% - 80px);
            }
            .sidebar-menu a {
                text-align: center;
                padding: 15px;
            }
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="home.php" class="sidebar-brand">
                <i class="fas fa-home"></i> Homeseeker
            </a>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="home.php" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span class="menu-text">Dashboard</span>
                </a>
            </li>
            <li>
                <a href="rooms.php" class="<?php echo $current_page == 'rooms' ? 'active' : ''; ?>">
                    <i class="fas fa-building"></i> <span class="menu-text">Quản lý phòng</span>
                </a>
            </li>
            <li>
                <a href="users.php" class="<?php echo $current_page == 'users' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> <span class="menu-text">Quản lý người dùng</span>
                </a>
            </li>
            <li>
                <a href="reports.php" class="<?php echo $current_page == 'reports' ? 'active' : ''; ?>">
                    <i class="fas fa-flag"></i> <span class="menu-text">Báo cáo vi phạm</span>
                </a>
            </li>
            <li>
                <a href="payments.php" class="<?php echo $current_page == 'payments' ? 'active' : ''; ?>">
                    <i class="fas fa-credit-card"></i> <span class="menu-text">Thanh toán</span>
                </a>
            </li>
            <li>
                <a href="settings.php" class="<?php echo $current_page == 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i> <span class="menu-text">Cài đặt</span>
                </a>
            </li>
            <li>
                <a href="blog_management.php" class="<?php echo $current_page == 'blog' ? 'active' : ''; ?>">
                    <i class="fas fa-newspaper"></i> <span class="menu-text">Quản lý Blog</span>
                </a>
            </li>
            <li>
                <a href="chatbot_management.php" class="<?php echo $current_page == 'chatbot' ? 'active' : ''; ?>">
                    <i class="fas fa-comments"></i> <span class="menu-text">Quản lý Chatbot</span>
                </a>
            </li>
            <li class="mt-5">
                <a href="../../frontend/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> <span class="menu-text">Đăng xuất</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="content">
        <div class="navbar-admin d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Thống kê Chatbot</h4>
            <div>
                <a href="chatbot_management.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-arrow-left"></i> Quay lại quản lý
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="bg-primary text-white p-4 stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Tổng tin nhắn</h5>
                            <h2 class="mb-0"><?php echo $total_chats; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="bg-success text-white p-4 stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Người dùng đã chat</h5>
                            <h2 class="mb-0"><?php echo $total_users; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="bg-info text-white p-4 stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Tỷ lệ phản hồi</h5>
                            <h2 class="mb-0">98%</h2>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <!-- Biểu đồ thống kê -->
            <div class="col-md-8 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Thống kê tin nhắn theo ngày</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="chatStats" height="250"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Câu hỏi phổ biến -->
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Câu hỏi phổ biến</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <?php foreach ($popular_questions as $question): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($question['question']); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $question['count']; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lịch sử chat -->
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Lịch sử chat</h5>
                <form class="d-flex">
                    <input type="number" name="user_id" class="form-control form-control-sm me-2" placeholder="Nhập User ID" value="<?php echo isset($_GET['user_id']) ? htmlspecialchars($_GET['user_id']) : ''; ?>" required>
                    <button type="submit" class="btn btn-primary btn-sm">Xem</button>
                </form>
            </div>
            <div class="card-body">
                <?php if (empty($recent_chats)): ?>
                    <p class="text-center">Nhập User ID để xem lịch sử chat</p>
                <?php else: ?>
                    <div class="chat-container">
                        <?php foreach ($recent_chats as $chat): ?>
                            <div class="chat-bubble <?php echo $chat['is_bot'] ? 'chat-bot' : 'chat-user'; ?>">
                                <div class="small text-muted mb-1">
                                    <?php echo date('d/m/Y H:i', strtotime($chat['created_at'])); ?>
                                </div>
                                <?php echo htmlspecialchars($chat['message']); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Dữ liệu cho biểu đồ
    const dates = [];
    const chatCounts = [];
    
    // Tạo dữ liệu mẫu cho 7 ngày gần nhất
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        dates.push(date.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' }));
        chatCounts.push(Math.floor(Math.random() * 50) + 10); // Giả lập số lượng chat
    }
    
    // Biểu đồ thống kê tin nhắn
    const ctx = document.getElementById('chatStats').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Số lượng tin nhắn',
                data: chatCounts,
                backgroundColor: 'rgba(74, 108, 247, 0.2)',
                borderColor: 'rgba(74, 108, 247, 1)',
                borderWidth: 2,
                tension: 0.3,
                pointBackgroundColor: 'rgba(74, 108, 247, 1)',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        display: true,
                        drawBorder: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>
</body>
</html> 