<?php
session_start();
require_once '../../backend/config/config.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

// Hàm lấy tọa độ từ địa chỉ
function geocodeAddress($address) {
    $accessToken = 'pk.eyJ1IjoiaGVsbG90aGFuaDJrMyIsImEiOiJjbWF0aGRkeTUwMjJiMmxzNTFiNGdscXJmIn0.3WnATbNXHfKjjkbviTZhUQ';
    $encodedAddress = urlencode($address);
    $url = "https://api.mapbox.com/geocoding/v5/mapbox.places/$encodedAddress.json?access_token=$accessToken&limit=1";

    $response = file_get_contents($url);
    $data = json_decode($response, true);

    if (!empty($data['features']) && isset($data['features'][0]['center'])) {
        $lng = $data['features'][0]['center'][0];
        $lat = $data['features'][0]['center'][1];
        return [$lat, $lng];
    }

    return [null, null];
}

// Xử lý cập nhật tọa độ cho một phòng cụ thể
if (isset($_POST['update_room'])) {
    $room_id = (int)$_POST['room_id'];
    $lat = floatval($_POST['lat']);
    $lng = floatval($_POST['lng']);
    
    if ($lat && $lng) {
        $sql = "UPDATE rooms SET lat = ?, lng = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ddi", $lat, $lng, $room_id);
        
        if ($stmt->execute()) {
            $message = "Đã cập nhật tọa độ cho phòng #$room_id";
            $message_type = "success";
        } else {
            $message = "Lỗi khi cập nhật: " . $stmt->error;
            $message_type = "danger";
        }
        $stmt->close();
    } else {
        $message = "Tọa độ không hợp lệ";
        $message_type = "danger";
    }
}

// Xử lý cập nhật tự động tọa độ cho tất cả các phòng chưa có tọa độ
if (isset($_POST['update_all'])) {
    $sql = "SELECT id, address, district, city FROM rooms WHERE (lat IS NULL OR lng IS NULL OR lat = 0 OR lng = 0)";
    $result = $conn->query($sql);
    
    $updated_count = 0;
    $failed_count = 0;
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $full_address = $row['address'] . ', ' . $row['district'] . ', ' . $row['city'] . ', Việt Nam';
            list($lat, $lng) = geocodeAddress($full_address);
            
            if ($lat && $lng) {
                $update_sql = "UPDATE rooms SET lat = ?, lng = ? WHERE id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("ddi", $lat, $lng, $row['id']);
                
                if ($stmt->execute()) {
                    $updated_count++;
                } else {
                    $failed_count++;
                }
                $stmt->close();
                
                // Đợi một chút để tránh vượt quá giới hạn API
                usleep(200000); // 200ms
            } else {
                $failed_count++;
            }
        }
        
        $message = "Đã cập nhật tọa độ cho $updated_count phòng. $failed_count phòng không thể cập nhật.";
        $message_type = "success";
    } else {
        $message = "Không có phòng nào cần cập nhật tọa độ.";
        $message_type = "info";
    }
}

// Lấy danh sách các phòng chưa có tọa độ
$sql = "SELECT id, title, address, district, city, lat, lng FROM rooms 
        WHERE (lat IS NULL OR lng IS NULL OR lat = 0 OR lng = 0) 
        ORDER BY created_at DESC LIMIT 100";
$result = $conn->query($sql);

// Lấy tổng số phòng chưa có tọa độ
$count_sql = "SELECT COUNT(*) as total FROM rooms WHERE (lat IS NULL OR lng IS NULL OR lat = 0 OR lng = 0)";
$count_result = $conn->query($count_sql);
$count_row = $count_result->fetch_assoc();
$total_rooms_without_coords = $count_row['total'];

