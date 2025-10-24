<?php
session_start();
require_once __DIR__ . '/../../backend/config/config.php';

// Thiết lập số bài viết trên mỗi trang
$posts_per_page = 6;

// Xác định trang hiện tại
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($current_page < 1) $current_page = 1;

// Tính offset cho truy vấn
$offset = ($current_page - 1) * $posts_per_page;

// Xác định danh mục nếu có
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$category_name = '';

if ($category_id > 0) {
    $cat_query = "SELECT name FROM blog_categories WHERE id = ?";
    $cat_stmt = $conn->prepare($cat_query);
    $cat_stmt->bind_param("i", $category_id);
    $cat_stmt->execute();
    $cat_result = $cat_stmt->get_result();
    if ($cat_result->num_rows > 0) {
        $category = $cat_result->fetch_assoc();
        $category_name = $category['name'];
    }
    $cat_stmt->close();
}

// Xác định tag nếu có
$tag = isset($_GET['tag']) ? trim($_GET['tag']) : '';

// Xác định từ khóa tìm kiếm nếu có
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Thiết lập tiêu đề trang
$page_title = "Blog Homeseeker";
if (!empty($category_name)) {
    $page_title .= " - " . $category_name;
} elseif (!empty($tag)) {
    $page_title .= " - Tag: " . $tag;
} elseif (!empty($search)) {
    $page_title .= " - Tìm kiếm: " . $search;
}

// Xây dựng truy vấn SQL
$where_clause = "";
$params = [];
$types = "";

if ($category_id > 0) {
    $where_clause = " WHERE p.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
} elseif (!empty($tag)) {
    $where_clause = " WHERE p.tags LIKE ?";
    $params[] = "%$tag%";
    $types .= "s";
} elseif (!empty($search)) {
    $where_clause = " WHERE (p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

// Lấy tổng số bài viết
$count_query = "SELECT COUNT(*) as total FROM blog_posts p" . $where_clause;
$count_stmt = $conn->prepare($count_query);
if (!empty($types)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$count_row = $count_result->fetch_assoc();
$total_posts = $count_row['total'];
$count_stmt->close();

// Tính tổng số trang
$total_pages = ceil($total_posts / $posts_per_page);
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
    $offset = ($current_page - 1) * $posts_per_page;
}

// Lấy danh sách bài viết
$posts_query = "SELECT p.*, c.name as category_name 
               FROM blog_posts p 
               LEFT JOIN blog_categories c ON p.category_id = c.id" . 
               $where_clause . 
               " ORDER BY p.created_at DESC 
               LIMIT ? OFFSET ?";
$posts_stmt = $conn->prepare($posts_query);
$params[] = $posts_per_page;
$params[] = $offset;
$types .= "ii";
$posts_stmt->bind_param($types, ...$params);
$posts_stmt->execute();
$posts_result = $posts_stmt->get_result();
$posts = [];
while ($post = $posts_result->fetch_assoc()) {
    $posts[] = $post;
}
$posts_stmt->close();

// Lấy danh sách danh mục
$categories_query = "SELECT id, name, post_count FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Lấy danh sách bài viết nổi bật (dựa vào lượt xem)
$featured_query = "SELECT id, title, excerpt, image_url, created_at 
                  FROM blog_posts 
                  ORDER BY views DESC 
                  LIMIT 5";
$featured_result = mysqli_query($conn, $featured_query);

// Hiển thị giao diện
include '../pages/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="row">
        <!-- Danh sách bài viết -->
        <div class="col-lg-8">
            <!-- Tiêu đề trang -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <?php if (!empty($category_name)): ?>
                        Danh mục: <?php echo htmlspecialchars($category_name); ?>
                    <?php elseif (!empty($tag)): ?>
                        Tag: <?php echo htmlspecialchars($tag); ?>
                    <?php elseif (!empty($search)): ?>
                        Kết quả tìm kiếm: <?php echo htmlspecialchars($search); ?>
                    <?php else: ?>
                        Bài viết mới nhất
                    <?php endif; ?>
                </h1>
                
                <!-- Form tìm kiếm -->
                <form class="d-flex" method="GET" action="index.php">
                    <input class="form-control me-2" type="search" name="search" placeholder="Tìm kiếm bài viết..." aria-label="Search" value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-outline-primary" type="submit">Tìm</button>
                </form>
            </div>
            
            <?php if (count($posts) > 0): ?>
                <div class="row row-cols-1 row-cols-md-2 g-4 mb-4">
                    <?php foreach ($posts as $post): ?>
                        <div class="col">
                            <div class="card h-100">
                                <?php if (!empty($post['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <a href="post.php?id=<?php echo $post['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($post['title']); ?></a>
                                    </h5>
                                    <div class="card-text text-muted small mb-2">
                                        <span><i class="far fa-calendar-alt"></i> <?php echo date('d/m/Y', strtotime($post['created_at'])); ?></span>
                                        <span class="ms-3"><i class="far fa-folder"></i> <?php echo htmlspecialchars($post['category_name']); ?></span>
                                    </div>
                                    <?php if (!empty($post['excerpt'])): ?>
                                        <p class="card-text"><?php echo htmlspecialchars(substr($post['excerpt'], 0, 120)) . (strlen($post['excerpt']) > 120 ? '...' : ''); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <a href="post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-primary">Đọc tiếp <i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Phân trang -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            
                            <?php
                            $start_page = max(1, $current_page - 2);
                            $end_page = min($total_pages, $current_page + 2);
                            
                            if ($start_page > 1) {
                                echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '">1</a></li>';
                                if ($start_page > 2) {
                                    echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                                }
                            }
                            
                            for ($i = $start_page; $i <= $end_page; $i++) {
                                echo '<li class="page-item ' . ($i == $current_page ? 'active' : '') . '"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $i])) . '">' . $i . '</a></li>';
                            }
                            
                            if ($end_page < $total_pages) {
                                if ($end_page < $total_pages - 1) {
                                    echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                                }
                                echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $total_pages])) . '">' . $total_pages . '</a></li>';
                            }
                            ?>
                            
                            <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="alert alert-info" role="alert">
                    Không tìm thấy bài viết nào.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Tìm kiếm -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title m-0">Tìm kiếm</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="index.php">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" placeholder="Tìm kiếm bài viết..." value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-primary" type="submit">Tìm</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Danh mục -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title m-0">Danh mục</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <a href="index.php?category=<?php echo $category['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($category['name']); ?></a>
                                <span class="badge bg-primary rounded-pill"><?php echo $category['post_count']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Bài viết nổi bật -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title m-0">Bài viết nổi bật</h5>
                </div>
                <div class="card-body">
                    <?php while ($featured = mysqli_fetch_assoc($featured_result)): ?>
                        <div class="mb-3">
                            <div class="row g-0">
                                <?php if (!empty($featured['image_url'])): ?>
                                <div class="col-4">
                                    <img src="<?php echo htmlspecialchars($featured['image_url']); ?>" alt="<?php echo htmlspecialchars($featured['title']); ?>" class="img-fluid rounded">
                                </div>
                                <div class="col-8">
                                <?php else: ?>
                                <div class="col-12">
                                <?php endif; ?>
                                    <div class="ps-3">
                                        <h6 class="mb-1"><a href="post.php?id=<?php echo $featured['id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($featured['title']); ?></a></h6>
                                        <p class="text-muted small mb-0"><?php echo date('d/m/Y', strtotime($featured['created_at'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if (!$featured === mysqli_fetch_assoc($featured_result)): ?><hr><?php endif; ?>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../pages/footer.php'; ?>