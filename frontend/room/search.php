<?php
require_once '../../backend/config/config.php';
$page_title = "Tìm kiếm phòng trọ";
include '../pages/header.php';

// Lấy dữ liệu từ form
$keyword = trim($_GET['keyword'] ?? '');
$location = trim($_GET['location'] ?? '');
$type = trim($_GET['type'] ?? '');
$price = trim($_GET['price'] ?? '');
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 9; // Số phòng hiển thị trên mỗi trang

$min_price = 0;
$max_price = 999999999;
if ($price) {
    $arr = explode('-', $price);
    $min_price = isset($arr[0]) ? (int)$arr[0] : 0;
    $max_price = isset($arr[1]) ? (int)$arr[1] : 999999999;
}

// Xây dựng câu truy vấn nếu có tìm kiếm
$rooms = [];
$total_rooms = 0;
$total_pages = 1;

if ($_GET) {
    // Truy vấn đếm tổng số phòng thỏa điều kiện
    $count_sql = "SELECT COUNT(*) as total FROM rooms WHERE status = 'approved'";
    $where_clauses = [];
    $params = [];
    $types = "";

    if ($keyword) {
        $where_clauses[] = "(title LIKE ? OR description LIKE ?)";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
        $types .= "ss";
    }
    if ($location) {
        $where_clauses[] = "(city LIKE ? OR district LIKE ?)";
        $params[] = "%$location%";
        $params[] = "%$location%";
        $types .= "ss";
    }
    if ($type) {
        $where_clauses[] = "type = ?";
        $params[] = $type;
        $types .= "s";
    }
    if ($price) {
        $where_clauses[] = "price >= ? AND price <= ?";
        $params[] = $min_price;
        $params[] = $max_price;
        $types .= "ii";
    }

    if (!empty($where_clauses)) {
        $count_sql .= " AND " . implode(" AND ", $where_clauses);
    }

    $count_stmt = $conn->prepare($count_sql);
    if (!empty($params)) {
        $count_stmt->bind_param($types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_rooms = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_rooms / $items_per_page);
    
    // Đảm bảo trang hiện tại hợp lệ
    if ($current_page < 1) $current_page = 1;
    if ($current_page > $total_pages) $current_page = $total_pages;
    
    // Tính offset cho LIMIT trong SQL
    $offset = ($current_page - 1) * $items_per_page;
    
    // Truy vấn lấy dữ liệu phòng với phân trang
    $sql = "SELECT * FROM rooms WHERE status = 'approved'";
    
    if (!empty($where_clauses)) {
        $sql .= " AND " . implode(" AND ", $where_clauses);
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $items_per_page;
    $types .= "ii";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rooms = $stmt->get_result();
}

// Hàm tạo URL phân trang với các tham số tìm kiếm
function getPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return 'search.php?' . http_build_query($params);
}
?>

<style>
.feature-card {
    height: 100%;
    min-height: 320px;
    border-radius: 12px;
    box-shadow: 0 1px 6px rgba(0,0,0,0.06);
    overflow: hidden;
    transition: box-shadow 0.2s;
    display: flex;
    flex-direction: column;
    background: #fff;
    padding: 0;
}
.feature-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.10);
}
.feature-card .card-img-top {
    height: 160px;
    object-fit: cover;
    width: 100%;
}
.feature-card .card-body {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 16px 14px 10px 14px;
}
.feature-card .card-title {
    font-size: 1.05rem;
    min-height: 40px;
    margin-bottom: 0.4rem;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}
