<?php
session_start();

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
    exit;
}

include '../../backend/config/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. Lấy danh sách role
if ($action == 'get_roles') {
    $sql = "SELECT * FROM role ORDER BY name ASC";
    $result = mysqli_query($conn, $sql);
    $roles = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $roles[] = $row;
    }
    echo json_encode(['success' => true, 'data' => $roles]);
    exit;
}

// 2. Lấy permission của role
if ($action == 'get_role_permissions') {
    $role_id = intval($_GET['role_id']);
    $sql = "SELECT p.* FROM permission p
            INNER JOIN role_permission rp ON p.id = rp.permission_id
            WHERE rp.role_id = ?
            ORDER BY p.name ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $role_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $permissions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $permissions[] = $row;
    }
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'data' => $permissions]);
    exit;
}

// 3. Lấy tất cả permission
if ($action == 'get_all_permissions') {
    $sql = "SELECT * FROM permission ORDER BY name ASC";
    $result = mysqli_query($conn, $sql);
    $permissions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $permissions[] = $row;
    }
    echo json_encode(['success' => true, 'data' => $permissions]);
    exit;
}

// 4. Tạo role mới
if ($action == 'create_role' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng nhập tên vai trò']);
        exit;
    }
    
    // Kiểm tra role có tồn tại
    $check_sql = "SELECT id FROM role WHERE name = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "s", $name);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo json_encode(['success' => false, 'message' => 'Vai trò này đã tồn tại']);
        exit;
    }
    mysqli_stmt_close($stmt);
    
    // Tạo role mới
    $sql = "INSERT INTO role (name, description, created_at, updated_at) VALUES (?, ?, NOW(), NOW())";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $name, $description);
    
    if (mysqli_stmt_execute($stmt)) {
        $role_id = mysqli_insert_id($conn);
        echo json_encode(['success' => true, 'message' => 'Tạo vai trò thành công', 'role_id' => $role_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi khi tạo vai trò']);
    }
    mysqli_stmt_close($stmt);
    exit;
}

// 5. Cập nhật permission cho role
if ($action == 'update_role_permissions' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $role_id = isset($_POST['role_id']) ? intval($_POST['role_id']) : 0;
    $permissions = isset($_POST['permissions']) ? $_POST['permissions'] : [];
    
    if ($role_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Vai trò không hợp lệ']);
        exit;
    }
    
    mysqli_begin_transaction($conn);
    try {
        // Xóa tất cả permission cũ của role
        $delete_sql = "DELETE FROM role_permission WHERE role_id = ?";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $role_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Thêm permission mới
        $insert_sql = "INSERT INTO role_permission (role_id, permission_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $insert_sql);
        
        foreach ($permissions as $perm_id) {
            $perm_id = intval($perm_id);
            mysqli_stmt_bind_param($stmt, "ii", $role_id, $perm_id);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
        
        mysqli_commit($conn);
        echo json_encode(['success' => true, 'message' => 'Cập nhật quyền hạn thành công']);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Lỗi khi cập nhật: ' . $e->getMessage()]);
    }
    exit;
}

// 6. Gán role cho user
if ($action == 'assign_role_to_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $role_id = isset($_POST['role_id']) ? intval($_POST['role_id']) : 0;
    
    if ($user_id <= 0 || $role_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ']);
        exit;
    }
    
    mysqli_begin_transaction($conn);
    try {
        // Xóa role cũ
        $delete_sql = "DELETE FROM user_role WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Gán role mới
        $insert_sql = "INSERT INTO user_role (user_id, role_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $role_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        mysqli_commit($conn);
        echo json_encode(['success' => true, 'message' => 'Gán vai trò cho người dùng thành công']);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Lỗi khi gán vai trò: ' . $e->getMessage()]);
    }
    exit;
}

// 7. Xóa role (nếu chưa được gán cho user nào)
if ($action == 'delete_role' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $role_id = isset($_POST['role_id']) ? intval($_POST['role_id']) : 0;
    
    if ($role_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Vai trò không hợp lệ']);
        exit;
    }
    
    // Kiểm tra role có được sử dụng
    $check_sql = "SELECT COUNT(*) as count FROM user_role WHERE role_id = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "i", $role_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if ($row['count'] > 0) {
        echo json_encode(['success' => false, 'message' => 'Không thể xóa vai trò đang được sử dụng']);
        exit;
    }
    
    // Xóa permission của role
    $delete_perm_sql = "DELETE FROM role_permission WHERE role_id = ?";
    $stmt = mysqli_prepare($conn, $delete_perm_sql);
    mysqli_stmt_bind_param($stmt, "i", $role_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    // Xóa role
    $delete_sql = "DELETE FROM role WHERE id = ?";
    $stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($stmt, "i", $role_id);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'message' => 'Xóa vai trò thành công']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa vai trò']);
    }
    mysqli_stmt_close($stmt);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action không hợp lệ']);
exit;
?>
