<?php 
session_start();
require_once __DIR__ . '/../config/config.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

// Kiểm tra và tạo bảng blog_api_keys nếu chưa tồn tại
$check_table_sql = "SHOW TABLES LIKE 'blog_api_keys'";
$check_table_result = $conn->query($check_table_sql);

if ($check_table_result->num_rows == 0) {
    // Bảng chưa tồn tại, tạo mới
    $create_table_sql = "CREATE TABLE blog_api_keys (
        id INT(11) NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        api_key VARCHAR(255) NOT NULL,
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT(11) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY (api_key)
    )";
    
    if (!$conn->query($create_table_sql)) {
        $_SESSION['error_message'] = "Lỗi khi tạo bảng API keys: " . $conn->error;
    }
}

$page_title = "Quản lý Blog";

// Xử lý các hành động
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Xử lý xóa bài viết
if ($action == 'delete' && $id > 0) {
    // Lấy thông tin bài viết trước khi xóa
    $get_sql = "SELECT category_id, image_url FROM blog_posts WHERE id = ?";
    $get_stmt = $conn->prepare($get_sql);
    $get_stmt->bind_param("i", $id);
    $get_stmt->execute();
    $result = $get_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $post = $result->fetch_assoc();
        $category_id = $post['category_id'];
        $image_url = $post['image_url'];
        
        // Xóa bài viết
        $sql = "DELETE FROM blog_posts WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Cập nhật số lượng bài viết trong danh mục
            $update_sql = "UPDATE blog_categories SET post_count = post_count - 1 WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("i", $category_id);
            $update_stmt->execute();
            
            // Xóa file ảnh nếu là ảnh upload
            if (!empty($image_url) && strpos($image_url, '/frontend/assets/images/uploads/') === 0) {
                $file_path = __DIR__ . '/../../' . ltrim($image_url, '/');
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            $_SESSION['success_message'] = "Xóa bài viết thành công!";
        } else {
            $_SESSION['error_message'] = "Lỗi khi xóa bài viết: " . $stmt->error;
        }
    } else {
        $_SESSION['error_message'] = "Không tìm thấy bài viết!";
    }
    
    header("Location: manage_blog.php");
    exit();
}

// Xử lý xóa danh mục
if ($action == 'delete_category' && $id > 0) {
    // Kiểm tra xem danh mục có bài viết không
    $check_sql = "SELECT COUNT(*) as post_count FROM blog_posts WHERE category_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $post_count = $check_result->fetch_assoc()['post_count'];
    
    if ($post_count > 0) {
        $_SESSION['error_message'] = "Không thể xóa danh mục vì có $post_count bài viết thuộc danh mục này!";
    } else {
        $sql = "DELETE FROM blog_categories WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Xóa danh mục thành công!";
        } else {
            $_SESSION['error_message'] = "Lỗi khi xóa danh mục: " . $stmt->error;
        }
    }
    
    header("Location: manage_blog.php?action=categories");
    exit();
}

// Lấy danh sách danh mục
function getCategories() {
    global $conn;
    $sql = "SELECT * FROM blog_categories ORDER BY name";
    $result = $conn->query($sql);
    $categories = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    
    return $categories;
}

// Lấy danh sách bài viết
function getPosts($page = 1, $limit = 10, $search = '', $category = 0) {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    
    $where = [];
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $where[] = "(p.title LIKE ? OR p.content LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= 'ss';
    }
    
    if ($category > 0) {
        $where[] = "p.category_id = ?";
        $params[] = $category;
        $types .= 'i';
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : '';
    
    $sql = "SELECT p.*, c.name as category_name 
            FROM blog_posts p 
            LEFT JOIN blog_categories c ON p.category_id = c.id 
            $whereClause 
            ORDER BY p.created_at DESC 
            LIMIT ?, ?";
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $params[] = $offset;
        $params[] = $limit;
        $types .= 'ii';
        
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param('ii', $offset, $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $posts = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $posts[] = $row;
        }
    }
    
    return $posts;
}

// Đếm tổng số bài viết
function countPosts($search = '', $category = 0) {
    global $conn;
    
    $where = [];
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $where[] = "(p.title LIKE ? OR p.content LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= 'ss';
    }
    
    if ($category > 0) {
        $where[] = "p.category_id = ?";
        $params[] = $category;
        $types .= 'i';
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : '';
    
    $sql = "SELECT COUNT(*) as total FROM blog_posts p $whereClause";
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['total'];
}

