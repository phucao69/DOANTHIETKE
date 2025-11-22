<?php
session_start();
require_once "../../backend/config/config.php";

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

// Xử lý các hành động
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);
    
    // Không cho phép admin xóa chính mình
    if ($id == $_SESSION['user_id'] && $action == 'delete') {
        $message = "Bạn không thể xóa tài khoản của chính mình!";
        $message_type = "danger";
    } else {
        switch ($action) {
            case 'make_admin':
                $sql = "UPDATE user SET is_admin = 1 WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $message = "Người dùng #$id đã được cấp quyền quản trị viên!";
                $message_type = "success";
                break;
                
            case 'remove_admin':
                $sql = "UPDATE user SET is_admin = 0 WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $message = "Người dùng #$id đã bị thu hồi quyền quản trị viên!";
                $message_type = "warning";
                break;
                
            case 'activate':
                $sql = "UPDATE user SET status = 'inactive' WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $message = "Người dùng #$id đã được kích hoạt thành công!";
                $message_type = "success";
                break;
                
            case 'deactivate':
                $sql = "UPDATE user SET status = 'active' WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                $message = "Người dùng #$id đã bị vô hiệu hóa!";
                $message_type = "warning";
                break;
                
            case 'delete':
                // Xóa dữ liệu người dùng
                mysqli_begin_transaction($conn);
                try {
                    // Xóa phòng của người dùng
                    $sql_delete_rooms = "DELETE FROM rooms WHERE user_id = ?";
                    $stmt_delete_rooms = mysqli_prepare($conn, $sql_delete_rooms);
                    mysqli_stmt_bind_param($stmt_delete_rooms, "i", $id);
                    mysqli_stmt_execute($stmt_delete_rooms);
                    
                    // Xóa người dùng
                    $sql_delete_user = "DELETE FROM user WHERE id = ?";
                    $stmt_delete_user = mysqli_prepare($conn, $sql_delete_user);
                    mysqli_stmt_bind_param($stmt_delete_user, "i", $id);
                    mysqli_stmt_execute($stmt_delete_user);
                    
                    mysqli_commit($conn);
                    $message = "Người dùng #$id đã được xóa thành công!";
                    $message_type = "success";
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $message = "Lỗi khi xóa người dùng: " . $e->getMessage();
                    $message_type = "danger";
                }
                break;
        }
    }
}

// Xử lý cập nhật quyền người dùng (POST từ form phân quyền)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && isset($_POST['role_id']) && !isset($_POST['update_permissions'])) {
    $user_id = intval($_POST['user_id']);
    $role_id = intval($_POST['role_id']);
    
    mysqli_begin_transaction($conn);
    try {
        // Xóa vai trò cũ
        $sql_delete = "DELETE FROM user_role WHERE user_id = ?";
        $stmt_delete = mysqli_prepare($conn, $sql_delete);
        mysqli_stmt_bind_param($stmt_delete, "i", $user_id);
        mysqli_stmt_execute($stmt_delete);
        
        // Thêm vai trò mới
        if ($role_id > 0) {
            $sql_insert = "INSERT INTO user_role (user_id, role_id) VALUES (?, ?)";
            $stmt_insert = mysqli_prepare($conn, $sql_insert);
            mysqli_stmt_bind_param($stmt_insert, "ii", $user_id, $role_id);
            mysqli_stmt_execute($stmt_insert);
        }
        
        mysqli_commit($conn);
        $message = "Cập nhật vai trò người dùng thành công!";
        $message_type = "success";
        $_GET['perm_tab'] = 'users';
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = "Lỗi khi cập nhật vai trò: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Lấy danh sách người dùng với bộ lọc
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$where_clause = '';

if ($filter == 'permissions') {
    // Tab phân quyền - sẽ xử lý riêng
} elseif ($filter == 'admin') {
    $where_clause = "WHERE is_admin = 1";
} elseif ($filter == 'user') {
    $where_clause = "WHERE is_admin = 0";
} elseif ($filter == 'inactive') {
    $where_clause = "WHERE status = 'inactive'";
} elseif ($filter == 'active') {
    $where_clause = "WHERE status = 'active'";
} else {
    $where_clause = "WHERE 1=1";
}

if (!empty($search)) {
    $where_clause .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR phone LIKE '%$search%')";
}

