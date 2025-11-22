<?php
/**
 * Database Migration - Tạo bảng Role và Permission với quan hệ
 * 
 * Chạy: php backend/db/create_permission_system.php
 */

require_once __DIR__ . '/../../backend/config/config.php';

echo "====================================\n";
echo "Creating Permission System Tables...\n";
echo "====================================\n\n";

try {
    // ===== BƯỚC 1: Tạo bảng role =====
    echo "[1/3] Creating role table...\n";
    
    $sql_role = "CREATE TABLE IF NOT EXISTS `role` (
      `id` INT PRIMARY KEY AUTO_INCREMENT,
      `name` VARCHAR(100) NOT NULL UNIQUE,
      `description` TEXT,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!mysqli_query($conn, $sql_role)) {
        throw new Exception("Error creating role table: " . mysqli_error($conn));
    }
    echo "✓ Role table created/verified\n";

    // ===== BƯỚC 2: Tạo bảng permission =====
    echo "\n[2/3] Creating permission table...\n";
    
    $sql_permission = "CREATE TABLE IF NOT EXISTS `permission` (
      `id` INT PRIMARY KEY AUTO_INCREMENT,
      `name` VARCHAR(100) NOT NULL UNIQUE,
      `description` TEXT,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!mysqli_query($conn, $sql_permission)) {
        throw new Exception("Error creating permission table: " . mysqli_error($conn));
    }
    echo "✓ Permission table created/verified\n";

    // ===== BƯỚC 3: Tạo bảng role_permission (quan hệ N-N) =====
    echo "\n[3/3] Creating role_permission junction table...\n";
    
    $sql_role_permission = "CREATE TABLE IF NOT EXISTS `role_permission` (
      `role_id` INT NOT NULL,
      `permission_id` INT NOT NULL,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`role_id`, `permission_id`),
      FOREIGN KEY (`role_id`) REFERENCES `role`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`permission_id`) REFERENCES `permission`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!mysqli_query($conn, $sql_role_permission)) {
        throw new Exception("Error creating role_permission table: " . mysqli_error($conn));
    }
    echo "✓ role_permission junction table created/verified\n";

    // ===== BƯỚC 4: Tạo bảng user_role (quan hệ 1-N) =====
    echo "\n[4/4] Creating user_role table...\n";
    
    $sql_user_role = "CREATE TABLE IF NOT EXISTS `user_role` (
      `user_id` INT NOT NULL,
      `role_id` INT NOT NULL,
      `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`user_id`, `role_id`),
      FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE CASCADE,
      FOREIGN KEY (`role_id`) REFERENCES `role`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!mysqli_query($conn, $sql_user_role)) {
        throw new Exception("Error creating user_role table: " . mysqli_error($conn));
    }
    echo "✓ user_role table created/verified\n";

    // ===== BƯỚC 5: Insert default roles =====
    echo "\n[5/5] Inserting default roles...\n";
    
    $roles = [
        ['Admin', 'Administrator với quyền đầy đủ'],
        ['Manager', 'Người quản lý với quyền hạn giới hạn'],
        ['User', 'Người dùng thường'],
        ['Moderator', 'Điều phối viên nội dung'],
    ];
    
    foreach ($roles as $role) {
        $sql_insert = "INSERT IGNORE INTO `role` (`name`, `description`) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql_insert);
        mysqli_stmt_bind_param($stmt, "ss", $role[0], $role[1]);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error inserting role: " . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);
    }
    echo "✓ Default roles inserted\n";

    // ===== BƯỚC 6: Insert default permissions =====
    echo "\nInserting default permissions...\n";
    
    $permissions = [
        // User management
        ['user.create', 'Tạo người dùng mới'],
        ['user.read', 'Xem danh sách người dùng'],
        ['user.update', 'Chỉnh sửa thông tin người dùng'],
        ['user.delete', 'Xóa người dùng'],
        
        // Room management
        ['room.create', 'Đăng ký phòng mới'],
        ['room.read', 'Xem danh sách phòng'],
        ['room.update', 'Chỉnh sửa thông tin phòng'],
        ['room.delete', 'Xóa phòng'],
        ['room.approve', 'Duyệt phòng'],
        
        // Post management
        ['post.create', 'Viết bài viết mới'],
        ['post.read', 'Xem bài viết'],
        ['post.update', 'Chỉnh sửa bài viết'],
        ['post.delete', 'Xóa bài viết'],
        ['post.approve', 'Duyệt bài viết'],
        
        // Role & Permission management
        ['role.create', 'Tạo vai trò mới'],
        ['role.read', 'Xem danh sách vai trò'],
        ['role.update', 'Chỉnh sửa vai trò'],
        ['role.delete', 'Xóa vai trò'],
        
        ['permission.create', 'Tạo quyền mới'],
        ['permission.read', 'Xem danh sách quyền'],
        ['permission.update', 'Chỉnh sửa quyền'],
        ['permission.delete', 'Xóa quyền'],
        
        // Reports and moderation
        ['report.read', 'Xem báo cáo vi phạm'],
        ['report.update', 'Xử lý báo cáo vi phạm'],
        
        // System settings
        ['setting.read', 'Xem cài đặt hệ thống'],
        ['setting.update', 'Chỉnh sửa cài đặt hệ thống'],
    ];
    
    foreach ($permissions as $perm) {
        $sql_insert = "INSERT IGNORE INTO `permission` (`name`, `description`) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql_insert);
        mysqli_stmt_bind_param($stmt, "ss", $perm[0], $perm[1]);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error inserting permission: " . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);
    }
    echo "✓ Default permissions inserted\n";

    // ===== BƯỚC 7: Assign permissions to Admin role =====
    echo "\nAssigning all permissions to Admin role...\n";
    
    $sql_admin_role = "SELECT id FROM role WHERE name = 'Admin'";
    $result = mysqli_query($conn, $sql_admin_role);
    $admin_role = mysqli_fetch_assoc($result);
    $admin_role_id = $admin_role['id'];
    
    $sql_all_permissions = "SELECT id FROM permission";
    $result = mysqli_query($conn, $sql_all_permissions);
    
    while ($perm = mysqli_fetch_assoc($result)) {
        $sql_assign = "INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $sql_assign);
        mysqli_stmt_bind_param($stmt, "ii", $admin_role_id, $perm['id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    echo "✓ All permissions assigned to Admin role\n";

    // ===== BƯỚC 8: Assign limited permissions to User role =====
    echo "\nAssigning permissions to User role...\n";
    
    $sql_user_role = "SELECT id FROM role WHERE name = 'User'";
    $result = mysqli_query($conn, $sql_user_role);
    $user_role_record = mysqli_fetch_assoc($result);
    $user_role_id = $user_role_record['id'];
    
    $user_permissions = [
        'room.create', 'room.read', 'room.update',
        'post.create', 'post.read', 'post.update',
        'user.read', 'user.update'
    ];
    
    foreach ($user_permissions as $perm_name) {
        $sql_get_perm = "SELECT id FROM permission WHERE name = ?";
        $stmt = mysqli_prepare($conn, $sql_get_perm);
        mysqli_stmt_bind_param($stmt, "s", $perm_name);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $perm = mysqli_fetch_assoc($result);
        
        if ($perm) {
            $sql_assign = "INSERT IGNORE INTO `role_permission` (`role_id`, `permission_id`) VALUES (?, ?)";
            $stmt2 = mysqli_prepare($conn, $sql_assign);
            mysqli_stmt_bind_param($stmt2, "ii", $user_role_id, $perm['id']);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }
        mysqli_stmt_close($stmt);
    }
    echo "✓ Permissions assigned to User role\n";

    echo "\n====================================\n";
    echo "✅ Permission System Created Successfully!\n";
    echo "====================================\n";
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

mysqli_close($conn);
?>
