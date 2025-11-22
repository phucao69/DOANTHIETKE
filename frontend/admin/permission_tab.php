<?php
/**
 * Permission Management Tab
 * Phần quản lý phân quyền cho Admin
 * Gồm 2 phần: Quản lý Role & Quyền + Gán Role cho User
 */

// Kiểm tra permissions
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    die('Không có quyền truy cập');
}

// Xử lý cập nhật permissions cho role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_permissions']) && isset($_POST['role_id'])) {
    $role_id = intval($_POST['role_id']);
    $permissions = isset($_POST['permissions']) ? $_POST['permissions'] : [];
    
    mysqli_begin_transaction($conn);
    try {
        // Xóa tất cả permission cũ của role
        $delete_sql = "DELETE FROM role_permission WHERE role_id = ?";
        $stmt_delete = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt_delete, "i", $role_id);
        mysqli_stmt_execute($stmt_delete);
        mysqli_stmt_close($stmt_delete);
        
        // Thêm permission mới
        if (!empty($permissions)) {
            $insert_sql = "INSERT INTO role_permission (role_id, permission_id) VALUES (?, ?)";
            $stmt_insert = mysqli_prepare($conn, $insert_sql);
            
            foreach ($permissions as $perm_id) {
                $perm_id = intval($perm_id);
                mysqli_stmt_bind_param($stmt_insert, "ii", $role_id, $perm_id);
                mysqli_stmt_execute($stmt_insert);
            }
            mysqli_stmt_close($stmt_insert);
        }
        
        mysqli_commit($conn);
        $message = "Cập nhật quyền hạn cho vai trò thành công!";
        $message_type = "success";
        $_GET['perm_tab'] = 'roles';
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = "Lỗi khi cập nhật: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Xử lý cập nhật role cho user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && isset($_POST['role_id']) && !isset($_POST['update_permissions'])) {
    $user_id = intval($_POST['user_id']);
    $role_id = intval($_POST['role_id']);
    
    mysqli_begin_transaction($conn);
    try {
        // Xóa role cũ
        $sql_delete = "DELETE FROM user_role WHERE user_id = ?";
        $stmt_delete = mysqli_prepare($conn, $sql_delete);
        mysqli_stmt_bind_param($stmt_delete, "i", $user_id);
        mysqli_stmt_execute($stmt_delete);
        
        // Thêm role mới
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
?>

<!-- PERMISSIONS MANAGEMENT SECTION -->
<!-- Sub-tabs for permissions management -->
<div class="nav nav-pills mb-3" style="background: #f0f0f0; border-radius: 8px; padding: 8px;">
    <a class="nav-link<?php echo !isset($_GET['perm_tab']) || $_GET['perm_tab'] == 'users' ? ' active' : ''; ?>" 
       href="users.php?filter=permissions&perm_tab=users">
        <i class="fas fa-users"></i> Gán Role cho User
    </a>
    <a class="nav-link<?php echo isset($_GET['perm_tab']) && $_GET['perm_tab'] == 'roles' ? ' active' : ''; ?>" 
       href="users.php?filter=permissions&perm_tab=roles">
        <i class="fas fa-cogs"></i> Quản lý Role & Quyền
    </a>
</div>

<?php 
$perm_tab = isset($_GET['perm_tab']) ? $_GET['perm_tab'] : 'users';
if ($perm_tab == 'roles'):
?>
<!-- TAB 1: QUẢN LÝ ROLE -->
<div class="row">
    <!-- Role List -->
    <div class="col-md-4">
        <div class="table-card">
            <div class="card-header bg-white p-3 d-flex justify-content-between">
                <h5 class="mb-0">Danh sách Vai trò</h5>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                    <i class="fas fa-plus"></i> Tạo mới
                </button>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" id="rolesList">
                    <?php
                    $roles_sql = "SELECT r.*, COUNT(ur.user_id) as user_count 
                                FROM role r 
                                LEFT JOIN user_role ur ON r.id = ur.role_id
                                GROUP BY r.id
                                ORDER BY r.name ASC";
                    $roles_list_result = mysqli_query($conn, $roles_sql);
                    $first_role = null;
                    
                    while($role = mysqli_fetch_assoc($roles_list_result)):
                        if ($first_role === null) $first_role = $role;
                        $is_selected = isset($_GET['role_id']) && $_GET['role_id'] == $role['id'];
                    ?>
                    <a href="?filter=permissions&perm_tab=roles&role_id=<?php echo $role['id']; ?>" 
                       class="list-group-item list-group-item-action <?php echo $is_selected ? 'active' : ''; ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong><?php echo htmlspecialchars($role['name']); ?></strong>
                                <div class="text-muted" style="font-size: 12px;">
                                    <?php echo htmlspecialchars($role['description'] ?? 'Không có mô tả'); ?>
                                </div>
                                <span class="badge bg-secondary" style="font-size: 11px; margin-top: 5px;">
                                    <?php echo $role['user_count']; ?> người dùng
                                </span>
                            </div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Role Permissions -->
    <div class="col-md-8">
        <div class="table-card">
            <div class="card-header bg-white p-3">
                <h5 class="mb-0">Quyền hạn - 
                    <span id="selectedRoleName">
                        <?php echo isset($_GET['role_id']) ? htmlspecialchars($first_role['name'] ?? 'Chọn vai trò') : 'Chọn vai trò'; ?>
                    </span>
                </h5>
            </div>
            <div class="card-body p-3">
                <?php
                $selected_role_id = isset($_GET['role_id']) ? intval($_GET['role_id']) : ($first_role['id'] ?? 0);
                
                if ($selected_role_id > 0):
                    // Lấy role info với user_count
                    $role_info_sql = "SELECT r.*, COUNT(ur.user_id) as user_count 
                                    FROM role r 
                                    LEFT JOIN user_role ur ON r.id = ur.role_id
                                    WHERE r.id = ?
                                    GROUP BY r.id";
                    $stmt = mysqli_prepare($conn, $role_info_sql);
                    mysqli_stmt_bind_param($stmt, "i", $selected_role_id);
                    mysqli_stmt_execute($stmt);
                    $role_info_result = mysqli_stmt_get_result($stmt);
                    $selected_role = mysqli_fetch_assoc($role_info_result);
                    mysqli_stmt_close($stmt);
                    
                    if ($selected_role):
                ?>
                <form id="updatePermissionsForm" method="POST">
                    <input type="hidden" name="role_id" value="<?php echo $selected_role['id']; ?>">
                    <input type="hidden" name="update_permissions" value="1">
                    
                    <div class="mb-3">
                        <strong><?php echo htmlspecialchars($selected_role['name']); ?></strong>
                        <p class="text-muted"><?php echo htmlspecialchars($selected_role['description']); ?></p>
                    </div>

                    <label class="form-label"><strong>Chọn Quyền hạn</strong></label>
                    <div id="permissionsCheckList" class="border rounded p-3" style="background: #f9f9f9; max-height: 500px; overflow-y: auto;">
                        <?php
                        // Lấy tất cả permissions và permissions đã gán
                        $all_perms_sql = "SELECT * FROM permission ORDER BY name ASC";
                        $all_perms_result = mysqli_query($conn, $all_perms_sql);
                        
                        $assigned_perms_sql = "SELECT permission_id FROM role_permission WHERE role_id = ?";
                        $stmt = mysqli_prepare($conn, $assigned_perms_sql);
                        mysqli_stmt_bind_param($stmt, "i", $selected_role_id);
                        mysqli_stmt_execute($stmt);
                        $assigned_result = mysqli_stmt_get_result($stmt);
                        $assigned_perms = [];
                        while ($row = mysqli_fetch_assoc($assigned_result)) {
                            $assigned_perms[] = $row['permission_id'];
                        }
                        mysqli_stmt_close($stmt);
                        
                        while ($perm = mysqli_fetch_assoc($all_perms_result)):
                            $is_checked = in_array($perm['id'], $assigned_perms);
                        ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="permissions[]" 
                                   value="<?php echo $perm['id']; ?>" id="perm_<?php echo $perm['id']; ?>"
                                   <?php echo $is_checked ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="perm_<?php echo $perm['id']; ?>">
                                <strong><?php echo htmlspecialchars($perm['name']); ?></strong>
                                <div style="font-size: 12px; color: #666;">
                                    <?php echo htmlspecialchars($perm['description']); ?>
                                </div>
                            </label>
                        </div>
                        <?php endwhile; ?>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary btn-lg" style="flex: 2;">
                            <i class="fas fa-save"></i> Lưu Quyền hạn
                        </button>
                        <button type="button" class="btn btn-danger btn-lg" onclick="deleteRole(<?php echo $selected_role['id']; ?>)" 
                                <?php echo $selected_role['user_count'] > 0 ? 'disabled' : ''; ?> style="flex: 1;">
                            <i class="fas fa-trash"></i> Xóa
                        </button>
                    </div>
                </form>
                <?php else: ?>
                <div class="alert alert-warning">Không tìm thấy vai trò</div>
                <?php endif; ?>
                <?php else: ?>
                <div class="alert alert-info">Vui lòng chọn một vai trò</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- TAB 2: GÁN ROLE CHO USER -->
<div class="row">
    <!-- Users List -->
    <div class="col-md-4">
        <div class="table-card">
            <div class="card-header bg-white p-3">
                <h5 class="mb-0">Danh sách Người dùng</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" id="usersList">
                    <?php
                    $users_sql = "SELECT u.id, u.username, u.full_name, r.id as role_id, r.name as role_name 
                                FROM user u 
                                LEFT JOIN user_role ur ON u.id = ur.user_id 
                                LEFT JOIN role r ON ur.role_id = r.id
                                ORDER BY u.username ASC";
                    $users_result = mysqli_query($conn, $users_sql);
                    $first_user = null;
                    
                    while($user = mysqli_fetch_assoc($users_result)):
                        if ($first_user === null) $first_user = $user;
                        $is_selected = isset($_GET['user_id']) && $_GET['user_id'] == $user['id'];
                    ?>
                    <a href="?filter=permissions&perm_tab=users&user_id=<?php echo $user['id']; ?>" 
                       class="list-group-item list-group-item-action <?php echo $is_selected ? 'active' : ''; ?>">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                <div class="text-muted" style="font-size: 12px;">
                                    <?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?>
                                </div>
                            </div>
                            <span class="badge bg-info"><?php echo htmlspecialchars($user['role_name'] ?? 'Chưa gán'); ?></span>
                        </div>
                    </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Role to User -->
    <div class="col-md-8">
        <div class="table-card">
            <div class="card-header bg-white p-3">
                <h5 class="mb-0">Gán Vai trò cho Người dùng</h5>
            </div>
            <div class="card-body p-3">
                <?php
                $selected_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : ($first_user['id'] ?? 0);
                
                if ($selected_user_id > 0):
                    $user_info_sql = "SELECT u.*, r.id as role_id, r.name as role_name 
                                    FROM user u 
                                    LEFT JOIN user_role ur ON u.id = ur.user_id 
                                    LEFT JOIN role r ON ur.role_id = r.id
                                    WHERE u.id = ?";
                    $stmt = mysqli_prepare($conn, $user_info_sql);
                    mysqli_stmt_bind_param($stmt, "i", $selected_user_id);
                    mysqli_stmt_execute($stmt);
                    $user_info_result = mysqli_stmt_get_result($stmt);
                    $selected_user = mysqli_fetch_assoc($user_info_result);
                    mysqli_stmt_close($stmt);
                    
                    if ($selected_user):
                ?>
                <form method="POST" action="">
                    <input type="hidden" name="user_id" value="<?php echo $selected_user['id']; ?>">
                    <input type="hidden" name="perm_tab" value="users">
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Người dùng:</strong></label>
                        <div class="alert alert-info mb-0">
                            <strong><?php echo htmlspecialchars($selected_user['username']); ?></strong> - 
                            <?php echo htmlspecialchars($selected_user['full_name'] ?? 'N/A'); ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="userRoleSelect" class="form-label"><strong>Chọn Vai trò</strong></label>
                        <select class="form-select form-select-lg" id="userRoleSelect" name="role_id" onchange="updateUserRolePermissions(this.value)">
                            <option value="">-- Chọn vai trò --</option>
                            <?php
                            $roles_sql = "SELECT * FROM role ORDER BY name ASC";
                            $roles_result = mysqli_query($conn, $roles_sql);
                            
                            while($role = mysqli_fetch_assoc($roles_result)):
                                $selected = $role['id'] == $selected_user['role_id'] ? 'selected' : '';
                            ?>
                            <option value="<?php echo $role['id']; ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars($role['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><strong>Quyền hạn của Vai trò</strong></label>
                        <div id="userPermissionsList" class="border rounded p-3" style="background: #f9f9f9; max-height: 400px; overflow-y: auto;">
                            <?php
                            $selected_role_id = $selected_user['role_id'];
                            if ($selected_role_id):
                                $perms_sql = "SELECT p.id, p.name, p.description 
                                            FROM permission p
                                            INNER JOIN role_permission rp ON p.id = rp.permission_id
                                            WHERE rp.role_id = ?
                                            ORDER BY p.name ASC";
                                $stmt = mysqli_prepare($conn, $perms_sql);
                                mysqli_stmt_bind_param($stmt, "i", $selected_role_id);
                                mysqli_stmt_execute($stmt);
                                $perms_result = mysqli_stmt_get_result($stmt);
                                
                                if (mysqli_num_rows($perms_result) > 0):
                                    while($perm = mysqli_fetch_assoc($perms_result)):
                            ?>
                            <div class="mb-2">
                                <span class="badge bg-success">✓</span>
                                <strong><?php echo htmlspecialchars($perm['name']); ?></strong>
                                <div style="font-size: 12px; color: #666;">
                                    <?php echo htmlspecialchars($perm['description']); ?>
                                </div>
                            </div>
                            <?php 
                                    endwhile;
                                else:
                            ?>
                            <div class="text-muted">Vai trò này không có quyền nào được cấp</div>
                            <?php 
                                endif;
                                mysqli_stmt_close($stmt);
                            else:
                            ?>
                            <div class="text-muted">Vui lòng chọn vai trò</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg flex-grow-1">
                            <i class="fas fa-save"></i> Lưu Vai trò
                        </button>
                        <a href="users.php?filter=permissions&perm_tab=users" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times"></i> Hủy
                        </a>
                    </div>
                </form>
                <?php else: ?>
                <div class="alert alert-warning">Không tìm thấy người dùng</div>
                <?php endif; ?>
                <?php else: ?>
                <div class="alert alert-info">Vui lòng chọn một người dùng</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: Tạo Role mới -->
<div class="modal fade" id="createRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tạo Vai trò Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createRoleForm" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="roleName" class="form-label">Tên Vai trò <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="roleName" name="role_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="roleDesc" class="form-label">Mô tả</label>
                        <textarea class="form-control" id="roleDesc" name="role_description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-primary" onclick="createNewRole()">Tạo Vai trò</button>
                </div>
            </form>
        </div>
    </div>
</div>
