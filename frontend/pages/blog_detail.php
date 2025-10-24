<?php
// Khởi động phiên làm việc
session_start();

// Bao gồm file cấu hình kết nối CSDL
require_once __DIR__ . '/../../backend/config/config.php';

// Kiểm tra ID bài viết
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ./blog.php");
    exit();
}

$post_id = intval($_GET['id']);

// Lấy thông tin chi tiết bài viết
$post_query = "SELECT bp.*, bc.name AS category_name 
               FROM blog_posts bp
               LEFT JOIN blog_categories bc ON bp.category_id = bc.id
               WHERE bp.id = ?";
$stmt = $conn->prepare($post_query);
$stmt->bind_param("i", $post_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Bài viết không tồn tại
    header("Location: ./blog.php");
    exit();
}

$post = $result->fetch_assoc();
$stmt->close();

// Xử lý tiêu đề và nội dung để đảm bảo hiển thị đúng
$post['title'] = htmlspecialchars_decode($post['title']);
$post['content'] = htmlspecialchars_decode($post['content']);
$post['excerpt'] = htmlspecialchars_decode($post['excerpt']);

// Tăng lượt xem cho bài viết
// Kiểm tra xem cột views có tồn tại không
$check_column_query = "SHOW COLUMNS FROM blog_posts LIKE 'views'";
$column_result = mysqli_query($conn, $check_column_query);

if (mysqli_num_rows($column_result) > 0) {
    // Cột views tồn tại, thực hiện cập nhật
    $update_views = "UPDATE blog_posts SET views = views + 1 WHERE id = ?";
    $stmt = $conn->prepare($update_views);
    if ($stmt) {
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $stmt->close();
    }
} else {
    // Cột views không tồn tại, có thể thêm cột hoặc bỏ qua
    // Bỏ qua trong trường hợp này
}

// Lấy danh sách bài viết liên quan (cùng danh mục)
$related_posts_query = "SELECT id, title, image_url, created_at 
                        FROM blog_posts 
                        WHERE category_id = ? AND id != ? 
                        ORDER BY created_at DESC 
                        LIMIT 3";
$stmt = $conn->prepare($related_posts_query);
$stmt->bind_param("ii", $post['category_id'], $post_id);
$stmt->execute();
$related_posts_result = $stmt->get_result();
$stmt->close();

// Kiểm tra xem bảng blog_comments có tồn tại không
$table_exists = false;
$check_table_query = "SHOW TABLES LIKE 'blog_comments'";
$table_result = mysqli_query($conn, $check_table_query);
if (mysqli_num_rows($table_result) > 0) {
    $table_exists = true;
    
    // Lấy danh sách bình luận
    $comments_query = "SELECT * FROM blog_comments WHERE post_id = ? ORDER BY created_at DESC";
    $stmt = $conn->prepare($comments_query);
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $comments_result = $stmt->get_result();
    $stmt->close();
}

// Tùy chỉnh tiêu đề trang
$page_title = $post['title'] . " - Homeseeker";

// Include header
include './header.php';
?>

<!-- Banner trang chi tiết bài viết -->
<section class="page-title" style="position: relative; background-color: rgba(0,0,0,0.7); color: white; padding: 100px 0; text-align: center; background-image: url('<?php echo !empty($post['image_url']) ? htmlspecialchars($post['image_url']) : '../../frontend/assets/images/anhbanner.jpg'; ?>'); background-size: cover; background-position: center; background-blend-mode: darken;">
    <div class="container position-relative z-1">
        <h1 class="display-4 mb-3 fw-bold"><?php echo $post['title']; ?></h1>
        <div class="blog-meta text-white">
            <span class="me-3"><i class="far fa-user me-1"></i> <?php echo htmlspecialchars($post['author']); ?></span>
            <span class="me-3"><i class="far fa-calendar me-1"></i> <?php echo date('d/m/Y', strtotime($post['created_at'])); ?></span>
            <span class="me-3"><i class="far fa-folder me-1"></i> <?php echo htmlspecialchars($post['category_name']); ?></span>
            <span><i class="far fa-comments me-1"></i> <?php echo $post['comments_count']; ?> Bình luận</span>
        </div>
    </div>
</section>