// Xác định trang hiện tại
$current_page = 'rooms';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tọa độ phòng - Homeseeker Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-container {
            display: flex;
        }
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background-color: #343a40;
            color: #fff;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            transition: all 0.3s;
        }
        .sidebar-header {
            padding: 20px;
            background: #212529;
        }
        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            text-decoration: none;
        }
        .sidebar-menu {
            padding: 0;
            list-style: none;
        }
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        .sidebar-menu a {
            padding: 12px 20px;
            color: #adb5bd;
            display: block;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            color: #fff;
            background: #2c3136;
            border-left-color: #0d6efd;
        }
        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
            transition: all 0.3s;
        }
        .navbar-admin {
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            padding: 10px 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .card {
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .logout-btn {
            color: #dc3545;
        }
        .logout-btn:hover {
            background: #dc3545;
        }
    </style>
</head>
<body>
<div class="admin-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="../../frontend/admin/dashboard.php" class="sidebar-brand">
                <i class="fas fa-home"></i> Homeseeker
            </a>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="../../frontend/admin/dashboard.php" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> <span class="menu-text">Tổng quan</span>
                </a>
            </li>
            <li>
                <a href="../../frontend/admin/users.php" class="<?php echo $current_page == 'users' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> <span class="menu-text">Người dùng</span>
                </a>
            </li>
            <li>
                <a href="../../frontend/admin/rooms.php" class="<?php echo $current_page == 'rooms' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> <span class="menu-text">Phòng trọ</span>
                </a>
            </li>
            <li>
                <a href="../../frontend/admin/payments.php" class="<?php echo $current_page == 'payments' ? 'active' : ''; ?>">
                    <i class="fas fa-money-bill"></i> <span class="menu-text">Thanh toán</span>
                </a>
            </li>
            <li>
                <a href="../../frontend/admin/reports.php" class="<?php echo $current_page == 'reports' ? 'active' : ''; ?>">
                    <i class="fas fa-flag"></i> <span class="menu-text">Báo cáo</span>
                </a>
            </li>
            <li>
                <a href="../../frontend/admin/settings.php" class="<?php echo $current_page == 'settings' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i> <span class="menu-text">Cài đặt</span>
                </a>
            </li>
            <li>
                <a href="../../frontend/admin/chatbot_management.php" class="<?php echo $current_page == 'chatbot' ? 'active' : ''; ?>">
                    <i class="fas fa-comments"></i> <span class="menu-text">Quản lý Chatbot</span>
                </a>
            </li>
            <li class="mt-5">
                <a href="../../frontend/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> <span class="menu-text">Đăng xuất</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="content">
        <div class="navbar-admin d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Quản lý tọa độ phòng</h4>
            </div>
            <div>
                <span>Xin chào, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
            </div>
        </div>

        <?php if (isset($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="mb-4">
            <a href="../../frontend/admin/rooms.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Quay lại danh sách phòng
            </a>
        </div>

        <!-- Auto Update Card -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Cập nhật tự động</h5>
            </div>
            <div class="card-body">
                <p>Hiện có <strong><?php echo $total_rooms_without_coords; ?></strong> phòng chưa có tọa độ.</p>
                
                <form method="post" class="mb-3">
                    <button type="submit" name="update_all" class="btn btn-primary" 
                            onclick="return confirm('Bạn có chắc muốn cập nhật tọa độ cho tất cả các phòng chưa có tọa độ?');">
                        <i class="fas fa-sync-alt"></i> Cập nhật tọa độ cho tất cả phòng
                    </button>
                </form>
                
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Lưu ý:</strong> Quá trình này có thể mất thời gian và phụ thuộc vào giới hạn API của Mapbox.
                </div>
            </div>
        </div>
        
        <!-- Rooms List Card -->
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Danh sách phòng chưa có tọa độ</h5>
                <span class="badge bg-danger"><?php echo $total_rooms_without_coords; ?> phòng</span>
            </div>
            <div class="card-body p-0">
                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Tiêu đề</th>
                                    <th>Địa chỉ</th>
                                    <th>Tọa độ hiện tại</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                                        <td>
                                            <?php 
                                                $full_address = $row['address'] . ', ' . $row['district'] . ', ' . $row['city'];
                                                echo htmlspecialchars($full_address);
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                                if ($row['lat'] && $row['lng']) {
                                                    echo $row['lat'] . ', ' . $row['lng'];
                                                } else {
                                                    echo '<span class="text-danger">Chưa có</span>';
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary get-coords" 
                                                    data-room-id="<?php echo $row['id']; ?>"
                                                    data-address="<?php echo htmlspecialchars($full_address); ?>">
                                                <i class="fas fa-map-marker-alt"></i> Lấy tọa độ
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info m-3">
                        <i class="fas fa-info-circle"></i> Không có phòng nào cần cập nhật tọa độ.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-4 text-center text-muted">
            <p>&copy; <?php echo date('Y'); ?> Homeseeker Admin Panel</p>
        </footer>
    </div>
</div>

<!-- Modal cập nhật tọa độ -->
<div class="modal fade" id="updateCoordsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-map-marker-alt"></i> Cập nhật tọa độ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="updateCoordsForm" method="post">
                    <input type="hidden" name="room_id" id="modal_room_id">
                    
                    <div class="mb-3">
                        <label for="modal_address" class="form-label">Địa chỉ</label>
                        <input type="text" class="form-control" id="modal_address" readonly>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="modal_lat" class="form-label">Vĩ độ (Latitude)</label>
                            <input type="text" class="form-control" id="modal_lat" name="lat" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="modal_lng" class="form-label">Kinh độ (Longitude)</label>
                            <input type="text" class="form-control" id="modal_lng" name="lng" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div id="modal_map" style="width: 100%; height: 400px; border-radius: 4px;"></div>
                        <small class="text-muted mt-1 d-block">Kéo điểm đánh dấu để điều chỉnh vị trí chính xác.</small>
                    </div>
                    
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" name="update_room" class="btn btn-primary">
                            <i class="fas fa-save"></i> Cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
<script src="https://unpkg.com/@mapbox/mapbox-sdk/umd/mapbox-sdk.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    mapboxgl.accessToken = 'pk.eyJ1IjoiaGVsbG90aGFuaDJrMyIsImEiOiJjbWF0aGRkeTUwMjJiMmxzNTFiNGdscXJmIn0.3WnATbNXHfKjjkbviTZhUQ';
    const mapboxClient = mapboxSdk({ accessToken: mapboxgl.accessToken });
    
    let map, marker;
    
    // Khởi tạo modal
    const updateModal = document.getElementById('updateCoordsModal');
    const modalInstance = new bootstrap.Modal(updateModal);
    
    // Xử lý sự kiện khi modal hiển thị
    updateModal.addEventListener('shown.bs.modal', function() {
        setTimeout(() => {
            initMap();
        }, 300);
    });
    
    // Khởi tạo bản đồ
    function initMap() {
        if (!map) {
            map = new mapboxgl.Map({
                container: 'modal_map',
                style: 'mapbox://styles/mapbox/streets-v11',
                center: [106.660172, 10.762622], // Mặc định TP.HCM
                zoom: 13
            });
            
            marker = new mapboxgl.Marker({ draggable: true })
                .setLngLat([106.660172, 10.762622])
                .addTo(map);
            
            // Cập nhật tọa độ khi kéo marker
            marker.on('dragend', function() {
                const lngLat = marker.getLngLat();
                document.getElementById('modal_lat').value = lngLat.lat.toFixed(6);
                document.getElementById('modal_lng').value = lngLat.lng.toFixed(6);
            });
        }
    }
    
    // Xử lý nút "Lấy tọa độ"
    document.querySelectorAll('.get-coords').forEach(button => {
        button.addEventListener('click', function() {
            const roomId = this.getAttribute('data-room-id');
            const address = this.getAttribute('data-address');
            
            document.getElementById('modal_room_id').value = roomId;
            document.getElementById('modal_address').value = address;
            
            // Hiển thị modal
            modalInstance.show();
            
            // Lấy tọa độ từ địa chỉ sau khi modal hiển thị
            setTimeout(() => {
                if (map) {
                    // Lấy tọa độ từ địa chỉ
                    mapboxClient.geocoding
                        .forwardGeocode({
                            query: address + ', Việt Nam',
                            limit: 1
                        })
                        .send()
                        .then(function(response) {
                            if (
                                response &&
                                response.body &&
                                response.body.features &&
                                response.body.features.length
                            ) {
                                const feature = response.body.features[0];
                                const lng = feature.center[0];
                                const lat = feature.center[1];
                                
                                map.setCenter([lng, lat]);
                                marker.setLngLat([lng, lat]);
                                
                                document.getElementById('modal_lat').value = lat.toFixed(6);
                                document.getElementById('modal_lng').value = lng.toFixed(6);
                            } else {
                                alert('Không tìm thấy tọa độ cho địa chỉ này!');
                            }
                        })
                        .catch(function(error) {
                            console.error('Lỗi geocoding:', error);
                            alert('Có lỗi khi lấy tọa độ. Vui lòng thử lại sau.');
                        });
                }
            }, 500);
        });
    });
});
</script>
</body>
</html> 