// Lấy API keys
function getApiKeys() {
    global $conn;
    $sql = "SELECT * FROM blog_api_keys ORDER BY name";
    $result = $conn->query($sql);
    $api_keys = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $api_keys[] = $row;
        }
    }
    
    return $api_keys;
}

// Xử lý thêm API key mới
if ($action == 'add_api_key' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $api_key = bin2hex(random_bytes(16));
    
    if (empty($name)) {
        $_SESSION['error_message'] = "Tên API key không được để trống!";
    } else {
        $sql = "INSERT INTO blog_api_keys (name, api_key, created_by) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $name, $api_key, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Thêm API key thành công!";
        } else {
            $_SESSION['error_message'] = "Lỗi khi thêm API key: " . $stmt->error;
        }
    }
    
    header("Location: manage_blog.php?action=api_keys");
    exit();
}

// Xử lý xóa API key
if ($action == 'delete_api_key' && $id > 0) {
    $sql = "DELETE FROM blog_api_keys WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Xóa API key thành công!";
    } else {
        $_SESSION['error_message'] = "Lỗi khi xóa API key: " . $stmt->error;
    }
    
    header("Location: manage_blog.php?action=api_keys");
    exit();
}

// Xử lý thêm danh mục mới
if ($action == 'add_category' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (empty($name)) {
        $_SESSION['error_message'] = "Tên danh mục không được để trống!";
    } else {
        $sql = "INSERT INTO blog_categories (name, description) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $description);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Thêm danh mục thành công!";
        } else {
            $_SESSION['error_message'] = "Lỗi khi thêm danh mục: " . $stmt->error;
        }
    }
    
    header("Location: manage_blog.php?action=categories");
    exit();
}

// Hiển thị giao diện
include '../../frontend/pages/header.php';
?>

<!-- Tiêu đề trang -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Menu điều hướng -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo ($action == 'list') ? 'active' : ''; ?>" href="manage_blog.php">Bài viết</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo ($action == 'categories') ? 'active' : ''; ?>" href="manage_blog.php?action=categories">Danh mục</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo ($action == 'api_keys') ? 'active' : ''; ?>" href="manage_blog.php?action=api_keys">API Keys</a>
    </li>
</ul>

