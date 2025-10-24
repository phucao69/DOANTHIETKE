<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/datetime_helper.php';

// Xác thực API key
function validateApiKey() {
    global $conn;
    
    $headers = getallheaders();
    $api_key = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? '';
    
    // Kiểm tra API key từ các nguồn khác nhau
    if (empty($api_key)) {
        $api_key = $_SERVER['HTTP_X_API_KEY'] ?? '';
    }
    
    if (empty($api_key)) {
        $api_key = $_GET['api_key'] ?? '';
    }
    
    // Kiểm tra API key trong cơ sở dữ liệu
    if (!empty($api_key)) {
        $sql = "SELECT id FROM blog_api_keys WHERE api_key = ? AND active = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $api_key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->num_rows > 0;
    }
    
    return false;
}

// Kiểm tra xác thực
if (!validateApiKey() && !isset($_SESSION['is_admin'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Không được phép truy cập']);
    exit;
}

// Lấy phương thức và hành động
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Xử lý các yêu cầu API
switch ($method) {
    case 'GET':
        handleGetRequest($action);
        break;
    case 'POST':
        handlePostRequest($action);
        break;
    case 'PUT':
        handlePutRequest();
        break;
    case 'DELETE':
        handleDeleteRequest();
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Phương thức không được hỗ trợ']);
        break;
}

// Xử lý yêu cầu GET
function handleGetRequest($action) {
    global $conn;
    
    switch ($action) {
        case 'posts':
            // Lấy danh sách bài viết
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $offset = ($page - 1) * $limit;
            
            $category = isset($_GET['category']) ? intval($_GET['category']) : 0;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            
            $where = [];
            $params = [];
            $types = '';
            
            if ($category > 0) {
                $where[] = "p.category_id = ?";
                $params[] = $category;
                $types .= 'i';
            }
            
            if (!empty($search)) {
                $where[] = "(p.title LIKE ? OR p.content LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $types .= 'ss';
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
            
            while ($row = $result->fetch_assoc()) {
                $posts[] = $row;
            }
            
            // Đếm tổng số bài viết
            $countSql = "SELECT COUNT(*) as total FROM blog_posts p $whereClause";
            $countStmt = $conn->prepare($countSql);
            
            if (!empty($params)) {
                // Loại bỏ 2 tham số cuối (offset và limit)
                array_pop($params);
                array_pop($params);
                $countTypes = substr($types, 0, -2);
                
                if (!empty($countTypes)) {
                    $countStmt->bind_param($countTypes, ...$params);
                }
            }
            
            $countStmt->execute();
            $countResult = $countStmt->get_result();
            $totalPosts = $countResult->fetch_assoc()['total'];
            
            echo json_encode([
                'posts' => $posts,
                'total' => $totalPosts,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($totalPosts / $limit)
            ]);
            break;
            
        case 'post':
            // Lấy chi tiết một bài viết
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'ID bài viết không hợp lệ']);
                return;
            }
            
            $sql = "SELECT p.*, c.name as category_name 
                    FROM blog_posts p 
                    LEFT JOIN blog_categories c ON p.category_id = c.id 
                    WHERE p.id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                http_response_code(404);
                echo json_encode(['error' => 'Không tìm thấy bài viết']);
                return;
            }
            
            $post = $result->fetch_assoc();
            echo json_encode($post);
            break;
            
        case 'categories':
            // Lấy danh sách danh mục
            $sql = "SELECT * FROM blog_categories ORDER BY name";
            $result = $conn->query($sql);
            $categories = [];
            
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }
            
            echo json_encode($categories);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Hành động không hợp lệ']);
            break;
    }
}

// Xử lý yêu cầu POST
function handlePostRequest($action) {
    global $conn;
    
    switch ($action) {
        case 'create':
            // Tạo bài viết mới
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Nếu không có JSON data, thử lấy từ POST
            if (empty($input)) {
                $input = $_POST;
            }
            
            $title = trim($input['title'] ?? '');
            $excerpt = trim($input['excerpt'] ?? '');
            $content = trim($input['content'] ?? '');
            $author = trim($input['author'] ?? '');
            $category_id = intval($input['category_id'] ?? 0);
            $created_at = getCurrentDateTime();
            $tags = $input['tags'] ?? '';
            
            // Xử lý các liên kết trong nội dung
            $content = processContentLinks($content);
            
            // Kiểm tra dữ liệu
            if (empty($title) || empty($content) || empty($category_id)) {
                http_response_code(400);
                echo json_encode(['error' => 'Thiếu thông tin bắt buộc']);
                return;
            }
            
            // Xử lý upload ảnh
            $image_url = '';
            
            if (!empty($_FILES['image']['name'])) {
                $upload_dir = __DIR__ . '/../../frontend/assets/images/uploads/blog/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $upload_name = time() . '-' . basename($_FILES['image']['name']);
                $upload_path = $upload_dir . $upload_name;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_url = '/frontend/assets/images/uploads/blog/' . $upload_name;
                } else {
                    http_response_code(500);
                    echo json_encode(['error' => 'Lỗi khi upload hình ảnh']);
                    return;
                }
            } elseif (!empty($input['image_url'])) {
                // Hỗ trợ URL ảnh từ bên ngoài
                $image_url = $input['image_url'];
            }
            
            // Thêm bài viết vào cơ sở dữ liệu
            $sql = "INSERT INTO blog_posts (title, excerpt, content, image_url, author, category_id, created_at, tags)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssiss", $title, $excerpt, $content, $image_url, $author, $category_id, $created_at, $tags);
            
            if ($stmt->execute()) {
                $post_id = $stmt->insert_id;
                
                // Cập nhật số lượng bài viết trong danh mục
                $update_sql = "UPDATE blog_categories SET post_count = post_count + 1 WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("i", $category_id);
                $update_stmt->execute();
                
                http_response_code(201);
                echo json_encode([
                    'message' => 'Thêm bài viết thành công!',
                    'post_id' => $post_id
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Lỗi khi thêm bài viết: ' . $stmt->error]);
            }
            break;
            
        case 'category':
            // Thêm danh mục mới
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input)) {
                $input = $_POST;
            }
            
            $name = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');
            
            if (empty($name)) {
                http_response_code(400);
                echo json_encode(['error' => 'Tên danh mục không được để trống']);
                return;
            }
            
            $sql = "INSERT INTO blog_categories (name, description) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $name, $description);
            
            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode([
                    'message' => 'Thêm danh mục thành công!',
                    'category_id' => $stmt->insert_id
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Lỗi khi thêm danh mục: ' . $stmt->error]);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Hành động không hợp lệ']);
            break;
    }
}

