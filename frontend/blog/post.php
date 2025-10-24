<?php
session_start();
require_once __DIR__ . '/../../backend/config/config.php';

// Kiểm tra ID bài viết
$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($post_id <= 0) {
    header("Location: index.php");
    exit();
}

// Lấy thông tin bài viết
$post_query = "SELECT p.*, c.name as category_name 
               FROM blog_posts p 
               LEFT JOIN blog_categories c ON p.category_id = c.id 
               WHERE p.id = ?";
$post_stmt = $conn->prepare($post_query);
$post_stmt->bind_param("i", $post_id);
$post_stmt->execute();
$post_result = $post_stmt->get_result();

if ($post_result->num_rows === 0) {
    header("Location: index.php");
    exit();
}

$post = $post_result->fetch_assoc();
$post_stmt->close();

// Cập nhật lượt xem
$update_view = "UPDATE blog_posts SET views = views + 1 WHERE id = ?";
$update_stmt = $conn->prepare($update_view);
$update_stmt->bind_param("i", $post_id);
$update_stmt->execute();
$update_stmt->close();

// Lấy bài viết liên quan cùng danh mục
$related_query = "SELECT id, title, excerpt, image_url, created_at 
                 FROM blog_posts 
                 WHERE category_id = ? AND id != ? 
                 ORDER BY created_at DESC 
                 LIMIT 3";
$related_stmt = $conn->prepare($related_query);
$related_stmt->bind_param("ii", $post['category_id'], $post_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();
$related_posts = [];
while ($related = $related_result->fetch_assoc()) {
    $related_posts[] = $related;
}
$related_stmt->close();

// Xử lý bình luận nếu người dùng đã đăng nhập
$comment_success = false;
$comment_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment']) && isset($_SESSION['user_id'])) {
    $comment_content = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];
    
    if (!empty($comment_content)) {
        $comment_query = "INSERT INTO blog_comments (post_id, user_id, content, created_at) VALUES (?, ?, ?, NOW())";
        $comment_stmt = $conn->prepare($comment_query);
        $comment_stmt->bind_param("iis", $post_id, $user_id, $comment_content);
        
        if ($comment_stmt->execute()) {
            $comment_success = true;
        } else {
            $comment_error = "Không thể đăng bình luận. Vui lòng thử lại sau.";
        }
        $comment_stmt->close();
    } else {
        $comment_error = "Bình luận không được để trống.";
    }
}

// Lấy danh sách bình luận
$comments_query = "SELECT c.*, u.username, u.avatar 
                  FROM blog_comments c 
                  JOIN users u ON c.user_id = u.id 
                  WHERE c.post_id = ? 
                  ORDER BY c.created_at DESC";
$comments_stmt = $conn->prepare($comments_query);
$comments_stmt->bind_param("i", $post_id);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();
$comments = [];
while ($comment = $comments_result->fetch_assoc()) {
    $comments[] = $comment;
}
$comments_stmt->close();

// Chuyển đổi chuỗi tags thành mảng
$tags = !empty($post['tags']) ? explode(',', $post['tags']) : [];

// Thiết lập tiêu đề trang
$page_title = $post['title'] . " - Blog Homeseeker";

