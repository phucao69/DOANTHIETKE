<?php
session_start();
require_once "../../backend/config/config.php";

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

// Thống kê tổng số bài viết
$sql_posts = "SELECT COUNT(*) as total_posts FROM blog_posts";
$result_posts = mysqli_query($conn, $sql_posts);
$total_posts = $result_posts ? mysqli_fetch_assoc($result_posts)['total_posts'] : 0;

// Thống kê tổng số bình luận
$sql_comments = "SELECT COUNT(*) as total_comments FROM blog_comments";
$result_comments = mysqli_query($conn, $sql_comments);
$total_comments = $result_comments ? mysqli_fetch_assoc($result_comments)['total_comments'] : 0;

// Danh sách bài viết mới nhất
$sql_latest_posts = "SELECT * FROM blog_posts ORDER BY created_at DESC LIMIT 10";
$result_latest_posts = mysqli_query($conn, $sql_latest_posts);

// Đảm bảo các trường có giá trị mặc định khi hiển thị
function ensurePostFields(&$post) {
    if (!isset($post['title'])) $post['title'] = '';
    if (!isset($post['author'])) $post['author'] = '';
    if (!isset($post['created_at'])) $post['created_at'] = date('Y-m-d H:i:s');
    if (!isset($post['views'])) $post['views'] = 0;
    if (!isset($post['image_url'])) $post['image_url'] = '';
    if (!isset($post['id'])) $post['id'] = 0;
}

// Xác định trang hiện tại
$current_page = 'blog';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Blog - Homeseeker</title>
    <!-- Favicon -->
    <link rel="icon" href="../../frontend/assets/images/favicon.ico" type="image/x-icon">
    <link rel="shortcut icon" href="../../frontend/assets/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        .table thead {
            background: #343a40;
            color: #fff;
        }
        .action-btn {
            padding: .25rem .5rem;
            font-size: .75rem;
        }
        .logout-btn {
            color: #dc3545;
        }
        .logout-btn:hover {
            background: #dc3545;
            color: #fff;
        }
        .blog-thumbnail {
            width: 60px;
            height: 40px;
            object-fit: cover;
            border-radius: 4px;
        }
        .truncate {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
            <h4 class="mb-0">Quản lý Blog</h4>
            <div>
                <span>Xin chào, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="bg-primary text-white p-4 stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Tổng số bài viết</h5>
                            <h2 class="mb-0"><?php echo $total_posts; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-newspaper"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="bg-success text-white p-4 stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">Tổng số bình luận</h5>
                            <h2 class="mb-0"><?php echo $total_comments; ?></h2>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="mb-4">
            <a href="../../backend/baiviet/add_blog_post.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Thêm bài viết mới
            </a>
            <a href="../../frontend/blog/index.php" class="btn btn-info ms-2" target="_blank">
                <i class="fas fa-eye"></i> Xem trang Blog
            </a>
        </div>

        <!-- Latest Blog Posts Table -->
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Danh sách bài viết mới nhất</h5>
                <a href="../../backend/baiviet/manage_blog.php" class="btn btn-outline-light btn-sm">Quản lý tất cả bài viết</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Ảnh</th>
                                <th>Tiêu đề</th>
                                <th>Tác giả</th>
                                <th>Ngày đăng</th>
                                <th>Lượt xem</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($result_latest_posts && mysqli_num_rows($result_latest_posts) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($result_latest_posts)): 
                                ensurePostFields($row); // Đảm bảo các trường có giá trị mặc định
                            ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <?php if (!empty($row['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($row['image_url']); ?>" class="blog-thumbnail" alt="Thumbnail">
                                    <?php else: ?>
                                    <img src="../../assets/images/placeholder/800x400.jpg" class="blog-thumbnail" alt="Default Thumbnail">
                                    <?php endif; ?>
                                </td>
                                <td class="truncate"><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['author']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td><?php echo $row['views']; ?></td>
                                <td>
                                    <a href="../../frontend/blog/post.php?id=<?php echo $row['id']; ?>" class="btn btn-info btn-sm action-btn" title="Xem" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="../../backend/baiviet/edit_blog_post.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm action-btn" title="Sửa">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../../backend/baiviet/manage_blog.php?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm action-btn" onclick="return confirm('Bạn có chắc chắn muốn xóa bài viết này?');" title="Xóa">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">Không có dữ liệu</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-4 text-center text-muted">
            <p>&copy; <?php echo date('Y'); ?> Homeseeker Admin Panel</p>
        </footer>
    </div>
</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>