// Xử lý cập nhật quyền nếu là tab phân quyền
if ($filter == 'permissions' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $role_id = intval($_POST['role_id'] ?? 0);
    
    if ($user_id > 0 && $role_id > 0) {
        // Xóa role cũ
        $delete_sql = "DELETE FROM user_role WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Thêm role mới
        $insert_sql = "INSERT INTO user_role (user_id, role_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $role_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Cập nhật quyền thành công!";
            $message_type = "success";
        } else {
            $message = "Lỗi khi cập nhật quyền: " . mysqli_error($conn);
            $message_type = "danger";
        }
        mysqli_stmt_close($stmt);
    }
}

// Phân trang
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Đếm tổng số bản ghi
$count_sql = "SELECT COUNT(*) as total FROM user $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $limit);

// Lấy danh sách người dùng
if ($filter != 'permissions') {
    $sql = "SELECT * FROM user $where_clause ORDER BY created_at DESC LIMIT $offset, $limit";
} else {
    // Lấy tất cả users khi ở tab phân quyền
    $sql = "SELECT u.*, r.id as role_id, r.name as role_name FROM user u 
            LEFT JOIN user_role ur ON u.id = ur.user_id 
            LEFT JOIN role r ON ur.role_id = r.id 
            ORDER BY u.username ASC";
}
$result = mysqli_query($conn, $sql);

// Hàm đảm bảo các trường người dùng có giá trị mặc định
function ensureUserFields(&$user) {
    if (!isset($user['username'])) $user['username'] = '';
    if (!isset($user['email'])) $user['email'] = '';
    if (!isset($user['full_name'])) $user['full_name'] = '';
    if (!isset($user['phone'])) $user['phone'] = '';
    if (!isset($user['address'])) $user['address'] = '';
    if (!isset($user['created_at'])) $user['created_at'] = date('Y-m-d H:i:s');
    if (!isset($user['updated_at'])) $user['updated_at'] = date('Y-m-d H:i:s');
    if (!isset($user['status'])) $user['status'] = 'active';
    if (!isset($user['is_admin'])) $user['is_admin'] = 0;
    if (!isset($user['can_post'])) $user['can_post'] = 0;
    if (!isset($user['is_verified'])) $user['is_verified'] = 0;
}

