<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

$page_title = "Chỉnh sửa bài viết blog";

// Kiểm tra ID bài viết
$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($post_id <= 0) {
    $_SESSION['error_message'] = "ID bài viết không hợp lệ!";
    header("Location: manage_blog.php");
    exit();
}

// Lấy thông tin bài viết
$post_query = "SELECT * FROM blog_posts WHERE id = ?";
$post_stmt = $conn->prepare($post_query);
$post_stmt->bind_param("i", $post_id);
$post_stmt->execute();
$post_result = $post_stmt->get_result();

if ($post_result->num_rows === 0) {
    $_SESSION['error_message'] = "Không tìm thấy bài viết!";
    header("Location: manage_blog.php");
    exit();
}

$post = $post_result->fetch_assoc();
$post_stmt->close();

// Lấy danh sách danh mục
$categories_query = "SELECT id, name FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Xử lý yêu cầu cập nhật bài viết
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu từ form
    $title = trim($_POST['title'] ?? '');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $tags = trim($_POST['tags'] ?? '');
    $updated_at = date('Y-m-d H:i:s');

    // Kiểm tra dữ liệu
    if (empty($title) || empty($content) || empty($category_id)) {
        $_SESSION['error_message'] = "Vui lòng điền đầy đủ thông tin bắt buộc.";
    } else {
        // Xử lý upload ảnh
        $image_url = $post['image_url'];
        
        if (!empty($_FILES['image']['name'])) {
            $upload_dir = __DIR__ . '/../../frontend/assets/images/uploads/blog/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $upload_name = time() . '-' . basename($_FILES['image']['name']);
            $upload_path = $upload_dir . $upload_name;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Xóa ảnh cũ nếu có
                if (!empty($post['image_url']) && strpos($post['image_url'], '/frontend/assets/images/uploads/') === 0) {
                    $old_image_path = __DIR__ . '/../../' . ltrim($post['image_url'], '/');
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                $image_url = '/frontend/assets/images/uploads/blog/' . $upload_name;
            } else {
                $_SESSION['error_message'] = "Lỗi khi upload hình ảnh.";
                header("Location: sua_bai_viet.php?id=$post_id");
                exit();
            }
        }

        // Cập nhật bài viết trong cơ sở dữ liệu
        $sql = "UPDATE blog_posts SET 
                title = ?, 
                excerpt = ?, 
                content = ?, 
                image_url = ?, 
                author = ?, 
                category_id = ?,
                tags = ?,
                updated_at = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssissi", $title, $excerpt, $content, $image_url, $author, $category_id, $tags, $updated_at, $post_id);

        if ($stmt->execute()) {
            // Nếu danh mục thay đổi, cập nhật số lượng bài viết
            if ($category_id != $post['category_id']) {
                // Giảm số lượng bài viết ở danh mục cũ
                $update_old = "UPDATE blog_categories SET post_count = post_count - 1 WHERE id = ?";
                $update_old_stmt = $conn->prepare($update_old);
                $update_old_stmt->bind_param("i", $post['category_id']);
                $update_old_stmt->execute();
                $update_old_stmt->close();
                
                // Tăng số lượng bài viết ở danh mục mới
                $update_new = "UPDATE blog_categories SET post_count = post_count + 1 WHERE id = ?";
                $update_new_stmt = $conn->prepare($update_new);
                $update_new_stmt->bind_param("i", $category_id);
                $update_new_stmt->execute();
                $update_new_stmt->close();
            }

            $_SESSION['success_message'] = "Cập nhật bài viết thành công!";
            header("Location: manage_blog.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Lỗi khi cập nhật bài viết: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Hiển thị giao diện
include '../../frontend/pages/header.php';
?>

<!-- Tiêu đề trang -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?php echo $page_title; ?></h1>
</div>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Form chỉnh sửa bài viết -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Chỉnh sửa bài viết</h6>
        <div>
            <a href="manage_blog.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Quay lại
            </a>
            <a href="../../frontend/blog/post.php?id=<?php echo $post_id; ?>" class="btn btn-info btn-sm" target="_blank">
                <i class="fas fa-eye"></i> Xem bài viết
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="title" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="excerpt" class="form-label">Đoạn trích</label>
                <textarea class="form-control" id="excerpt" name="excerpt" rows="3"><?php echo htmlspecialchars($post['excerpt']); ?></textarea>
                <small class="text-muted">Đoạn trích ngắn sẽ hiển thị ở trang danh sách bài viết</small>
            </div>
            <div class="mb-3">
                <label for="content" class="form-label">Nội dung <span class="text-danger">*</span></label>
                <textarea class="form-control" id="content" name="content" rows="10" required><?php echo htmlspecialchars($post['content']); ?></textarea>
            </div>
            <div class="mb-3">
                <label for="image" class="form-label">Hình ảnh minh họa</label>
                <?php if (!empty($post['image_url'])): ?>
                    <div class="mb-2">
                        <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="Hình ảnh hiện tại" class="img-thumbnail" style="max-height: 200px;">
                        <p class="text-muted">Hình ảnh hiện tại</p>
                    </div>
                <?php endif; ?>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                <small class="text-muted">Để trống nếu không muốn thay đổi hình ảnh</small>
            </div>
            <div class="mb-3">
                <label for="author" class="form-label">Tác giả</label>
                <input type="text" class="form-control" id="author" name="author" value="<?php echo htmlspecialchars($post['author']); ?>">
            </div>
            <div class="mb-3">
                <label for="category_id" class="form-label">Danh mục <span class="text-danger">*</span></label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">-- Chọn danh mục --</option>
                    <?php 
                    mysqli_data_seek($categories_result, 0);
                    while ($cat = mysqli_fetch_assoc($categories_result)): 
                    ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($post['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="tags" class="form-label">Thẻ</label>
                <input type="text" class="form-control" id="tags" name="tags" value="<?php echo htmlspecialchars($post['tags'] ?? ''); ?>" placeholder="Nhập các thẻ, cách nhau bởi dấu phẩy">
                <small class="text-muted">Ví dụ: phòng trọ, giá rẻ, quận 1</small>
            </div>
            <div class="mb-3">
                <label class="form-label">Thông tin thêm</label>
                <div class="row">
                    <div class="col-md-4">
                        <p><strong>Ngày tạo:</strong> <?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></p>
                    </div>
                    <div class="col-md-4">
                        <p><strong>Lần cập nhật cuối:</strong> <?php echo !empty($post['updated_at']) ? date('d/m/Y H:i', strtotime($post['updated_at'])) : 'Chưa cập nhật'; ?></p>
                    </div>
                    <div class="col-md-4">
                        <p><strong>Lượt xem:</strong> <?php echo $post['views']; ?></p>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Cập nhật bài viết</button>
        </form>
    </div>
</div>

<!-- Tích hợp CKEditor cho trình soạn thảo nội dung -->
<script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
<script>
    CKEDITOR.replace('content', {
        height: 400,
        filebrowserUploadUrl: '../../backend/api/upload_image.php',
        filebrowserUploadMethod: 'form'
    });
</script>

<?php include '../../frontend/pages/footer.php'; ?>