.feature-card .card-text {
    font-size: 0.93rem;
    color: #555;
    min-height: 20px;
    margin-bottom: 0.4rem;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.row.g-4 {
    --bs-gutter-x: 18px;
    --bs-gutter-y: 18px;
}
.pagination {
    justify-content: center;
    margin-top: 2rem;
}
.page-link {
    color: #fd7e14;
    border-color: #dee2e6;
}
.page-item.active .page-link {
    background-color: #fd7e14;
    border-color: #fd7e14;
    color: white;
}
.page-link:hover {
    color: #fd7e14;
    background-color: #f8f9fa;
}
.page-item.disabled .page-link {
    color: #6c757d;
}
</style>

<div class="container py-5">
    <h2 class="mb-4 text-center">Tìm kiếm phòng trọ</h2>
    <form action="search.php" method="get" class="row g-2 align-items-center justify-content-center mb-4">
        <div class="col-md-3">
            <input type="text" name="keyword" class="form-control" placeholder="Nhập từ khóa tìm kiếm..." value="<?php echo htmlspecialchars($keyword); ?>">
        </div>
        <div class="col-md-3">
            <select name="location" class="form-select">
                <option value="">Chọn thành phố</option>
                <option value="TP. Hồ Chí Minh" <?php if($location=="TP. Hồ Chí Minh") echo "selected"; ?>>TP. Hồ Chí Minh</option>
                <option value="Bình Dương" <?php if($location=="Bình Dương") echo "selected"; ?>>Bình Dương</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="type" class="form-select">
                <option value="">Loại phòng</option>
                <option value="Phòng trọ" <?php if($type=="Phòng trọ") echo "selected"; ?>>Phòng trọ</option>
                <option value="Chung cư mini" <?php if($type=="Chung cư mini") echo "selected"; ?>>Chung cư mini</option>
                <option value="Nhà nguyên căn" <?php if($type=="Nhà nguyên căn") echo "selected"; ?>>Nhà nguyên căn</option>
                <option value="Ở ghép" <?php if($type=="Ở ghép") echo "selected"; ?>>Ở ghép</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="price" class="form-select">
                <option value="">Chọn mức giá</option>
                <option value="0-2000000" <?php if($price=="0-2000000") echo "selected"; ?>>Dưới 2 triệu</option>
                <option value="2000000-4000000" <?php if($price=="2000000-4000000") echo "selected"; ?>>2 - 4 triệu</option>
                <option value="4000000-6000000" <?php if($price=="4000000-6000000") echo "selected"; ?>>4 - 6 triệu</option>
                <option value="6000000-999999999" <?php if($price=="6000000-999999999") echo "selected"; ?>>Trên 6 triệu</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-warning w-100">Tìm kiếm</button>
        </div>
    </form>

    <?php if ($_GET): ?>
        <?php if ($rooms && $rooms->num_rows > 0): ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="mb-0">Hiển thị <?php echo ($offset + 1); ?>-<?php echo min($offset + $items_per_page, $total_rooms); ?> của <?php echo $total_rooms; ?> kết quả</p>
            </div>
            
            <div class="row g-4">
                <?php while ($room = $rooms->fetch_assoc()): ?>
                    <div class="col-md-4 mb-3 d-flex">
                        <div class="card feature-card w-100">
                            <?php
                            // Lấy ảnh đầu tiên của phòng
                            $room_id = $room['id'];
                            $img_query = "SELECT image_path FROM room_images WHERE room_id = ? LIMIT 1";
                            $img_stmt = $conn->prepare($img_query);
                            $img_stmt->bind_param("i", $room_id);
                            $img_stmt->execute();
                            $img_result = $img_stmt->get_result();
                            $img_path = $img_result->num_rows > 0 
                                ? '../assets/' . $img_result->fetch_assoc()['image_path'] 
                                : 'https://via.placeholder.com/400x250';
                            ?>
                            <img src="<?php echo $img_path; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($room['title']); ?>">
                            <div class="card-body d-flex flex-column">
                                <div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="badge bg-warning"><?php echo htmlspecialchars($room['type']); ?></span>
                                        <span class="text-danger fw-bold"><?php echo number_format($room['price']); ?> đ/tháng</span>
                                    </div>
                                    <h5 class="card-title">
                                        <a href="chi-tiet-phong.php?id=<?php echo $room['id']; ?>" class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($room['title']); ?>
                                        </a>
                                    </h5>
                                    <p class="card-text">
                                        <i class="fas fa-map-marker-alt text-secondary me-2"></i>
                                        <?php echo htmlspecialchars($room['district'] . ', ' . $room['city']); ?>
                                    </p>
                                </div>
                                <div class="d-flex justify-content-between text-secondary mt-auto">
                                    <span><i class="fas fa-vector-square me-1"></i> <?php echo $room['area']; ?>m²</span>
                                    <?php if (isset($room['max_occupants'])): ?>
                                        <span><i class="fas fa-users me-1"></i> <?php echo $room['max_occupants']; ?></span>
                                    <?php endif; ?>
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="javascript:void(0)" class="toggle-favorite" data-room-id="<?php echo $room['id']; ?>" title="Thêm vào yêu thích">
                                            <i class="far fa-heart text-danger"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Phân trang -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination">
                    <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo getPaginationUrl(1); ?>" aria-label="First">
                            <span aria-hidden="true">&laquo;&laquo;</span>
                        </a>
                    </li>
                    <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo getPaginationUrl($current_page - 1); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <?php
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);
                    
                    if ($start_page > 1) {
                        echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl(1) . '">1</a></li>';
                        if ($start_page > 2) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                    }
                    
                    for ($i = $start_page; $i <= $end_page; $i++) {
                        echo '<li class="page-item ' . ($i == $current_page ? 'active' : '') . '">
                            <a class="page-link" href="' . getPaginationUrl($i) . '">' . $i . '</a>
                        </li>';
                    }
                    
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl($total_pages) . '">' . $total_pages . '</a></li>';
                    }
                    ?>
                    
                    <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo getPaginationUrl($current_page + 1); ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                    <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo getPaginationUrl($total_pages); ?>" aria-label="Last">
                            <span aria-hidden="true">&raquo;&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="alert alert-info mt-4 text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>Không tìm thấy phòng phù hợp với tiêu chí của bạn.</h4>
                <p>Vui lòng thử lại với các tiêu chí tìm kiếm khác.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Script xử lý yêu thích -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý nút yêu thích
    const favoriteButtons = document.querySelectorAll('.toggle-favorite');
    
    favoriteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const roomId = this.getAttribute('data-room-id');
            const heartIcon = this.querySelector('i');
            
            // Gửi request AJAX để toggle trạng thái yêu thích
            fetch('../../backend/api/toggle_favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'room_id=' + roomId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Đổi icon trái tim
                    if (data.status === 'added') {
                        heartIcon.classList.remove('far');
                        heartIcon.classList.add('fas');
                        showToast('Đã thêm vào danh sách yêu thích', 'success');
                    } else {
                        heartIcon.classList.remove('fas');
                        heartIcon.classList.add('far');
                        showToast('Đã xóa khỏi danh sách yêu thích', 'info');
                    }
                } else {
                    if (data.error === 'not_logged_in') {
                        window.location.href = '../auth/login.php';
                    } else {
                        showToast('Có lỗi xảy ra. Vui lòng thử lại sau.', 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Có lỗi xảy ra. Vui lòng thử lại sau.', 'error');
            });
        });
    });
    
    // Hàm hiển thị thông báo
    function showToast(message, type) {
        // Kiểm tra xem đã có container toast chưa
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            document.body.appendChild(toastContainer);
        }
        
        // Tạo toast mới
        const toastId = 'toast-' + Date.now();
        const toastHTML = `
            <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'}" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement, { delay: 3000 });
        toast.show();
        
        // Tự động xóa toast sau khi ẩn
        toastElement.addEventListener('hidden.bs.toast', function () {
            toastElement.remove();
        });
    }
});
</script>

<?php include '../pages/footer.php'; ?>