<!-- Nội dung bài viết -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <!-- Nội dung chính -->
            <div class="col-lg-8">
                <div class="blog-detail-content bg-white p-4 rounded shadow-sm">
                    <?php if ($post['image_url'] && strpos($post['content'], $post['image_url']) === false): ?>
                        <img src="<?php echo htmlspecialchars($post['image_url']); ?>" class="img-fluid rounded mb-4 w-100" alt="<?php echo $post['title']; ?>">
                    <?php endif; ?>
                    
                    <!-- Đoạn trích -->
                    <div class="blog-excerpt mb-4 p-3 bg-light rounded">
                        <p class="lead fst-italic text-muted"><?php echo $post['excerpt']; ?></p>
                    </div>
                    
                    <!-- Nội dung chính -->
                    <div class="blog-content">
                        <?php echo $post['content']; ?>
                    </div>
                    
                    <!-- Tags và chia sẻ -->
                    <div class="blog-footer mt-5">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="blog-tags">
                                    <strong><i class="fas fa-tags me-1"></i> Tags:</strong>
                                    <a href="#" class="badge bg-light text-dark ms-1">Phòng trọ</a>
                                    <a href="#" class="badge bg-light text-dark ms-1">Kinh nghiệm</a>
                                    <a href="#" class="badge bg-light text-dark ms-1">Mẹo vặt</a>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="blog-share">
                                    <strong><i class="fas fa-share-alt me-1"></i> Chia sẻ:</strong>
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" class="btn btn-sm btn-primary ms-1"><i class="fab fa-facebook-f"></i></a>
                                    <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($post['title']); ?>" target="_blank" class="btn btn-sm btn-info ms-1"><i class="fab fa-twitter"></i></a>
                                    <a href="https://pinterest.com/pin/create/button/?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&media=<?php echo urlencode($post['image_url']); ?>&description=<?php echo urlencode($post['title']); ?>" target="_blank" class="btn btn-sm btn-danger ms-1"><i class="fab fa-pinterest"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Bài viết liên quan -->
                <div class="related-posts mt-5">
                    <h4 class="mb-4 border-bottom pb-2"><i class="fas fa-newspaper me-2"></i>Bài viết liên quan</h4>
                    <div class="row">
                        <?php 
                        $related_count = 0;
                        while ($related = mysqli_fetch_assoc($related_posts_result)): 
                            $related_count++;
                        ?>
                            <div class="col-md-4 mb-4">
                                <div class="card h-100 shadow-sm hover-shadow">
                                    <img src="<?php echo htmlspecialchars($related['image_url'] ?? '../assets/images/placeholder/300x200.jpg'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($related['title']); ?>" style="height: 160px; object-fit: cover;">
                                    <div class="card-body">
                                        <h6 class="card-title"><a href="./blog_detail.php?id=<?php echo $related['id']; ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars_decode(htmlspecialchars($related['title'])); ?></a></h6>
                                        <div class="small text-muted">
                                            <i class="far fa-calendar-alt me-1"></i> <?php echo date('d/m/Y', strtotime($related['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <?php if ($related_count === 0): ?>
                            <div class="col-12">
                                <div class="alert alert-info">
                                    Không có bài viết liên quan.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($table_exists): ?>
                <!-- Phần bình luận -->
                <div class="blog-comments mt-5">
                    <h4 class="mb-4 border-bottom pb-2"><i class="far fa-comments me-2"></i><?php echo $comments_result->num_rows; ?> Bình luận</h4>
                    
                    <?php if ($comments_result->num_rows > 0): ?>
                        <?php while ($comment = mysqli_fetch_assoc($comments_result)): ?>
                            <div class="comment mb-4 p-3 border-start border-4 border-primary bg-light rounded">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="../assets/images/avatar.jpg" class="rounded-circle" width="60" height="60" alt="User">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($comment['name']); ?></h6>
                                        <div class="text-muted small mb-2"><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></div>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-light">
                            <p class="mb-0">Chưa có bình luận nào. Hãy là người đầu tiên bình luận!</p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Form bình luận -->
                    <div class="comment-form mt-5 bg-light p-4 rounded">
                        <h4 class="mb-4"><i class="far fa-paper-plane me-2"></i>Để lại bình luận</h4>
                        <form action="../../backend/baiviet/add_comment.php" method="POST">
                            <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">Họ tên</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="content" class="form-label">Nội dung</label>
                                <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Gửi bình luận</button>
                        </form>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mt-5">
                    <p class="mb-0"><i class="fas fa-info-circle me-2"></i>Chức năng bình luận hiện đang được phát triển.</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Thanh bên -->
            <div class="col-lg-4">
                <!-- Tìm kiếm -->
                <div class="blog-sidebar bg-white p-4 rounded shadow-sm mb-4">
                    <h5 class="sidebar-title border-bottom pb-2 mb-3"><i class="fas fa-search me-2"></i>Tìm kiếm</h5>
                    <form action="./blog_search.php" method="GET">
                        <div class="input-group">
                            <input type="text" class="form-control" name="keyword" placeholder="Tìm kiếm bài viết...">
                            <button class="btn btn-warning" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Thông tin tác giả -->
                <div class="blog-sidebar bg-white p-4 rounded shadow-sm mb-4">
                    <h5 class="sidebar-title border-bottom pb-2 mb-3"><i class="fas fa-user-edit me-2"></i>Về tác giả</h5>
                    <div class="author-box text-center">
                        <img src="../assets/images/author.jpg" class="rounded-circle mx-auto d-block mb-3" width="100" height="100" alt="Author">
                        <h6 class="mb-1"><?php echo htmlspecialchars($post['author']); ?></h6>
                        <p class="text-muted small mb-3">Chuyên gia tư vấn phòng trọ</p>
                        <div class="social-links">
                            <a href="#" class="btn btn-sm btn-outline-primary me-1"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="btn btn-sm btn-outline-info me-1"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="btn btn-sm btn-outline-danger"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                </div>
                
                <!-- Danh mục -->
                <div class="blog-sidebar bg-white p-4 rounded shadow-sm mb-4">
                    <h5 class="sidebar-title border-bottom pb-2 mb-3"><i class="fas fa-folder-open me-2"></i>Danh mục</h5>
                    <ul class="list-group list-group-flush">
                        <?php
                        $categories_query = "SELECT name, post_count FROM blog_categories ORDER BY name";
                        $categories_result = mysqli_query($conn, $categories_query);
                        $has_categories = false;
                        
                        while ($category = mysqli_fetch_assoc($categories_result)):
                            $has_categories = true;
                        ?>
                        <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0">
                            <a href="./blog_category.php?name=<?php echo urlencode($category['name']); ?>" class="text-dark text-decoration-none">
                                <i class="fas fa-angle-right me-2 text-primary"></i><?php echo htmlspecialchars($category['name']); ?>
                            </a>
                            <span class="badge bg-warning rounded-pill"><?php echo $category['post_count']; ?></span>
                        </li>
                        <?php endwhile; ?>
                        
                        <?php if (!$has_categories): ?>
                        <li class="list-group-item bg-transparent px-0">
                            <div class="text-muted">Chưa có danh mục nào.</div>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Bài viết mới nhất -->
                <div class="blog-sidebar bg-white p-4 rounded shadow-sm">
                    <h5 class="sidebar-title border-bottom pb-2 mb-3"><i class="fas fa-newspaper me-2"></i>Bài viết mới nhất</h5>
                    <?php
                    $latest_posts_query = "SELECT id, title, image_url, created_at FROM blog_posts ORDER BY created_at DESC LIMIT 5";
                    $latest_posts_result = mysqli_query($conn, $latest_posts_query);
                    $has_latest_posts = false;
                    
                    while ($latest = mysqli_fetch_assoc($latest_posts_result)):
                        $has_latest_posts = true;
                    ?>
                    <div class="recent-post mb-3 pb-3 border-bottom">
                        <div class="row g-0">
                            <div class="col-4">
                                <img src="<?php echo htmlspecialchars($latest['image_url'] ?? '../assets/images/placeholder/80x80.jpg'); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($latest['title']); ?>" style="height: 70px; width: 100%; object-fit: cover;">
                            </div>
                            <div class="col-8 ps-3">
                                <h6 class="recent-post-title mb-1" style="font-size: 0.9rem;">
                                    <a href="./blog_detail.php?id=<?php echo $latest['id']; ?>" class="text-decoration-none text-dark"><?php echo htmlspecialchars_decode(htmlspecialchars($latest['title'])); ?></a>
                                </h6>
                                <div class="recent-post-date small text-muted">
                                    <i class="far fa-calendar-alt me-1"></i> <?php echo date('d/m/Y', strtotime($latest['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    
                    <?php if (!$has_latest_posts): ?>
                    <div class="text-muted">Chưa có bài viết nào.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
// Đóng kết nối CSDL
mysqli_close($conn);

// Include footer
include './footer.php';
?> 