// Hiển thị giao diện
include '../pages/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="row">
        <!-- Nội dung bài viết -->
        <div class="col-lg-8">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/">Trang chủ</a></li>
                    <li class="breadcrumb-item"><a href="index.php">Blog</a></li>
                    <li class="breadcrumb-item"><a href="category.php?id=<?php echo $post['category_id']; ?>"><?php echo htmlspecialchars($post['category_name']); ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($post['title']); ?></li>
                </ol>
            </nav>

            <article class="blog-post">
                <h1 class="blog-post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                
                <div class="blog-post-meta text-muted mb-4">
                    <span><i class="far fa-calendar-alt"></i> <?php echo date('d/m/Y', strtotime($post['created_at'])); ?></span>
                    <span class="ms-3"><i class="far fa-user"></i> <?php echo htmlspecialchars($post['author']); ?></span>
                    <span class="ms-3"><i class="far fa-folder"></i> <?php echo htmlspecialchars($post['category_name']); ?></span>
                    <span class="ms-3"><i class="far fa-eye"></i> <?php echo number_format($post['views']); ?> lượt xem</span>
                </div>

                <?php if (!empty($post['image_url'])): ?>
                <div class="blog-post-image mb-4">
                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" class="img-fluid rounded">
                </div>
                <?php endif; ?>

                <?php if (!empty($post['excerpt'])): ?>
                <div class="blog-post-excerpt mb-4">
                    <p class="lead"><?php echo htmlspecialchars($post['excerpt']); ?></p>
                    <hr>
                </div>
                <?php endif; ?>

                <div class="blog-post-content">
                    <?php echo $post['content']; ?>
                </div>

                <?php if (!empty($tags)): ?>
                <div class="blog-post-tags mt-4">
                    <h5>Thẻ:</h5>
                    <div>
                        <?php foreach ($tags as $tag): ?>
                            <a href="tag.php?tag=<?php echo urlencode(trim($tag)); ?>" class="badge bg-secondary text-decoration-none link-light"><?php echo htmlspecialchars(trim($tag)); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="blog-post-share mt-4">
                    <h5>Chia sẻ:</h5>
                    <div class="d-flex">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" class="btn btn-primary me-2" target="_blank"><i class="fab fa-facebook-f"></i> Facebook</a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($post['title']); ?>" class="btn btn-info me-2" target="_blank"><i class="fab fa-twitter"></i> Twitter</a>
                        <a href="mailto:?subject=<?php echo urlencode($post['title']); ?>&body=<?php echo urlencode('https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" class="btn btn-secondary"><i class="fas fa-envelope"></i> Email</a>
                    </div>
                </div>
            </article>

            <!-- Phần bình luận -->
            <div class="blog-comments mt-5">
                <h3>Bình luận (<?php echo count($comments); ?>)</h3>
                
                <?php if ($comment_success): ?>
                    <div class="alert alert-success" role="alert">
                        Bình luận của bạn đã được đăng thành công!
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($comment_error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $comment_error; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="comment" class="form-label">Viết bình luận của bạn</label>
                                    <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Đăng bình luận</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" role="alert">
                        Vui lòng <a href="../auth/login.php">đăng nhập</a> để bình luận.
                    </div>
                <?php endif; ?>

                <!-- Danh sách bình luận -->
                <?php if (!empty($comments)): ?>
                    <div class="comments-list">
                        <?php foreach ($comments as $comment): ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <?php if (!empty($comment['avatar'])): ?>
                                                <img src="<?php echo htmlspecialchars($comment['avatar']); ?>" alt="<?php echo htmlspecialchars($comment['username']); ?>" class="rounded-circle" width="50" height="50">
                                            <?php else: ?>
                                                <img src="../assets/images/default-avatar.png" alt="<?php echo htmlspecialchars($comment['username']); ?>" class="rounded-circle" width="50" height="50">
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h5 class="mt-0"><?php echo htmlspecialchars($comment['username']); ?></h5>
                                            <p class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></p>
                                            <p><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light" role="alert">
                        Chưa có bình luận nào. Hãy là người đầu tiên bình luận!
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title m-0">Bài viết liên quan</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($related_posts)): ?>
                        <?php foreach ($related_posts as $related): ?>
                            <div class="mb-3">
                                <div class="row g-0">
                                    <?php if (!empty($related['image_url'])): ?>
                                    <div class="col-4">
                                        <img src="<?php echo htmlspecialchars($related['image_url']); ?>" alt="<?php echo htmlspecialchars($related['title']); ?>" class="img-fluid rounded">
                                    </div>
                                    <div class="col-8">
                                    <?php else: ?>
                                    <div class="col-12">
                                    <?php endif; ?>
                                        <div class="ps-3">
                                            <h6 class="mb-1"><a href="post.php?id=<?php echo $related['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($related['title']); ?></a></h6>
                                            <p class="text-muted small mb-0"><?php echo date('d/m/Y', strtotime($related['created_at'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php if (!$loop->last): ?><hr><?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Không có bài viết liên quan.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title m-0">Danh mục</h5>
                </div>
                <div class="card-body">
                    <?php
                    $categories_query = "SELECT id, name, post_count FROM blog_categories ORDER BY name";
                    $categories_result = mysqli_query($conn, $categories_query);
                    ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <a href="category.php?id=<?php echo $category['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($category['name']); ?></a>
                                <span class="badge bg-primary rounded-pill"><?php echo $category['post_count']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../pages/footer.php'; ?>