// Xử lý yêu cầu PUT
function handlePutRequest() {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($_GET['id'] ?? 0);
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID bài viết không hợp lệ']);
        return;
    }
    
    // Kiểm tra bài viết tồn tại
    $check_sql = "SELECT * FROM blog_posts WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Không tìm thấy bài viết']);
        return;
    }
    
    $old_post = $result->fetch_assoc();
    
    // Cập nhật thông tin bài viết
    $title = trim($input['title'] ?? $old_post['title']);
    $excerpt = trim($input['excerpt'] ?? $old_post['excerpt']);
    $content = trim($input['content'] ?? $old_post['content']);
    $author = trim($input['author'] ?? $old_post['author']);
    $category_id = intval($input['category_id'] ?? $old_post['category_id']);
    $updated_at = getCurrentDateTime();
    $tags = $input['tags'] ?? $old_post['tags'] ?? '';
    
    // Xử lý các liên kết trong nội dung
    $content = processContentLinks($content);
    
    // Xử lý cập nhật ảnh nếu có
    $image_url = $old_post['image_url'];
    if (!empty($input['image_url'])) {
        $image_url = $input['image_url'];
    }
    
    // Cập nhật bài viết
    $sql = "UPDATE blog_posts SET 
            title = ?, 
            excerpt = ?, 
            content = ?, 
            image_url = ?, 
            author = ?, 
            category_id = ?,
            updated_at = ?,
            tags = ?
            WHERE id = ?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssissi", $title, $excerpt, $content, $image_url, $author, $category_id, $updated_at, $tags, $id);
    
    if ($stmt->execute()) {
        // Nếu danh mục thay đổi, cập nhật số lượng bài viết
        if ($category_id != $old_post['category_id']) {
            // Giảm số lượng bài viết ở danh mục cũ
            $update_old = "UPDATE blog_categories SET post_count = post_count - 1 WHERE id = ?";
            $update_old_stmt = $conn->prepare($update_old);
            $update_old_stmt->bind_param("i", $old_post['category_id']);
            $update_old_stmt->execute();
            
            // Tăng số lượng bài viết ở danh mục mới
            $update_new = "UPDATE blog_categories SET post_count = post_count + 1 WHERE id = ?";
            $update_new_stmt = $conn->prepare($update_new);
            $update_new_stmt->bind_param("i", $category_id);
            $update_new_stmt->execute();
        }
        
        echo json_encode([
            'message' => 'Cập nhật bài viết thành công!',
            'post_id' => $id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi khi cập nhật bài viết: ' . $stmt->error]);
    }
}

// Xử lý yêu cầu DELETE
function handleDeleteRequest() {
    global $conn;
    
    $id = intval($_GET['id'] ?? 0);
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'ID bài viết không hợp lệ']);
        return;
    }
    
    // Lấy thông tin bài viết trước khi xóa
    $get_sql = "SELECT category_id, image_url FROM blog_posts WHERE id = ?";
    $get_stmt = $conn->prepare($get_sql);
    $get_stmt->bind_param("i", $id);
    $get_stmt->execute();
    $result = $get_stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Không tìm thấy bài viết']);
        return;
    }
    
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
        
        echo json_encode(['message' => 'Xóa bài viết thành công!']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi khi xóa bài viết: ' . $stmt->error]);
    }
}

// Hàm xử lý các liên kết trong nội dung
function processContentLinks($content) {
    // Thêm rel="nofollow" cho các liên kết bên ngoài
    $content = preg_replace('/<a\s+(?![^>]*\brel=)[^>]*\bhref="http[^"]+"/', '<a rel="nofollow" $0', $content);
    
    return $content;
}
?>