<?php if ($action == 'list'): ?>
    <!-- Danh sách bài viết -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Danh sách bài viết</h6>
            <a href="add_blog_post.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Thêm bài viết mới
            </a>
        </div>
        <div class="card-body">
            <!-- Bộ lọc -->
            <form method="GET" class="mb-4">
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="search" class="form-label">Tìm kiếm</label>
                            <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="category" class="form-label">Danh mục</label>
                            <select class="form-select" id="category" name="category">
                                <option value="0">Tất cả danh mục</option>
                                <?php foreach (getCategories() as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">Lọc</button>
                        <a href="manage_blog.php" class="btn btn-secondary ms-2">Đặt lại</a>
                    </div>
                </div>
            </form>
            
            <!-- Bảng danh sách bài viết -->
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tiêu đề</th>
                            <th>Danh mục</th>
                            <th>Tác giả</th>
                            <th>Ngày tạo</th>
                            <th>Lượt xem</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
                        $search = $_GET['search'] ?? '';
                        $category = isset($_GET['category']) ? intval($_GET['category']) : 0;
                        $posts = getPosts($page, 10, $search, $category);
                        
                        if (count($posts) > 0):
                            foreach ($posts as $post):
                        ?>
                        <tr>
                            <td><?php echo $post['id']; ?></td>
                            <td>
                                <?php echo htmlspecialchars($post['title']); ?>
                                <?php if (!empty($post['image_url'])): ?>
                                    <span class="badge bg-info text-white">Có ảnh</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($post['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($post['author']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></td>
                            <td><?php echo $post['views']; ?></td>
                            <td>
                                <a href="edit_blog_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="manage_blog.php?action=delete&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa bài viết này?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <a href="../../frontend/blog/post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php
                            endforeach;
                        else:
                        ?>
                        <tr>
                            <td colspan="7" class="text-center">Không có bài viết nào</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Phân trang -->
            <?php
            $total_posts = countPosts($search, $category);
            $total_pages = ceil($total_posts / 10);
            
            if ($total_pages > 1):
            ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="manage_blog.php?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>">
                                Trước
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="manage_blog.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="manage_blog.php?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category; ?>">
                                Tiếp
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($action == 'categories'): ?>
    <!-- Quản lý danh mục -->
    <div class="row">
        <div class="col-md-4">
            <!-- Form thêm danh mục -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Thêm danh mục mới</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="manage_blog.php?action=add_category">
                        <div class="mb-3">
                            <label for="name" class="form-label">Tên danh mục</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Mô tả</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Thêm danh mục</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <!-- Danh sách danh mục -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Danh sách danh mục</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tên danh mục</th>
                                    <th>Mô tả</th>
                                    <th>Số bài viết</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $categories = getCategories();
                                
                                if (count($categories) > 0):
                                    foreach ($categories as $category):
                                ?>
                                <tr>
                                    <td><?php echo $category['id']; ?></td>
                                    <td><?php echo htmlspecialchars($category['name']); ?></td>
                                    <td><?php echo htmlspecialchars($category['description']); ?></td>
                                    <td><?php echo $category['post_count']; ?></td>
                                    <td>
                                        <a href="manage_blog.php?action=delete_category&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
                                    endforeach;
                                else:
                                ?>
                                <tr>
                                    <td colspan="5" class="text-center">Không có danh mục nào</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($action == 'api_keys'): ?>
    <!-- Quản lý API keys -->
    <div class="row">
        <div class="col-md-4">
            <!-- Form thêm API key -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Thêm API key mới</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="manage_blog.php?action=add_api_key">
                        <div class="mb-3">
                            <label for="name" class="form-label">Tên API key</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Tạo API key</button>
                    </form>
                </div>
            </div>
            
            <!-- Hướng dẫn sử dụng API -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Hướng dẫn sử dụng API</h6>
                </div>
                <div class="card-body">
                    <h5>Xác thực</h5>
                    <p>Thêm header <code>X-Api-Key</code> với giá trị là API key của bạn.</p>
                    
                    <h5>Endpoints</h5>
                    <ul>
                        <li><code>GET /backend/api/blog_api.php?action=posts</code> - Lấy danh sách bài viết</li>
                        <li><code>GET /backend/api/blog_api.php?action=post&id=1</code> - Lấy chi tiết bài viết</li>
                        <li><code>GET /backend/api/blog_api.php?action=categories</code> - Lấy danh sách danh mục</li>
                        <li><code>POST /backend/api/blog_api.php?action=create</code> - Tạo bài viết mới</li>
                        <li><code>PUT /backend/api/blog_api.php?id=1</code> - Cập nhật bài viết</li>
                        <li><code>DELETE /backend/api/blog_api.php?id=1</code> - Xóa bài viết</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <!-- Danh sách API keys -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Danh sách API keys</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tên</th>
                                    <th>API Key</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày tạo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $api_keys = getApiKeys();
                                
                                if (count($api_keys) > 0):
                                    foreach ($api_keys as $key):
                                ?>
                                <tr>
                                    <td><?php echo $key['id']; ?></td>
                                    <td><?php echo htmlspecialchars($key['name']); ?></td>
                                    <td>
                                        <div class="input-group">
                                            <input type="text" class="form-control form-control-sm" value="<?php echo $key['api_key']; ?>" id="api-key-<?php echo $key['id']; ?>" readonly>
                                            <button class="btn btn-sm btn-outline-secondary" type="button" onclick="copyApiKey(<?php echo $key['id']; ?>)">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($key['active']): ?>
                                            <span class="badge bg-success">Kích hoạt</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Vô hiệu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($key['created_at'])); ?></td>
                                    <td>
                                        <a href="manage_blog.php?action=delete_api_key&id=<?php echo $key['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa API key này?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
                                    endforeach;
                                else:
                                ?>
                                <tr>
                                    <td colspan="6" class="text-center">Không có API key nào</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
function copyApiKey(id) {
    var copyText = document.getElementById("api-key-" + id);
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    
    alert("Đã sao chép API key!");
}
</script>

<?php include '../../frontend/pages/footer.php'; ?>
