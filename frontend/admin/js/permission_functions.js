/**
 * Permission Management Functions
 * Các hàm JavaScript để xử lý quản lý phân quyền
 */

// Hàm update permissions khi chọn role (cho user)
function updateUserRolePermissions(roleId) {
    const permList = document.getElementById('userPermissionsList');
    
    if (!roleId) {
        permList.innerHTML = '<div class="text-muted">Vui lòng chọn vai trò</div>';
        return;
    }
    
    // Gọi API để lấy permissions
    fetch('../../backend/api/permission_management.php?action=get_role_permissions&role_id=' + roleId)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                let html = '';
                data.data.forEach(perm => {
                    html += `<div class="mb-2">
                        <span class="badge bg-success">✓</span>
                        <strong>${escapeHtml(perm.name)}</strong>
                        <div style="font-size: 12px; color: #666;">
                            ${escapeHtml(perm.description)}
                        </div>
                    </div>`;
                });
                permList.innerHTML = html;
            } else {
                permList.innerHTML = '<div class="text-muted">Vai trò này không có quyền nào được cấp</div>';
            }
        })
        .catch(error => {
            permList.innerHTML = '<div class="text-danger">Lỗi khi tải quyền hạn</div>';
            console.error('Error:', error);
        });
}

// Hàm tạo role mới
function createNewRole() {
    const roleName = document.getElementById('roleName').value.trim();
    const roleDesc = document.getElementById('roleDesc').value.trim();
    
    if (!roleName) {
        alert('Vui lòng nhập tên vai trò');
        return;
    }
    
    const formData = new FormData();
    formData.append('name', roleName);
    formData.append('description', roleDesc);
    
    fetch('../../backend/api/permission_management.php?action=create_role', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Tạo vai trò thành công!');
            // Reset form
            document.getElementById('createRoleForm').reset();
            // Đóng modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('createRoleModal'));
            modal.hide();
            // Reload trang
            window.location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Lỗi khi tạo vai trò: ' + error);
        console.error('Error:', error);
    });
}

// Hàm xóa role
function deleteRole(roleId) {
    if (!confirm('Bạn có chắc muốn xóa vai trò này? Thao tác này không thể hoàn tác.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('role_id', roleId);
    
    fetch('../../backend/api/permission_management.php?action=delete_role', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Xóa vai trò thành công!');
            window.location.reload();
        } else {
            alert('Lỗi: ' + data.message);
        }
    })
    .catch(error => {
        alert('Lỗi khi xóa vai trò: ' + error);
        console.error('Error:', error);
    });
}

// Xử lý form update permissions
document.addEventListener('DOMContentLoaded', function() {
    const updatePermForm = document.getElementById('updatePermissionsForm');
    if (updatePermForm) {
        updatePermForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Gửi qua API
            fetch('../../backend/api/permission_management.php?action=update_role_permissions', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    // Reload trang để thấy thay đổi
                    window.location.reload();
                } else {
                    alert('Lỗi: ' + data.message);
                }
            })
            .catch(error => {
                alert('Lỗi: ' + error);
                console.error('Error:', error);
            });
        });
    }
});

// Hàm escape HTML để tránh XSS
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