// Xác định trang hiện tại
$current_page = 'users';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý người dùng - Homeseeker Admin</title>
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
        .filter-card {
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .table-card {
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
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
        .badge-admin {
            background-color: #6f42c1;
            color: #fff;
        }
        .badge-user {
            background-color: #20c997;
            color: #fff;
        }
        .badge-active {
            background-color: #198754;
            color: #fff;
        }
        .badge-inactive {
            background-color: #dc3545;
            color: #fff;
        }
        .pagination {
            justify-content: center;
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
            <h4 class="mb-0">Quản lý người dùng</h4>
            <div>
                <span>Xin chào, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
            </div>
        </div>

        <?php if (isset($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Blue Tab Bar -->
        <div class="mb-4">
            <div class="nav nav-pills nav-fill">
                <a class="nav-link<?php echo $filter == 'all' ? ' active' : ''; ?>" href="users.php">
                    <i class="fas fa-list"></i> Tất cả
                </a>
                <a class="nav-link<?php echo $filter == 'admin' ? ' active' : ''; ?>" href="users.php?filter=admin">
                    <i class="fas fa-user-shield"></i> Admin
                </a>
                <a class="nav-link<?php echo $filter == 'user' ? ' active' : ''; ?>" href="users.php?filter=user">
                    <i class="fas fa-user"></i> Người dùng
                </a>
                <a class="nav-link<?php echo $filter == 'inactive' ? ' active' : ''; ?>" href="users.php?filter=inactive">
                    <i class="fas fa-check-circle"></i> Hoạt động
                </a>
                <a class="nav-link<?php echo $filter == 'active' ? ' active' : ''; ?>" href="users.php?filter=active">
                    <i class="fas fa-ban"></i> Bị khóa
                </a>
                <a class="nav-link<?php echo $filter == 'permissions' ? ' active' : ''; ?>" href="users.php?filter=permissions">
                    <i class="fas fa-lock"></i> Phân quyền
                </a>
            </div>
        </div>

        <?php if ($filter == 'permissions'): ?>
            <?php include 'permission_tab.php'; ?>
        <?php else: ?>

        <!-- Filter Section -->
        <div class="filter-card p-3 mb-4">
            <div class="row">
                <div class="col-md-12">
                    <form class="d-flex" action="" method="GET">
                        <?php if ($filter != 'all'): ?>
                            <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                        <?php endif; ?>
                        <input type="text" class="form-control me-2" name="search" placeholder="Tìm kiếm người dùng..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="table-card">
            <div class="card-header bg-white p-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Danh sách người dùng</h5>
                <span class="badge bg-primary"><?php echo $total_records; ?> người dùng</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Tên đăng nhập</th>
                                <th>Họ tên</th>
                                <th>Email</th>
                                <th>Số điện thoại</th>
                                <th>Vai trò</th>
                                <th>Trạng thái</th>
                                <th>Ngày đăng ký</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo htmlspecialchars($row['full_name'] ?? 'Chưa cập nhật'); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone'] ?? 'Chưa cập nhật'); ?></td>
                                    <td>
                                        <?php if ($row['is_admin'] == 1): ?>
                                            <span class="badge badge-admin">Admin</span>
                                        <?php else: ?>
                                            <span class="badge badge-user">Người dùng</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] == 'active' || empty($row['status'])): ?>
                                            <span class="badge badge-inactive">Bị khóa</span>
                                        <?php else: ?>
                                            <span class="badge badge-active">Hoạt động</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="view_user.php?id=<?php echo $row['id']; ?>" class="btn btn-info btn-sm action-btn" title="Xem chi tiết">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                                <?php if ($row['is_admin'] == 0): ?>
                                                    <a href="users.php?action=make_admin&id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm action-btn" title="Cấp quyền admin" onclick="return confirm('Bạn có chắc muốn cấp quyền quản trị cho người dùng này?');">
                                                        <i class="fas fa-user-shield"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="users.php?action=remove_admin&id=<?php echo $row['id']; ?>" class="btn btn-secondary btn-sm action-btn" title="Thu hồi quyền admin" onclick="return confirm('Bạn có chắc muốn thu hồi quyền quản trị của người dùng này?');">
                                                        <i class="fas fa-user"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($row['status'] != 'active' && !empty($row['status'])): ?>
                                                    <a href="users.php?action=activate&id=<?php echo $row['id']; ?>" class="btn btn-success btn-sm action-btn" title="Kích hoạt" onclick="return confirm('Bạn có chắc muốn kích hoạt người dùng này?');">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="users.php?action=deactivate&id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm action-btn" title="Khóa" onclick="return confirm('Bạn có chắc muốn khóa người dùng này?');">
                                                        <i class="fas fa-ban"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="users.php?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm action-btn" title="Xóa" onclick="return confirm('Bạn có chắc muốn xóa người dùng này? Thao tác này không thể hoàn tác và sẽ xóa tất cả dữ liệu liên quan.');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4">Không có người dùng nào phù hợp với tiêu chí tìm kiếm</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if ($total_pages > 1): ?>
            <div class="card-footer bg-white p-3">
                <nav aria-label="Page navigation">
                    <ul class="pagination mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo !empty($filter) && $filter != 'all' ? '&filter='.$filter : ''; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($filter) && $filter != 'all' ? '&filter='.$filter : ''; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo !empty($filter) && $filter != 'all' ? '&filter='.$filter : ''; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="mt-4 text-center text-muted">
            <p>&copy; <?php echo date('Y'); ?> Homeseeker Admin Panel</p>
        </footer>
    </div>
</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Permission Management Functions -->
<script src="js/permission_functions.js"></script>
</body>
</html>